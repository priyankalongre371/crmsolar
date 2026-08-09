<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->decimal('monthly_bill_amount', 12, 2)->nullable()->after('mobile');
            $table->decimal('required_capacity_kw', 8, 2)->nullable()->after('monthly_bill_amount');
            $table->string('property_type')->nullable()->after('required_capacity_kw');
            $table->string('roof_type')->nullable()->after('property_type');
            $table->string('electricity_account_no')->nullable()->after('roof_type');
            $table->string('discom')->nullable()->after('electricity_account_no');
            $table->text('solar_requirement_notes')->nullable()->after('discom');
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            $table->dropColumn([
                'monthly_bill_amount',
                'required_capacity_kw',
                'property_type',
                'roof_type',
                'electricity_account_no',
                'discom',
                'solar_requirement_notes',
            ]);
        });
    }
};
