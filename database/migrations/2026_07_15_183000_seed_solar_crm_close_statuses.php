<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $statuses = [
            ['type' => 'Quotation Sent', 'priority' => 7, 'label_color' => '#FFA07A'],
            ['type' => 'Lost', 'priority' => 8, 'label_color' => '#DB1313'],
        ];

        foreach ($statuses as $status) {
            if (!DB::table('lead_status')->where('type', $status['type'])->exists()) {
                DB::table('lead_status')->insert(array_merge($status, [
                    'default' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]));
            }
        }
    }

    public function down(): void
    {
        DB::table('lead_status')->whereIn('type', ['Quotation Sent', 'Lost'])->delete();
    }
};
