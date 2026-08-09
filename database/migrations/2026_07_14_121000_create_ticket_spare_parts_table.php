<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ticket_spare_parts', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('company_id')->nullable()->index();
            $table->unsignedBigInteger('ticket_id')->index();
            $table->string('part_name');
            $table->decimal('required_qty', 10, 2)->default(0);
            $table->decimal('used_qty', 10, 2)->default(0);
            $table->decimal('returned_qty', 10, 2)->default(0);
            $table->decimal('unit_cost', 12, 2)->nullable();
            $table->string('status')->default('required')->comment('required, issued, used, returned');
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ticket_spare_parts');
    }
};
