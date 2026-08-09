<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Currency;
use App\Models\CustomerSite;
use App\Models\Deal;
use App\Models\Estimate;
use App\Models\EstimateItem;
use App\Models\Lead;
use App\Models\LeadAgent;
use App\Models\LeadCategory;
use App\Models\LeadPipeline;
use App\Models\PipelineStage;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Proposal;
use App\Models\ProposalItem;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\Task;
use App\Models\TaskboardColumn;
use App\Models\TaskUser;
use App\Models\Ticket;
use App\Models\TicketReply;
use App\Models\UnitType;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SolarCrmDemoSeeder extends Seeder
{
    public function run(): void
    {
        Company::select('id')->get()->each(function ($company) {
            DB::transaction(function () use ($company) {
                $this->seedCompany((int) $company->id);
            });
        });
    }

    private function seedCompany(int $companyId): void
    {
        $admin = $this->userByRole($companyId, 'admin');
        $employee = $this->userByRole($companyId, 'employee') ?: $admin;
        $client = $this->userByRole($companyId, 'client');
        $currency = Currency::where('company_id', $companyId)->first();
        $unit = UnitType::where('company_id', $companyId)->first();

        if (!$admin || !$client || !$currency) {
            $this->command?->warn("Solar demo skipped for company {$companyId}: admin/client/currency missing.");
            return;
        }

        $products = $this->products($companyId, $admin?->id, $unit?->id);
        $leads = $this->leads($companyId, $admin?->id, $employee?->id);
        $sites = $this->sites($companyId, $client?->id);
        $deals = $this->deals($companyId, $leads, $sites, $employee?->id, $currency?->id);

        $this->estimates($companyId, $client?->id, $currency?->id, $unit?->id, $products);
        $this->proposals($companyId, $client?->id, $currency?->id, $unit?->id, $products, $deals);
        $this->installationProject($companyId, $client?->id, $admin?->id, $employee?->id, $currency?->id, $sites->first());
        $this->serviceTickets($companyId, $client?->id, $employee?->id);

        $this->command?->info("Solar CRM demo data seeded for company {$companyId}: {$leads->count()} leads, {$sites->count()} sites, {$deals->count()} deals.");
    }

    private function products(int $companyId, ?int $adminId, ?int $unitId)
    {
        $category = ProductCategory::firstOrCreate(
            ['company_id' => $companyId, 'category_name' => 'Solar Products']
        );

        $items = [
            ['name' => 'Mono PERC Solar Panel 550W', 'price' => 14500, 'sku' => 'SOL-PANEL-550'],
            ['name' => '5kW On-Grid Solar Inverter', 'price' => 62000, 'sku' => 'SOL-INV-5KW'],
            ['name' => 'GI Mounting Structure', 'price' => 28000, 'sku' => 'SOL-STRUCT-GI'],
            ['name' => 'DC/AC Cable and Protection Kit', 'price' => 18500, 'sku' => 'SOL-BOS-KIT'],
            ['name' => 'Solar Installation Service', 'price' => 35000, 'sku' => 'SOL-INSTALL'],
        ];

        return collect($items)->map(function ($item) use ($companyId, $adminId, $unitId, $category) {
            return Product::updateOrCreate(
                ['company_id' => $companyId, 'sku' => $item['sku']],
                [
                    'name' => $item['name'],
                    'price' => $item['price'],
                    'description' => 'Solar CRM demo product',
                    'category_id' => $category->id,
                    'unit_id' => $unitId,
                    'added_by' => $adminId,
                    'last_updated_by' => $adminId,
                    'allow_purchase' => 1,
                ]
            );
        });
    }

    private function leads(int $companyId, ?int $adminId, ?int $employeeId)
    {
        $category = LeadCategory::firstOrCreate(
            ['company_id' => $companyId, 'category_name' => 'Solar Enquiry'],
            ['is_default' => 0]
        );

        $agent = LeadAgent::firstOrCreate(
            ['company_id' => $companyId, 'user_id' => $employeeId],
            ['lead_category_id' => $category->id]
        );

        $samples = [
            [
                'client_name' => 'Ramesh Patel',
                'client_email' => 'solar.demo.ramesh@example.com',
                'mobile' => '9000001001',
                'company_name' => 'Patel Residence',
                'city' => 'Ahmedabad',
                'state' => 'Gujarat',
                'monthly_bill_amount' => 12500,
                'sanctioned_load_kw' => 5,
                'required_capacity_kw' => 5,
                'property_type' => 'residential',
                'roof_type' => 'rcc',
                'site_survey_status' => 'scheduled',
                'electricity_account_no' => 'UGVCL-DEMO-1001',
                'discom' => 'UGVCL',
            ],
            [
                'client_name' => 'Meera Industries',
                'client_email' => 'solar.demo.meera@example.com',
                'mobile' => '9000001002',
                'company_name' => 'Meera Industries Pvt Ltd',
                'city' => 'Pune',
                'state' => 'Maharashtra',
                'monthly_bill_amount' => 78000,
                'sanctioned_load_kw' => 35,
                'required_capacity_kw' => 40,
                'property_type' => 'industrial',
                'roof_type' => 'tin_shed',
                'site_survey_status' => 'completed',
                'electricity_account_no' => 'MSEDCL-DEMO-2001',
                'discom' => 'MSEDCL',
            ],
            [
                'client_name' => 'Green Valley School',
                'client_email' => 'solar.demo.school@example.com',
                'mobile' => '9000001003',
                'company_name' => 'Green Valley School',
                'city' => 'Indore',
                'state' => 'Madhya Pradesh',
                'monthly_bill_amount' => 42000,
                'sanctioned_load_kw' => 25,
                'required_capacity_kw' => 30,
                'property_type' => 'institutional',
                'roof_type' => 'tile_concrete',
                'site_survey_status' => 'pending',
                'electricity_account_no' => 'MPPKVVCL-DEMO-3001',
                'discom' => 'MPPKVVCL',
            ],
        ];

        return collect($samples)->map(function ($sample) use ($companyId, $adminId, $employeeId, $category, $agent) {
            return Lead::updateOrCreate(
                ['company_id' => $companyId, 'client_email' => $sample['client_email']],
                array_merge($sample, [
                    'source_id' => null,
                    'category_id' => $category->id,
                    'lead_owner' => $employeeId,
                    'address' => $sample['city'] . ', ' . $sample['state'],
                    'country' => 'India',
                    'postal_code' => '000000',
                    'note' => 'Solar CRM demo lead. Check lead profile, solar fields, duplicate checks, filters, and follow-up flow.',
                    'solar_requirement_notes' => 'Customer is evaluating rooftop solar. Site survey and quotation required.',
                    'added_by' => $adminId,
                    'last_updated_by' => $adminId,
                    'hash' => md5($sample['client_email']),
                ])
            );
        });
    }

    private function sites(int $companyId, int $clientId)
    {
        $samples = [
            [
                'site_name' => 'Patel Residence - Rooftop',
                'address' => 'Satellite Road, Ahmedabad',
                'city' => 'Ahmedabad',
                'state' => 'Gujarat',
                'pincode' => '380015',
                'gps_lat' => 23.022505,
                'gps_lng' => 72.571365,
                'electricity_account_no' => 'UGVCL-DEMO-1001',
                'monthly_bill_amount' => 12500,
                'sanctioned_load_kw' => 5,
                'required_capacity_kw' => 5,
                'roof_type' => 'rcc',
                'site_survey_status' => 'scheduled',
                'discom' => 'UGVCL',
            ],
            [
                'site_name' => 'Meera Industries - Factory Shed',
                'address' => 'MIDC Industrial Area, Pune',
                'city' => 'Pune',
                'state' => 'Maharashtra',
                'pincode' => '411019',
                'gps_lat' => 18.629781,
                'gps_lng' => 73.799709,
                'electricity_account_no' => 'MSEDCL-DEMO-2001',
                'monthly_bill_amount' => 78000,
                'sanctioned_load_kw' => 35,
                'required_capacity_kw' => 40,
                'roof_type' => 'tin_shed',
                'site_survey_status' => 'completed',
                'discom' => 'MSEDCL',
            ],
        ];

        return collect($samples)->map(function ($sample) use ($companyId, $clientId) {
            return CustomerSite::updateOrCreate(
                ['company_id' => $companyId, 'site_name' => $sample['site_name']],
                array_merge($sample, [
                    'client_id' => $clientId,
                    'solar_notes' => 'Demo site for checking customer site, GPS, bill, survey status and site tabs.',
                ])
            );
        });
    }

    private function deals(int $companyId, $leads, $sites, ?int $employeeId, ?int $currencyId)
    {
        $pipeline = LeadPipeline::where('company_id', $companyId)->first();
        $stage = $pipeline ? PipelineStage::where('company_id', $companyId)->where('lead_pipeline_id', $pipeline->id)->first() : null;
        $agent = LeadAgent::where('company_id', $companyId)->where('user_id', $employeeId)->first();

        if (!$pipeline || !$stage) {
            return collect();
        }

        return $leads->values()->map(function (Lead $lead, int $index) use ($companyId, $sites, $employeeId, $currencyId, $pipeline, $stage, $agent) {
            $site = $sites->get($index % max($sites->count(), 1));
            $capacity = $lead->required_capacity_kw ?: 5;
            $value = $capacity * 60000;

            return Deal::updateOrCreate(
                ['company_id' => $companyId, 'lead_id' => $lead->id, 'name' => 'Solar Opportunity - ' . $lead->company_name],
                [
                    'lead_pipeline_id' => $pipeline->id,
                    'pipeline_stage_id' => $stage->id,
                    'agent_id' => $agent?->id,
                    'customer_site_id' => $site?->id,
                    'solar_capacity_kw' => $capacity,
                    'expected_monthly_generation' => round($capacity * 120, 2),
                    'deal_priority' => $index === 1 ? 'high' : 'medium',
                    'site_survey_required' => $lead->site_survey_status === 'completed' ? 'no' : 'yes',
                    'solar_notes' => 'Demo deal linked to solar lead and customer site.',
                    'value' => $value,
                    'currency_id' => $currencyId,
                    'close_date' => Carbon::now()->addDays(15 + $index),
                    'next_follow_up' => 'yes',
                    'note' => 'Review solar requirements and prepare quotation.',
                ]
            );
        });
    }

    private function estimates(int $companyId, int $clientId, ?int $currencyId, ?int $unitId, $products): void
    {
        $estimate = Estimate::updateOrCreate(
            ['company_id' => $companyId, 'estimate_number' => 'SOL-DEMO-001'],
            [
                'client_id' => $clientId,
                'valid_till' => Carbon::now()->addDays(15)->format('Y-m-d'),
                'sub_total' => 300000,
                'discount' => 0,
                'discount_type' => 'percent',
                'total' => 300000,
                'currency_id' => $currencyId,
                'note' => 'Demo solar quotation using existing estimate module. Phase 2 will add detailed ROI/subsidy calculations.',
                'status' => 'waiting',
                'send_status' => 0,
                'hash' => md5('SOL-DEMO-001-' . $companyId),
                'calculate_tax' => 'after_discount',
                'description' => '5kW rooftop solar system demo quotation.',
                'original_estimate_number' => 1,
            ]
        );

        $estimate->solar_capacity_kw = 5;
        $estimate->solar_system_type = 'on_grid';
        $estimate->solar_tariff_rate = 7;
        $estimate->solar_subsidy_amount = 78000;
        $estimate->solar_subsidy_reference = 'MNRE / DISCOM rooftop subsidy';
        app(\App\Services\SolarQuotationCalculator::class)->calculate($estimate);
        $estimate->saveQuietly();

        EstimateItem::where('estimate_id', $estimate->id)->delete();

        $products->take(4)->each(function (Product $product) use ($estimate, $unitId) {
            EstimateItem::create([
                'estimate_id' => $estimate->id,
                'product_id' => $product->id,
                'item_name' => $product->name,
                'item_summary' => $product->description,
                'type' => 'item',
                'quantity' => $product->sku === 'SOL-PANEL-550' ? 10 : 1,
                'unit_price' => $product->price,
                'unit_id' => $unitId,
                'amount' => ($product->sku === 'SOL-PANEL-550' ? 10 : 1) * (float) $product->price,
            ]);
        });
    }

    private function proposals(int $companyId, int $clientId, ?int $currencyId, ?int $unitId, $products, $deals): void
    {
        $deal = $deals->first();

        $proposal = Proposal::updateOrCreate(
            ['company_id' => $companyId, 'proposal_number' => 'SOL-DEMO-PROP-001'],
            [
                'deal_id' => $deal?->id,
                'valid_till' => Carbon::now()->addDays(20)->format('Y-m-d'),
                'sub_total' => 300000,
                'total' => 300000,
                'currency_id' => $currencyId,
                'discount' => 0,
                'discount_type' => 'percent',
                'status' => 'waiting',
                'description' => '5kW rooftop solar system demo proposal (shared with customer before final quotation).',
                'proposal_number' => 'SOL-DEMO-PROP-001',
                'original_proposal_number' => 1,
                'calculate_tax' => 'after_discount',
            ]
        );

        $proposal->solar_capacity_kw = 5;
        $proposal->solar_system_type = 'on_grid';
        $proposal->solar_tariff_rate = 7;
        $proposal->solar_subsidy_amount = 78000;
        $proposal->solar_subsidy_reference = 'MNRE / DISCOM rooftop subsidy';
        app(\App\Services\SolarQuotationCalculator::class)->calculate($proposal);
        $proposal->saveQuietly();

        ProposalItem::where('proposal_id', $proposal->id)->delete();

        $products->take(4)->each(function (Product $product) use ($proposal, $unitId) {
            ProposalItem::create([
                'proposal_id' => $proposal->id,
                'product_id' => $product->id,
                'item_name' => $product->name,
                'item_summary' => $product->description,
                'type' => 'item',
                'quantity' => $product->sku === 'SOL-PANEL-550' ? 10 : 1,
                'unit_price' => $product->price,
                'unit_id' => $unitId,
                'amount' => ($product->sku === 'SOL-PANEL-550' ? 10 : 1) * (float) $product->price,
            ]);
        });
    }

    private function installationProject(int $companyId, int $clientId, int $adminId, ?int $employeeId, ?int $currencyId, ?CustomerSite $site): void
    {
        $category = ProjectCategory::firstOrCreate(
            ['company_id' => $companyId, 'category_name' => 'Solar Installation'],
            ['added_by' => $adminId]
        );

        $project = Project::updateOrCreate(
            ['company_id' => $companyId, 'project_name' => 'Demo 5kW Rooftop Installation'],
            [
                'project_summary' => 'Demo installation project for Phase 1 flow check.',
                'project_admin' => $adminId,
                'start_date' => Carbon::now()->addDays(3)->format('Y-m-d'),
                'deadline' => Carbon::now()->addDays(18)->format('Y-m-d'),
                'category_id' => $category->id,
                'client_id' => $clientId,
                'currency_id' => $currencyId,
                'project_budget' => 300000,
                'status' => 'in progress',
                'completion_percent' => 25,
                'calculate_task_progress' => 'true',
                'client_view_task' => 'enable',
                'allow_client_notification' => 'enable',
                'manual_timelog' => 'enable',
                'added_by' => $adminId,
                'last_updated_by' => $adminId,
                'hash' => md5('Demo 5kW Rooftop Installation' . $companyId),
            ]
        );

        $column = TaskboardColumn::where('company_id', $companyId)->where('slug', 'incomplete')->first()
            ?: TaskboardColumn::where('company_id', $companyId)->first();

        $tasks = [
            ['heading' => 'Site survey confirmation', 'task_work_type' => 'site_survey', 'site_visit_required' => 'yes'],
            ['heading' => 'Material readiness checklist', 'task_work_type' => 'installation', 'site_visit_required' => 'no'],
            ['heading' => 'Customer installation confirmation', 'task_work_type' => 'installation', 'site_visit_required' => 'yes'],
        ];

        foreach ($tasks as $index => $taskData) {
            $task = Task::updateOrCreate(
                ['company_id' => $companyId, 'project_id' => $project->id, 'heading' => $taskData['heading']],
                [
                    'description' => 'Demo work checklist task for solar CRM flow.',
                    'start_date' => Carbon::now()->addDays($index + 1)->format('Y-m-d'),
                    'due_date' => Carbon::now()->addDays($index + 4)->format('Y-m-d'),
                    'priority' => $index === 0 ? 'high' : 'medium',
                    'status' => 'incomplete',
                    'board_column_id' => $column?->id,
                    'column_priority' => $index + 1,
                    'created_by' => $adminId,
                    'added_by' => $adminId,
                    'last_updated_by' => $adminId,
                    'customer_site_id' => $site?->id,
                    'task_work_type' => $taskData['task_work_type'],
                    'site_visit_required' => $taskData['site_visit_required'],
                    'solar_notes' => 'Demo task linked to customer site.',
                    'estimate_hours' => 2,
                    'estimate_minutes' => 0,
                    'is_private' => 0,
                    'billable' => 0,
                    'hash' => Str::random(32),
                ]
            );

            if ($employeeId) {
                TaskUser::firstOrCreate(['task_id' => $task->id, 'user_id' => $employeeId]);
            }
        }
    }

    private function serviceTickets(int $companyId, int $clientId, ?int $employeeId): void
    {
        $ticket = Ticket::updateOrCreate(
            ['company_id' => $companyId, 'subject' => 'Demo Solar Service Request - inverter inspection'],
            [
                'user_id' => $clientId,
                'agent_id' => $employeeId,
                'status' => 'open',
                'priority' => 'medium',
                'mobile' => '9000001001',
                'ticket_number' => 9001,
                'added_by' => $clientId,
                'last_updated_by' => $employeeId,
            ]
        );

        TicketReply::firstOrCreate(
            ['ticket_id' => $ticket->id, 'message' => 'Customer reported inverter warning. Engineer visit needs scheduling.'],
            ['user_id' => $clientId, 'added_by' => $clientId, 'type' => 'reply', 'is_description' => 0]
        );
    }

    private function userByRole(int $companyId, string $role): ?User
    {
        return User::join('role_user', 'role_user.user_id', '=', 'users.id')
            ->join('roles', 'roles.id', '=', 'role_user.role_id')
            ->where('roles.name', $role)
            ->where('users.company_id', $companyId)
            ->select('users.*')
            ->first();
    }
}
