<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ClaimItem extends Model
{
    protected $fillable = [
        'claim_id',
        'category',
        'expense_date',
        'day_name',
        'title',
        'description',
        'um_zone',
        'customer_name',
        'destination_city',
        'custom_amount_reason',
        'vehicle_type',
        'origin',
        'destination',
        'odo_start',
        'odo_end',
        'distance_km',
        'rate_per_km',
        'km_amount',
        'toll_amount',
        'route_source',
        'is_holiday_overtime',
        'overtime_basis',
        'base_amount',
        'extras_amount',
        'amount',
    ];

    protected function casts(): array
    {
        return [
            'expense_date' => 'date',
            'is_holiday_overtime' => 'boolean',
            'distance_km' => 'decimal:2',
            'rate_per_km' => 'decimal:2',
            'km_amount' => 'decimal:2',
            'toll_amount' => 'decimal:2',
            'base_amount' => 'decimal:2',
            'extras_amount' => 'decimal:2',
            'amount' => 'decimal:2',
        ];
    }

    public function claim(): BelongsTo
    {
        return $this->belongsTo(Claim::class, 'claim_id');
    }

    public function extras(): HasMany
    {
        return $this->hasMany(ClaimItemExtra::class, 'claim_item_id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(ClaimAttachment::class, 'claim_item_id');
    }

    public function categoryLabel(): string
    {
        return Claim::CATEGORY_LABELS[$this->category] ?? strtoupper($this->category);
    }
}
