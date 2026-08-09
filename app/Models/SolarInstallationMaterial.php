<?php

namespace App\Models;

use App\Traits\HasCompany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SolarInstallationMaterial extends BaseModel
{
    use HasCompany;

    protected $guarded = ['id'];

    protected $casts = [
        'required_qty' => 'float',
        'allocated_qty' => 'float',
        'issued_qty' => 'float',
        'returned_qty' => 'float',
    ];

    public function installation(): BelongsTo
    {
        return $this->belongsTo(SolarInstallation::class, 'solar_installation_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
