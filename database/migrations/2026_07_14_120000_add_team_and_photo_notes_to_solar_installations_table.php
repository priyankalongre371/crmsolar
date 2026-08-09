<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('solar_installations', function (Blueprint $table) {
            if (!Schema::hasColumn('solar_installations', 'installation_team_note')) {
                $table->text('installation_team_note')->nullable()->after('customer_confirmation_status');
            }

            if (!Schema::hasColumn('solar_installations', 'photo_documentation_note')) {
                $table->text('photo_documentation_note')->nullable()->after('installation_team_note');
            }
        });
    }

    public function down(): void
    {
        Schema::table('solar_installations', function (Blueprint $table) {
            $columns = array_filter([
                Schema::hasColumn('solar_installations', 'installation_team_note') ? 'installation_team_note' : null,
                Schema::hasColumn('solar_installations', 'photo_documentation_note') ? 'photo_documentation_note' : null,
            ]);

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};
