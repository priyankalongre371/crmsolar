<?php

namespace App\Http\Controllers;

use App\DataTables\SolarLoansDataTable;
use App\Helper\Files;
use App\Helper\Reply;
use App\Models\Estimate;
use App\Models\Project;
use App\Models\Proposal;
use App\Models\SolarLoan;
use App\Models\SolarLoanDocument;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class SolarLoanController extends AccountBaseController
{
    public function __construct()
    {
        parent::__construct();
        $this->pageTitle = 'app.menu.solarLoans';

        $this->middleware(function ($request, $next) {
            abort_403(!in_array('admin', user_roles()) && !in_array('clients', $this->user->modules));

            return $next($request);
        });
    }

    public function index(SolarLoansDataTable $dataTable)
    {
        abort_403(!in_array(user()->permission('view_solar_loans'), ['all', 'added', 'owned', 'both']));

        $this->clients = User::allClients(null, false);
        $this->statuses = SolarLoan::STATUSES;
        $this->documentStatuses = SolarLoan::DOCUMENT_STATUSES;
        $this->banks = SolarLoan::query()
            ->whereNotNull('bank_name')
            ->where('bank_name', '<>', '')
            ->distinct()
            ->orderBy('bank_name')
            ->pluck('bank_name');

        return $dataTable->render('solar-loans.index', $this->data);
    }

    public function create()
    {
        $this->authorizeManage('add_solar_loans');
        $this->pageTitle = __('app.addSolarLoan');
        $this->loan = new SolarLoan();
        $this->setFormData();
        $this->view = 'solar-loans.ajax.create';

        if (request()->ajax()) {
            return $this->returnAjax($this->view);
        }

        return view('solar-loans.create', $this->data);
    }

    public function store(Request $request)
    {
        $this->authorizeManage('add_solar_loans');
        $data = $this->validatedData($request);
        $data = $this->normalizeDates($request, $data);
        $data['company_id'] = company()->id;
        $data['added_by'] = user()->id;
        $data['last_updated_by'] = user()->id;
        $data['sanction_letter_received'] = $request->boolean('sanction_letter_received');

        $loan = SolarLoan::create($data);
        $this->syncDocuments($loan, $request);
        $this->refreshDocumentStatus($loan);

        return Reply::successWithData(__('messages.recordSaved'), ['redirectUrl' => route('solar-loans.index')]);
    }

    public function show(SolarLoan $solarLoan)
    {
        $this->authorizeLoanView($solarLoan);
        $this->pageTitle = __('app.solarLoan');
        $this->loan = $solarLoan->load('client', 'project', 'estimate', 'proposal', 'assignedEmployee', 'documents');
        $this->view = 'solar-loans.ajax.show';

        if (request()->ajax()) {
            return $this->returnAjax($this->view);
        }

        return view('solar-loans.create', $this->data);
    }

    public function edit(SolarLoan $solarLoan)
    {
        $this->authorizeLoanManage($solarLoan, 'edit_solar_loans');
        $this->pageTitle = __('app.editSolarLoan');
        $this->loan = $solarLoan->load('documents');
        $this->setFormData();
        $this->view = 'solar-loans.ajax.edit';

        if (request()->ajax()) {
            return $this->returnAjax($this->view);
        }

        return view('solar-loans.create', $this->data);
    }

    public function update(Request $request, SolarLoan $solarLoan)
    {
        $this->authorizeLoanManage($solarLoan, 'edit_solar_loans');
        $data = $this->validatedData($request);
        $data = $this->normalizeDates($request, $data);
        $data['last_updated_by'] = user()->id;
        $data['sanction_letter_received'] = $request->boolean('sanction_letter_received');

        $solarLoan->update($data);
        $this->syncDocuments($solarLoan, $request);
        $this->refreshDocumentStatus($solarLoan);

        return Reply::successWithData(__('messages.updateSuccess'), ['redirectUrl' => route('solar-loans.index')]);
    }

    public function destroy(SolarLoan $solarLoan)
    {
        $this->authorizeLoanManage($solarLoan, 'delete_solar_loans');
        foreach ($solarLoan->documents as $document) {
            if ($document->hashname) {
                Files::deleteFile($document->hashname, SolarLoanDocument::FILE_PATH . '/' . $solarLoan->id);
            }
        }

        $solarLoan->documents()->delete();
        $solarLoan->delete();

        return Reply::success(__('messages.deleteSuccess'));
    }

    public function downloadDocument($id)
    {
        $document = SolarLoanDocument::whereRaw('md5(id) = ?', $id)->firstOrFail();
        $document->load('loan');
        $this->authorizeLoanView($document->loan);

        abort_if(!$document->hashname, 404);

        return download_local_s3($document, SolarLoanDocument::FILE_PATH . '/' . $document->solar_loan_id . '/' . $document->hashname);
    }

    public function applyQuickAction(Request $request)
    {
        if ($request->action_type === 'delete') {
                $loans = SolarLoan::whereIn('id', explode(',', $request->row_ids))->get();

            foreach ($loans as $loan) {
                $this->authorizeLoanManage($loan, 'delete_solar_loans');
                foreach ($loan->documents as $document) {
                    if ($document->hashname) {
                        Files::deleteFile($document->hashname, SolarLoanDocument::FILE_PATH . '/' . $loan->id);
                    }
                }

                $loan->documents()->delete();
                $loan->delete();
            }

            return Reply::success(__('messages.deleteSuccess'));
        }

        return Reply::error(__('messages.selectAction'));
    }

    private function setFormData(): void
    {
        $permission = user()->permission('add_solar_loans');
        $this->clients = User::allClients(null, false, ($permission == 'all' ? 'all' : null));
        $this->projects = Project::with('client')->latest()->get();
        $this->estimates = Estimate::with('client')->latest()->get();
        $this->proposals = Proposal::with('deal')->latest()->get();
        $this->employees = User::allEmployees(null, true);
        $this->statuses = SolarLoan::STATUSES;
        $this->documentStatuses = SolarLoan::DOCUMENT_STATUSES;
        $this->purposes = SolarLoan::PURPOSES;
        $this->documentTypes = SolarLoan::DOCUMENT_TYPES;
        $this->documentItemStatuses = SolarLoanDocument::STATUSES;
    }

    private function validatedData(Request $request): array
    {
        $request->validate([
            'client_id' => 'required|integer|exists:users,id',
            'project_id' => 'nullable|integer|exists:projects,id',
            'estimate_id' => 'nullable|integer|exists:estimates,id',
            'proposal_id' => 'nullable|integer|exists:proposals,id',
            'assigned_to' => 'nullable|integer|exists:users,id',
            'application_number' => 'nullable|string|max:191',
            'application_date' => 'nullable|string',
            'loan_purpose' => 'required|in:' . implode(',', SolarLoan::PURPOSES),
            'project_amount' => 'nullable|numeric|min:0|max:999999999999.99',
            'requested_amount' => 'nullable|numeric|min:0|max:999999999999.99',
            'approved_amount' => 'nullable|numeric|min:0|max:999999999999.99',
            'down_payment' => 'nullable|numeric|min:0|max:999999999999.99',
            'bank_name' => 'nullable|string|max:191',
            'branch_name' => 'nullable|string|max:191',
            'bank_contact_person' => 'nullable|string|max:191',
            'bank_contact_phone' => 'nullable|string|max:191',
            'bank_contact_email' => 'nullable|email|max:191',
            'bank_reference_number' => 'nullable|string|max:191',
            'status' => 'required|in:' . implode(',', SolarLoan::STATUSES),
            'status_date' => 'nullable|string',
            'next_follow_up_date' => 'nullable|string',
            'approval_date' => 'nullable|string',
            'disbursement_date' => 'nullable|string',
            'document_status' => 'nullable|in:' . implode(',', SolarLoan::DOCUMENT_STATUSES),
            'tenure_months' => 'nullable|integer|min:0|max:600',
            'interest_rate' => 'nullable|numeric|min:0|max:100',
            'emi_amount' => 'nullable|numeric|min:0|max:999999999999.99',
            'emi_start_date' => 'nullable|string',
            'processing_fee' => 'nullable|numeric|min:0|max:999999999999.99',
            'subsidy_note' => 'nullable|string|max:5000',
            'rejection_reason' => 'nullable|string|max:5000',
            'remarks' => 'nullable|string|max:10000',
            'documents' => 'nullable|array',
            'documents.*.status' => 'nullable|in:' . implode(',', SolarLoanDocument::STATUSES),
            'documents.*.remarks' => 'nullable|string|max:2000',
            'documents.*.file' => 'nullable|file|max:10240',
        ]);

        return Arr::only($request->all(), [
            'client_id',
            'project_id',
            'estimate_id',
            'proposal_id',
            'assigned_to',
            'application_number',
            'loan_purpose',
            'project_amount',
            'requested_amount',
            'approved_amount',
            'down_payment',
            'bank_name',
            'branch_name',
            'bank_contact_person',
            'bank_contact_phone',
            'bank_contact_email',
            'bank_reference_number',
            'status',
            'document_status',
            'tenure_months',
            'interest_rate',
            'emi_amount',
            'processing_fee',
            'subsidy_note',
            'rejection_reason',
            'remarks',
        ]);
    }

    private function normalizeDates(Request $request, array $data): array
    {
        foreach (['application_date', 'status_date', 'next_follow_up_date', 'approval_date', 'disbursement_date', 'emi_start_date'] as $field) {
            $data[$field] = $request->{$field} ? companyToYmd($request->{$field}) : null;
        }

        if (!$data['status_date']) {
            $data['status_date'] = now(company()->timezone)->toDateString();
        }

        return $data;
    }

    private function syncDocuments(SolarLoan $loan, Request $request): void
    {
        $allowedFormats = [
            'image/jpeg',
            'image/png',
            'image/gif',
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'text/plain',
        ];

        foreach (SolarLoan::DOCUMENT_TYPES as $documentType) {
            $documentData = $request->input('documents.' . $documentType, []);
            $document = SolarLoanDocument::firstOrNew([
                'solar_loan_id' => $loan->id,
                'document_type' => $documentType,
            ]);

            $document->company_id = company()->id;
            $document->status = $documentData['status'] ?? 'pending';
            $document->remarks = $documentData['remarks'] ?? null;

            $file = $request->file('documents.' . $documentType . '.file');

            if ($file) {
                if (!in_array($file->getClientMimeType(), $allowedFormats)) {
                    abort(422, __('messages.employeeDocsAllowedFormat'));
                }

                if ($document->exists && $document->hashname) {
                    Files::deleteFile($document->hashname, SolarLoanDocument::FILE_PATH . '/' . $loan->id);
                }

                $filename = Files::uploadLocalOrS3($file, SolarLoanDocument::FILE_PATH . '/' . $loan->id);
                $document->filename = $file->getClientOriginalName();
                $document->hashname = $filename;
                $document->size = $file->getSize();
            }

            $document->save();
        }
    }

    private function refreshDocumentStatus(SolarLoan $loan): void
    {
        $statuses = $loan->documents()->pluck('status');

        $loan->document_status = match (true) {
            $statuses->contains('rejected') => 'rejected',
            $statuses->every(fn ($status) => $status === 'verified') => 'verified',
            $statuses->every(fn ($status) => in_array($status, ['received', 'verified'])) => 'submitted',
            $statuses->contains(fn ($status) => in_array($status, ['received', 'verified'])) => 'partial',
            default => 'pending',
        };

        $loan->saveQuietly();
    }

    private function authorizeManage(string $permissionName): void
    {
        abort_403(!in_array(user()->permission($permissionName), ['all', 'added', 'both']));
    }

    private function authorizeLoanView(SolarLoan $loan): void
    {
        $permission = user()->permission('view_solar_loans');

        abort_403(!(
            $permission === 'all'
            || ($permission === 'added' && $loan->added_by == user()->id)
            || ($permission === 'owned' && $loan->assigned_to == user()->id)
            || ($permission === 'both' && ($loan->assigned_to == user()->id || $loan->added_by == user()->id))
        ));
    }

    private function authorizeLoanManage(SolarLoan $loan, string $permissionName): void
    {
        $permission = user()->permission($permissionName);

        abort_403(!(
            $permission === 'all'
            || ($permission === 'added' && $loan->added_by == user()->id)
            || ($permission === 'owned' && $loan->assigned_to == user()->id)
            || ($permission === 'both' && ($loan->assigned_to == user()->id || $loan->added_by == user()->id))
        ));
    }
}
