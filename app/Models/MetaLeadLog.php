<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MetaLeadLog extends BaseModel
{
    protected $table = 'meta_lead_logs';

    protected $guarded = ['id'];

    protected $casts = [
        'payload' => 'array',
        'meta_response' => 'array',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }
}
