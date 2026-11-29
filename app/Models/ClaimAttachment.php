<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClaimAttachment extends Model
{
    protected $fillable = [
        'claim_item_id',
        'claim_item_extra_id',
        'slot',
        'file_path',
        'original_name',
        'mime_type',
        'file_size',
    ];

    public function item(): BelongsTo
    {
        return $this->belongsTo(ClaimItem::class, 'claim_item_id');
    }

    public function extra(): BelongsTo
    {
        return $this->belongsTo(ClaimItemExtra::class, 'claim_item_extra_id');
    }

    public function url(): string
    {
        if (str_starts_with($this->file_path, 'images/')) {
            return asset($this->file_path);
        }
        return asset('storage/' . ltrim($this->file_path, '/'));
    }

    public function slotLabel(): string
    {
        return match ($this->slot) {
            'odo_start' => 'Foto Odometer Awal',
            'odo_end' => 'Foto Odometer Akhir',
            'extra_bon' => 'Foto Bon Biaya Lainnya',
            default => 'Foto Bon',
        };
    }
}
