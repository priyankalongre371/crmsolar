<?php

namespace App\DataTables;

use App\Helper\Common;
use App\Models\SolarLoan;
use Yajra\DataTables\Html\Button;
use Yajra\DataTables\Html\Column;

class SolarLoansDataTable extends BaseDataTable
{
    private string $editPermission;
    private string $deletePermission;

    public function __construct()
    {
        parent::__construct();
        $this->editPermission = user()->permission('edit_solar_loans');
        $this->deletePermission = user()->permission('delete_solar_loans');
    }

    public function dataTable($query)
    {
        $datatables = datatables()->eloquent($query);

        $datatables->addColumn('check', fn ($row) => $this->checkBox($row));
        $datatables->addIndexColumn();

        $datatables->editColumn('client_id', function ($row) {
            return $row->client ? view('components.client', ['user' => $row->client]) : '--';
        });

        $datatables->addColumn('bank', fn ($row) => $row->bank_name ?: '--');

        $datatables->editColumn('requested_amount', fn ($row) => $row->requested_amount ? currency_format($row->requested_amount, company()->currency_id) : '--');

        $datatables->editColumn('status', function ($row) {
            $colors = [
                'pending' => 'secondary',
                'documents_pending' => 'warning',
                'documents_submitted' => 'info',
                'under_review' => 'primary',
                'approved' => 'dark-green',
                'rejected' => 'red',
                'disbursed' => 'blue',
                'cancelled' => 'secondary',
            ];

            $color = $colors[$row->status] ?? 'secondary';

            return '<span class="badge badge-' . $color . '">' . __('app.loanStatuses.' . $row->status) . '</span>';
        });

        $datatables->editColumn('document_status', function ($row) {
            return __('app.loanDocumentStatuses.' . $row->document_status);
        });

        $datatables->editColumn('next_follow_up_date', function ($row) {
            return $row->next_follow_up_date ? $row->next_follow_up_date->translatedFormat(company()->date_format) : '--';
        });

        $datatables->addColumn('action', function ($row) {
            $action = '<div class="task_view">
                <a href="' . route('solar-loans.show', [$row->id]) . '" class="taskView openRightModal text-darkest-grey f-w-500">' . __('app.view') . '</a>
                <div class="dropdown">
                    <a class="task_view_more d-flex align-items-center justify-content-center dropdown-toggle" type="link"
                        id="dropdownMenuLink-' . $row->id . '" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                        <i class="icon-options-vertical icons"></i>
                    </a>
                    <div class="dropdown-menu dropdown-menu-right" aria-labelledby="dropdownMenuLink-' . $row->id . '" tabindex="0">';

            if (in_array($this->editPermission, ['all', 'added', 'both'])) {
                $action .= '<a class="dropdown-item openRightModal" href="' . route('solar-loans.edit', [$row->id]) . '">
                    <i class="fa fa-edit mr-2"></i>' . trans('app.edit') . '</a>';
            }

            if (in_array($this->deletePermission, ['all', 'added', 'both'])) {
                $action .= '<a class="dropdown-item delete-table-row" href="javascript:;" data-loan-id="' . $row->id . '">
                    <i class="fa fa-trash mr-2"></i>' . trans('app.delete') . '</a>';
            }

            $action .= '</div></div></div>';

            return $action;
        });

        $datatables->rawColumns(['check', 'client_id', 'status', 'action']);

        return $datatables;
    }

    public function query(SolarLoan $model)
    {
        $request = $this->request();

        $model = $model->with('client', 'project')
            ->select('solar_loans.*');

        if (!is_null($request->client_id) && $request->client_id != 'all') {
            $model->where('client_id', $request->client_id);
        }

        if (!is_null($request->status) && $request->status != 'all') {
            $model->where('status', $request->status);
        }

        if (!is_null($request->document_status) && $request->document_status != 'all') {
            $model->where('document_status', $request->document_status);
        }

        if (!is_null($request->bank) && $request->bank != 'all') {
            $model->where('bank_name', $request->bank);
        }

        if (!is_null($request->startDate) && $request->startDate != '') {
            $model->whereDate('application_date', '>=', companyToDateString($request->startDate));
        }

        if (!is_null($request->endDate) && $request->endDate != '') {
            $model->whereDate('application_date', '<=', companyToDateString($request->endDate));
        }

        if ($request->searchText != '') {
            $safeTerm = Common::safeString(request('searchText'));
            $model->where(function ($query) use ($safeTerm) {
                $query->where('application_number', 'like', '%' . $safeTerm . '%')
                    ->orWhere('bank_name', 'like', '%' . $safeTerm . '%')
                    ->orWhere('bank_reference_number', 'like', '%' . $safeTerm . '%')
                    ->orWhereHas('client', fn ($client) => $client->where('name', 'like', '%' . $safeTerm . '%'));
            });
        }

        $viewPermission = user()->permission('view_solar_loans');

        if ($viewPermission == 'added') {
            $model->where('added_by', user()->id);
        }

        if ($viewPermission == 'owned') {
            $model->where('assigned_to', user()->id);
        }

        if ($viewPermission == 'both') {
            $model->where(function ($query) {
                $query->where('assigned_to', user()->id)
                    ->orWhere('added_by', user()->id);
            });
        }

        return $model;
    }

    public function html()
    {
        $dataTable = $this->setBuilder('solar-loans-table', 6)
            ->parameters([
                'initComplete' => 'function () {
                    window.LaravelDataTables["solar-loans-table"].buttons().container()
                    .appendTo("#table-actions")
                }',
                'fnDrawCallback' => 'function() {
                    $("body").tooltip({ selector: \'[data-toggle="tooltip"]\' })
                }',
            ]);

        if (canDataTableExport()) {
            $dataTable->buttons(Button::make(['extend' => 'excel', 'text' => '<i class="fa fa-file-export"></i> ' . trans('app.exportExcel')]));
        }

        return $dataTable;
    }

    protected function getColumns()
    {
        return [
            'check' => [
                'title' => '<input type="checkbox" name="select_all_table" id="select-all-table" onclick="selectAllTable(this)">',
                'exportable' => false,
                'orderable' => false,
                'searchable' => false,
                'visible' => !in_array('client', user_roles()),
            ],
            '#' => ['data' => 'DT_RowIndex', 'orderable' => false, 'searchable' => false, 'visible' => false, 'title' => '#'],
            __('app.id') => ['data' => 'id', 'name' => 'id', 'title' => __('app.id'), 'visible' => showId()],
            __('app.customer') => ['data' => 'client_id', 'name' => 'client_id', 'title' => __('app.customer'), 'exportable' => false],
            __('app.applicationNumber') => ['data' => 'application_number', 'name' => 'application_number', 'title' => __('app.applicationNumber')],
            __('app.bank') => ['data' => 'bank', 'name' => 'bank_name', 'title' => __('app.bank')],
            __('app.loanAmount') => ['data' => 'requested_amount', 'name' => 'requested_amount', 'title' => __('app.loanAmount')],
            __('app.status') => ['data' => 'status', 'name' => 'status', 'title' => __('app.status')],
            __('app.documentStatus') => ['data' => 'document_status', 'name' => 'document_status', 'title' => __('app.documentStatus')],
            __('app.nextFollowUp') => ['data' => 'next_follow_up_date', 'name' => 'next_follow_up_date', 'title' => __('app.nextFollowUp')],
            Column::computed('action', __('app.action'))
                ->exportable(false)
                ->printable(false)
                ->orderable(false)
                ->searchable(false)
                ->addClass('text-right pr-20'),
        ];
    }
}
