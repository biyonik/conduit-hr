<?php

declare(strict_types=1);

namespace App\Models;

use Conduit\Database\Model;

class Department extends Model {
    protected string $table = 'departments';

    protected array $fillable = [
        'name',
        'code',
        'manager_id',
        'description',
        'budget',
    ];

    protected array $casts = [
        'id' => 'int',
        'manager_id' => 'int',
        'budget' => 'float',
        'created_at' => 'int',
        'updated_at' => 'int',
    ];

    // Relationships
    public function manager() {
        return $this->belongsTo(Employee::class, 'manager_id');
    }

    public function employees() {
        return $this->hasMany(Employee::class, 'department_id');
    }

    public function announcements() {
        return $this->hasMany(Announcement::class, 'department_id');
    }

    // Helper methods
    public function getEmployeeCount(): int {
        return $this->employees()->where('status', '=', 'active')->count();
    }

    public function getTotalSalary(): float {
        return (float) $this->employees()
            ->where('status', '=', 'active')
            ->sum('salary');
    }
}
