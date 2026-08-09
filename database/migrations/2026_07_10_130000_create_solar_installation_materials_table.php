<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solar_installation_materials', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('company_id')->nullable()->index();
            $table->unsignedBigInteger('solar_installation_id')->index();
            $table->unsignedBigInteger('product_id')->nullable()->index();
            $table->string('item_key');
            $table->string('item_name');
            $table->decimal('required_qty', 12, 2)->default(0);
            $table->decimal('allocated_qty', 12, 2)->default(0);
            $table->decimal('issued_qty', 12, 2)->default(0);
            $table->decimal('returned_qty', 12, 2)->default(0);
            $table->string('status')->default('pending')
                ->comment('pending, allocated, ready, issued, returned');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['solar_installation_id', 'item_key'], 'solar_install_material_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solar_installation_materials');
    }
};
