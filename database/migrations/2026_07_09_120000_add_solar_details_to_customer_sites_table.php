<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_sites', function (Blueprint $table) {
            $table->decimal('monthly_bill_amount', 12, 2)->nullable()->after('electricity_account_no');
            $table->decimal('sanctioned_load_kw', 8, 2)->nullable()->after('monthly_bill_amount');
            $table->decimal('required_capacity_kw', 8, 2)->nullable()->after('sanctioned_load_kw');
            $table->string('roof_type')->nullable()->after('required_capacity_kw');
            $table->string('site_survey_status')->default('pending')->after('roof_type');
            $table->string('discom')->nullable()->after('site_survey_status');
            $table->text('solar_notes')->nullable()->after('discom');
        });
    }

    public function down(): void
    {
        Schema::table('customer_sites', function (Blueprint $table) {
            $table->dropColumn([
                'monthly_bill_amount',
                'sanctioned_load_kw',
                'required_capacity_kw',
                'roof_type',
                'site_survey_status',
                'discom',
                'solar_notes',
            ]);
        });
    }
};
