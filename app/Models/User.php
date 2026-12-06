<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    public const ROLE_MEMBER = 'member';
    public const ROLE_STAFF = 'staff';
    public const ROLE_COURIER = 'courier';
    public const ROLE_ADMIN = 'admin';
    public const ROLE_SUPER_ADMIN = 'super_admin';

    public const PANEL_ROLES = [
        self::ROLE_STAFF,
        self::ROLE_COURIER,
        self::ROLE_ADMIN,
        self::ROLE_SUPER_ADMIN,
    ];

    protected $fillable = [
        'name',
        'email',
        'phone',
        'role',
        'outlet_id',
        'member_level_id',
        'points',
        'cumulative_spend',
        'referral_code',
        'referred_by_user_id',
        'referral_bonus_awarded',
        'google_id',
        'avatar_url',
        'home_address',
        'preferred_outlet_id',
        'default_laundry_note',
        'notify_order_updates',
        'notify_promos',
        'password',
        'two_factor_enabled',
        'two_factor_method',
        'totp_secret',
        'email_verified_at',
        'is_active',
        'vehicle_type',
        'vehicle_plate',
        'courier_available',
        'shift_label',
        'failed_login_attempts',
        'locked_until',
        'last_login_at',
        'last_login_ip',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'totp_secret',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'locked_until' => 'datetime',
        'last_login_at' => 'datetime',
        'password' => 'hashed',
        'is_active' => 'boolean',
        'two_factor_enabled' => 'boolean',
        'referral_bonus_awarded' => 'boolean',
        'notify_order_updates' => 'boolean',
        'notify_promos' => 'boolean',
        'courier_available' => 'boolean',
        'points' => 'integer',
        'cumulative_spend' => 'integer',
        'failed_login_attempts' => 'integer',
    ];

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    public function memberLevel(): BelongsTo
    {
        return $this->belongsTo(MemberLevel::class);
    }

    public function preferredOutlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class, 'preferred_outlet_id');
    }

    public function avatarImageUrl(): ?string
    {
        if (! $this->avatar_url) {
            return null;
        }
        if (str_starts_with($this->avatar_url, 'avatars/')) {
            return route('secure.file', ['folder' => 'avatars', 'filename' => basename($this->avatar_url)]);
        }
        if (str_starts_with($this->avatar_url, 'http')) {
            return $this->avatar_url;
        }

        return null;
    }

    public function referredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_by_user_id');
    }

    public function addresses(): HasMany
    {
        return $this->hasMany(UserAddress::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function complaints(): HasMany
    {
        return $this->hasMany(Complaint::class);
    }

    public function pointTransactions(): HasMany
    {
        return $this->hasMany(PointTransaction::class);
    }

    public function courierTasks(): HasMany
    {
        return $this->hasMany(CourierTask::class, 'courier_id');
    }

    public function appNotifications(): HasMany
    {
        return $this->hasMany(AppNotification::class);
    }

    public function unreadNotificationCount(): int
    {
        return $this->appNotifications()->whereNull('read_at')->count();
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    public function isPanelUser(): bool
    {
        return in_array($this->role, self::PANEL_ROLES, true);
    }

    public function hasRole(string|array $roles): bool
    {
        $roles = (array) $roles;

        return in_array($this->role, $roles, true);
    }

    public function homeRoute(): string
    {
        return match ($this->role) {
            self::ROLE_MEMBER => 'member.dashboard',
            self::ROLE_STAFF => 'panel.staff.overview',
            self::ROLE_COURIER => 'panel.kurir.tugas',
            self::ROLE_ADMIN, self::ROLE_SUPER_ADMIN => 'panel.dashboard',
            default => 'home',
        };
    }
}
