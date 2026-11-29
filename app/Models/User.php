<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'username',
        'nik',
        'name',
        'email',
        'phone',
        'password',
        'role',
        'permissions',
        'division_code',
        'division_name',
        'supervisor_id',
        'is_active',
        'avatar_path',
        'signature_path',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_active' => 'boolean',
            'permissions' => 'array',
        ];
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function subordinates(): HasMany
    {
        return $this->hasMany(User::class, 'supervisor_id');
    }

    public function claims(): HasMany
    {
        return $this->hasMany(Claim::class, 'user_id');
    }

    public function assignedClaims(): HasMany
    {
        return $this->hasMany(Claim::class, 'supervisor_id');
    }

    public function appNotifications(): HasMany
    {
        return $this->hasMany(AppNotification::class, 'user_id')->latest('created_at');
    }

    public function hasPermission(string $permission): bool
    {
        $perms = $this->permissions ?? [];
        if (in_array($permission, $perms, true)) {
            return true;
        }

        // Role defaults: Pengelola Akun has manage_accounts; Admin has master data & reports only
        if ($this->role === 'pengelola' && $permission === 'manage_accounts') {
            return true;
        }

        if ($this->role === 'admin' && in_array($permission, ['manage_categories', 'manage_rates', 'view_reports', 'manage_settings'], true)) {
            return true;
        }

        return false;
    }

    public function roleLabel(): string
    {
        return match ($this->role) {
            'karyawan' => 'Karyawan',
            'atasan' => 'Atasan',
            'finance' => 'Finance',
            'admin' => 'Admin',
            'pengelola' => 'Pengelola Akun',
            default => ucfirst($this->role),
        };
    }

    public function dashboardRoute(): string
    {
        return match ($this->role) {
            'karyawan' => route('karyawan.dashboard'),
            'atasan' => route('atasan.dashboard'),
            'finance' => route('finance.dashboard'),
            'admin' => route('admin.dashboard'),
            'pengelola' => route('pengelola.dashboard'),
            default => route('login'),
        };
    }

    public function avatarUrl(): ?string
    {
        if (!$this->avatar_path) {
            return null;
        }
        if (!\Illuminate\Support\Facades\Storage::disk('public')->exists($this->avatar_path)) {
            return null;
        }
        return route('profile.avatar', [
            'user' => $this->id,
            'v' => $this->updated_at?->timestamp ?? 1,
        ]);
    }

    public function signatureUrl(): ?string
    {
        if (!$this->signature_path) {
            return null;
        }
        if (str_starts_with($this->signature_path, 'images/')) {
            return asset($this->signature_path);
        }
        return asset('storage/' . ltrim($this->signature_path, '/'));
    }
}
