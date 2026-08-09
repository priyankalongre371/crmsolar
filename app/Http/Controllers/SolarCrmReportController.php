<?php

namespace App\Http\Controllers;

use App\Models\Estimate;
use App\Models\Lead;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\ClientDetails;
use App\Models\CustomerSite;
use App\Models\SolarInstallation;
use App\Models\SolarLoan;
use App\Models\Task;
use App\Models\Ticket;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Schema;

class SolarCrmReportController extends AccountBaseController
{
    public function __construct()
    {
        parent::__construct();
        $this->pageTitle = 'app.menu.solarCrmReport';

        $this->middleware(function ($request, $next) {
            abort_403(!in_array('reports', $this->user->modules));

            return $next($request);
        });
    }

    public function index()
    {
        abort_403(!$this->canViewReport());

        $startDate = request('startDate')
            ? Carbon::parse(companyToYmd(request('startDate')))->startOfDay()
            : now($this->company->timezone)->startOfMonth();

        $endDate = request('endDate')
            ? Carbon::parse(companyToYmd(request('endDate')))->endOfDay()
            : now($this->company->timezone)->endOfDay();

        $this->fromDate = $startDate;
        $this->toDate = $endDate;
        $this->reportTabs = $this->reportTabs();
        $this->activeTab = array_key_exists(request('tab'), $this->reportTabs) ? request('tab') : 'analytics';
        $this->report = $this->reportData($this->activeTab, $startDate, $endDate);

        return view('reports.solar-crm.index', $this->data);
    }

    private function canViewReport(): bool
    {
        $solarReportPermission = user()->permission('view_solar_crm_reports');
        $leadReportPermission = user()->permission('view_lead_report');
        $salesReportPermission = user()->permission('view_sales_report');

        return in_array('admin', user_roles())
            || in_array($solarReportPermission, ['all', 4, '4'])
            || in_array($leadReportPermission, ['all', 4, '4'])
            || in_array($salesReportPermission, ['all', 4, '4']);
    }

    private function metrics(Carbon $startDate, Carbon $endDate): array
    {
        return [
            'leads' => $this->dateScoped(Lead::query(), $startDate, $endDate)->count(),
            'customers' => ClientDetails::query()->count(),
            'estimates' => $this->dateScoped(Estimate::query(), $startDate, $endDate)->count(),
            'loans' => $this->dateScoped(SolarLoan::query(), $startDate, $endDate, 'application_date')->count(),
            'approvedLoans' => SolarLoan::whereIn('status', ['approved', 'disbursed'])->count(),
            'installations' => $this->dateScoped(SolarInstallation::query(), $startDate, $endDate)->count(),
            'completedInstallations' => SolarInstallation::where('installation_status', 'completed')->count(),
            'serviceTickets' => $this->dateScoped(Ticket::query(), $startDate, $endDate)->count(),
            'openServiceTickets' => Ticket::whereNotIn('status', ['closed', 'resolved'])->count(),
            'tasks' => $this->dateScoped(Task::query(), $startDate, $endDate)->count(),
            'pendingTasks' => Task::whereNull('completed_on')->count(),
            'quotedCapacity' => $this->solarColumnSum(Estimate::query(), 'solar_capacity_kw', $startDate, $endDate),
            'installedCapacity' => $this->solarColumnSum(SolarInstallation::query(), 'solar_capacity_kw', $startDate, $endDate),
        ];
    }

    private function reportTabs(): array
    {
        return [
            'analytics' => __('app.analyticsDashboard'),
            'lead' => __('app.leadReports'),
            'sales' => __('app.salesReports'),
            'conversion' => __('app.conversionReports'),
            'loan' => __('app.loanReports'),
            'employee' => __('app.employeePerformanceReports'),
            'revenue' => __('app.revenueReports'),
            'customer' => __('app.customerReports'),
            'service' => __('app.serviceReports'),
        ];
    }

    private function reportData(string $tab, Carbon $startDate, Carbon $endDate): array
    {
        $metrics = $this->metrics($startDate, $endDate);

        return match ($tab) {
            'analytics' => [
                'cards' => [
                    ['label' => __('app.leadConversionRate'), 'value' => $this->percentage($metrics['customers'], $metrics['leads'])],
                    ['label' => __('app.salesPerformance'), 'value' => currency_format($this->amountSum(Invoice::query(), 'total', $startDate, $endDate, 'issue_date'), company()->currency_id)],
                    ['label' => __('app.monthlyRevenue'), 'value' => currency_format($this->amountSum(Payment::query(), 'amount', now($this->company->timezone)->startOfMonth(), now($this->company->timezone)->endOfDay(), 'paid_on'), company()->currency_id)],
                    ['label' => __('app.pendingTasks'), 'value' => $metrics['pendingTasks']],
                ],
                'tables' => [
                    ['title' => __('app.monthlyRevenue'), 'rows' => $this->monthlyRevenueSummary($startDate, $endDate)],
                    ['title' => __('app.salesPerformance'), 'rows' => [
                        __('app.quotations') => $metrics['estimates'],
                        __('app.invoiceValue') => currency_format($this->amountSum(Invoice::query(), 'total', $startDate, $endDate, 'issue_date'), company()->currency_id),
                        __('app.paymentReceived') => currency_format($this->amountSum(Payment::query(), 'amount', $startDate, $endDate, 'paid_on'), company()->currency_id),
                    ]],
                    ['title' => __('app.pendingActions'), 'rows' => collect($this->pendingActions())->mapWithKeys(fn ($action) => [$action['label'] => $action['count']])->toArray()],
                ],
            ],
            'sales' => [
                'cards' => [
                    ['label' => __('app.quotations'), 'value' => $metrics['estimates']],
                    ['label' => __('app.quotedCapacity'), 'value' => number_format($metrics['quotedCapacity'], 2) . ' kW'],
                    ['label' => __('app.totalQuotedValue'), 'value' => currency_format($this->amountSum(Estimate::query(), 'total', $startDate, $endDate), company()->currency_id)],
                ],
                'tables' => [
                    ['title' => __('app.quotationStatusReport'), 'rows' => $this->groupSummary(Estimate::query(), 'status', $startDate, $endDate)],
                ],
            ],
            'conversion' => [
                'cards' => [
                    ['label' => __('app.leadsToCustomers'), 'value' => $this->percentage($metrics['customers'], $metrics['leads'])],
                    ['label' => __('app.quotationToLoan'), 'value' => $this->percentage($metrics['loans'], $metrics['estimates'])],
                    ['label' => __('app.loanApprovalRate'), 'value' => $this->percentage($metrics['approvedLoans'], max($metrics['loans'], SolarLoan::count()))],
                    ['label' => __('app.installationCompletionRate'), 'value' => $this->percentage($metrics['completedInstallations'], max($metrics['installations'], SolarInstallation::count()))],
                ],
                'tables' => [
                    ['title' => __('app.conversionFunnel'), 'rows' => [
                        __('app.totalLeads') => $metrics['leads'],
                        __('app.totalCustomers') => $metrics['customers'],
                        __('app.quotations') => $metrics['estimates'],
                        __('app.loanApplications') => $metrics['loans'],
                        __('app.installationJobs') => $metrics['installations'],
                    ]],
                ],
            ],
            'loan' => [
                'cards' => [
                    ['label' => __('app.loanApplications'), 'value' => $metrics['loans']],
                    ['label' => __('app.approvedLoanAmount'), 'value' => currency_format((float) SolarLoan::whereIn('status', ['approved', 'disbursed'])->sum('approved_amount'), company()->currency_id)],
                    ['label' => __('app.requestedLoanAmount'), 'value' => currency_format($this->amountSum(SolarLoan::query(), 'requested_amount', $startDate, $endDate, 'application_date'), company()->currency_id)],
                    ['label' => __('app.loanApprovalRate'), 'value' => $this->percentage($metrics['approvedLoans'], max($metrics['loans'], SolarLoan::count()))],
                ],
                'tables' => [
                    ['title' => __('app.loanStatusReport'), 'rows' => $this->groupSummary(SolarLoan::query(), 'status', $startDate, $endDate, 'application_date')],
                    ['title' => __('app.loanDocumentStatusReport'), 'rows' => $this->groupSummary(SolarLoan::query(), 'document_status', $startDate, $endDate, 'application_date')],
                    ['title' => __('app.bankWiseLoanReport'), 'rows' => $this->groupSummary(SolarLoan::query(), 'bank_name', $startDate, $endDate, 'application_date')],
                ],
            ],
            'employee' => [
                'cards' => [
                    ['label' => __('app.pendingWorkChecklist'), 'value' => $metrics['pendingTasks']],
                    ['label' => __('app.openServiceTickets'), 'value' => $metrics['openServiceTickets']],
                    ['label' => __('app.completedTasks'), 'value' => $this->dateScoped(Task::whereNotNull('completed_on'), $startDate, $endDate)->count()],
                    ['label' => __('app.completedServiceTickets'), 'value' => $this->dateScoped(Ticket::whereIn('status', ['closed', 'resolved']), $startDate, $endDate)->count()],
                ],
                'tables' => [
                    ['title' => __('app.taskWorkTypeReport'), 'rows' => $this->groupSummary(Task::query(), 'task_work_type', $startDate, $endDate)],
                    ['title' => __('app.serviceAgentReport'), 'rows' => $this->userGroupSummary(Ticket::query(), 'agent_id', $startDate, $endDate)],
                ],
            ],
            'revenue' => [
                'cards' => [
                    ['label' => __('app.invoiceValue'), 'value' => currency_format($this->amountSum(Invoice::query(), 'total', $startDate, $endDate, 'issue_date'), company()->currency_id)],
                    ['label' => __('app.paymentReceived'), 'value' => currency_format($this->amountSum(Payment::query(), 'amount', $startDate, $endDate, 'paid_on'), company()->currency_id)],
                    ['label' => __('app.approvedLoanAmount'), 'value' => currency_format((float) SolarLoan::whereIn('status', ['approved', 'disbursed'])->sum('approved_amount'), company()->currency_id)],
                    ['label' => __('app.requestedLoanAmount'), 'value' => currency_format($this->amountSum(SolarLoan::query(), 'requested_amount', $startDate, $endDate, 'application_date'), company()->currency_id)],
                ],
                'tables' => [
                    ['title' => __('app.invoiceStatusReport'), 'rows' => $this->groupSummary(Invoice::query(), 'status', $startDate, $endDate, 'issue_date')],
                    ['title' => __('app.paymentStatusReport'), 'rows' => $this->groupSummary(Payment::query(), 'status', $startDate, $endDate, 'paid_on')],
                ],
            ],
            'customer' => [
                'cards' => [
                    ['label' => __('app.totalCustomers'), 'value' => $metrics['customers']],
                    ['label' => __('app.customerSites'), 'value' => CustomerSite::query()->count()],
                    ['label' => __('app.installationJobs'), 'value' => SolarInstallation::query()->count()],
                    ['label' => __('app.serviceTickets'), 'value' => Ticket::query()->count()],
                ],
                'tables' => [
                    ['title' => __('app.customerTypeReport'), 'rows' => $this->groupSummaryAll(ClientDetails::query(), 'customer_type')],
                    ['title' => __('app.customerCityReport'), 'rows' => $this->groupSummaryAll(ClientDetails::query(), 'city')],
                    ['title' => __('app.customerSiteSurveyReport'), 'rows' => $this->groupSummaryAll(CustomerSite::query(), 'site_survey_status')],
                    ['title' => __('app.customerInstallationReport'), 'rows' => $this->groupSummaryAll(SolarInstallation::query(), 'installation_status')],
                ],
            ],
            'service' => [
                'cards' => [
                    ['label' => __('app.serviceTickets'), 'value' => $metrics['serviceTickets']],
                    ['label' => __('app.openServiceTickets'), 'value' => $metrics['openServiceTickets']],
                    ['label' => __('app.completedServiceTickets'), 'value' => $this->dateScoped(Ticket::whereIn('status', ['closed', 'resolved']), $startDate, $endDate)->count()],
                    ['label' => __('app.warrantyCases'), 'value' => Ticket::where('warranty_status', 'in_warranty')->count()],
                ],
                'tables' => [
                    ['title' => __('app.serviceStatusReport'), 'rows' => $this->groupSummary(Ticket::query(), 'status', $startDate, $endDate)],
                    ['title' => __('app.serviceCategoryReport'), 'rows' => $this->groupSummary(Ticket::query(), 'service_category', $startDate, $endDate)],
                    ['title' => __('app.warrantyStatusReport'), 'rows' => $this->groupSummary(Ticket::query(), 'warranty_status', $startDate, $endDate)],
                ],
            ],
            default => [
                'cards' => [
                    ['label' => __('app.totalLeads'), 'value' => $metrics['leads']],
                    ['label' => __('app.totalCustomers'), 'value' => $metrics['customers']],
                    ['label' => __('app.requiredCapacity'), 'value' => number_format((float) Lead::sum('required_capacity_kw'), 2) . ' kW'],
                    ['label' => __('app.monthlyBillValue'), 'value' => currency_format((float) Lead::sum('monthly_bill_amount'), company()->currency_id)],
                ],
                'tables' => [
                    ['title' => __('app.leadFunnel'), 'rows' => $this->leadStatusSummary($startDate, $endDate)],
                    ['title' => __('app.leadPropertyTypeReport'), 'rows' => $this->groupSummary(Lead::query(), 'property_type', $startDate, $endDate)],
                    ['title' => __('app.leadRoofTypeReport'), 'rows' => $this->groupSummary(Lead::query(), 'roof_type', $startDate, $endDate)],
                ],
            ],
        };
    }

    private function leadStatusSummary(Carbon $startDate, Carbon $endDate): array
    {
        if (!Schema::hasColumn('leads', 'status_id')) {
            return [];
        }

        return $this->dateScoped(Lead::query(), $startDate, $endDate)
            ->leftJoin('lead_status', 'lead_status.id', '=', 'leads.status_id')
            ->selectRaw('COALESCE(lead_status.type, ?) as label, COUNT(*) as total', ['No Status'])
            ->groupBy('label')
            ->orderByDesc('total')
            ->pluck('total', 'label')
            ->toArray();
    }

    private function groupSummary(Builder $query, string $column, Carbon $startDate, Carbon $endDate, string $dateColumn = 'created_at'): array
    {
        if (!Schema::hasColumn($query->getModel()->getTable(), $column)) {
            return [];
        }

        return $this->dateScoped($query, $startDate, $endDate, $dateColumn)
            ->selectRaw($column . ' as label, COUNT(*) as total')
            ->groupBy($column)
            ->orderByDesc('total')
            ->pluck('total', 'label')
            ->toArray();
    }

    private function groupSummaryAll(Builder $query, string $column): array
    {
        if (!Schema::hasColumn($query->getModel()->getTable(), $column)) {
            return [];
        }

        return $query
            ->selectRaw($column . ' as label, COUNT(*) as total')
            ->groupBy($column)
            ->orderByDesc('total')
            ->pluck('total', 'label')
            ->toArray();
    }

    private function pendingActions(): array
    {
        return [
            [
                'label' => __('app.pendingLoanFollowups'),
                'count' => SolarLoan::whereNotNull('next_follow_up_date')
                    ->whereDate('next_follow_up_date', '<=', now($this->company->timezone)->toDateString())
                    ->whereNotIn('status', ['disbursed', 'rejected', 'cancelled'])
                    ->count(),
                'route' => route('solar-loans.index'),
            ],
            [
                'label' => __('app.pendingInstallations'),
                'count' => SolarInstallation::whereNotIn('installation_status', ['completed', 'cancelled'])->count(),
                'route' => route('projects.index'),
            ],
            [
                'label' => __('app.openServiceTickets'),
                'count' => Ticket::whereNotIn('status', ['closed', 'resolved'])->count(),
                'route' => route('tickets.index'),
            ],
            [
                'label' => __('app.pendingWorkChecklist'),
                'count' => Task::whereNull('completed_on')->count(),
                'route' => route('tasks.index'),
            ],
        ];
    }

    private function monthlyRevenueSummary(Carbon $startDate, Carbon $endDate): array
    {
        if (!Schema::hasColumn('payments', 'paid_on') || !Schema::hasColumn('payments', 'amount')) {
            return [];
        }

        return Payment::query()
            ->whereBetween('paid_on', [$startDate, $endDate])
            ->get(['paid_on', 'amount'])
            ->groupBy(fn ($payment) => Carbon::parse($payment->paid_on)->format('M Y'))
            ->map(fn ($payments) => currency_format((float) $payments->sum('amount'), company()->currency_id))
            ->toArray();
    }

    private function dateScoped(Builder $query, Carbon $startDate, Carbon $endDate, string $column = 'created_at'): Builder
    {
        $table = $query->getModel()->getTable();

        if (Schema::hasColumn($table, $column)) {
            $query->whereBetween($table . '.' . $column, [$startDate, $endDate]);
        }

        return $query;
    }

    private function solarColumnSum(Builder $query, string $column, Carbon $startDate, Carbon $endDate): float
    {
        if (!Schema::hasColumn($query->getModel()->getTable(), $column)) {
            return 0;
        }

        return (float) $this->dateScoped($query, $startDate, $endDate)->sum($column);
    }

    private function amountSum(Builder $query, string $column, Carbon $startDate, Carbon $endDate, string $dateColumn = 'created_at'): float
    {
        if (!Schema::hasColumn($query->getModel()->getTable(), $column)) {
            return 0;
        }

        return (float) $this->dateScoped($query, $startDate, $endDate, $dateColumn)->sum($column);
    }

    private function percentage(float|int $part, float|int $total): string
    {
        if ($total <= 0) {
            return '0%';
        }

        return number_format(($part / $total) * 100, 2) . '%';
    }

    private function userGroupSummary(Builder $query, string $userColumn, Carbon $startDate, Carbon $endDate): array
    {
        if (!Schema::hasColumn($query->getModel()->getTable(), $userColumn)) {
            return [];
        }

        $table = $query->getModel()->getTable();

        return $this->dateScoped($query, $startDate, $endDate)
            ->leftJoin('users', 'users.id', '=', $table . '.' . $userColumn)
            ->selectRaw('COALESCE(users.name, ?) as label, COUNT(*) as total', [__('app.notAvailable')])
            ->groupBy('label')
            ->orderByDesc('total')
            ->pluck('total', 'label')
            ->toArray();
    }
}
