<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('proposals', function (Blueprint $table) {
            $table->decimal('solar_capacity_kw', 8, 2)->nullable()->after('description');
            $table->string('solar_system_type')->nullable()->after('solar_capacity_kw')->comment('on_grid, off_grid, hybrid');
            $table->decimal('solar_annual_generation_kwh', 12, 2)->nullable()->after('solar_system_type');
            $table->decimal('solar_tariff_rate', 10, 2)->nullable()->after('solar_annual_generation_kwh')->comment('Per kWh tariff rate');
            $table->decimal('solar_subsidy_amount', 12, 2)->nullable()->after('solar_tariff_rate');
            $table->decimal('solar_subsidy_percentage', 5, 2)->nullable()->after('solar_subsidy_amount');
            $table->string('solar_subsidy_reference')->nullable()->after('solar_subsidy_percentage');
            $table->decimal('solar_annual_savings', 14, 2)->nullable()->after('solar_subsidy_reference');
            $table->decimal('solar_payback_years', 8, 2)->nullable()->after('solar_annual_savings');
            $table->decimal('solar_roi_percentage', 8, 2)->nullable()->after('solar_payback_years');
            $table->string('discount_approval_status')->default('not_required')->after('solar_roi_percentage')
                ->comment('not_required, pending, approved, rejected');
            $table->unsignedBigInteger('discount_approved_by')->nullable()->after('discount_approval_status');
        });
    }

    public function down(): void
    {
        Schema::table('proposals', function (Blueprint $table) {
            $table->dropColumn([
                'solar_capacity_kw',
                'solar_system_type',
                'solar_annual_generation_kwh',
                'solar_tariff_rate',
                'solar_subsidy_amount',
                'solar_subsidy_percentage',
                'solar_subsidy_reference',
                'solar_annual_savings',
                'solar_payback_years',
                'solar_roi_percentage',
                'discount_approval_status',
                'discount_approved_by',
            ]);
        });
    }
};
