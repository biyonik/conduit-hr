<?php

declare(strict_types=1);

namespace App\Models;

use Conduit\Database\Model;
use Conduit\Authorization\Traits\AppliesPermissionScopes;

class Document extends Model {
    use AppliesPermissionScopes;

    protected string $table = 'documents';
    protected string $permissionResource = 'documents';

    protected array $fillable = [
        'employee_id',
        'document_type',
        'title',
        'file_name',
        'file_path',
        'file_size',
        'mime_type',
        'uploaded_by',
        'description',
    ];

    protected array $casts = [
        'id' => 'int',
        'employee_id' => 'int',
        'file_size' => 'int',
        'uploaded_by' => 'int',
        'created_at' => 'int',
    ];

    // Relationships
    public function employee() {
        return $this->belongsTo(Employee::class, 'employee_id');
    }

    public function uploader() {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    // Helper methods
    public function getFileSizeInMB(): float {
        return round($this->file_size / 1024 / 1024, 2);
    }

    public function getFullPath(): string {
        return storage_path($this->file_path);
    }
}
