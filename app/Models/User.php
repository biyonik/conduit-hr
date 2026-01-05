<?php

declare(strict_types=1);

namespace App\Models;

use Conduit\Database\Model;
use Conduit\Authorization\Traits\HasRoles;

class User extends Model {
    use HasRoles;

    protected string $table = 'users';

    protected array $fillable = [
        'name',
        'email',
        'password',
    ];

    protected array $casts = [
        'id' => 'int',
        'created_at' => 'int',
        'updated_at' => 'int',
    ];

    protected array $hidden = [
        'password',
    ];

    // Relationships
    public function employee() {
        return $this->hasOne(Employee::class, 'user_id');
    }
}
