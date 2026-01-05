<?php

declare(strict_types=1);

namespace App\Models;

use Conduit\Database\Model;
use Conduit\Authorization\Traits\AppliesPermissionScopes;

class LeaveRequest extends Model {
    use AppliesPermissionScopes;

    protected string $table = 'leave_requests';
    protected string $permissionResource = 'leaves';

    protected array $fillable = [
        'employee_id',
        'leave_type',
        'start_date',
        'end_date',
        'total_days',
        'reason',
        'status',
        'approved_by',
        'approved_at',
        'rejection_reason',
    ];

    protected array $casts = [
        'id' => 'int',
        'employee_id' => 'int',
        'total_days' => 'int',
        'approved_by' => 'int',
        'approved_at' => 'int',
        'created_at' => 'int',
        'updated_at' => 'int',
    ];

    // Relationships
    public function employee() {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function approver() {
        return $this->belongsTo(Employee::class, 'approved_by');
    }

    // Scopes
    public function scopePending($query) {
        return $query->where('status', '=', 'pending');
    }

    public function scopeApproved($query) {
        return $query->where('status', '=', 'approved');
    }

    // Helper methods
    public function isPending(): bool {
        return $this->status === 'pending';
    }

    public function approve(int $approverId): void {
        $this->status = 'approved';
        $this->approved_by = $approverId;
        $this->approved_at = time();
        $this->save();
    }

    public function reject(int $approverId, string $reason): void {
        $this->status = 'rejected';
        $this->approved_by = $approverId;
        $this->approved_at = time();
        $this->rejection_reason = $reason;
        $this->save();
    }

    public static function calculateDays(string $startDate, string $endDate): int {
        $start = new \DateTime($startDate);
        $end = new \DateTime($endDate);
        $interval = $start->diff($end);
        return $interval->days + 1;
    }
}
