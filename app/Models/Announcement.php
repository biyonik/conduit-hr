<?php

declare(strict_types=1);

namespace App\Models;

use Conduit\Database\Model;

class Announcement extends Model {
    protected string $table = 'announcements';

    protected array $fillable = [
        'title',
        'content',
        'type',
        'department_id',
        'created_by',
        'expires_at',
        'is_active',
    ];

    protected array $casts = [
        'id' => 'int',
        'department_id' => 'int',
        'created_by' => 'int',
        'expires_at' => 'int',
        'is_active' => 'bool',
        'created_at' => 'int',
        'updated_at' => 'int',
    ];

    // Relationships
    public function department() {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function creator() {
        return $this->belongsTo(User::class, 'created_by');
    }

    // Scopes
    public function scopeActive($query) {
        return $query->where('is_active', '=', true)
            ->where(function($q) {
                $q->whereNull('expires_at')
                  ->orWhere('expires_at', '>', time());
            });
    }

    public function scopeGeneral($query) {
        return $query->where('type', '=', 'general');
    }

    public function scopeForDepartment($query, int $departmentId) {
        return $query->where(function($q) use ($departmentId) {
            $q->where('type', '=', 'general')
              ->orWhere(function($q2) use ($departmentId) {
                  $q2->where('type', '=', 'department')
                     ->where('department_id', '=', $departmentId);
              });
        });
    }

    // Helper methods
    public function isExpired(): bool {
        return $this->expires_at && $this->expires_at < time();
    }
}
