<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('client_details', function (Blueprint $table) {
            $table->string('aadhaar_number')->nullable()->after('gst_number');
            $table->string('pan_number')->nullable()->after('aadhaar_number');
        });
    }

    public function down(): void
    {
        Schema::table('client_details', function (Blueprint $table) {
            $table->dropColumn(['aadhaar_number', 'pan_number']);
        });
    }
};
