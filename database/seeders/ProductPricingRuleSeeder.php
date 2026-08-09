<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductPricingRule;
use App\Models\User;
use Illuminate\Database\Seeder;

class ProductPricingRuleSeeder extends Seeder
{
    public function run($companyId = null): void
    {
        $companyId = $companyId
            ?: Product::whereNotNull('company_id')->value('company_id')
            ?: User::whereNotNull('company_id')->value('company_id');

        if (!$companyId) {
            return;
        }

        Product::whereNotNull('solar_type')
            ->where(function ($query) use ($companyId) {
                $query->where('company_id', $companyId)->orWhereNull('company_id');
            })
            ->take(5)
            ->get()
            ->each(function (Product $product) use ($companyId) {
                ProductPricingRule::updateOrCreate(
                    [
                        'company_id' => $companyId,
                        'product_id' => $product->id,
                        'price_list_name' => 'Standard',
                        'min_quantity' => 1,
                    ],
                    [
                        'unit_price' => $product->price,
                        'status' => 'active',
                        'notes' => 'Default solar catalogue pricing.',
                    ]
                );

                ProductPricingRule::updateOrCreate(
                    [
                        'company_id' => $companyId,
                        'product_id' => $product->id,
                        'price_list_name' => 'Bulk',
                        'min_quantity' => 10,
                    ],
                    [
                        'unit_price' => round(((float) $product->price) * 0.95, 2),
                        'status' => 'active',
                        'notes' => 'Sample 5% bulk pricing rule.',
                    ]
                );
            });
    }
}
