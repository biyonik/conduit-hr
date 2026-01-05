<?php

declare(strict_types=1);

namespace App\Models;

use Conduit\Database\Model;
use Conduit\Authorization\Traits\AppliesPermissionScopes;

class Employee extends Model {
    use AppliesPermissionScopes;

    protected string $table = 'employees';
    protected string $permissionResource = 'employees';

    protected array $fillable = [
        'user_id',
        'department_id',
        'manager_id',
        'employee_code',
        'first_name',
        'last_name',
        'email',
        'phone',
        'date_of_birth',
        'hire_date',
        'position',
        'employment_type',
        'status',
        'salary',
        'address',
        'emergency_contact_name',
        'emergency_contact_phone',
        'annual_leave_balance',
        'profile_photo',
    ];

    protected array $casts = [
        'id' => 'int',
        'user_id' => 'int',
        'department_id' => 'int',
        'manager_id' => 'int',
        'salary' => 'float',
        'annual_leave_balance' => 'int',
        'created_at' => 'int',
        'updated_at' => 'int',
    ];

    protected array $hidden = [
        'salary', // Sensitive - field restriction applies
    ];

    // Relationships
    public function user() {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function department() {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function manager() {
        return $this->belongsTo(Employee::class, 'manager_id');
    }

    public function subordinates() {
        return $this->hasMany(Employee::class, 'manager_id');
    }

    public function leaveRequests() {
        return $this->hasMany(LeaveRequest::class, 'employee_id');
    }

    public function documents() {
        return $this->hasMany(Document::class, 'employee_id');
    }

    public function payroll() {
        return $this->hasMany(Payroll::class, 'employee_id');
    }

    // Scopes
    public function scopeActive($query) {
        return $query->where('status', '=', 'active');
    }

    public function scopeInDepartment($query, int $departmentId) {
        return $query->where('department_id', '=', $departmentId);
    }

    // Helper methods
    public function getFullName(): string {
        return $this->first_name . ' ' . $this->last_name;
    }

    public function isActive(): bool {
        return $this->status === 'active';
    }

    public function canTakeLeave(int $days): bool {
        return $this->annual_leave_balance >= $days;
    }

    public function deductLeave(int $days): void {
        $this->annual_leave_balance -= $days;
        $this->save();
    }

    public static function generateEmployeeCode(string $departmentCode): string {
        $year = date('Y');
        $count = static::where('employee_code', 'LIKE', "{$departmentCode}-{$year}%")->count() + 1;
        return sprintf('%s-%s-%04d', $departmentCode, $year, $count);
    }
}
