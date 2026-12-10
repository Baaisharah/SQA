<?php
namespace App\Shared\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;

// 🔐 SHARED | 🗃️ Model: system user. Roles: admin (full access) and staff (no destructive Module 2 actions).
class User extends Authenticatable
{
    public const ROLES = ['admin', 'staff'];

    protected $table = 'users';
    protected $fillable = ['name', 'email', 'password', 'role'];
    protected $hidden = ['password', 'remember_token'];
    protected $casts = ['password' => 'hashed'];

    public function isAdmin(): bool { return $this->role === 'admin'; }
}
