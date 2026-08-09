<?php

namespace App\Http\Controllers;

use App\Helper\Files;
use App\Helper\Reply;
use App\Models\CustomerSite;
use App\Models\CustomerSiteDocument;
use Illuminate\Http\Request;

class CustomerSiteDocumentController extends AccountBaseController
{
    public function __construct()
    {
        parent::__construct();
        $this->pageTitle = 'app.siteDocuments';
    }

    public function index($siteId)
    {
        $this->site = CustomerSite::with('documents')->findOrFail($siteId);
        $this->authorizeDocumentAction($this->site, 'view_client_document');
        $html = view('clients.ajax.site_documents', $this->data)->render();

        return Reply::dataOnly([
            'status' => 'success',
            'html' => $html,
            'title' => __('app.siteDocuments'),
        ]);
    }

    public function store(Request $request)
    {
        $request->validate([
            'customer_site_id' => 'required|exists:customer_sites,id',
            'document_type' => 'required|string|in:electricity_bill,aadhaar,pan,property_document,installation_report,warranty_certificate,customer_agreement,site_survey_photo,other',
            'name' => 'nullable|string|max:255',
            'remarks' => 'nullable|string|max:1000',
            'file' => 'required|file|max:10240',
        ]);

        $site = CustomerSite::findOrFail($request->customer_site_id);
        $this->authorizeDocumentAction($site, 'add_client_document');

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

        if (!in_array($request->file->getClientMimeType(), $allowedFormats)) {
            return Reply::error(__('messages.employeeDocsAllowedFormat'));
        }

        $filename = Files::uploadLocalOrS3($request->file, CustomerSiteDocument::FILE_PATH . '/' . $site->id);

        $document = new CustomerSiteDocument();
        $document->company_id = company()->id;
        $document->customer_site_id = $site->id;
        $document->document_type = $request->document_type;
        $document->name = $request->name;
        $document->filename = $request->file->getClientOriginalName();
        $document->hashname = $filename;
        $document->size = $request->file->getSize();
        $document->remarks = $request->remarks;
        $document->save();

        $view = $this->renderList($site->id);

        return Reply::successWithData(__('messages.recordSaved'), ['view' => $view]);
    }

    public function destroy($id)
    {
        $document = CustomerSiteDocument::findOrFail($id);
        $document->load('site');
        $this->authorizeDocumentAction($document->site, 'delete_client_document');
        $siteId = $document->customer_site_id;

        Files::deleteFile($document->hashname, CustomerSiteDocument::FILE_PATH . '/' . $siteId);
        $document->delete();

        $view = $this->renderList($siteId);

        return Reply::successWithData(__('messages.deleteSuccess'), ['view' => $view]);
    }

    public function download($id)
    {
        $document = CustomerSiteDocument::whereRaw('md5(id) = ?', $id)->firstOrFail();
        $document->load('site');
        $this->authorizeDocumentAction($document->site, 'view_client_document');

        return download_local_s3($document, CustomerSiteDocument::FILE_PATH . '/' . $document->customer_site_id . '/' . $document->hashname);
    }

    private function renderList($siteId)
    {
        $this->site = CustomerSite::with('documents')->findOrFail($siteId);

        return view('clients.ajax.site_documents_list', $this->data)->render();
    }

    private function authorizeDocumentAction(?CustomerSite $site, string $permissionName): void
    {
        abort_if(!$site, 404);

        $permission = user()->permission($permissionName);

        abort_403(!(
            $permission === 'all'
            || ($permission === 'owned' && $site->client_id == user()->id)
            || in_array($permission, ['added', 'both'])
        ));
    }
}
