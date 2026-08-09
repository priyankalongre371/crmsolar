<?php

namespace App\Services;

use App\Models\Deal;
use App\Models\Lead;
use App\Models\LeadAgent;
use App\Models\LeadNote;
use App\Models\LeadPipeline;
use App\Models\LeadSource;
use App\Models\LeadStatus;
use App\Models\MetaLeadLog;
use App\Models\PipelineStage;
use App\Models\SolarSetting;
use App\Models\User;
use App\Scopes\CompanyScope;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class MetaLeadService
{
    public function handleWebhookPayload(array $payload): void
    {
        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                if (($change['field'] ?? null) !== 'leadgen') {
                    continue;
                }

                $value = $change['value'] ?? [];
                $pageId = $value['page_id'] ?? $entry['id'] ?? null;
                $leadgenId = $value['leadgen_id'] ?? null;

                $log = MetaLeadLog::create([
                    'page_id' => $pageId,
                    'form_id' => $value['form_id'] ?? null,
                    'leadgen_id' => $leadgenId,
                    'status' => 'received',
                    'payload' => $change,
                ]);

                $this->processLeadgenId($leadgenId, $pageId, $log);
            }
        }
    }

    private function processLeadgenId(?string $leadgenId, ?string $pageId, MetaLeadLog $log): void
    {
        if (!$leadgenId || !$pageId) {
            $this->fail($log, 'Missing leadgen_id or page_id');
            return;
        }

        $setting = SolarSetting::withoutGlobalScope(CompanyScope::class)
            ->where('meta_page_id', $pageId)
            ->where('meta_lead_enabled', true)
            ->first();

        if (!$setting) {
            $this->fail($log, 'Meta lead setting not found or disabled');
            return;
        }

        $log->company_id = $setting->company_id;
        $log->save();

        $response = $this->fetchLead($leadgenId, $setting->meta_page_access_token);

        if (!$response['ok']) {
            $log->update([
                'status' => 'fetch_failed',
                'message' => $response['message'],
                'meta_response' => $response['body'],
            ]);
            return;
        }

        $metaLead = $response['body'];
        $mapped = $this->mapLeadFields($metaLead);

        DB::transaction(function () use ($setting, $log, $metaLead, $mapped) {
            $existingLead = $this->findDuplicateLead($setting, $mapped);

            if ($existingLead) {
                $this->appendMetaNote($existingLead, $setting, $mapped, true);
                $log->update([
                    'lead_id' => $existingLead->id,
                    'status' => 'duplicate',
                    'message' => 'Duplicate lead matched by configured duplicate rule.',
                    'meta_response' => $metaLead,
                ]);
                return;
            }

            $lead = $this->createLead($setting, $mapped);
            $this->appendMetaNote($lead, $setting, $mapped, false);

            if ($setting->meta_auto_create_deal) {
                $this->createDeal($lead, $setting, $mapped);
            }

            $setting->meta_last_lead_at = now();
            $setting->save();

            $log->update([
                'lead_id' => $lead->id,
                'status' => 'created',
                'message' => 'Lead created successfully.',
                'meta_response' => $metaLead,
            ]);
        });
    }

    private function fetchLead(string $leadgenId, ?string $accessToken): array
    {
        if (!$accessToken) {
            return ['ok' => false, 'message' => 'Page access token is missing.', 'body' => null];
        }

        $version = config('services.meta.graph_version', env('META_GRAPH_VERSION', 'v23.0'));
        $url = 'https://graph.facebook.com/' . $version . '/' . $leadgenId;

        $response = Http::timeout(20)->get($url, [
            'access_token' => $accessToken,
            'fields' => 'id,created_time,ad_id,ad_name,adset_id,adset_name,campaign_id,campaign_name,form_id,field_data',
        ]);

        if (!$response->successful()) {
            return [
                'ok' => false,
                'message' => Arr::get($response->json(), 'error.message', 'Meta API request failed.'),
                'body' => $response->json(),
            ];
        }

        return ['ok' => true, 'message' => null, 'body' => $response->json()];
    }

    private function mapLeadFields(array $metaLead): array
    {
        $fields = [];

        foreach ($metaLead['field_data'] ?? [] as $field) {
            $name = $this->normalizeKey($field['name'] ?? '');
            $fields[$name] = trim((string) Arr::first($field['values'] ?? []));
        }

        $name = $this->firstValue($fields, ['full_name', 'name', 'your_name', 'customer_name', 'first_name']);
        $email = $this->firstValue($fields, ['email', 'email_address', 'e_mail']);
        $mobile = $this->normalizePhone($this->firstValue($fields, ['phone_number', 'phone', 'mobile', 'mobile_number', 'whatsapp_number']));

        return [
            'meta' => [
                'leadgen_id' => $metaLead['id'] ?? null,
                'created_time' => $metaLead['created_time'] ?? null,
                'campaign_name' => $metaLead['campaign_name'] ?? null,
                'ad_name' => $metaLead['ad_name'] ?? null,
                'form_id' => $metaLead['form_id'] ?? null,
            ],
            'raw_fields' => $fields,
            'client_name' => $name ?: 'Meta Lead ' . ($metaLead['id'] ?? now()->timestamp),
            'client_email' => $email,
            'mobile' => $mobile,
            'city' => $this->firstValue($fields, ['city', 'location']),
            'state' => $this->firstValue($fields, ['state']),
            'postal_code' => $this->firstValue($fields, ['zip_code', 'postal_code', 'pincode']),
            'monthly_bill_amount' => $this->numberValue($this->firstValue($fields, ['monthly_bill', 'electricity_bill', 'monthly_electricity_bill', 'bill_amount'])),
            'required_capacity_kw' => $this->numberValue($this->firstValue($fields, ['solar_capacity', 'required_capacity', 'capacity_kw', 'plant_capacity'])),
            'property_type' => $this->firstValue($fields, ['property_type', 'site_type']),
            'roof_type' => $this->firstValue($fields, ['roof_type']),
            'electricity_account_no' => $this->firstValue($fields, ['electricity_account_no', 'consumer_number', 'ca_number']),
            'discom' => $this->firstValue($fields, ['discom', 'electricity_board']),
            'solar_requirement_notes' => $this->notesFromFields($fields, $metaLead),
        ];
    }

    private function createLead(SolarSetting $setting, array $mapped): Lead
    {
        $sourceId = $setting->meta_default_source_id ?: $this->metaLeadSourceId($setting->company_id);
        $statusId = LeadStatus::withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $setting->company_id)
            ->where('default', 1)
            ->value('id');
        $ownerId = $setting->meta_default_lead_owner_id ?: $this->defaultOwnerId($setting->company_id);

        return Lead::withoutEvents(function () use ($setting, $mapped, $sourceId, $statusId, $ownerId) {
            $lead = new Lead();
            $lead->company_id = $setting->company_id;
            $lead->client_name = $mapped['client_name'];
            $lead->client_email = $mapped['client_email'];
            $lead->mobile = $mapped['mobile'];
            $lead->source_id = $sourceId;
            $lead->status_id = $statusId;
            $lead->lead_owner = $ownerId;
            $lead->added_by = $ownerId;
            $lead->last_updated_by = $ownerId;
            $lead->city = $mapped['city'];
            $lead->state = $mapped['state'];
            $lead->postal_code = $mapped['postal_code'];
            $lead->monthly_bill_amount = $mapped['monthly_bill_amount'];
            $lead->required_capacity_kw = $mapped['required_capacity_kw'];
            $lead->property_type = $mapped['property_type'];
            $lead->roof_type = $mapped['roof_type'];
            $lead->site_survey_status = 'pending';
            $lead->electricity_account_no = $mapped['electricity_account_no'];
            $lead->discom = $mapped['discom'];
            $lead->solar_requirement_notes = $mapped['solar_requirement_notes'];
            $lead->save();

            return $lead;
        });
    }

    private function createDeal(Lead $lead, SolarSetting $setting, array $mapped): void
    {
        $pipeline = LeadPipeline::withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $setting->company_id)
            ->orderByDesc('default')
            ->first();

        if (!$pipeline) {
            return;
        }

        $stage = PipelineStage::withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $setting->company_id)
            ->where('lead_pipeline_id', $pipeline->id)
            ->orderByDesc('default')
            ->orderBy('priority')
            ->first();

        Deal::withoutEvents(function () use ($lead, $setting, $mapped, $pipeline, $stage) {
            $deal = new Deal();
            $deal->company_id = $setting->company_id;
            $deal->name = 'Meta Lead - ' . $lead->client_name;
            $deal->lead_id = $lead->id;
            $deal->solar_capacity_kw = $mapped['required_capacity_kw'];
            $deal->solar_notes = $mapped['solar_requirement_notes'];
            $deal->next_follow_up = 'yes';
            $deal->lead_pipeline_id = $pipeline->id;
            $deal->pipeline_stage_id = $stage?->id;
            $deal->agent_id = $this->leadAgentId($setting);
            $deal->deal_priority = 'medium';
            $deal->site_survey_required = 'yes';
            $deal->close_date = now()->addDays(15)->toDateString();
            $deal->value = 0;
            $deal->save();
        });
    }

    private function appendMetaNote(Lead $lead, SolarSetting $setting, array $mapped, bool $duplicate): void
    {
        LeadNote::withoutEvents(function () use ($lead, $setting, $mapped, $duplicate) {
            $note = new LeadNote();
            $note->lead_id = $lead->id;
            $note->title = $duplicate ? 'Duplicate Meta Lead Received' : 'Meta Lead Details';
            $note->details = nl2br(e($mapped['solar_requirement_notes']));
            $note->is_lead_show = 1;
            $note->added_by = $setting->meta_default_lead_owner_id ?: $this->defaultOwnerId($setting->company_id);
            $note->last_updated_by = $note->added_by;
            $note->save();
        });
    }

    private function findDuplicateLead(SolarSetting $setting, array $mapped): ?Lead
    {
        $rule = $setting->meta_duplicate_rule ?: 'email_or_mobile';
        $checkEmail = in_array($rule, ['email_or_mobile', 'email'], true) && $mapped['client_email'];
        $checkMobile = in_array($rule, ['email_or_mobile', 'mobile'], true) && $mapped['mobile'];

        if ($rule === 'none' || (!$checkEmail && !$checkMobile)) {
            return null;
        }

        return Lead::withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $setting->company_id)
            ->where(function ($query) use ($mapped, $checkEmail, $checkMobile) {
                if ($checkEmail) {
                    $query->orWhere('client_email', $mapped['client_email']);
                }

                if ($checkMobile) {
                    $query->orWhere('mobile', $mapped['mobile']);
                }
            })
            ->first();
    }

    private function metaLeadSourceId(int $companyId): int
    {
        $source = LeadSource::withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $companyId)
            ->where('type', 'Facebook / Instagram Lead Ads')
            ->first();

        if ($source) {
            return $source->id;
        }

        return LeadSource::withoutEvents(function () use ($companyId) {
            $source = new LeadSource();
            $source->company_id = $companyId;
            $source->type = 'Facebook / Instagram Lead Ads';
            $source->save();

            return $source->id;
        });
    }

    private function defaultOwnerId(int $companyId): ?int
    {
        return User::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('status', 'active')
            ->whereHas('roles', fn ($query) => $query->where('name', 'admin'))
            ->value('id');
    }

    private function leadAgentId(SolarSetting $setting): ?int
    {
        if (!$setting->meta_default_lead_owner_id) {
            return null;
        }

        return LeadAgent::withoutGlobalScope(CompanyScope::class)
            ->where('company_id', $setting->company_id)
            ->where('user_id', $setting->meta_default_lead_owner_id)
            ->value('id');
    }

    private function normalizeKey(string $key): string
    {
        $normalized = (string) Str::of($key)->lower()->replaceMatches('/[^a-z0-9]+/', '_');

        return trim(preg_replace('/_+/', '_', $normalized), '_');
    }

    private function firstValue(array $fields, array $keys): ?string
    {
        foreach ($keys as $key) {
            if (!empty($fields[$key])) {
                return $fields[$key];
            }
        }

        return null;
    }

    private function normalizePhone(?string $phone): ?string
    {
        if (!$phone) {
            return null;
        }

        return preg_replace('/[^\d+]/', '', $phone);
    }

    private function numberValue(?string $value): ?float
    {
        if (!$value) {
            return null;
        }

        $number = preg_replace('/[^\d.]/', '', $value);

        return $number !== '' ? (float) $number : null;
    }

    private function notesFromFields(array $fields, array $metaLead): string
    {
        $lines = [
            'Source: Facebook / Instagram Lead Ads',
            'Meta Lead ID: ' . ($metaLead['id'] ?? '--'),
        ];

        foreach (['campaign_name', 'ad_name', 'form_id'] as $metaField) {
            if (!empty($metaLead[$metaField])) {
                $lines[] = Str::headline($metaField) . ': ' . $metaLead[$metaField];
            }
        }

        foreach ($fields as $key => $value) {
            if ($value !== '') {
                $lines[] = Str::headline($key) . ': ' . $value;
            }
        }

        return implode("\n", $lines);
    }

    private function fail(MetaLeadLog $log, string $message): void
    {
        $log->update([
            'status' => 'failed',
            'message' => $message,
        ]);
    }
}
