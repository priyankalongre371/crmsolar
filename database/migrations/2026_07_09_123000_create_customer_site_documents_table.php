<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_site_documents', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('customer_site_id');
            $table->string('document_type');
            $table->string('name')->nullable();
            $table->string('filename');
            $table->string('hashname');
            $table->unsignedBigInteger('size')->nullable();
            $table->text('remarks')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'customer_site_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_site_documents');
    }
};
