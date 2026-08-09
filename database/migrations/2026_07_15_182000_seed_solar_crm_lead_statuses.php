<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $companyId = DB::table('lead_status')->value('company_id') ?: DB::table('companies')->value('id');

        if (!$companyId) {
            return;
        }

        $statuses = [
            ['type' => 'New', 'priority' => 1, 'default' => 1, 'label_color' => '#1d82f5'],
            ['type' => 'Contacted', 'priority' => 2, 'default' => 0, 'label_color' => '#00b5ff'],
            ['type' => 'Interested', 'priority' => 3, 'default' => 0, 'label_color' => '#2fb344'],
            ['type' => 'Not Interested', 'priority' => 4, 'default' => 0, 'label_color' => '#f03e3e'],
            ['type' => 'Quotation Required', 'priority' => 5, 'default' => 0, 'label_color' => '#f59f00'],
            ['type' => 'Follow-up', 'priority' => 6, 'default' => 0, 'label_color' => '#7950f2'],
        ];

        $legacyMap = [
            'pending' => 'New',
            'in process' => 'Contacted',
            'done' => 'Interested',
        ];

        foreach ($legacyMap as $oldType => $newType) {
            DB::table('lead_status')
                ->where('type', $oldType)
                ->update(['type' => $newType]);
        }

        DB::table('lead_status')->update(['default' => 0]);

        foreach ($statuses as $status) {
            DB::table('lead_status')->updateOrInsert(
                ['type' => $status['type']],
                [
                    'company_id' => $companyId,
                    'priority' => $status['priority'],
                    'default' => $status['default'],
                    'label_color' => $status['label_color'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }

    public function down(): void
    {
        DB::table('lead_status')->whereIn('type', [
            'New',
            'Contacted',
            'Interested',
            'Not Interested',
            'Quotation Required',
            'Follow-up',
        ])->delete();
    }
};
