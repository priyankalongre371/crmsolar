<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SolarProductSeeder extends Seeder
{
    /**
     * Standard solar product catalog tagged by solar_type.
     * Idempotent per company (matched on company_id + name).
     *
     * @return void
     */
    public function run($companyId)
    {
        $products = [
            ['name' => 'Mono PERC Solar Panel 550W', 'price' => 14500, 'solar_type' => 'panel', 'description' => 'High-efficiency mono PERC solar PV module 550Wp'],
            ['name' => '5kW On-Grid Solar Inverter', 'price' => 62000, 'solar_type' => 'inverter', 'description' => 'Single-phase grid-tie inverter for residential and small commercial systems'],
            ['name' => 'GI Mounting Structure', 'price' => 28000, 'solar_type' => 'structure', 'description' => 'Galvanized iron rooftop mounting structure with clamps and fasteners'],
            ['name' => 'DC/AC Cable and Protection Kit', 'price' => 18500, 'solar_type' => 'cable', 'description' => 'Solar DC cable, AC cable, conduit, earthing and basic protection accessories'],
            ['name' => 'Solar Installation Service', 'price' => 35000, 'solar_type' => 'service', 'description' => 'Site installation, commissioning and handover service'],
            ['name' => 'Lithium Solar Battery 5kWh', 'price' => 115000, 'solar_type' => 'battery', 'description' => 'Lithium battery backup for hybrid and off-grid solar systems'],
            ['name' => 'Bidirectional Net Meter', 'price' => 8500, 'solar_type' => 'meter', 'description' => 'Net metering device for import/export energy measurement'],
            ['name' => 'ACDB and DCDB Protection Box', 'price' => 22000, 'solar_type' => 'bos', 'description' => 'ACDB/DCDB box with MCB, SPD, fuses and isolators'],
            ['name' => 'Solar Monitoring Data Logger', 'price' => 12500, 'solar_type' => 'other', 'description' => 'Wi-Fi/GPRS monitoring device for generation and fault tracking'],
            ['name' => 'Annual Maintenance Contract', 'price' => 18000, 'solar_type' => 'service', 'description' => 'Preventive maintenance, cleaning visits and system health checks'],
        ];

        foreach ($products as $product) {
            DB::table('products')->updateOrInsert(
                ['company_id' => $companyId, 'name' => $product['name']],
                array_merge($product, [
                    'company_id' => $companyId,
                    'updated_at' => now(),
                    'created_at' => now(),
                ])
            );
        }
    }
}
