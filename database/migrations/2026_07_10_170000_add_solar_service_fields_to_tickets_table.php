<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            if (!Schema::hasColumn('tickets', 'service_category')) {
                $table->string('service_category')->nullable()->after('project_id');
            }

            if (!Schema::hasColumn('tickets', 'service_scheduled_at')) {
                $table->dateTime('service_scheduled_at')->nullable()->after('service_category');
            }

            if (!Schema::hasColumn('tickets', 'service_completed_at')) {
                $table->dateTime('service_completed_at')->nullable()->after('service_scheduled_at');
            }

            if (!Schema::hasColumn('tickets', 'warranty_status')) {
                $table->string('warranty_status')->nullable()->after('service_completed_at');
            }

            if (!Schema::hasColumn('tickets', 'spare_parts_note')) {
                $table->text('spare_parts_note')->nullable()->after('warranty_status');
            }

            if (!Schema::hasColumn('tickets', 'service_resolution')) {
                $table->text('service_resolution')->nullable()->after('spare_parts_note');
            }

            if (!Schema::hasColumn('tickets', 'customer_feedback')) {
                $table->text('customer_feedback')->nullable()->after('service_resolution');
            }
        });
    }

    public function down(): void
    {
        Schema::table('tickets', function (Blueprint $table) {
            foreach ([
                'service_category',
                'service_scheduled_at',
                'service_completed_at',
                'warranty_status',
                'spare_parts_note',
                'service_resolution',
                'customer_feedback',
            ] as $column) {
                if (Schema::hasColumn('tickets', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
