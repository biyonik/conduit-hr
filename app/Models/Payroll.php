<?php

declare(strict_types=1);

namespace App\Models;

use Conduit\Database\Model;
use Conduit\Authorization\Traits\AppliesPermissionScopes;

class Payroll extends Model {
    use AppliesPermissionScopes;

    protected string $table = 'payroll';
    protected string $permissionResource = 'payroll';

    protected array $fillable = [
        'employee_id',
        'month',
        'base_salary',
        'bonuses',
        'deductions',
        'tax',
        'net_salary',
        'status',
        'payslip_path',
        'processed_by',
        'processed_at',
    ];

    protected array $casts = [
        'id' => 'int',
        'employee_id' => 'int',
        'month' => 'int',
        'base_salary' => 'float',
        'bonuses' => 'float',
        'deductions' => 'float',
        'tax' => 'float',
        'net_salary' => 'float',
        'processed_by' => 'int',
        'processed_at' => 'int',
        'created_at' => 'int',
    ];

    // Relationships
    public function employee() {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function processor() {
        return $this->belongsTo(User::class, 'processed_by');
    }

    // Helper methods
    public function calculateNetSalary(): float {
        return $this->base_salary + $this->bonuses - $this->deductions - $this->tax;
    }

    public function markAsPaid(int $processedBy): void {
        $this->status = 'paid';
        $this->processed_by = $processedBy;
        $this->processed_at = time();
        $this->save();
    }

    public static function formatMonth(int $month): string {
        $year = substr((string)$month, 0, 4);
        $monthNum = substr((string)$month, 4, 2);
        return date('F Y', mktime(0, 0, 0, (int)$monthNum, 1, (int)$year));
    }
}
