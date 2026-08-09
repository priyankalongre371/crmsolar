<?php

namespace App\Http\Controllers;

use App\Http\Requests\CustomerSite\StoreCustomerSiteRequest;
use App\Http\Requests\CustomerSite\UpdateCustomerSiteRequest;
use App\Models\CustomerSite;
use App\Helper\Reply;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class CustomerSiteController extends AccountBaseController
{
    public function __construct()
    {
        parent::__construct();
        $this->pageTitle = 'app.menu.sites';
        $this->middleware(function ($request, $next) {
            return $next($request);
        });
    }

    public function index()
    {
        abort_403(!in_array(user()->permission('view_clients'), ['all', 'added', 'owned', 'both']));

        $this->sites = CustomerSite::where('company_id', company()->id)
            ->with('client')
            ->get();

        $this->view = 'clients.ajax.sites_index';

        return view('clients.show', $this->data);
    }

    public function store(StoreCustomerSiteRequest $request)
    {
        User::where('company_id', company()->id)->findOrFail($request->client_id);

        $site = CustomerSite::create(array_merge(
            Arr::only($request->validated(), [
                'client_id',
                'site_name',
                'address',
                'state',
                'city',
                'pincode',
                'gps_lat',
                'gps_lng',
                'electricity_account_no',
                'monthly_bill_amount',
                'sanctioned_load_kw',
                'required_capacity_kw',
                'roof_type',
                'site_survey_status',
                'discom',
                'solar_notes',
            ]),
            ['company_id' => company()->id]
        ));

        $sites = CustomerSite::where('client_id', $request->client_id)
            ->where('company_id', company()->id)
            ->get();

        $view = view('clients.ajax.sites_list', compact('sites'))->render();

        return Reply::successWithData(__('messages.recordSaved'), ['view' => $view]);
    }

    public function create(Request $request)
    {
        abort_403(!in_array(user()->permission('add_clients'), ['all', 'added', 'both']));

        $clientId = $request->get('client');
        $this->client = User::where('company_id', company()->id)->findOrFail($clientId);

        $html = view('clients.ajax.sites_create', $this->data)->render();

        return Reply::dataOnly(['status' => 'success', 'html' => $html, 'title' => $this->pageTitle]);
    }

    public function edit($id)
    {
        $site = CustomerSite::findOrFail($id);
        $this->authorizeSiteAction($site, 'edit_clients');
        $this->site = $site;

        $html = view('clients.ajax.sites_edit', $this->data)->render();

        return Reply::dataOnly(['status' => 'success', 'html' => $html, 'title' => $this->pageTitle]);
    }

    public function update(UpdateCustomerSiteRequest $request, $id)
    {
        $site = CustomerSite::findOrFail($id);
        $site->update($request->validated());

        $sites = CustomerSite::where('client_id', $site->client_id)
            ->where('company_id', company()->id)
            ->get();

        $view = view('clients.ajax.sites_list', compact('sites'))->render();

        return Reply::successWithData(__('messages.updateSuccess'), ['view' => $view]);
    }

    public function destroy($id)
    {
        $site = CustomerSite::findOrFail($id);
        $this->authorizeSiteAction($site, 'delete_clients');
        $clientId = $site->client_id;
        $site->delete();

        $sites = CustomerSite::where('client_id', $clientId)
            ->where('company_id', company()->id)
            ->get();

        $view = view('clients.ajax.sites_list', compact('sites'))->render();

        return Reply::successWithData(__('messages.deleteSuccess'), ['view' => $view]);
    }

    public function applyQuickAction(Request $request)
    {
        $sites = CustomerSite::whereIn('id', explode(',', $request->row_ids))->get();

        foreach ($sites as $site) {
            $this->authorizeSiteAction($site, 'delete_clients');
        }

        CustomerSite::whereIn('id', $sites->pluck('id'))->delete();

        return Reply::success(__('messages.deleteSuccess'));
    }

    private function authorizeSiteAction(CustomerSite $site, string $permissionName): void
    {
        $permission = user()->permission($permissionName);

        abort_403(!(
            $permission === 'all'
            || ($permission === 'owned' && $site->client_id == user()->id)
            || in_array($permission, ['added', 'both'])
        ));
    }
}
