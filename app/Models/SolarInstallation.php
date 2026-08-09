<?php

namespace App\Models;

use App\Traits\HasCompany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class SolarInstallation extends BaseModel
{
    use HasCompany;

    protected $table = 'solar_installations';

    protected $guarded = ['id'];

    protected $casts = [
        'scheduled_date' => 'datetime',
        'completion_date' => 'datetime',
        'warranty_start_date' => 'datetime',
        'warranty_expiry_date' => 'datetime',
    ];

    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    public function customerSite(): BelongsTo
    {
        return $this->belongsTo(CustomerSite::class, 'customer_site_id');
    }

    public function estimate(): BelongsTo
    {
        return $this->belongsTo(Estimate::class);
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(Proposal::class);
    }

    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }

    public function materials(): HasMany
    {
        return $this->hasMany(SolarInstallationMaterial::class, 'solar_installation_id')->orderBy('item_name');
    }

    public function syncMaterialsFromSource(): void
    {
        if (!Schema::hasTable('solar_installation_materials')) {
            return;
        }

        $this->loadMissing(['estimate.items', 'proposal.items']);

        $items = $this->estimate?->items ?: ($this->proposal?->items ?: collect());

        $items->groupBy(fn ($item) => $item->product_id ? 'product-' . $item->product_id : 'item-' . Str::slug((string) $item->item_name))
            ->each(function ($group, string $itemKey) {
                $firstItem = $group->first();

                SolarInstallationMaterial::withoutEvents(fn () => SolarInstallationMaterial::updateOrCreate(
                    [
                        'solar_installation_id' => $this->id,
                        'item_key' => $itemKey,
                    ],
                    [
                        'company_id' => $this->company_id,
                        'product_id' => $firstItem->product_id ?: null,
                        'item_name' => $firstItem->item_name,
                        'required_qty' => $group->sum(fn ($item) => (float) $item->quantity),
                    ]
                ));
            });
    }
}
