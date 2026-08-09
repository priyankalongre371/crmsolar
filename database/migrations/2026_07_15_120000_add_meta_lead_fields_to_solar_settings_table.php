<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('solar_settings', function (Blueprint $table) {
            $table->boolean('meta_lead_enabled')->default(false)->after('default_installation_warranty_years');
            $table->string('meta_app_id')->nullable()->after('meta_lead_enabled');
            $table->text('meta_app_secret')->nullable()->after('meta_app_id');
            $table->string('meta_verify_token')->nullable()->after('meta_app_secret');
            $table->string('meta_page_id')->nullable()->index()->after('meta_verify_token');
            $table->text('meta_page_access_token')->nullable()->after('meta_page_id');
            $table->unsignedBigInteger('meta_default_source_id')->nullable()->after('meta_page_access_token');
            $table->unsignedBigInteger('meta_default_lead_owner_id')->nullable()->after('meta_default_source_id');
            $table->boolean('meta_auto_create_deal')->default(true)->after('meta_default_lead_owner_id');
            $table->string('meta_duplicate_rule')->default('email_or_mobile')->after('meta_auto_create_deal');
            $table->timestamp('meta_last_lead_at')->nullable()->after('meta_duplicate_rule');
        });
    }

    public function down(): void
    {
        Schema::table('solar_settings', function (Blueprint $table) {
            $table->dropColumn([
                'meta_lead_enabled',
                'meta_app_id',
                'meta_app_secret',
                'meta_verify_token',
                'meta_page_id',
                'meta_page_access_token',
                'meta_default_source_id',
                'meta_default_lead_owner_id',
                'meta_auto_create_deal',
                'meta_duplicate_rule',
                'meta_last_lead_at',
            ]);
        });
    }
};
