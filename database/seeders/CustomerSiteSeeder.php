<?php

namespace Database\Seeders;

use App\Models\CustomerSite;
use App\Models\Lead;
use App\Models\User;
use Illuminate\Database\Seeder;

class CustomerSiteSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run($companyId): void
    {
        $faker = \Faker\Factory::create();

        // Get all leads for this company
        $leads = Lead::where('company_id', $companyId)->limit(10)->get();

        // Sample data for customer sites
        $cities = ['Mumbai', 'Bangalore', 'Delhi', 'Hyderabad', 'Pune', 'Chennai', 'Kolkata', 'Ahmedabad'];
        $states = ['Maharashtra', 'Karnataka', 'Delhi', 'Telangana', 'Maharashtra', 'Tamil Nadu', 'West Bengal', 'Gujarat'];
        $discoms = ['MSEDCL', 'BESCOM', 'BSES', 'TSSPDCL', 'MSEDCL', 'TANGEDCO', 'CESC', 'GUVNL'];

        foreach ($leads as $lead) {
            // Create 1-2 sites per lead
            $siteCount = rand(1, 2);
            
            for ($i = 0; $i < $siteCount; $i++) {
                $cityIndex = array_rand($cities);
                
                $site = new CustomerSite();
                $site->company_id = $companyId;
                $site->client_id = $lead->client_id ?? User::where('company_id', $companyId)->first()->id;
                $site->site_name = $lead->company_name . ' - Location ' . ($i + 1);
                $site->address = $faker->streetAddress;
                $site->city = $cities[$cityIndex];
                $site->state = $states[$cityIndex];
                $site->pincode = $faker->postcode;
                
                // GPS coordinates (example ranges for India)
                $site->gps_lat = round(rand(8, 35) + (rand(0, 99) / 100), 7);
                $site->gps_lng = round(rand(68, 97) + (rand(0, 99) / 100), 7);
                
                $site->electricity_account_no = 'ACC' . strtoupper($faker->bothify('??##'));
                
                $site->save();
            }
        }
    }
}
