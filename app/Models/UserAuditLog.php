<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserAuditLog extends Model
{
    public const MODULE_LABELS = [
        'auth' => 'Login & Autentikasi',
        'claim' => 'Pengajuan Klaim',
        'approval' => 'Persetujuan Atasan',
        'finance_ela' => 'Verifikasi & ELA Finance',
        'user' => 'Manajemen Akun',
        'config' => 'Konfigurasi & Tarif',
    ];

    protected $fillable = [
        'actor_id',
        'actor_name',
        'actor_role',
        'module',
        'target_user_id',
        'target_username',
        'action',
        'detail',
        'ip_address',
    ];

    public static function record(
        string $module,
        string $action,
        string $targetLabel,
        ?string $detail = null,
        ?User $actor = null,
        ?int $targetUserId = null,
        ?string $ipAddress = null
    ): self {
        $actor = $actor ?? auth()->user();

        return self::create([
            'actor_id' => $actor?->id,
            'actor_name' => $actor?->name ?? 'Sistem',
            'actor_role' => $actor?->roleLabel(),
            'module' => $module,
            'target_user_id' => $targetUserId,
            'target_username' => mb_substr($targetLabel, 0, 80),
            'action' => mb_substr($action, 0, 80),
            'detail' => $detail,
            'ip_address' => $ipAddress ?? request()?->ip(),
        ]);
    }

    public function moduleLabel(): string
    {
        return self::MODULE_LABELS[$this->module] ?? ucfirst((string) $this->module);
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function targetUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'target_user_id');
    }
}
