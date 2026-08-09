<?php

namespace App\Http\Controllers;

use App\Helper\Reply;
use App\Models\Deal;
use App\Models\Estimate;
use App\Models\Proposal;
use App\Models\SalesTarget;
use App\Models\User;
use Illuminate\Http\Request;

class SalesTargetController extends AccountBaseController
{
    public function __construct()
    {
        parent::__construct();
        $this->pageTitle = 'app.menu.salesTargets';

        $this->middleware(function ($request, $next) {
            abort_403(!$this->canManageTargets());

            return $next($request);
        });
    }

    public function index()
    {
        $this->targets = SalesTarget::with('user')
            ->latest()
            ->get()
            ->map(function (SalesTarget $target) {
                $target->achieved_value = $this->achievedValue($target);
                $target->achievement_percent = $target->target_value > 0
                    ? min(100, round(($target->achieved_value / $target->target_value) * 100, 2))
                    : 0;

                return $target;
            });

        $this->employees = User::allEmployees(null, true);
        $this->targetTypes = SalesTarget::TYPES;

        return view('sales-targets.index', $this->data);
    }

    public function store(Request $request)
    {
        $data = $this->validatedData($request);
        $data['company_id'] = company()->id;
        $data['added_by'] = user()->id;
        $data['last_updated_by'] = user()->id;

        SalesTarget::create($data);

        return Reply::successWithData(__('messages.recordSaved'), ['redirectUrl' => route('sales-targets.index')]);
    }

    public function update(Request $request, SalesTarget $salesTarget)
    {
        $data = $this->validatedData($request);
        $data['last_updated_by'] = user()->id;

        $salesTarget->update($data);

        return Reply::successWithData(__('messages.updateSuccess'), ['redirectUrl' => route('sales-targets.index')]);
    }

    public function destroy(SalesTarget $salesTarget)
    {
        $salesTarget->delete();

        return Reply::successWithData(__('messages.deleteSuccess'), ['redirectUrl' => route('sales-targets.index')]);
    }

    private function validatedData(Request $request): array
    {
        $request->merge([
            'start_date' => $request->start_date ? companyToYmd($request->start_date) : null,
            'end_date' => $request->end_date ? companyToYmd($request->end_date) : null,
        ]);

        return $request->validate([
            'user_id' => 'nullable|exists:users,id',
            'target_type' => 'required|in:' . implode(',', SalesTarget::TYPES),
            'target_value' => 'required|numeric|min:0',
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
            'status' => 'required|in:active,inactive',
            'notes' => 'nullable|string|max:2000',
        ]);
    }

    private function achievedValue(SalesTarget $target): float
    {
        $startDate = $target->start_date->copy()->startOfDay();
        $endDate = $target->end_date->copy()->endOfDay();

        return match ($target->target_type) {
            'deals' => (float) Deal::whereBetween('close_date', [$startDate, $endDate])
                ->when($target->user_id, fn ($query) => $query->where('agent_id', $target->user_id))
                ->count(),
            'capacity_kw' => (float) Estimate::whereBetween('created_at', [$startDate, $endDate])
                ->when($target->user_id, fn ($query) => $query->where('added_by', $target->user_id))
                ->sum('solar_capacity_kw')
                + (float) Proposal::whereBetween('created_at', [$startDate, $endDate])
                    ->when($target->user_id, fn ($query) => $query->where('added_by', $target->user_id))
                    ->sum('solar_capacity_kw'),
            default => (float) Estimate::whereBetween('created_at', [$startDate, $endDate])
                ->when($target->user_id, fn ($query) => $query->where('added_by', $target->user_id))
                ->sum('total')
                + (float) Proposal::whereBetween('created_at', [$startDate, $endDate])
                    ->when($target->user_id, fn ($query) => $query->where('added_by', $target->user_id))
                    ->sum('total'),
        };
    }

    private function canManageTargets(): bool
    {
        return in_array('admin', user_roles()) || user()->permission('manage_sales_targets') === 'all';
    }
}
