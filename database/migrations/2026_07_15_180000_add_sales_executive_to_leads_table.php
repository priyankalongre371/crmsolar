<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            if (!Schema::hasColumn('leads', 'sales_executive_id')) {
                $table->unsignedBigInteger('sales_executive_id')->nullable()->after('lead_owner')->index();
            }
        });
    }

    public function down(): void
    {
        Schema::table('leads', function (Blueprint $table) {
            if (Schema::hasColumn('leads', 'sales_executive_id')) {
                $table->dropColumn('sales_executive_id');
            }
        });
    }
};
