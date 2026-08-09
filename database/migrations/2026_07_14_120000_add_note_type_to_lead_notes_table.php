<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{

    public function up(): void
    {
        if (!Schema::hasColumn('lead_notes', 'note_type')) {
            Schema::table('lead_notes', function (Blueprint $table) {
                $table->string('note_type', 20)->default('note')->after('type');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('lead_notes', 'note_type')) {
            Schema::table('lead_notes', function (Blueprint $table) {
                $table->dropColumn('note_type');
            });
        }
    }

};
