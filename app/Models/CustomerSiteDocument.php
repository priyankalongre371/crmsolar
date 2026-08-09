<?php

namespace App\Models;

use App\Traits\HasCompany;
use App\Traits\IconTrait;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerSiteDocument extends BaseModel
{
    use HasCompany, IconTrait;

    const FILE_PATH = 'customer-site-docs';

    protected $guarded = ['id'];
    protected $appends = ['doc_url', 'icon'];

    public function site(): BelongsTo
    {
        return $this->belongsTo(CustomerSite::class, 'customer_site_id');
    }

    public function getDocUrlAttribute()
    {
        return asset_url_local_s3(self::FILE_PATH . '/' . $this->customer_site_id . '/' . $this->hashname);
    }
}
