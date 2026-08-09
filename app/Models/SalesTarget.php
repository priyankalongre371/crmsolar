<?php

namespace App\Models;

use App\Traits\HasCompany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesTarget extends BaseModel
{
    use HasCompany;

    protected $guarded = ['id'];

    protected $casts = [
        'target_value' => 'float',
        'start_date' => 'date',
        'end_date' => 'date',
    ];

    public const TYPES = [
        'revenue',
        'deals',
        'capacity_kw',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withoutGlobalScopes();
    }
}
