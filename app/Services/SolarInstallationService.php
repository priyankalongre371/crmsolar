<?php

namespace App\Services;

use App\Models\CustomerSite;
use App\Models\Estimate;
use App\Models\Project;
use App\Models\ProjectCategory;
use App\Models\ProjectMember;
use App\Models\Proposal;
use App\Models\SolarInstallation;
use App\Models\Task;
use App\Models\TaskUser;
use App\Models\TaskboardColumn;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SolarInstallationService
{
    public function createFromEstimate(Estimate $estimate): SolarInstallation
    {
        $this->ensureEstimateCanCreateInstallation($estimate);

        if ($estimate->solarInstallation) {
            $estimate->loadMissing('items');
            $this->syncChecklistTasks($estimate->solarInstallation->project, (int) $estimate->solarInstallation->project->project_admin, $estimate->items);

            return $estimate->solarInstallation;
        }

        return DB::transaction(function () use ($estimate) {
            $estimate->loadMissing('items');
            $site = $this->siteForClient($estimate->client_id);
            $project = $this->projectForEstimate($estimate);

            $estimate->project_id = $project->id;
            $estimate->saveQuietly();

            $installation = $this->createInstallation($project, $site, [
                'estimate_id' => $estimate->id,
                'deal_id' => $estimate->deal_id,
                'solar_capacity_kw' => $estimate->solar_capacity_kw,
                'solar_system_type' => $estimate->solar_system_type,
            ]);
            $installation->syncMaterialsFromSource();
            $this->syncChecklistTasks($project, (int) $project->project_admin, $estimate->items);

            return $installation;
        });
    }

    private function projectForEstimate(Estimate $estimate): Project
    {
        if ($estimate->project_id) {
            $project = Project::findOrFail($estimate->project_id);
            $adminId = $project->project_admin ?: $this->adminIdForCompany($estimate->company_id);

            Project::withoutEvents(function () use ($project, $estimate, $adminId) {
                $project->client_id = $project->client_id ?: $estimate->client_id;
                $project->currency_id = $project->currency_id ?: $estimate->currency_id;
                $project->project_budget = $project->project_budget ?: (float) $estimate->total;
                $project->project_admin = $adminId;
                $project->saveQuietly();
            });

            ProjectMember::withoutEvents(fn () => ProjectMember::firstOrCreate(
                ['project_id' => $project->id, 'user_id' => $adminId],
                ['added_by' => user()->id, 'last_updated_by' => user()->id]
            ));
            $this->ensureSolarTeamMembers($project, $adminId);

            return $project;
        }

        return $this->createProject(
            companyId: $estimate->company_id,
            clientId: $estimate->client_id,
            currencyId: $estimate->currency_id,
            budget: (float) $estimate->total,
            name: 'Installation - ' . $estimate->estimate_number,
            summary: 'Solar installation generated from quotation ' . $estimate->estimate_number,
            capacity: $estimate->solar_capacity_kw,
            sourceId: $estimate->id
        );
    }

    public function createFromProposal(Proposal $proposal): SolarInstallation
    {
        $this->ensureProposalCanCreateInstallation($proposal);

        if ($proposal->solarInstallation) {
            $proposal->loadMissing('items');
            $this->syncChecklistTasks($proposal->solarInstallation->project, (int) $proposal->solarInstallation->project->project_admin, $proposal->items);

            return $proposal->solarInstallation;
        }

        return DB::transaction(function () use ($proposal) {
            $proposal->loadMissing('deal.contact', 'items');
            $deal = $proposal->deal;
            $clientId = $deal?->client_id ?: $deal?->contact?->client_id;
            $site = $deal?->customerSite ?: ($clientId ? $this->siteForClient($clientId) : null);

            $project = $this->createProject(
                companyId: $proposal->company_id,
                clientId: $clientId,
                currencyId: $proposal->currency_id,
                budget: (float) $proposal->total,
                name: 'Installation - ' . $proposal->proposal_number,
                summary: 'Solar installation generated from proposal ' . $proposal->proposal_number,
                capacity: $proposal->solar_capacity_kw,
                sourceId: $proposal->id
            );

            $installation = $this->createInstallation($project, $site, [
                'proposal_id' => $proposal->id,
                'deal_id' => $proposal->deal_id,
                'solar_capacity_kw' => $proposal->solar_capacity_kw,
                'solar_system_type' => $proposal->solar_system_type,
            ]);
            $installation->syncMaterialsFromSource();
            $this->syncChecklistTasks($project, (int) $project->project_admin, $proposal->items);

            return $installation;
        });
    }

    private function createProject(
        ?int $companyId,
        ?int $clientId,
        ?int $currencyId,
        float $budget,
        string $name,
        string $summary,
        mixed $capacity,
        int $sourceId
    ): Project {
        $adminId = $this->adminIdForCompany($companyId);

        $category = ProjectCategory::firstOrCreate(
            ['company_id' => $companyId, 'category_name' => 'Solar Installation'],
            ['added_by' => $adminId]
        );

        $company = company();
        $timezone = $company?->timezone ?: config('app.timezone');
        $currencyId = $currencyId ?: ($company?->currency_id);
        $startDate = Carbon::now($timezone)->addDays(2)->toDateString();
        $deadline = Carbon::now($timezone)->addDays(17)->toDateString();

        $project = Project::withoutEvents(fn () => Project::firstOrCreate(
            [
                'company_id' => $companyId,
                'project_name' => $name,
            ],
            [
                'project_summary' => trim_editor($summary . ($capacity ? '<br>Capacity: ' . $capacity . ' kW' : '')),
                'project_admin' => $adminId,
                'start_date' => $startDate,
                'deadline' => $deadline,
                'category_id' => $category->id,
                'client_id' => $clientId,
                'currency_id' => $currencyId,
                'project_budget' => $budget,
                'status' => 'not started',
                'completion_percent' => 0,
                'calculate_task_progress' => 'true',
                'client_view_task' => 'enable',
                'allow_client_notification' => 'enable',
                'manual_timelog' => 'enable',
                'added_by' => user()->id,
                'last_updated_by' => user()->id,
                'hash' => md5($name . $sourceId . $companyId),
            ]
        ));

        ProjectMember::withoutEvents(fn () => ProjectMember::firstOrCreate(
            ['project_id' => $project->id, 'user_id' => $adminId],
            ['added_by' => user()->id, 'last_updated_by' => user()->id]
        ));
        $this->ensureSolarTeamMembers($project, $adminId);

        return $project;
    }

    private function ensureEstimateCanCreateInstallation(Estimate $estimate): void
    {
        abort_if(
            $estimate->status !== 'accepted' || !in_array($estimate->discount_approval_status, ['not_required', 'approved', null], true),
            422,
            'Installation project can be created only after quotation is accepted and discount approval is complete.'
        );
    }

    private function ensureProposalCanCreateInstallation(Proposal $proposal): void
    {
        abort_if(
            $proposal->status !== 'accepted' || !in_array($proposal->discount_approval_status, ['not_required', 'approved', null], true),
            422,
            'Installation project can be created only after proposal is accepted and discount approval is complete.'
        );
    }

    private function adminIdForCompany(?int $companyId): int
    {
        return User::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('status', 'active')
            ->whereHas('roles', fn ($query) => $query->where('name', 'admin'))
            ->value('id') ?: user()->id;
    }

    private function createInstallation(Project $project, ?CustomerSite $site, array $data): SolarInstallation
    {
        $installation = SolarInstallation::firstOrCreate(
            [
                'project_id' => $project->id,
            ],
            array_merge([
                'company_id' => $project->company_id,
                'customer_site_id' => $site?->id,
                'installation_status' => 'scheduled',
                'scheduled_date' => $project->start_date?->toDateString(),
                'site_survey_status' => 'pending',
                'material_status' => 'pending',
                'customer_confirmation_status' => 'pending',
            ], $data)
        );

        Task::where('project_id', $project->id)
            ->whereNull('customer_site_id')
            ->update(['customer_site_id' => $site?->id]);

        return $installation;
    }

    private function syncChecklistTasks(Project $project, int $adminId, $items): void
    {
        Task::withoutEvents(fn () => Task::where('project_id', $project->id)
            ->where('solar_notes', 'like', 'Auto-created from accepted solar quotation%')
            ->delete());

        $this->createChecklistTasks($project, $adminId, $items);
    }

    private function createChecklistTasks(Project $project, int $adminId, $items): void
    {
        $column = TaskboardColumn::where('company_id', $project->company_id)->where('slug', 'incomplete')->first()
            ?: TaskboardColumn::where('company_id', $project->company_id)->first();

        $team = $this->solarTeamMemberIds($project->company_id);
        $this->ensureSolarTeamMembers($project, $adminId);

        $tasks = $this->taskDefinitionsFromItems($items);

        foreach ($tasks as $index => $taskData) {
            $assigneeId = $this->assigneeForTask($taskData['type'], $team, $adminId);

            $task = Task::withoutEvents(fn () => Task::firstOrCreate(
                [
                    'project_id' => $project->id,
                    'heading' => $taskData['heading'],
                ],
                [
                    'company_id' => $project->company_id,
                    'description' => 'Solar installation checklist task.',
                    'start_date' => Carbon::parse($project->start_date)->addDays(max($taskData['offset'] - 1, 0))->toDateString(),
                    'due_date' => Carbon::parse($project->start_date)->addDays($taskData['offset'])->toDateString(),
                    'priority' => $taskData['priority'],
                    'status' => 'incomplete',
                    'board_column_id' => $column?->id,
                    'column_priority' => $index + 1,
                    'created_by' => $adminId,
                    'added_by' => user()->id,
                    'last_updated_by' => user()->id,
                    'task_work_type' => $taskData['type'],
                    'site_visit_required' => $taskData['visit'],
                    'solar_notes' => $taskData['notes'],
                    'estimate_hours' => 2,
                    'estimate_minutes' => 0,
                    'is_private' => 0,
                    'billable' => 0,
                    'hash' => Str::random(32),
                ]
            ));

            TaskUser::withoutEvents(fn () => TaskUser::firstOrCreate(['task_id' => $task->id, 'user_id' => $assigneeId]));
        }
    }

    private function taskDefinitionsFromItems($items): array
    {
        $recognized = [];

        foreach ($items ?? [] as $item) {
            $name = trim((string) $item->item_name);
            $key = $item->product_id ?: Str::slug($name);
            $quantity = (float) $item->quantity;

            if ($name === '') {
                continue;
            }

            if (!isset($recognized[$key])) {
                $recognized[$key] = [
                    'name' => $name,
                    'quantity' => 0,
                    'product_id' => (int) $item->product_id,
                ];
            }

            $recognized[$key]['quantity'] += $quantity;
        }

        $tasks = [];
        $offset = 2;

        foreach ($recognized as $item) {
            $tasks[] = [
                'heading' => $this->taskHeadingForProduct($item['name'], $item['quantity'], $item['product_id']),
                'type' => $this->taskWorkTypeForProduct($item['name'], (int) $item['product_id']),
                'visit' => 'yes',
                'offset' => $offset,
                'priority' => $this->taskPriorityForProduct($item['product_id']),
                'notes' => 'Auto-created from accepted solar quotation product: ' . $item['name'],
            ];

            $offset += 2;
        }

        if (empty($tasks)) {
            $tasks[] = [
                'heading' => 'Review solar quotation products',
                'type' => 'installation',
                'visit' => 'no',
                'offset' => 1,
                'priority' => 'high',
                'notes' => 'Auto-created because no quotation product items were found.',
            ];
        }

        return $tasks;
    }

    private function taskHeadingForProduct(string $name, float $quantity, int $productId): string
    {
        $prefix = match ($productId) {
            21 => 'Install',
            22 => 'Install and configure',
            23 => 'Install',
            24 => 'Setup',
            25 => 'Execute',
            default => 'Install',
        };

        return $prefix . ' ' . $name . ' - ' . $this->quantityText($quantity) . ' qty';
    }

    private function taskPriorityForProduct(int $productId): string
    {
        return in_array($productId, [21, 22, 25]) ? 'high' : 'medium';
    }

    private function taskWorkTypeForProduct(string $name, int $productId): string
    {
        $normalized = Str::lower($name);

        if (Str::contains($normalized, ['survey', 'coordination'])) {
            return 'site_survey';
        }

        if (Str::contains($normalized, ['net metering', 'documentation'])) {
            return 'service';
        }

        return 'installation';
    }

    private function assigneeForTask(string $taskType, array $team, int $adminId): int
    {
        return match ($taskType) {
            'site_survey', 'quotation', 'follow_up' => $team['sales_executive'] ?? $team['sales_manager'] ?? $adminId,
            'installation', 'service' => $team['customer_support'] ?? $team['sales_executive'] ?? $adminId,
            default => $team['customer_support'] ?? $adminId,
        };
    }

    private function ensureSolarTeamMembers(Project $project, int $adminId): void
    {
        foreach (array_unique(array_filter(array_merge([$adminId], $this->solarTeamMemberIds($project->company_id)))) as $userId) {
            ProjectMember::withoutEvents(fn () => ProjectMember::firstOrCreate(
                ['project_id' => $project->id, 'user_id' => $userId],
                ['added_by' => user()->id, 'last_updated_by' => user()->id]
            ));
        }
    }

    private function solarTeamMemberIds(?int $companyId): array
    {
        $users = User::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('status', 'active')
            ->whereHas('roles', fn ($query) => $query->whereIn('name', [
                'sales-manager',
                'sales-executive',
                'customer-support-executive',
            ]))
            ->with('roles')
            ->get();

        return [
            'sales_manager' => $users->first(fn ($user) => $user->roles->contains('name', 'sales-manager'))?->id,
            'sales_executive' => $users->first(fn ($user) => $user->roles->contains('name', 'sales-executive'))?->id,
            'customer_support' => $users->first(fn ($user) => $user->roles->contains('name', 'customer-support-executive'))?->id,
        ];
    }

    private function quantityText(float $quantity): string
    {
        return rtrim(rtrim(number_format($quantity, 2, '.', ''), '0'), '.') ?: '0';
    }

    private function siteForClient(?int $clientId): ?CustomerSite
    {
        if (!$clientId) {
            return null;
        }

        return CustomerSite::where('client_id', $clientId)->latest()->first();
    }
}
