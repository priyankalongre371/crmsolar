<?php

namespace App\Models;

use App\Traits\HasCompany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SolarLoan extends BaseModel
{
    use HasCompany;

    protected $guarded = ['id'];

    protected $casts = [
        'application_date' => 'datetime',
        'status_date' => 'datetime',
        'next_follow_up_date' => 'datetime',
        'approval_date' => 'datetime',
        'disbursement_date' => 'datetime',
        'emi_start_date' => 'datetime',
        'sanction_letter_received' => 'boolean',
    ];

    public const STATUSES = [
        'pending',
        'documents_pending',
        'documents_submitted',
        'under_review',
        'approved',
        'rejected',
        'disbursed',
        'cancelled',
    ];

    public const DOCUMENT_STATUSES = [
        'pending',
        'partial',
        'submitted',
        'verified',
        'rejected',
    ];

    public const PURPOSES = [
        'residential_solar',
        'commercial_solar',
        'industrial_solar',
        'institutional_solar',
        'other',
    ];

    public const DOCUMENT_TYPES = [
        'aadhaar',
        'pan',
        'electricity_bill',
        'address_proof',
        'income_proof',
        'bank_statement',
        'quotation',
        'site_survey_report',
        'customer_photo_signature',
    ];

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_id');
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class)->withTrashed();
    }

    public function estimate(): BelongsTo
    {
        return $this->belongsTo(Estimate::class);
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class);
    }

    public function assignedEmployee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(SolarLoanDocument::class);
    }
}
