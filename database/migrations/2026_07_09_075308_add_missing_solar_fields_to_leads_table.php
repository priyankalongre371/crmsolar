<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            // Check if columns don't exist before adding
            if (!Schema::hasColumn('leads', 'sanctioned_load_kw')) {
                $column = $table->decimal('sanctioned_load_kw', 8, 2)->nullable()->comment('Sanctioned load in KW');
                Schema::hasColumn('leads', 'monthly_bill_amount') ? $column->after('monthly_bill_amount') : $column->after('mobile');
            }
            if (!Schema::hasColumn('leads', 'site_survey_status')) {
                $column = $table->string('site_survey_status')->nullable()->comment('Status of site survey (Pending, Completed, etc)');
                Schema::hasColumn('leads', 'required_capacity_kw') ? $column->after('required_capacity_kw') : $column->after('mobile');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            if (Schema::hasColumn('leads', 'sanctioned_load_kw')) {
                $table->dropColumn('sanctioned_load_kw');
            }
            if (Schema::hasColumn('leads', 'site_survey_status')) {
                $table->dropColumn('site_survey_status');
            }
        });
    }
};
