@php
$editProjectPermission = user()->permission('edit_projects');
$installation = $project->solarInstallation;
$selectedCustomerSiteId = $selectedCustomerSiteId ?? ($installation->customer_site_id ?: ($customerSites ?? collect())->first()?->id);
$selectedCustomerSite = ($customerSites ?? collect())->firstWhere('id', $selectedCustomerSiteId);
$canManageSolarInstallation = $editProjectPermission == 'all'
    || ($editProjectPermission == 'added' && $project->added_by == user()->id)
    || ($project->project_admin == user()->id)
    || in_array('admin', user_roles());
$installation->loadMissing(['estimate.items', 'proposal.items', 'materials']);
$installationTasks = $project->tasks()->with('boardColumn')->get();
$completedInstallationTasks = $installationTasks->filter(fn ($task) => $task->boardColumn?->slug === 'completed' || $task->boardColumn?->slug === 'complete' || $task->status === 'completed')->count();
$installationTaskCount = $installationTasks->count();
$installationProgress = $installationTaskCount > 0 ? round(($completedInstallationTasks / $installationTaskCount) * 100) : 0;
$materials = $installation->materials;
$projectFiles = $project->files()->latest()->get();
$photoCount = $projectFiles->filter(fn ($file) => $file->icon === 'images')->count();
$latestFiles = $projectFiles->take(4);
$workflowStatuses = [
    'scheduled',
    'material_pending',
    'material_delivered',
    'structure_installed',
    'panel_installed',
    'inverter_installed',
    'wiring_completed',
    'testing_completed',
    'customer_confirmation_pending',
    'completed',
];
$currentWorkflowIndex = array_search($installation->installation_status, $workflowStatuses, true);
$currentWorkflowIndex = $currentWorkflowIndex === false ? 0 : $currentWorkflowIndex;
@endphp

<div class="d-lg-flex">
    <div class="w-100 py-0 py-lg-3 py-md-0">
        <div class="row mb-4">
            <div class="col-md-3 mb-3">
                <x-cards.widget :title="__('app.installationStatus')"
                    :value="__('app.installationStatuses.' . $installation->installation_status)"
                    icon="tools" />
            </div>
            <div class="col-md-3 mb-3">
                <x-cards.widget :title="__('app.customerSite')"
                    :value="$installation->customerSite?->site_name ?? ($selectedCustomerSite?->site_name ?: ($project->client?->name ?: '--'))"
                    icon="map-marker-alt" />
            </div>
            <div class="col-md-3 mb-3">
                <x-cards.widget :title="__('app.solarCapacityKw')"
                    :value="($installation->installed_capacity_kw ?: $installation->solar_capacity_kw) ? (($installation->installed_capacity_kw ?: $installation->solar_capacity_kw) . ' kW') : '--'"
                    icon="solar-panel" />
            </div>
            <div class="col-md-3 mb-3">
                <x-cards.widget :title="__('app.completionDate')"
                    :value="$installation->completion_date ? $installation->completion_date->translatedFormat(company()->date_format) : '--'"
                    icon="calendar-check" />
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-md-8 mb-3">
                <x-cards.data :title="__('app.installationOperations')">
                    <div class="d-flex flex-wrap mb-3">
                        @foreach ($workflowStatuses as $index => $status)
                            <span class="badge mr-2 mb-2 {{ $index <= $currentWorkflowIndex ? 'badge-primary' : 'badge-light' }}">
                                {{ __('app.installationStatuses.' . $status) }}
                            </span>
                        @endforeach
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <h5 class="text-lightest f-14 font-weight-normal">@lang('app.menu.tasks')</h5>
                            <p class="f-15 mb-2">{{ $completedInstallationTasks }}/{{ $installationTaskCount }} @lang('app.completed')</p>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $installationProgress }}%;"
                                    aria-valuenow="{{ $installationProgress }}" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <h5 class="text-lightest f-14 font-weight-normal">@lang('app.materialStatus')</h5>
                            <p class="f-15 mb-0">{{ __('app.materialStatuses.' . $installation->material_status) }}</p>
                        </div>
                        <div class="col-md-4 mb-3">
                            <h5 class="text-lightest f-14 font-weight-normal">@lang('app.installationPhotos')</h5>
                            <p class="f-15 mb-0">{{ $photoCount }} @lang('app.file')</p>
                        </div>
                    </div>

                </x-cards.data>
            </div>
            <div class="col-md-4 mb-3">
                <x-cards.data :title="__('app.recentFiles')">
                    <div class="mb-2">
                        <a class="btn btn-outline-secondary btn-sm" href="{{ route('projects.show', $project->id).'?tab=files' }}">
                            <i class="fa fa-upload mr-1"></i>@lang('app.upload') / @lang('app.file')
                        </a>
                    </div>
                    @forelse ($latestFiles as $file)
                        <div class="d-flex justify-content-between align-items-center border-bottom-grey py-2">
                            <div class="text-truncate pr-2">
                                <i class="fa fa-{{ $file->icon === 'images' ? 'image' : 'file' }} mr-1 text-lightest"></i>
                                <a class="text-dark-grey f-13" target="_blank" href="{{ $file->file_url }}">{{ $file->filename }}</a>
                            </div>
                            <span class="f-11 text-lightest">{{ $file->created_at->diffForHumans() }}</span>
                        </div>
                    @empty
                        <div class="text-lightest f-14 py-2">- @lang('messages.noFileUploaded') -</div>
                    @endforelse
                </x-cards.data>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-md-12">
                <x-cards.data :title="__('app.materialChecklist')">
                    <x-form id="solar-installation-materials-form">
                        @csrf
                        <div class="table-responsive">
                            <table class="table table-bordered mb-0">
                                <thead>
                                    <tr>
                                        <th>@lang('app.item')</th>
                                        <th>@lang('app.requiredQty')</th>
                                        <th>@lang('app.allocatedQty')</th>
                                        <th>@lang('app.issuedQty')</th>
                                        <th>@lang('app.returnedQty')</th>
                                        <th>@lang('app.status')</th>
                                        <th>@lang('app.note')</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($materials as $material)
                                        <tr>
                                            <td>
                                                {{ $material->item_name }}
                                                <input type="hidden" name="materials[{{ $material->id }}][id]" value="{{ $material->id }}">
                                            </td>
                                            <td>{{ rtrim(rtrim(number_format((float) $material->required_qty, 2), '0'), '.') }}</td>
                                            <td>
                                                @if ($canManageSolarInstallation)
                                                    <input type="number" min="0" step="0.01" class="form-control height-35 f-14"
                                                        name="materials[{{ $material->id }}][allocated_qty]" value="{{ $material->allocated_qty }}">
                                                @else
                                                    {{ rtrim(rtrim(number_format((float) $material->allocated_qty, 2), '0'), '.') }}
                                                @endif
                                            </td>
                                            <td>
                                                @if ($canManageSolarInstallation)
                                                    <input type="number" min="0" step="0.01" class="form-control height-35 f-14"
                                                        name="materials[{{ $material->id }}][issued_qty]" value="{{ $material->issued_qty }}">
                                                @else
                                                    {{ rtrim(rtrim(number_format((float) $material->issued_qty, 2), '0'), '.') }}
                                                @endif
                                            </td>
                                            <td>
                                                @if ($canManageSolarInstallation)
                                                    <input type="number" min="0" step="0.01" class="form-control height-35 f-14"
                                                        name="materials[{{ $material->id }}][returned_qty]" value="{{ $material->returned_qty }}">
                                                @else
                                                    {{ rtrim(rtrim(number_format((float) $material->returned_qty, 2), '0'), '.') }}
                                                @endif
                                            </td>
                                            <td>
                                                @if ($canManageSolarInstallation)
                                                    <select class="form-control select-picker" name="materials[{{ $material->id }}][status]">
                                                        @foreach (array_keys(__('app.materialStatuses')) as $status)
                                                            <option value="{{ $status }}" @selected($material->status == $status)>
                                                                {{ __('app.materialStatuses.' . $status) }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                @else
                                                    {{ __('app.materialStatuses.' . $material->status) }}
                                                @endif
                                            </td>
                                            <td>
                                                @if ($canManageSolarInstallation)
                                                    <input type="text" class="form-control height-35 f-14"
                                                        name="materials[{{ $material->id }}][notes]" value="{{ $material->notes }}">
                                                @else
                                                    {{ $material->notes ?: '--' }}
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="text-center text-lightest">@lang('messages.noRecordFound')</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        @if ($canManageSolarInstallation && $materials->isNotEmpty())
                            <div class="text-right mt-3">
                                <x-forms.button-secondary id="save-solar-installation-materials" icon="check">@lang('app.save')</x-forms.button-secondary>
                            </div>
                        @endif
                    </x-form>
                </x-cards.data>
            </div>
        </div>

        <div class="row mb-4">
            <div class="col-md-12">
                <x-cards.data :title="__('app.solarInstallation')">
                    @if ($canManageSolarInstallation)
                        <x-form id="solar-installation-form">
                            @csrf
                            <h4 class="f-16 f-w-500 mb-2">@lang('app.solarSystemDetails')</h4>
                            <div class="row">
                                <div class="col-md-6">
                                    <x-forms.select fieldId="customer_site_id" :fieldLabel="__('app.customerSite')" fieldName="customer_site_id" search="true">
                                        @if (($customerSites ?? collect())->isEmpty())
                                            <option value="">{{ $project->client?->name ? $project->client->name . ' - ' . __('messages.noRecordFound') : '--' }}</option>
                                        @else
                                            <option value="">--</option>
                                        @endif
                                        @foreach (($customerSites ?? []) as $site)
                                            <option value="{{ $site->id }}" @selected($selectedCustomerSiteId == $site->id)>
                                                {{ $site->site_name }}{{ $site->client ? ' - ' . $site->client->name : '' }}
                                            </option>
                                        @endforeach
                                    </x-forms.select>
                                </div>
                                <div class="col-md-6">
                                    <x-forms.text fieldId="installed_capacity_kw" :fieldLabel="__('app.installedCapacityKw')"
                                        fieldName="installed_capacity_kw" :fieldValue="$installation->installed_capacity_kw ?: $installation->solar_capacity_kw"
                                        fieldRequired="false" />
                                </div>
                            </div>

                            <h4 class="f-16 f-w-500 mt-4 mb-2">@lang('app.installation') @lang('app.status')</h4>
                            <div class="row">
                                <div class="col-md-6">
                                    <x-forms.select fieldId="installation_status" :fieldLabel="__('app.installationStatus')" fieldName="installation_status" fieldRequired="true">
                                        @foreach (array_keys(__('app.installationStatuses')) as $status)
                                            <option value="{{ $status }}" @selected($installation->installation_status == $status)>
                                                {{ __('app.installationStatuses.' . $status) }}
                                            </option>
                                        @endforeach
                                    </x-forms.select>
                                </div>
                                <div class="col-md-6">
                                    <x-forms.select fieldId="site_survey_status" :fieldLabel="__('app.siteSurveyStatus')" fieldName="site_survey_status">
                                        @foreach (array_keys(__('app.siteSurveyStatuses')) as $status)
                                            <option value="{{ $status }}" @selected($installation->site_survey_status == $status)>
                                                {{ __('app.siteSurveyStatuses.' . $status) }}
                                            </option>
                                        @endforeach
                                    </x-forms.select>
                                </div>
                                <div class="col-md-6">
                                    <label class="f-14 text-dark-grey mb-1">@lang('app.materialStatus')</label>
                                    <p class="f-15 mb-0">
                                        <span class="badge badge-secondary">{{ __('app.materialStatuses.' . $installation->material_status) }}</span>
                                        <small class="text-lightest">@lang('app.materialStatusAuto')</small>
                                    </p>
                                </div>
                                <div class="col-md-6">
                                    <x-forms.select fieldId="customer_confirmation_status" :fieldLabel="__('app.customerConfirmation')" fieldName="customer_confirmation_status">
                                        @foreach (array_keys(__('app.customerConfirmationStatuses')) as $status)
                                            <option value="{{ $status }}" @selected($installation->customer_confirmation_status == $status)>
                                                {{ __('app.customerConfirmationStatuses.' . $status) }}
                                            </option>
                                        @endforeach
                                    </x-forms.select>
                                </div>
                                <div class="col-md-6">
                                    <x-forms.textarea fieldId="installation_team_note" :fieldLabel="__('app.installationTeamAssignment')"
                                        fieldName="installation_team_note" :fieldValue="$installation->installation_team_note" />
                                </div>
                                <div class="col-md-6">
                                    <x-forms.textarea fieldId="photo_documentation_note" :fieldLabel="__('app.photoDocumentationNote')"
                                        fieldName="photo_documentation_note" :fieldValue="$installation->photo_documentation_note" />
                                </div>
                            </div>

                            <h4 class="f-16 f-w-500 mt-4 mb-2">@lang('app.completion')</h4>
                            <div class="row">
                                <div class="col-md-6">
                                    <x-forms.datepicker fieldId="scheduled_date" :fieldLabel="__('app.scheduledDate')" fieldName="scheduled_date"
                                        :fieldValue="$installation->scheduled_date ? $installation->scheduled_date->translatedFormat(company()->date_format) : ''"
                                        :fieldPlaceholder="__('placeholders.date')" />
                                </div>
                                <div class="col-md-6">
                                    <x-forms.datepicker fieldId="completion_date" :fieldLabel="__('app.completionDate')" fieldName="completion_date"
                                        :fieldValue="$installation->completion_date ? $installation->completion_date->translatedFormat(company()->date_format) : ''"
                                        :fieldPlaceholder="__('placeholders.date')" />
                                </div>
                                <div class="col-md-6">
                                    <x-forms.datepicker fieldId="warranty_start_date" :fieldLabel="__('app.warrantyStartDate')" fieldName="warranty_start_date"
                                        :fieldValue="$installation->warranty_start_date ? $installation->warranty_start_date->translatedFormat(company()->date_format) : ''"
                                        :fieldPlaceholder="__('placeholders.date')" />
                                </div>
                            </div>

                            <h4 class="f-16 f-w-500 mt-4 mb-2">@lang('app.warrantyDetails')</h4>
                            <div class="row">
                                <div class="col-md-6">
                                    <x-forms.number fieldId="panel_warranty_years" :fieldLabel="__('app.panelWarrantyYears')"
                                        fieldName="panel_warranty_years" :fieldValue="$installation->panel_warranty_years" fieldRequired="false" />
                                </div>
                                <div class="col-md-6">
                                    <x-forms.number fieldId="inverter_warranty_years" :fieldLabel="__('app.inverterWarrantyYears')"
                                        fieldName="inverter_warranty_years" :fieldValue="$installation->inverter_warranty_years" fieldRequired="false" />
                                </div>
                                <div class="col-md-6">
                                    <x-forms.number fieldId="installation_warranty_years" :fieldLabel="__('app.installationWarrantyYears')"
                                        fieldName="installation_warranty_years" :fieldValue="$installation->installation_warranty_years" fieldRequired="false" />
                                </div>
                            </div>

                            <h4 class="f-16 f-w-500 mt-4 mb-2">@lang('app.report')</h4>
                            <div class="row">
                                <div class="col-md-6">
                                    <x-forms.textarea fieldId="handover_notes" :fieldLabel="__('app.handoverNotes')"
                                        fieldName="handover_notes" :fieldValue="$installation->handover_notes" />
                                </div>
                                <div class="col-md-6">
                                    <x-forms.textarea fieldId="completion_report" :fieldLabel="__('app.completionReport')"
                                        fieldName="completion_report" :fieldValue="$installation->completion_report" />
                                </div>
                            </div>

                            <div class="text-right mt-3">
                                <x-forms.button-primary id="save-solar-installation" icon="check">@lang('app.save')</x-forms.button-primary>
                            </div>
                        </x-form>
                    @else
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <h5 class="text-lightest f-14 font-weight-normal">@lang('app.siteSurveyStatus')</h5>
                                <p class="f-15 mb-0">{{ __('app.siteSurveyStatuses.' . $installation->site_survey_status) }}</p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <h5 class="text-lightest f-14 font-weight-normal">@lang('app.materialStatus')</h5>
                                <p class="f-15 mb-0">{{ __('app.materialStatuses.' . $installation->material_status) }}</p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <h5 class="text-lightest f-14 font-weight-normal">@lang('app.customerConfirmation')</h5>
                                <p class="f-15 mb-0">{{ __('app.customerConfirmationStatuses.' . $installation->customer_confirmation_status) }}</p>
                            </div>
                            <div class="col-md-6 mb-3">
                                <h5 class="text-lightest f-14 font-weight-normal">@lang('app.warrantyExpiryDate')</h5>
                                <p class="f-15 mb-0">{{ $installation->warranty_expiry_date ? $installation->warranty_expiry_date->translatedFormat(company()->date_format) : '--' }}</p>
                            </div>
                            <div class="col-md-12 mb-3">
                                <h5 class="text-lightest f-14 font-weight-normal">@lang('app.installationTeamAssignment')</h5>
                                <p class="f-15 mb-0">{{ $installation->installation_team_note ?: '--' }}</p>
                            </div>
                            <div class="col-md-12 mb-3">
                                <h5 class="text-lightest f-14 font-weight-normal">@lang('app.photoDocumentationNote')</h5>
                                <p class="f-15 mb-0">{{ $installation->photo_documentation_note ?: '--' }}</p>
                            </div>
                            <div class="col-md-12 mb-3">
                                <h5 class="text-lightest f-14 font-weight-normal">@lang('app.handoverNotes')</h5>
                                <p class="f-15 mb-0">{{ $installation->handover_notes ?: '--' }}</p>
                            </div>
                            <div class="col-md-12">
                                <h5 class="text-lightest f-14 font-weight-normal">@lang('app.completionReport')</h5>
                                <p class="f-15 mb-0">{{ $installation->completion_report ?: '--' }}</p>
                            </div>
                        </div>
                    @endif
                </x-cards.data>
            </div>
        </div>
    </div>
</div>

@if ($canManageSolarInstallation)
    <script>
        $(document).ready(function() {
            datepicker('#scheduled_date', {
                position: 'bl',
                ...datepickerConfig
            });

            datepicker('#completion_date', {
                position: 'bl',
                ...datepickerConfig
            });

            datepicker('#warranty_start_date', {
                position: 'bl',
                ...datepickerConfig
            });

            $('body').off('click', '#save-solar-installation').on('click', '#save-solar-installation', function() {
                $.easyAjax({
                    url: "{{ route('solar-installations.update', $installation->id) }}",
                    type: "POST",
                    container: '#solar-installation-form',
                    blockUI: true,
                    data: $('#solar-installation-form').serialize(),
                    success: function(response) {
                        if (response.status === 'success') {
                            window.location.reload();
                        }
                    }
                });
            });

            $('body').off('click', '#save-solar-installation-materials').on('click', '#save-solar-installation-materials', function() {
                $.easyAjax({
                    url: "{{ route('solar-installations.materials.update', $installation->id) }}",
                    type: "POST",
                    container: '#solar-installation-materials-form',
                    blockUI: true,
                    data: $('#solar-installation-materials-form').serialize(),
                    success: function(response) {
                        if (response.status === 'success') {
                            window.location.reload();
                        }
                    }
                });
            });
        });
    </script>
@endif
