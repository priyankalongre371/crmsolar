<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('solar_loans', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('company_id');
            $table->unsignedBigInteger('client_id');
            $table->unsignedBigInteger('project_id')->nullable();
            $table->unsignedBigInteger('estimate_id')->nullable();
            $table->unsignedBigInteger('proposal_id')->nullable();
            $table->unsignedBigInteger('assigned_to')->nullable();
            $table->string('application_number')->nullable();
            $table->date('application_date')->nullable();
            $table->string('loan_purpose')->default('residential_solar');
            $table->decimal('project_amount', 16, 2)->nullable();
            $table->decimal('requested_amount', 16, 2)->nullable();
            $table->decimal('approved_amount', 16, 2)->nullable();
            $table->decimal('down_payment', 16, 2)->nullable();
            $table->string('bank_name')->nullable();
            $table->string('branch_name')->nullable();
            $table->string('bank_contact_person')->nullable();
            $table->string('bank_contact_phone')->nullable();
            $table->string('bank_contact_email')->nullable();
            $table->string('bank_reference_number')->nullable();
            $table->string('status')->default('pending');
            $table->date('status_date')->nullable();
            $table->date('next_follow_up_date')->nullable();
            $table->date('approval_date')->nullable();
            $table->date('disbursement_date')->nullable();
            $table->boolean('sanction_letter_received')->default(false);
            $table->string('document_status')->default('pending');
            $table->unsignedSmallInteger('tenure_months')->nullable();
            $table->decimal('interest_rate', 8, 2)->nullable();
            $table->decimal('emi_amount', 16, 2)->nullable();
            $table->date('emi_start_date')->nullable();
            $table->decimal('processing_fee', 16, 2)->nullable();
            $table->text('subsidy_note')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->text('remarks')->nullable();
            $table->unsignedBigInteger('added_by')->nullable();
            $table->unsignedBigInteger('last_updated_by')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'client_id']);
            $table->index(['company_id', 'status']);
            $table->index(['company_id', 'document_status']);
            $table->index(['company_id', 'next_follow_up_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('solar_loans');
    }
};
