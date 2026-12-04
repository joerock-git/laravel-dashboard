<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, HasRoles, Notifiable;

    public const ROLE_ADMIN = 'admin';

    protected $fillable = ['name', 'username', 'email', 'password', 'department_id', 'theme'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return ['email_verified_at' => 'datetime', 'password' => 'hashed'];
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(self::ROLE_ADMIN);
    }

    /** ขนาดตัวอักษรราก html ที่ app.blade.php ใช้ — ต้องตรงกับ display.fontSizePx ใน HandleInertiaRequests */
    public function fontSizePx(): int
    {
        return 16;
    }

    public function department()
    {
        return $this->belongsTo(Department::class);
    }
}
