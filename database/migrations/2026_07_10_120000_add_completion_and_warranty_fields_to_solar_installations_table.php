<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('solar_installations', function (Blueprint $table) {
            $table->decimal('installed_capacity_kw', 8, 2)->nullable()->after('solar_capacity_kw');
            $table->text('completion_report')->nullable()->after('handover_notes');
            $table->date('warranty_start_date')->nullable()->after('completion_report');
            $table->unsignedSmallInteger('panel_warranty_years')->nullable()->after('warranty_start_date');
            $table->unsignedSmallInteger('inverter_warranty_years')->nullable()->after('panel_warranty_years');
            $table->unsignedSmallInteger('installation_warranty_years')->nullable()->after('inverter_warranty_years');
            $table->date('warranty_expiry_date')->nullable()->after('installation_warranty_years');
        });
    }

    public function down(): void
    {
        Schema::table('solar_installations', function (Blueprint $table) {
            $table->dropColumn([
                'installed_capacity_kw',
                'completion_report',
                'warranty_start_date',
                'panel_warranty_years',
                'inverter_warranty_years',
                'installation_warranty_years',
                'warranty_expiry_date',
            ]);
        });
    }
};
