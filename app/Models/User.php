<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasRoles, SoftDeletes;

    /**
     * Spatie permission guard.
     *
     * @var string
     */
    protected string $guard_name = 'web';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'status',
        'consultation_fee',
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
        'consultation_fee' => 'decimal:2',
    ];

    protected static function booted(): void
    {
        static::created(function (User $user) {
            $user->syncSpatieRoleFromColumn();
        });

        static::updated(function (User $user) {
            if ($user->isDirty('role')) {
                $user->syncSpatieRoleFromColumn();
            }
        });
    }

    /**
     * Synchronise the legacy role column with Spatie roles.
     */
    public function syncSpatieRoleFromColumn(): void
    {
        if (empty($this->role)) {
            $this->syncRoles([]);
            return;
        }

        $role = Role::firstOrCreate([
            'name' => $this->role,
            'guard_name' => $this->guard_name,
        ]);

        $this->syncRoles([$role]);
    }

    public function doctor()
    {
        return $this->hasOne(Doctor::class);
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class)->orderBy('created_at', 'desc');
    }

    public function unreadNotifications()
    {
        return $this->hasMany(Notification::class)
            ->where('is_read', false)
            ->orderBy('created_at', 'desc');
    }

    public function hrStaff()
    {
        return $this->hasOne(HRStaff::class);
    }

    public function isPending()
    {
        return $this->status === 'pending';
    }

    public function isActive()
    {
        return $this->status === 'active';
    }
}
