<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('deals', function (Blueprint $table) {
            $table->unsignedBigInteger('customer_site_id')->nullable()->after('lead_id');
            $table->decimal('solar_capacity_kw', 8, 2)->nullable()->after('customer_site_id');
            $table->decimal('expected_monthly_generation', 10, 2)->nullable()->after('solar_capacity_kw');
            $table->string('deal_priority')->default('medium')->after('expected_monthly_generation');
            $table->string('site_survey_required')->default('yes')->after('deal_priority');
            $table->text('solar_notes')->nullable()->after('site_survey_required');

            $table->index(['customer_site_id']);
        });

        Schema::table('tasks', function (Blueprint $table) {
            $table->unsignedBigInteger('customer_site_id')->nullable()->after('project_id');
            $table->string('task_work_type')->nullable()->after('customer_site_id');
            $table->string('site_visit_required')->default('no')->after('task_work_type');
            $table->text('solar_notes')->nullable()->after('site_visit_required');

            $table->index(['customer_site_id']);
        });
    }

    public function down(): void
    {
        Schema::table('tasks', function (Blueprint $table) {
            $table->dropIndex(['customer_site_id']);
            $table->dropColumn([
                'customer_site_id',
                'task_work_type',
                'site_visit_required',
                'solar_notes',
            ]);
        });

        Schema::table('deals', function (Blueprint $table) {
            $table->dropIndex(['customer_site_id']);
            $table->dropColumn([
                'customer_site_id',
                'solar_capacity_kw',
                'expected_monthly_generation',
                'deal_priority',
                'site_survey_required',
                'solar_notes',
            ]);
        });
    }
};
