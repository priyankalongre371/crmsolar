<?php

namespace App\Http\Controllers;

use App\DataTables\DealsDataTable;
use App\DataTables\LeadContactDataTable;
use App\DataTables\LeadNotesDataTable;
use App\Enums\Salutation;
use App\Helper\Reply;
use App\Http\Requests\Admin\Employee\ImportProcessRequest;
use App\Http\Requests\Admin\Employee\ImportRequest;
use App\Http\Requests\Lead\StoreRequest;
use App\Http\Requests\Lead\UpdateRequest;
use App\Imports\LeadImport;
use App\Jobs\ImportLeadJob;
use App\Models\Deal;
use App\Models\DealFollowUp;
use App\Models\DealHistory;
use App\Models\CustomerSite;
use App\Models\Estimate;
use App\Models\LeadAgent;
use App\Models\LeadCategory;
use App\Models\Lead;
use App\Models\LeadCustomForm;
use App\Models\LeadNote;
use App\Models\LeadPipeline;
use App\Models\LeadProduct;
use App\Models\LeadSource;
use App\Models\PipelineStage;
use App\Models\LeadStatus;
use App\Models\Proposal;
use App\Models\Product;
use App\Models\User;
use App\Traits\ImportExcel;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class LeadContactController extends AccountBaseController
{

    use ImportExcel;

    public function __construct()
    {
        parent::__construct();
        $this->pageTitle = 'modules.leadContact.leadContacts';
        $this->middleware(function ($request, $next) {
            abort_403(!in_array('leads', $this->user->modules));

            return $next($request);
        });
    }

    public function index(LeadContactDataTable $dataTable)
    {
        $this->destroySession();
        $this->viewLeadPermission = $viewPermission = user()->permission('view_lead');

        abort_403(!in_array($viewPermission, ['all','added','owned','both']));

        if (!request()->ajax()) {
            $this->categories = LeadCategory::get();
            $this->sources = LeadSource::get();
            $this->statuses = LeadStatus::orderBy('priority')->get();
            $this->employees = User::allEmployees(null, 'active');
            $this->salesExecutives = $this->salesExecutives();
        }

        return $dataTable->render('lead-contact.index', $this->data);

    }

    public function show($id)
    {
        $this->leadContact = Lead::findOrFail($id)->withCustomFields();

        $this->viewPermission = user()->permission('view_lead');

        abort_403(!in_array($this->viewPermission, ['all','added','owned','both']));

        $this->pageTitle = $this->leadContact->client_name_salutation;

        $this->categories = LeadCategory::all();

        $this->leadFormFields = LeadCustomForm::with('customField')->where('status', 'active')->where('custom_fields_id', '!=', 'null')->get();

        $this->leadId = $id;

        $getCustomFieldGroupsWithFields = $this->leadContact->getCustomFieldGroupsWithFields();
        if ($getCustomFieldGroupsWithFields) {
            $this->fields = $getCustomFieldGroupsWithFields->fields;
        }

        $this->editLeadPermission = user()->permission('edit_lead');
        $this->deleteLeadPermission = user()->permission('delete_lead');

        $tab = request('tab');

        switch ($tab) {
        case 'deal':
            return $this->deals();
        case 'notes':
            return $this->notes();
        case 'timeline':
            return $this->timeline();
        default:
            $this->view = 'lead-contact.ajax.profile';
            break;
        }

        if (request()->ajax()) {
            return $this->returnAjax($this->view);
        }

        $this->activeTab = $tab ?: 'profile';

        return view('lead-contact.show', $this->data);

    }

    public function notes()
    {
        $dataTable = new LeadNotesDataTable();
        $viewPermission = user()->permission('view_deals');

        abort_403(!($viewPermission == 'all' || $viewPermission == 'added' || $viewPermission == 'both'));

        $tab = request('tab');
        $this->activeTab = $tab ?: 'profile';

        $this->view = 'lead-contact.ajax.notes';

        return $dataTable->render('lead-contact.show', $this->data);
    }

    public function timeline()
    {
        $this->activeTab = 'timeline';
        $this->timelineItems = $this->leadTimeline($this->leadContact);
        $this->view = 'lead-contact.ajax.timeline';

        if (request()->ajax()) {
            return $this->returnAjax($this->view);
        }

        return view('lead-contact.show', $this->data);
    }

    public function deals()
    {
        $viewPermission = user()->permission('view_deals');

        abort_403(!in_array($viewPermission, ['all', 'added', 'both', 'owned']));

        $tab = request('tab');
        $this->pipelines = LeadPipeline::all();

        $defaultPipeline = $this->pipelines->filter(function ($value, $key) {
            return $value->default == 1;
        })->first();

        $this->stages = PipelineStage::where('lead_pipeline_id', $defaultPipeline->id)->get();

        $this->activeTab = $tab ?: 'profile';
        $this->view = 'lead-contact.ajax.deal';
        $dataTable = new DealsDataTable();

        return $dataTable->render('lead-contact.show', $this->data);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $this->pageTitle = __('modules.leadContact.createTitle');

        $this->addPermission = user()->permission('add_lead');
        abort_403(!in_array($this->addPermission, ['all', 'added']));

        $this->employees = User::allEmployees(null, true);
        $this->salesExecutives = $this->salesExecutives();

        $defaultStatus = LeadStatus::where('default', '1')->first();
        $this->columnId = request('column_id') ?: $defaultStatus->id;

        $this->leadAgents = LeadAgent::whereHas('user', function ($q) {
            $q->where('status', 'active');
        })->with('user')->get();

        $this->leadAgentArray = $this->leadAgents->pluck('user_id')->toArray();


        if ((in_array(user()->id, $this->leadAgentArray))) {
            $this->myAgentId = $this->leadAgents->filter(function ($value, $key) {
                return $value->user_id == user()->id;
            })->first()->id;
        }

        $leadContact = new Lead();

        $getCustomField = $leadContact->getCustomFieldGroupsWithFields();

        if ($getCustomField) {
            $this->fields = $getCustomField->fields;
        }

        $this->sources = LeadSource::all();
        $this->statuses = LeadStatus::orderBy('priority')->get();
        $this->categories = LeadCategory::all();
        $this->countries = countries();
        $this->salutations = Salutation::cases();

        // To create deal from lead

        $this->leadPipelines = LeadPipeline::orderBy('default', 'DESC')->get();
        $this->leadStages = PipelineStage::all();
        $this->leadAgentArray = $this->leadAgents->pluck('user_id')->toArray();
        $this->products = Product::all();


        $this->view = 'lead-contact.ajax.create';

        if (request()->ajax()) {
            return $this->returnAjax($this->view);
        }

        return view('lead-contact.create', $this->data);

    }

    /**
     * @param StoreRequest $request
     * @return array|void
     * @throws \Froiden\RestAPI\Exceptions\RelatedResourceNotFoundException
     */
    public function store(StoreRequest $request)
    {
        $this->addPermission = user()->permission('add_lead');

        abort_403(!in_array($this->addPermission, ['all', 'added']));

        if ($message = $this->duplicateLeadMessage($request)) {
            return Reply::error($message);
        }

        $existingUser = User::select('id')
            ->whereHas('roles', function ($q) {
                $q->where('name', 'client');
            })->where('company_id', company()->id)
            ->where('email', $request->client_email)
            ->whereNotNull('email')
            ->first();

        $leadContact = new Lead();
        $defaultStatus = LeadStatus::where('default', '1')->first();
        $leadContact->company_id = company()->id;
        $leadContact->salutation = $request->salutation;
        $leadContact->client_name = $request->client_name;
        $leadContact->client_email = $request->client_email;
        $leadContact->note = trim_editor($request->note);
        $leadContact->source_id = $request->source_id;
        $leadContact->status_id = $request->status_id ?: $defaultStatus?->id;
        $leadContact->client_id = $existingUser?->id;
        $leadContact->lead_owner = $request->lead_owner;
        $leadContact->sales_executive_id = $request->sales_executive_id;
        $leadContact->company_name = $request->company_name;
        $leadContact->website = $request->website;
        $leadContact->address = $request->address;
        $leadContact->cell = $request->cell;
        $leadContact->office = $request->office;
        $leadContact->city = $request->city;
        $leadContact->state = $request->state;
        $leadContact->country = $request->country;
        $leadContact->postal_code = $request->postal_code;
        $leadContact->mobile = $request->mobile;
        $leadContact->monthly_bill_amount = $request->monthly_bill_amount;
        $leadContact->sanctioned_load_kw = $request->sanctioned_load_kw;
        $leadContact->required_capacity_kw = $request->required_capacity_kw;
        $leadContact->property_type = $request->property_type;
        $leadContact->roof_type = $request->roof_type;
        $leadContact->site_survey_status = $request->site_survey_status;
        $leadContact->electricity_account_no = $request->electricity_account_no;
        $leadContact->discom = $request->discom;
        $leadContact->solar_requirement_notes = $request->solar_requirement_notes;

        if ($request->has('create_deal') && $request->create_deal == 'on') {
            Session::put('create_deal_with_lead', true);
            Session::put('deal_name', $request->name);
        }

        $leadContact->save();

        if ($request->has('create_deal') && $request->create_deal == 'on') {
            $this->storeDeal($request, $leadContact);
        }

        if ($request->create_client != 'on') {
            $this->syncDealStageFromLeadStatus($leadContact);
        }
        $this->syncNextFollowUpFromRequest($request, $leadContact);

        // To add custom fields data
        if ($request->custom_fields_data) {
            $leadContact->updateCustomFieldData($request->custom_fields_data);
        }

        // Log search
        $this->logSearchEntry($leadContact->id, $leadContact->client_name, 'lead-contact.show', 'lead');

        if ($leadContact->client_email) {
            $this->logSearchEntry($leadContact->id, $leadContact->client_name, 'lead-contact.show', 'lead');
        }

        $redirectUrl = urldecode($request->redirect_url);

        if ($request->add_more == 'true') {
            $html = $this->create();

            return Reply::successWithData(__('messages.recordSaved'), ['html' => $html, 'add_more' => true]);
        }

        if ($redirectUrl == '') {
            $redirectUrl = route('lead-contact.index');
        }

        return Reply::successWithData(__('messages.recordSaved'), ['redirectUrl' => $redirectUrl]);

    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $this->leadContact = Lead::with('leadSource', 'category')->findOrFail($id)->withCustomFields();
        $this->deal = Deal::where('lead_id', $id)->first();

        $this->editPermission = user()->permission('edit_lead');

        abort_403(!($this->editPermission == 'all'
            || ($this->editPermission == 'added' && $this->leadContact->added_by == user()->id)
            || ($this->editPermission == 'owned' && ($this->leadContact->lead_owner == user()->id || $this->leadContact->sales_executive_id == user()->id))
            || ($this->editPermission == 'both' && ($this->leadContact->added_by == user()->id || $this->leadContact->lead_owner == user()->id || $this->leadContact->sales_executive_id == user()->id)))
        );

        $this->leadAgents = LeadAgent::with('user')->whereHas('user', function ($q) {
            $q->where('status', 'active');
        })->get();

        $getCustomFieldGroupsWithFields = $this->leadContact->getCustomFieldGroupsWithFields();
        $this->employees = User::allEmployees();
        $this->salesExecutives = $this->salesExecutives();
        $this->canManageLeadAssignment = $this->canManageLeadAssignment();

        $activeEmployees = $this->employees->filter(function ($employee) {
            return $employee->status !== 'deactive';
        });

        $selectedEmployee = $this->employees->firstWhere('id', $this->leadContact->lead_owner);

        if ($selectedEmployee && $selectedEmployee->status === 'deactive') {
            $this->employees = $activeEmployees->push($selectedEmployee);
        } else {
            $this->employees = $activeEmployees;
        }

        if ($getCustomFieldGroupsWithFields) {
            $this->fields = $getCustomFieldGroupsWithFields->fields;
        }

        $this->sources = LeadSource::all();
        $this->statuses = LeadStatus::orderBy('priority')->get();
        $this->categories = LeadCategory::all();
        $this->countries = countries();

        // To create deal from lead edit
        $this->leadPipelines = LeadPipeline::orderBy('default', 'DESC')->get();
        $this->leadStages = PipelineStage::all();
        $this->leadAgentArray = $this->leadAgents->pluck('user_id')->toArray();
        $this->products = Product::all();

        if (in_array(user()->id, $this->leadAgentArray)) {
            $this->myAgentId = $this->leadAgents->firstWhere('user_id', user()->id)?->id;
        }

        $this->pageTitle = __('modules.leadContact.updateTitle');
        $this->salutations = Salutation::cases();

        if (request()->ajax()) {
            $html = view('lead-contact.ajax.edit', $this->data)->render();

            return Reply::dataOnly(['status' => 'success', 'html' => $html, 'title' => $this->pageTitle]);
        }

        $this->view = 'lead-contact.ajax.edit';

        return view('lead-contact.create', $this->data);

    }

    /**
     * @param UpdateRequest $request
     * @param int $id
     * @return array|void
     * @throws \Froiden\RestAPI\Exceptions\RelatedResourceNotFoundException
     */
    public function update(UpdateRequest $request, $id)
    {
        $leadContact = Lead::findOrFail($id);
        $this->editPermission = user()->permission('edit_lead');

        abort_403(!($this->editPermission == 'all'
            || ($this->editPermission == 'added' && $leadContact->added_by == user()->id)
            || ($this->editPermission == 'owned' && ($leadContact->lead_owner == user()->id || $leadContact->sales_executive_id == user()->id))
            || ($this->editPermission == 'both' && ($leadContact->added_by == user()->id || $leadContact->lead_owner == user()->id || $leadContact->sales_executive_id == user()->id)))
        );

        if ($message = $this->duplicateLeadMessage($request, $leadContact->id)) {
            return Reply::error($message);
        }

        $leadContact->salutation = $request->salutation;
        $leadContact->client_name = $request->client_name;
        $leadContact->client_email = $request->client_email;
        $leadContact->note = trim_editor($request->note);
        $leadContact->source_id = $request->source_id;
        $leadContact->status_id = $request->status_id;
        if ($this->canManageLeadAssignment()) {
            $leadContact->lead_owner = $request->lead_owner ?: $leadContact->lead_owner;
            $leadContact->sales_executive_id = $request->sales_executive_id;
        }
        $leadContact->category_id = $request->category_id ?: $leadContact->category_id;
        $leadContact->company_name = $request->company_name;
        $leadContact->website = $request->website;
        $leadContact->address = $request->address;
        $leadContact->cell = $request->cell;
        $leadContact->office = $request->office;
        $leadContact->city = $request->city;
        $leadContact->state = $request->state;
        $leadContact->country = $request->country;
        $leadContact->postal_code = $request->postal_code;
        $leadContact->mobile = $request->mobile;
        $leadContact->monthly_bill_amount = $request->monthly_bill_amount;
        $leadContact->sanctioned_load_kw = $request->sanctioned_load_kw;
        $leadContact->required_capacity_kw = $request->required_capacity_kw;
        $leadContact->property_type = $request->property_type;
        $leadContact->roof_type = $request->roof_type;
        $leadContact->site_survey_status = $request->site_survey_status;
        $leadContact->electricity_account_no = $request->electricity_account_no;
        $leadContact->discom = $request->discom;
        $leadContact->solar_requirement_notes = $request->solar_requirement_notes;
        $leadContact->save();

        if ($request->has('create_deal') && $request->create_deal == 'on') {
            $existingDeal = Deal::where('lead_id', $leadContact->id)->latest()->first();

            if ($existingDeal) {
                $this->updateDealFromRequest($request, $leadContact, $existingDeal);
            }
            else {
                $this->storeDeal($request, $leadContact);
            }
        }

        if ($request->create_client != 'on') {
            $this->syncDealStageFromLeadStatus($leadContact);
        }
        $this->syncNextFollowUpFromRequest($request, $leadContact);

        $clientCreated = $request->create_client == "on" ? '1' : '0';
        Deal::where('lead_id', $leadContact->id)->update(['create_client' => $clientCreated]);

        // To add custom fields data
        if ($request->custom_fields_data) {
            $leadContact->updateCustomFieldData($request->custom_fields_data);
        }

        return Reply::successWithData(__('messages.updateSuccess'), ['redirectUrl' => route('lead-contact.index')]);

    }

    /**
     * Remove the specified resource from storage.
     *
     * @param int $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $leadContact = Lead::findOrFail($id);

        abort_403(!$this->canDeleteLead($leadContact));

        Lead::destroy($id);

        return Reply::success(__('messages.deleteSuccess'));

    }

    public function applyQuickAction(Request $request)
    {
        abort_403(user()->permission('delete_lead') != 'all');

        $leadIds = array_filter(explode(',', $request->row_ids));
        $leads = Lead::whereIn('id', $leadIds)->get();

        foreach ($leads as $lead) {
            abort_403(!$this->canDeleteLead($lead));
        }

        Lead::whereIn('id', $leads->pluck('id'))->delete();

        return Reply::success(__('messages.deleteSuccess'));
    }

    private function canDeleteLead(Lead $leadContact): bool
    {
        $deletePermission = user()->permission('delete_lead');

        return $deletePermission == 'all'
            || ($deletePermission == 'added' && $leadContact->added_by == user()->id)
            || ($deletePermission == 'owned' && ($leadContact->lead_owner == user()->id || $leadContact->sales_executive_id == user()->id))
            || ($deletePermission == 'both' && ($leadContact->added_by == user()->id || $leadContact->lead_owner == user()->id || $leadContact->sales_executive_id == user()->id));
    }

    public function importLead()
    {
        $this->pageTitle = __('app.importExcel') . ' ' . __('app.menu.lead');

        $this->addPermission = user()->permission('add_lead');
        abort_403(!in_array($this->addPermission, ['all', 'added']));

        if (request()->ajax()) {
            $html = view('leads.ajax.import', $this->data)->render();

            return Reply::dataOnly(['status' => 'success', 'html' => $html, 'title' => $this->pageTitle]);
        }

        $this->view = 'leads.ajax.import';

        return view('leads.create', $this->data);
    }

    public function importStore(ImportRequest $request)
    {
        $rvalue = $this->importFileProcess($request, LeadImport::class);

        if($rvalue == 'abort'){
            return Reply::error(__('messages.abortAction'));
        }

        $view = view('leads.ajax.import_progress', $this->data)->render();

        return Reply::successWithData(__('messages.importUploadSuccess'), ['view' => $view]);
    }

    public function importProcess(ImportProcessRequest $request)
    {
        $batch = $this->importJobProcess($request, LeadImport::class, ImportLeadJob::class);

        return Reply::successWithData(__('messages.importProcessStart'), ['batch' => $batch]);
    }

    public function destroySession(){

        if (session()->has('is_imported')) {
            session()->forget('is_imported');
        }

        if (session()->has('leads')) {
            session()->forget('leads');
        }

        if (session()->has('leads_count')) {
            session()->forget('leads_count');
        }

        if(session()->has('total_leads')) {
            session()->forget('total_leads');
        }

        if(session()->has('create_deal_with_lead')) {
            session()->forget('create_deal_with_lead');
        }

        if(session()->has('deal_name')) {
            session()->forget('deal_name');
        }

        if(session()->has('duplicate_leads')) {
            session()->forget('duplicate_leads');
        }
    }

    public function checkDuplicate(Request $request)
    {
        $type = $request->type;
        $value = $request->value;
        $leadId = $request->lead_id;

        $lead = Lead::where('company_id', company()->id)
            ->where($type, $value)
            ->when($leadId, function ($q) use ($leadId) {
                $q->where('id', '!=', $leadId);
            })
            ->first();

        if ($lead) {
            return Reply::error(__('messages.duplicateEntryFor') . ucfirst($type) . ': ' . $value);
        }

        return Reply::success(__('messages.available'));
    }

    private function duplicateLeadMessage(Request $request, ?int $ignoreId = null): ?string
    {
        foreach (['client_email', 'mobile'] as $field) {
            $value = $request->{$field};

            if (!$value) {
                continue;
            }

            $duplicate = Lead::where($field, $value)
                ->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))
                ->first();

            if ($duplicate) {
                $label = $field === 'client_email' ? 'email' : 'mobile';

                return __('messages.duplicateEntryFor') . ucfirst($label) . ': ' . $value;
            }
        }

        return null;
    }

    public function storeDeal($request, $leadContact)
    {
        $this->addPermission = user()->permission('add_deals');
        abort_403(!in_array($this->addPermission, ['all', 'added']));
        $agentId = null;

        if (!is_null($request->agent_id)) {
            $leadAgent = LeadAgent::where('user_id', $request->agent_id)->where('lead_category_id', $request->category_id)->first();
            $agentId = isset($leadAgent) ? $leadAgent->id : null;
        }

        $deal = new Deal();
        $deal->name = $request->name;
        $deal->lead_id = $leadContact->id;
        $deal->customer_site_id = $request->customer_site_id ?: $this->siteFromLead($leadContact)?->id;
        $deal->solar_capacity_kw = $request->solar_capacity_kw ?: $leadContact->required_capacity_kw;
        $deal->expected_monthly_generation = $request->expected_monthly_generation;
        $deal->deal_priority = $request->deal_priority ?: 'medium';
        $deal->site_survey_required = $request->site_survey_required ?: 'yes';
        $deal->solar_notes = $request->solar_notes ?: $leadContact->solar_requirement_notes;
        $deal->next_follow_up = 'yes';
        $deal->category_id = $request->category_id;
        $deal->deal_watcher = $request->deal_watcher;
        $deal->lead_pipeline_id = $request->pipeline;
        $deal->pipeline_stage_id = $this->stageIdForDealSave($request);
        $deal->create_client = $request->create_client == "on" ? '1' : '0';
        $deal->agent_id = $agentId;
        $deal->close_date = $request->create_client == "on"
            ? now(company()->timezone ?: config('app.timezone'))->toDateString()
            : companyToYmd($request->close_date);
        $deal->value = ($request->value) ?: 0;
        $deal->currency_id = $this->company->currency_id;
        $deal->save();

        if (!is_null($request->product_id)) {

            $products = $request->product_id;

            foreach ($products as $product) {
                $leadProduct = new LeadProduct();
                $leadProduct->deal_id = $deal->id;
                $leadProduct->product_id = $product;
                $leadProduct->save();
            }
        }
    }

    private function updateDealFromRequest($request, Lead $leadContact, Deal $deal): void
    {
        $this->addPermission = user()->permission('add_deals');
        abort_403(!in_array($this->addPermission, ['all', 'added']));

        $agentId = $deal->agent_id;

        if (!is_null($request->agent_id)) {
            $leadAgent = LeadAgent::where('user_id', $request->agent_id)->where('lead_category_id', $request->category_id)->first();
            $agentId = isset($leadAgent) ? $leadAgent->id : $agentId;
        }

        $deal->name = $request->name;
        $deal->customer_site_id = $request->customer_site_id ?: $deal->customer_site_id ?: $this->siteFromLead($leadContact)?->id;
        $deal->solar_capacity_kw = $request->solar_capacity_kw ?: $deal->solar_capacity_kw ?: $leadContact->required_capacity_kw;
        $deal->expected_monthly_generation = $request->expected_monthly_generation ?: $deal->expected_monthly_generation;
        $deal->deal_priority = $request->deal_priority ?: $deal->deal_priority ?: 'medium';
        $deal->site_survey_required = $request->site_survey_required ?: $deal->site_survey_required ?: 'yes';
        $deal->solar_notes = $request->solar_notes ?: $deal->solar_notes ?: $leadContact->solar_requirement_notes;
        $deal->category_id = $request->category_id ?: $deal->category_id;
        $deal->deal_watcher = $request->deal_watcher;
        $deal->lead_pipeline_id = $request->pipeline;
        $deal->pipeline_stage_id = $this->stageIdForDealSave($request);
        $deal->create_client = $request->create_client == "on" ? '1' : '0';
        $deal->agent_id = $agentId;
        $deal->close_date = $request->create_client == "on"
            ? now(company()->timezone ?: config('app.timezone'))->toDateString()
            : companyToYmd($request->close_date);
        $deal->value = ($request->value) ?: 0;
        $deal->currency_id = $this->company->currency_id;
        $deal->save();

        LeadProduct::where('deal_id', $deal->id)->delete();

        if (!is_null($request->product_id)) {
            foreach ($request->product_id as $product) {
                $leadProduct = new LeadProduct();
                $leadProduct->deal_id = $deal->id;
                $leadProduct->product_id = $product;
                $leadProduct->save();
            }
        }
    }

    private function siteFromLead(Lead $lead): ?CustomerSite
    {
        if (!$lead->client_id) {
            return null;
        }

        return CustomerSite::firstOrCreate(
            [
                'company_id' => $lead->company_id,
                'client_id' => $lead->client_id,
                'site_name' => $lead->company_name ?: $lead->client_name,
            ],
            [
                'address' => $lead->address,
                'state' => $lead->state,
                'city' => $lead->city,
                'pincode' => $lead->postal_code,
                'electricity_account_no' => $lead->electricity_account_no,
                'monthly_bill_amount' => $lead->monthly_bill_amount,
                'sanctioned_load_kw' => $lead->sanctioned_load_kw,
                'required_capacity_kw' => $lead->required_capacity_kw,
                'roof_type' => $lead->roof_type,
                'site_survey_status' => $lead->site_survey_status ?: 'pending',
                'discom' => $lead->discom,
                'solar_notes' => $lead->solar_requirement_notes,
            ]
        );
    }

    private function stageIdForDealSave($request): int|string|null
    {
        if ($request->create_client != 'on') {
            return $request->stage_id;
        }

        return PipelineStage::where('lead_pipeline_id', $request->pipeline)
            ->where('slug', 'win')
            ->value('id') ?: $request->stage_id;
    }

    private function syncNextFollowUpFromRequest(Request $request, Lead $lead): void
    {
        if (!$request->filled('next_follow_up_date')) {
            return;
        }

        $time = $request->filled('start_time')
            ? $request->start_time
            : Carbon::now(company()->timezone ?: config('app.timezone'))->format(company()->time_format);

        $nextFollowUpDate = Carbon::createFromFormat(
            company()->date_format . ' ' . company()->time_format,
            $request->next_follow_up_date . ' ' . $time,
            company()->timezone ?: config('app.timezone')
        )->format('Y-m-d H:i:s');

        $followUp = DealFollowUp::where('lead_id', $lead->id)
            ->whereNull('deal_id')
            ->where('status', 'pending')
            ->first() ?: new DealFollowUp();

        $followUp->lead_id = $lead->id;
        $followUp->deal_id = null;
        $followUp->next_follow_up_date = $nextFollowUpDate;
        $followUp->remark = $request->follow_up_remark ?: $this->defaultFollowUpRemark($lead);
        $followUp->send_reminder = $request->send_reminder ?: null;
        $followUp->remind_time = $request->remind_time ?: null;
        $followUp->remind_type = $request->remind_type ?: null;
        $followUp->status = 'pending';
        $followUp->save();
    }

    private function canManageLeadAssignment(): bool
    {
        $roles = user_roles();

        return in_array('admin', $roles, true) || in_array('sales-manager', $roles, true);
    }

    private function defaultFollowUpRemark(Lead $lead): string
    {
        $status = $lead->leadStatus?->type ?: __('app.status');

        return 'Next action after status: ' . $status;
    }

    private function syncDealStageFromLeadStatus(Lead $lead): void
    {
        $deal = Deal::where('lead_id', $lead->id)->latest()->first();

        if (!$deal || !$lead->status_id) {
            return;
        }

        $status = strtolower((string) $lead->leadStatus?->type);
        $stage = $this->stageForLeadStatus($deal, $status);

        if (!$stage) {
            return;
        }

        $deal->pipeline_stage_id = $stage->id;

        if (in_array($stage->slug, ['win', 'lost'], true)) {
            $deal->close_date = now(company()->timezone ?: config('app.timezone'))->toDateString();
        }

        $deal->saveQuietly();
    }

    private function stageForLeadStatus(Deal $deal, string $status): ?PipelineStage
    {
        $query = PipelineStage::where('lead_pipeline_id', $deal->lead_pipeline_id);

        $slug = match (true) {
            str_contains($status, 'not interested') || str_contains($status, 'lost') => 'lost',
            str_contains($status, 'won') || str_contains($status, 'confirmed') => 'win',
            str_contains($status, 'quotation') => 'proposal-sent',
            default => null,
        };

        if ($slug) {
            $stage = (clone $query)->where('slug', $slug)->first();

            if ($stage) {
                return $stage;
            }
        }

        return (clone $query)
            ->where(function ($stageQuery) use ($status) {
                $stageQuery->whereRaw('LOWER(name) = ?', [$status])
                    ->orWhereRaw('LOWER(slug) = ?', [str_replace(' ', '-', $status)]);
            })
            ->first();
    }

    private function salesExecutives()
    {
        return User::withoutGlobalScope(\App\Scopes\ActiveScope::class)
            ->withRole('sales-executive')
            ->join('employee_details', 'employee_details.user_id', '=', 'users.id')
            ->select('users.id', 'users.company_id', 'users.name', 'users.email', 'users.image', 'users.email_notifications', 'users.mobile', 'users.country_id', 'users.status')
            ->where('users.company_id', company()->id)
            ->where('users.status', 'active')
            ->orderBy('users.name')
            ->get();
    }

    private function leadTimeline(Lead $lead)
    {
        $dealIds = Deal::where('lead_id', $lead->id)->pluck('id');

        $items = collect([
            [
                'time' => $lead->created_at,
                'icon' => 'fa-user-plus',
                'title' => __('app.lead') . ' ' . __('app.createdOn'),
                'description' => $lead->leadSource ? __('modules.lead.source') . ': ' . $lead->leadSource->type : null,
                'actor_id' => $lead->added_by,
                'link' => route('lead-contact.show', $lead->id),
            ],
        ]);

        if ($lead->updated_at && $lead->updated_at->ne($lead->created_at)) {
            $items->push([
                'time' => $lead->updated_at,
                'icon' => 'fa-edit',
                'title' => __('app.lead') . ' ' . __('app.updatedOn'),
                'description' => $lead->lead_owner ? __('app.owner') . ': ' . optional($lead->leadOwner)->name : null,
                'actor_id' => $lead->last_updated_by,
                'link' => route('lead-contact.show', $lead->id),
            ]);
        }

        LeadNote::where('lead_id', $lead->id)
            ->latest()
            ->get()
            ->each(function (LeadNote $note) use ($items) {
                $isCallNote = ($note->note_type ?? 'note') == 'call';
                $items->push([
                    'time' => $note->created_at,
                    'icon' => $isCallNote ? 'fa-phone' : 'fa-sticky-note',
                    'title' => ($isCallNote ? __('app.call') : __('app.notes')) . ': ' . $note->title,
                    'description' => trim(strip_tags($note->details)),
                    'actor_id' => $note->added_by,
                    'link' => route('lead-notes.show', $note->id),
                    'modal' => true,
                ]);
            });

        Deal::with('leadStage')
            ->where('lead_id', $lead->id)
            ->latest()
            ->get()
            ->each(function (Deal $deal) use ($items) {
                $items->push([
                    'time' => $deal->created_at,
                    'icon' => 'fa-handshake',
                    'title' => __('modules.leadContact.deal') . ': ' . $deal->name,
                    'description' => $deal->leadStage ? __('app.status') . ': ' . $deal->leadStage->name : null,
                    'actor_id' => $deal->added_by,
                    'link' => route('deals.show', $deal->id),
                ]);
            });

        if ($dealIds->isNotEmpty()) {
            DealFollowUp::with('addedBy')
                ->whereIn('deal_id', $dealIds)
                ->latest()
                ->get()
                ->each(function (DealFollowUp $followUp) use ($items) {
                    $items->push([
                        'time' => $followUp->next_follow_up_date ?: $followUp->created_at,
                        'icon' => 'fa-calendar-check',
                        'title' => __('modules.lead.followUp') . ($followUp->status ? ' (' . ucfirst($followUp->status) . ')' : ''),
                        'description' => trim(strip_tags($followUp->remark)),
                        'actor_id' => $followUp->added_by,
                        'link' => route('deals.follow_up_edit', $followUp->id),
                        'modal' => true,
                    ]);
                });

            DealHistory::with('user', 'dealStageFrom', 'dealStageTo')
                ->whereIn('deal_id', $dealIds)
                ->latest()
                ->get()
                ->each(function (DealHistory $history) use ($items) {
                    $items->push([
                        'time' => $history->created_at,
                        'icon' => 'fa-history',
                        'title' => $this->dealHistoryTitle($history),
                        'description' => null,
                        'actor_id' => $history->created_by,
                        'actor_name' => optional($history->user)->name,
                        'link' => route('deals.show', $history->deal_id),
                    ]);
                });

            /*
            Proposal timeline entries disabled for Solar CRM flow.

            Proposal::whereIn('deal_id', $dealIds)
                ->latest()
                ->get()
                ->each(function (Proposal $proposal) use ($items) {
                    $items->push([
                        'time' => $proposal->created_at,
                        'icon' => 'fa-file-invoice',
                        'title' => __('modules.lead.proposal') . ': ' . $proposal->proposal_number,
                        'description' => __('app.status') . ': ' . ucfirst($proposal->status),
                        'actor_id' => $proposal->added_by,
                        'link' => route('proposals.show', $proposal->id),
                    ]);
                });
            */
        }

        if ($lead->client_id) {
            Estimate::where('client_id', $lead->client_id)
                ->latest()
                ->get()
                ->each(function (Estimate $estimate) use ($items) {
                    $items->push([
                        'time' => $estimate->created_at,
                        'icon' => 'fa-file-alt',
                        'title' => __('app.menu.estimates') . ': ' . $estimate->estimate_number,
                        'description' => __('app.status') . ': ' . ucfirst($estimate->status),
                        'actor_id' => $estimate->added_by,
                        'link' => route('estimates.show', $estimate->id),
                    ]);
                });
        }

        $actorIds = $items->pluck('actor_id')->filter()->unique()->values();
        $actors = User::withoutGlobalScopes()->whereIn('id', $actorIds)->get()->keyBy('id');

        return $items
            ->map(function ($item) use ($actors) {
                $item['actor_name'] = $item['actor_name'] ?? optional($actors->get($item['actor_id']))->name;
                return $item;
            })
            ->filter(fn ($item) => !empty($item['time']))
            ->sortByDesc('time')
            ->values();
    }

    private function dealHistoryTitle(DealHistory $history): string
    {
        if ($history->event_type === 'stage-updated' && $history->dealStageFrom && $history->dealStageTo) {
            return __('app.stageUpdated') . ' ' . __('app.from') . ' ' . $history->dealStageFrom->name . ' ' . __('app.to') . ' ' . $history->dealStageTo->name;
        }

        return ucwords(str_replace('-', ' ', $history->event_type));
    }

}
