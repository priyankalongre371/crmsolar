<?php

namespace App\Models;

use App\Traits\HasCompany;
use App\Traits\IconTrait;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SolarLoanDocument extends BaseModel
{
    use HasCompany, IconTrait;

    public const FILE_PATH = 'solar-loan-docs';

    protected $guarded = ['id'];
    protected $appends = ['doc_url', 'icon'];

    public const STATUSES = [
        'pending',
        'received',
        'verified',
        'rejected',
    ];

    public function loan(): BelongsTo
    {
        return $this->belongsTo(SolarLoan::class, 'solar_loan_id');
    }

    public function getDocUrlAttribute()
    {
        return $this->hashname ? asset_url_local_s3(self::FILE_PATH . '/' . $this->solar_loan_id . '/' . $this->hashname) : null;
    }
}
