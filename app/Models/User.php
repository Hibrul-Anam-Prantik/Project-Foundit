<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role', // 'student', 'security', 'coordinator', 'admin'
        'student_id',
        'department',
        'phone',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    protected static function booted(): void
    {
        static::updated(function (User $user): void {
            if (! $user->wasChanged('role')) {
                return;
            }

            AuditLog::record(
                AuditLog::EVENT_ROLE_CHANGED,
                "Role changed for {$user->name}.",
                $user,
                ['role' => $user->getOriginal('role')],
                ['role' => $user->role]
            );
        });
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'actor_id');
    }

    public function banRecords(): HasMany
    {
        return $this->hasMany(BanRecord::class);
    }

    public function isBanned(): bool
    {
        return $this->banRecords()->active()->exists();
    }

    /**
     * Check whether this user has one of the given roles.
     * Example: $user->hasRole('security', 'admin').
     */
    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }
}
