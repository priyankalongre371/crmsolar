<?php

namespace App\Http\Controllers;

use App\Helper\Reply;
use App\Models\Project;
use App\Models\SolarInstallation;
use App\Models\SolarInstallationMaterial;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class SolarInstallationController extends AccountBaseController
{
    private array $installationStatuses = [
        'scheduled',
        'material_pending',
        'material_delivered',
        'material_ready',
        'in_progress',
        'structure_installed',
        'panel_installed',
        'inverter_installed',
        'wiring_completed',
        'testing_completed',
        'customer_confirmation_pending',
        'completed',
        'on_hold',
        'cancelled',
    ];

    private array $siteSurveyStatuses = [
        'pending',
        'scheduled',
        'completed',
        'not_required',
    ];

    private array $materialStatuses = [
        'pending',
        'allocated',
        'ready',
        'delivered',
        'issued',
        'returned',
    ];

    private array $customerConfirmationStatuses = [
        'pending',
        'confirmed',
        'rejected',
    ];

    public function __construct()
    {
        parent::__construct();

        $this->middleware(function ($request, $next) {
            abort_403(!in_array('projects', $this->user->modules));

            return $next($request);
        });
    }

    public function update(Request $request, SolarInstallation $solarInstallation)
    {
        $solarInstallation->load('project');
        $project = $solarInstallation->project;

        abort_if(!$project, 404);
        $this->authorizeProjectUpdate($project);

        $data = $request->validate([
            'installation_status' => 'required|in:' . implode(',', $this->installationStatuses),
            'site_survey_status' => 'required|in:' . implode(',', $this->siteSurveyStatuses),
            'customer_confirmation_status' => 'required|in:' . implode(',', $this->customerConfirmationStatuses),
            'customer_site_id' => 'nullable|integer|exists:customer_sites,id',
            'installed_capacity_kw' => 'nullable|numeric|min:0|max:999999.99',
            'scheduled_date' => 'nullable|string',
            'completion_date' => 'nullable|string',
            'installation_team_note' => 'nullable|string|max:5000',
            'photo_documentation_note' => 'nullable|string|max:5000',
            'handover_notes' => 'nullable|string|max:5000',
            'completion_report' => 'nullable|string|max:10000',
            'warranty_start_date' => 'nullable|string',
            'panel_warranty_years' => 'nullable|integer|min:0|max:100',
            'inverter_warranty_years' => 'nullable|integer|min:0|max:100',
            'installation_warranty_years' => 'nullable|integer|min:0|max:100',
        ]);

        $scheduledDate = $request->scheduled_date ? companyToYmd($request->scheduled_date) : null;
        $completionDate = $request->completion_date ? companyToYmd($request->completion_date) : null;

        if ($data['installation_status'] === 'completed' && !$completionDate) {
            $today = now(company()->timezone)->toDateString();
            $completionDate = ($scheduledDate && $scheduledDate > $today) ? $scheduledDate : $today;
        }

        if ($data['installation_status'] === 'completed' && $data['customer_confirmation_status'] !== 'confirmed') {
            return Reply::error('Customer confirmation is required before marking installation completed.');
        }

        if ($data['installation_status'] === 'completed' && empty(trim((string) ($data['completion_report'] ?? '')))) {
            return Reply::error('Completion report is required before marking installation completed.');
        }

        if ($data['installation_status'] === 'completed' && !$this->installationChecklistComplete($project)) {
            return Reply::error('Complete all installation checklist tasks before marking installation completed.');
        }

        if ($scheduledDate && $completionDate && $completionDate < $scheduledDate) {
            return Reply::error('Completion date must be after or equal to scheduled date.');
        }

        $warrantyStartDate = $request->warranty_start_date ? companyToYmd($request->warranty_start_date) : null;

        if ($data['installation_status'] === 'completed' && !$warrantyStartDate) {
            $warrantyStartDate = $completionDate;
        }

        $solarInstallation->installation_status = $data['installation_status'];
        $solarInstallation->site_survey_status = $data['site_survey_status'];
        $solarInstallation->customer_confirmation_status = $data['customer_confirmation_status'];
        $solarInstallation->customer_site_id = $data['customer_site_id'] ?? null;
        $solarInstallation->scheduled_date = $scheduledDate;
        $solarInstallation->completion_date = $completionDate;
        if (Schema::hasColumn('solar_installations', 'installation_team_note')) {
            $solarInstallation->installation_team_note = $data['installation_team_note'] ?? null;
        }

        if (Schema::hasColumn('solar_installations', 'photo_documentation_note')) {
            $solarInstallation->photo_documentation_note = $data['photo_documentation_note'] ?? null;
        }

        $solarInstallation->handover_notes = $data['handover_notes'] ?? null;

        $this->fillOptionalInstallationFields($solarInstallation, $data, $warrantyStartDate);

        $solarInstallation->save();

        $this->syncInstallationMaterialStatus($solarInstallation);

        $this->syncProjectStatus($project, $solarInstallation);

        return Reply::success(__('messages.updateSuccess'));
    }

    public function updateMaterials(Request $request, SolarInstallation $solarInstallation)
    {
        $solarInstallation->load('project');
        $project = $solarInstallation->project;

        abort_if(!$project, 404);
        $this->authorizeProjectUpdate($project);

        $data = $request->validate([
            'materials' => 'nullable|array',
            'materials.*.id' => 'required|integer|exists:solar_installation_materials,id',
            'materials.*.allocated_qty' => 'nullable|numeric|min:0|max:999999999.99',
            'materials.*.issued_qty' => 'nullable|numeric|min:0|max:999999999.99',
            'materials.*.returned_qty' => 'nullable|numeric|min:0|max:999999999.99',
            'materials.*.status' => 'required|in:' . implode(',', $this->materialStatuses),
            'materials.*.notes' => 'nullable|string|max:2000',
        ]);

        foreach ($data['materials'] ?? [] as $materialData) {
            $material = SolarInstallationMaterial::where('solar_installation_id', $solarInstallation->id)
                ->findOrFail($materialData['id']);

            $material->allocated_qty = $materialData['allocated_qty'] ?? 0;
            $material->issued_qty = $materialData['issued_qty'] ?? 0;
            $material->returned_qty = $materialData['returned_qty'] ?? 0;
            $material->status = $materialData['status'];
            $material->notes = $materialData['notes'] ?? null;
            $material->save();
        }

        $this->syncInstallationMaterialStatus($solarInstallation);

        return Reply::success(__('messages.updateSuccess'));
    }

    private function authorizeProjectUpdate(Project $project): void
    {
        $editPermission = user()->permission('manage_solar_installation');

        abort_403(!(
            $editPermission === 'all'
            || ($editPermission === 'added' && $project->added_by == user()->id)
            || ($editPermission === 'both' && ($project->added_by == user()->id || $project->project_admin == user()->id))
            || ($editPermission === 'owned' && $project->project_admin == user()->id)
            || $project->project_admin == user()->id
            || in_array('admin', user_roles())
        ));
    }

    private function syncProjectStatus(Project $project, SolarInstallation $installation): void
    {
        $project->status = match ($installation->installation_status) {
            'scheduled' => 'not started',
            'material_pending', 'material_delivered', 'material_ready', 'in_progress',
            'structure_installed', 'panel_installed', 'inverter_installed',
            'wiring_completed', 'testing_completed', 'customer_confirmation_pending' => 'in progress',
            'completed' => 'finished',
            'on_hold' => 'on hold',
            'cancelled' => 'canceled',
            default => $project->status,
        };

        if ($installation->installation_status === 'completed') {
            $project->completion_percent = 100;
            $project->deadline = $installation->completion_date ?: $project->deadline;
        }
        elseif ($installation->installation_status === 'scheduled') {
            $project->completion_percent = min((int) $project->completion_percent, 10);
        }
        else {
            $project->completion_percent = max((int) $project->completion_percent, $this->progressForStatus($installation->installation_status));
        }

        if ($installation->scheduled_date && !$project->start_date) {
            $project->start_date = $installation->scheduled_date;
        }

        $project->last_updated_by = user()->id;
        $project->saveQuietly();
    }

    private function syncInstallationMaterialStatus(SolarInstallation $installation): void
    {
        $statuses = $installation->materials()->pluck('status')->all();

        if (empty($statuses)) {
            return;
        }

        $installation->material_status = match (true) {
            collect($statuses)->every(fn ($status) => $status === 'returned') => 'returned',
            collect($statuses)->every(fn ($status) => in_array($status, ['issued', 'returned'])) => 'issued',
            collect($statuses)->every(fn ($status) => in_array($status, ['delivered', 'issued', 'returned'])) => 'delivered',
            collect($statuses)->every(fn ($status) => in_array($status, ['ready', 'issued', 'returned'])) => 'ready',
            collect($statuses)->contains(fn ($status) => in_array($status, ['allocated', 'ready', 'delivered', 'issued', 'returned'])) => 'allocated',
            default => 'pending',
        };

        $installation->saveQuietly();
    }

    private function fillOptionalInstallationFields(SolarInstallation $installation, array $data, ?string $warrantyStartDate): void
    {
        $optionalFields = [
            'installed_capacity_kw',
            'completion_report',
            'warranty_start_date',
            'panel_warranty_years',
            'inverter_warranty_years',
            'installation_warranty_years',
            'warranty_expiry_date',
        ];

        foreach ($optionalFields as $field) {
            if (!Schema::hasColumn('solar_installations', $field)) {
                return;
            }
        }

        $installation->installed_capacity_kw = $data['installed_capacity_kw'] ?? $installation->solar_capacity_kw;
        $installation->completion_report = $data['completion_report'] ?? null;
        $installation->warranty_start_date = $warrantyStartDate;
        $installation->panel_warranty_years = $data['panel_warranty_years'] ?? null;
        $installation->inverter_warranty_years = $data['inverter_warranty_years'] ?? null;
        $installation->installation_warranty_years = $data['installation_warranty_years'] ?? null;
        $installation->warranty_expiry_date = $this->warrantyExpiryDate($warrantyStartDate, [
            $installation->panel_warranty_years,
            $installation->inverter_warranty_years,
            $installation->installation_warranty_years,
        ]);
    }

    private function warrantyExpiryDate(?string $warrantyStartDate, array $warrantyYears): ?string
    {
        $years = array_map(fn ($value) => (int) $value, array_filter($warrantyYears));

        if (empty($years)) {
            return null;
        }

        $maxYears = max($years);

        if (!$warrantyStartDate || $maxYears <= 0) {
            return null;
        }

        return Carbon::parse($warrantyStartDate)->addYears($maxYears)->subDay()->toDateString();
    }

    private function installationChecklistComplete(Project $project): bool
    {
        $tasks = $project->tasks()->with('boardColumn')->get();

        if ($tasks->isEmpty()) {
            return true;
        }

        return $tasks->every(fn ($task) => in_array($task->boardColumn?->slug, ['completed', 'complete'], true)
            || in_array($task->status, ['completed', 'complete'], true));
    }

    private function progressForStatus(string $status): int
    {
        return match ($status) {
            'material_pending' => 15,
            'material_delivered', 'material_ready' => 25,
            'in_progress' => 35,
            'structure_installed' => 45,
            'panel_installed' => 60,
            'inverter_installed' => 70,
            'wiring_completed' => 80,
            'testing_completed' => 90,
            'customer_confirmation_pending' => 95,
            'on_hold' => 20,
            default => 10,
        };
    }
}
