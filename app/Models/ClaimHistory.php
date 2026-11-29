<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClaimHistory extends Model
{
    protected $fillable = [
        'claim_id',
        'actor_id',
        'actor_name',
        'actor_role',
        'from_status',
        'to_status',
        'action',
        'note',
    ];

    public function claim(): BelongsTo
    {
        return $this->belongsTo(Claim::class, 'claim_id');
    }

    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
