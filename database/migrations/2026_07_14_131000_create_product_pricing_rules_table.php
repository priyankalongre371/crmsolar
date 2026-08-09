<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('product_pricing_rules')) {
            return;
        }

        Schema::create('product_pricing_rules', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('company_id');
            $table->unsignedInteger('product_id');
            $table->string('price_list_name')->default('Default');
            $table->unsignedInteger('min_quantity')->default(1);
            $table->decimal('unit_price', 16, 2);
            $table->date('valid_from')->nullable();
            $table->date('valid_to')->nullable();
            $table->string('status')->default('active')->comment('active, inactive');
            $table->text('notes')->nullable();
            $table->unsignedInteger('added_by')->nullable();
            $table->unsignedInteger('last_updated_by')->nullable();
            $table->timestamps();

            $table->foreign('company_id')->references('id')->on('companies')->cascadeOnDelete();
            $table->foreign('product_id')->references('id')->on('products')->cascadeOnDelete();
            $table->index(['company_id', 'product_id', 'price_list_name'], 'pricing_company_product_list_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_pricing_rules');
    }
};
