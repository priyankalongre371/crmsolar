<?php

namespace App\Models;

use App\Scopes\CompanyScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\User;
use App\Models\Company;

class CustomerSite extends Model
{
    protected $table = 'customer_sites';

    protected $fillable = [
        'company_id',
        'client_id',
        'site_name',
        'address',
        'state',
        'city',
        'pincode',
        'gps_lat',
        'gps_lng',
        'electricity_account_no',
        'monthly_bill_amount',
        'sanctioned_load_kw',
        'required_capacity_kw',
        'roof_type',
        'site_survey_status',
        'discom',
        'solar_notes',
    ];

    protected static function booted()
    {
        static::addGlobalScope(new CompanyScope);
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(CustomerSiteDocument::class, 'customer_site_id')->latest();
    }

    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class, 'customer_site_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'customer_site_id');
    }
}
