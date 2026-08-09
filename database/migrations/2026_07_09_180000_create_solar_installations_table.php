<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solar_installations', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('company_id')->nullable()->index();
            $table->unsignedBigInteger('project_id')->index();
            $table->unsignedBigInteger('customer_site_id')->nullable()->index();
            $table->unsignedBigInteger('estimate_id')->nullable()->index();
            $table->unsignedBigInteger('proposal_id')->nullable()->index();
            $table->unsignedBigInteger('deal_id')->nullable()->index();
            $table->decimal('solar_capacity_kw', 8, 2)->nullable();
            $table->string('solar_system_type')->nullable();
            $table->string('installation_status')->default('scheduled')
                ->comment('scheduled, material_ready, in_progress, completed, on_hold, cancelled');
            $table->date('scheduled_date')->nullable();
            $table->date('completion_date')->nullable();
            $table->string('site_survey_status')->default('pending')
                ->comment('pending, scheduled, completed, not_required');
            $table->string('material_status')->default('pending')
                ->comment('pending, allocated, ready, issued, returned');
            $table->string('customer_confirmation_status')->default('pending')
                ->comment('pending, confirmed, rejected');
            $table->text('handover_notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solar_installations');
    }
};
