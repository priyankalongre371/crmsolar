<?php

namespace App\Models;

use App\Traits\HasCompany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ProductPricingRule extends BaseModel
{
    use HasCompany;

    protected $guarded = ['id'];

    protected $casts = [
        'unit_price' => 'float',
        'valid_from' => 'date',
        'valid_to' => 'date',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
