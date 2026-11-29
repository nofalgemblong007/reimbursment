<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Claim extends Model
{
    public const STATUS_LABELS = [
        'draft' => 'Draft',
        'submitted' => 'Diajukan',
        'revision_requested' => 'Perlu Revisi',
        'approved_atasan' => 'Disetujui Atasan',
        'verified_finance' => 'Terverifikasi Finance',
        'rejected' => 'Ditolak',
    ];

    public const CATEGORY_LABELS = [
        'um' => 'UM (Uang Makan)',
        'transport_pribadi' => 'Biaya Transportasi Pribadi',
        'transport_umum' => 'Transportasi Umum',
        'lembur' => 'Lembur',
        'other' => 'Other',
    ];

    protected $fillable = [
        'claim_number',
        'user_id',
        'supervisor_id',
        'employee_name_snapshot',
        'employee_nik_snapshot',
        'employee_signature_snapshot',
        'division_code',
        'division_name',
        'title',
        'no_receipt_reason',
        'total_amount',
        'status',
        'revision_number',
        'submitted_at',
        'approved_by',
        'approver_name_snapshot',
        'approver_division_snapshot',
        'approver_signature_snapshot',
        'approved_at',
        'review_note',
        'verified_by',
        'verifier_name_snapshot',
        'verified_at',
        'finance_note',
        'pdf_status',
        'pdf_path',
        'pdf_error',
        'pdf_generated_at',
    ];

    protected function casts(): array
    {
        return [
            'total_amount' => 'decimal:2',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'verified_at' => 'datetime',
            'pdf_generated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_id')->withTrashed();
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by')->withTrashed();
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by')->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(ClaimItem::class, 'claim_id')->orderBy('expense_date')->orderBy('id');
    }

    public function histories(): HasMany
    {
        return $this->hasMany(ClaimHistory::class, 'claim_id')->orderBy('created_at')->orderBy('id');
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? ucfirst($this->status);
    }

    public function isEditableByEmployee(): bool
    {
        return in_array($this->status, ['draft', 'revision_requested'], true);
    }

    public function isApproved(): bool
    {
        return in_array($this->status, ['approved_atasan', 'verified_finance', 'approved'], true);
    }

    public function isVerifiedByFinance(): bool
    {
        return $this->status === 'verified_finance';
    }

    public function isApprovedOrPaid(): bool
    {
        return $this->isApproved();
    }

    public function isPdfReady(): bool
    {
        return $this->isApproved() && $this->pdf_status === 'ready' && !empty($this->pdf_path);
    }

    public function isPdfFailed(): bool
    {
        return $this->isApproved() && $this->pdf_status === 'failed';
    }

    public function isPdfPending(): bool
    {
        return $this->isApproved() && ($this->pdf_status === 'pending' || $this->pdf_status === null);
    }

    public function signatureSnapshotUrl(): ?string
    {
        if (!$this->approver_signature_snapshot) {
            return null;
        }
        if (str_starts_with($this->approver_signature_snapshot, 'images/')) {
            return asset($this->approver_signature_snapshot);
        }
        return asset('storage/' . ltrim($this->approver_signature_snapshot, '/'));
    }

    public function groupedItemsByCategory(): array
    {
        $grouped = [];
        foreach ($this->items as $item) {
            $cat = $item->category;
            if (!isset($grouped[$cat])) {
                $grouped[$cat] = [
                    'code' => $cat,
                    'label' => self::CATEGORY_LABELS[$cat] ?? strtoupper($cat),
                    'items' => [],
                    'subtotal' => 0,
                ];
            }
            $grouped[$cat]['items'][] = $item;
            $grouped[$cat]['subtotal'] += (float) $item->amount;
        }
        return $grouped;
    }
}
