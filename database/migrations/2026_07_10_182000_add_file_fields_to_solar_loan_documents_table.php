<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('solar_loan_documents', function (Blueprint $table) {
            $table->string('filename')->nullable()->after('status');
            $table->string('hashname')->nullable()->after('filename');
            $table->unsignedBigInteger('size')->nullable()->after('hashname');
        });
    }

    public function down(): void
    {
        Schema::table('solar_loan_documents', function (Blueprint $table) {
            $table->dropColumn(['filename', 'hashname', 'size']);
        });
    }
};
