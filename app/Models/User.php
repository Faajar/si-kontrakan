<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\Role;
use App\Support\Phone;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

// "role" & "is_active" tidak dimasukkan ke fillable publik agar registrasi mandiri selalu penyewa aktif;
// pengelolaan peran dan status akun dilakukan eksplisit melalui Admin\UserController atau seeder.
#[Fillable(['name', 'username', 'email', 'no_whatsapp', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $attributes = [
        'role' => 'penyewa',
        'is_active' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
        ];
    }

    protected function username(): Attribute
    {
        return Attribute::set(fn (?string $value) => $value !== null && trim($value) !== '' ? Str::lower(trim($value)) : null);
    }

    protected function noWhatsapp(): Attribute
    {
        return Attribute::set(fn (?string $value) => Phone::normalize($value));
    }

    public function penyewa(): HasOne
    {
        return $this->hasOne(Penyewa::class);
    }

    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isPetugas(): bool
    {
        return $this->role === Role::Petugas;
    }

    public function isStaff(): bool
    {
        return in_array($this->role, [Role::Admin, Role::Petugas], true);
    }

    public function isPenyewa(): bool
    {
        return $this->role === Role::Penyewa;
    }
}
