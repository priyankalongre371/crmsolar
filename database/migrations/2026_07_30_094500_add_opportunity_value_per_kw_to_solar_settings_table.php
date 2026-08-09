<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('solar_settings', 'opportunity_value_per_kw')) {
            return;
        }

        Schema::table('solar_settings', function (Blueprint $table) {
            $table->decimal('opportunity_value_per_kw', 12, 2)
                ->default(60000)
                ->after('annual_generation_factor')
                ->comment('Default opportunity value calculated per required capacity kW');
        });
    }

    public function down(): void
    {
        if (!Schema::hasColumn('solar_settings', 'opportunity_value_per_kw')) {
            return;
        }

        Schema::table('solar_settings', function (Blueprint $table) {
            $table->dropColumn('opportunity_value_per_kw');
        });
    }
};
