<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('lead_follow_up') || Schema::hasColumn('lead_follow_up', 'lead_id')) {
            return;
        }

        Schema::table('lead_follow_up', function (Blueprint $table) {
            $table->unsignedInteger('lead_id')->nullable()->after('id');
            $table->foreign('lead_id')->references('id')->on('leads')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        if (!Schema::hasTable('lead_follow_up') || !Schema::hasColumn('lead_follow_up', 'lead_id')) {
            return;
        }

        Schema::table('lead_follow_up', function (Blueprint $table) {
            $table->dropForeign(['lead_id']);
            $table->dropColumn('lead_id');
        });
    }
};
