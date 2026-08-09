<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solar_settings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id')->index();
            $table->decimal('annual_generation_factor', 8, 2)->default(1400)
                ->comment('Approx. annual units generated per kWp');
            $table->decimal('discount_approval_threshold', 5, 2)->default(5)
                ->comment('Discount % above which manager approval is required');
            $table->decimal('default_subsidy_percentage', 5, 2)->nullable();
            $table->decimal('gst_rate', 5, 2)->nullable();
            $table->text('quotation_terms')->nullable();
            $table->integer('default_panel_warranty_years')->nullable();
            $table->integer('default_inverter_warranty_years')->nullable();
            $table->integer('default_installation_warranty_years')->nullable();
            $table->timestamps();

            $table->unique('company_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solar_settings');
    }
};
