<div class="row">
    <div class="col-sm-12">
        <x-form id="save-site-document-form" method="POST" :action="route('customer-site-documents.store')">
            <input type="hidden" name="customer_site_id" value="{{ $site->id }}">

            <div class="row">
                <div class="col-lg-4 col-md-6">
                    <x-forms.select fieldId="document_type" fieldName="document_type" :fieldLabel="__('app.documentType')" fieldRequired="true">
                        <option value="electricity_bill">@lang('app.siteDocumentTypes.electricity_bill')</option>
                        <option value="aadhaar">@lang('app.siteDocumentTypes.aadhaar')</option>
                        <option value="pan">@lang('app.siteDocumentTypes.pan')</option>
                        <option value="property_document">@lang('app.siteDocumentTypes.property_document')</option>
                        <option value="installation_report">@lang('app.siteDocumentTypes.installation_report')</option>
                        <option value="warranty_certificate">@lang('app.siteDocumentTypes.warranty_certificate')</option>
                        <option value="customer_agreement">@lang('app.siteDocumentTypes.customer_agreement')</option>
                        <option value="site_survey_photo">@lang('app.siteDocumentTypes.site_survey_photo')</option>
                        <option value="other">@lang('app.siteDocumentTypes.other')</option>
                    </x-forms.select>
                </div>

                <div class="col-lg-4 col-md-6">
                    <x-forms.text :fieldLabel="__('modules.projects.fileName')" fieldName="name"
                        fieldId="site_document_name" :fieldPlaceholder="__('placeholders.name')" />
                </div>

                <div class="col-lg-4 col-md-6">
                    <x-forms.file :fieldLabel="__('modules.projects.uploadFile')" fieldName="file"
                        fieldRequired="true" fieldId="site_document_file"
                        allowedFileExtensions="txt pdf doc xls xlsx docx rtf png jpg jpeg" />
                </div>

                <div class="col-lg-12">
                    <x-forms.textarea :fieldLabel="__('app.remarks')" fieldName="remarks"
                        fieldId="site_document_remarks" :fieldPlaceholder="__('placeholders.remarks')" />
                </div>

                <div class="col-lg-12 d-flex justify-content-end">
                    <x-forms.button-primary id="save-site-document" icon="check">@lang('app.save')</x-forms.button-primary>
                </div>
            </div>
        </x-form>

        <div class="mt-4" id="site-document-list">
            @include('clients.ajax.site_documents_list', ['site' => $site])
        </div>
    </div>
</div>

<script>
    $('#save-site-document-form').off('submit').on('submit', function(e) {
        e.preventDefault();

        $.easyAjax({
            url: "{{ route('customer-site-documents.store') }}",
            container: '#save-site-document-form',
            type: 'POST',
            blockUI: true,
            buttonSelector: '#save-site-document',
            file: true,
            data: $('#save-site-document-form').serialize(),
            success: function(response) {
                if (response.status == 'success') {
                    $('#site-document-list').html(response.view);
                    $('#save-site-document-form')[0].reset();
                    $('.dropify-clear').trigger('click');
                    init('#site-document-list');
                }
            }
        });
    });

    $('#save-site-document').off('click').on('click', function(e) {
        e.preventDefault();
        $('#save-site-document-form').trigger('submit');
    });
</script>
