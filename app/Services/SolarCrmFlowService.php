<?php

namespace App\Services;

use App\Models\Deal;
use App\Models\DealNote;
use App\Models\Estimate;
use App\Models\Lead;
use App\Models\LeadStatus;
use App\Models\PipelineStage;
use App\Models\Proposal;

class SolarCrmFlowService
{
    public function proposalSent(Proposal $proposal): void
    {
        $proposal->loadMissing('deal.contact');
        $this->syncDeal($proposal->deal, 'proposal-sent');
        $this->syncLead($proposal->deal?->contact, 'Quotation Sent');
    }

    public function proposalAccepted(Proposal $proposal): void
    {
        $proposal->loadMissing('deal.contact');
        $this->syncDeal($proposal->deal, 'win');
        $this->syncLead($proposal->deal?->contact, 'Won / Confirmed', ['Won', 'Confirmed', 'Interested']);
    }

    public function proposalRejected(Proposal $proposal, ?string $reason = null): void
    {
        $proposal->loadMissing('deal.contact');
        $this->syncDeal($proposal->deal, 'lost', $reason ?: 'Quotation rejected by customer.');
        $this->syncLead($proposal->deal?->contact, 'Lost');
    }

    public function estimateSent(Estimate $estimate): void
    {
        $estimate->loadMissing('deal.contact');
        $lead = $estimate->deal?->contact ?: $this->leadForClient($estimate->client_id);
        $this->syncLead($lead, 'Quotation Sent');

        $this->syncDeal($estimate->deal ?: $lead?->deals()->latest()->first(), 'proposal-sent');
    }

    public function estimateAccepted(Estimate $estimate): void
    {
        $estimate->loadMissing('deal.contact');
        $lead = $estimate->deal?->contact ?: $this->leadForClient($estimate->client_id);
        $this->syncLead($lead, 'Won / Confirmed', ['Won', 'Confirmed', 'Interested']);

        $this->syncDeal($estimate->deal ?: $lead?->deals()->latest()->first(), 'win');
    }

    public function estimateDeclined(Estimate $estimate, ?string $reason = null): void
    {
        $estimate->loadMissing('deal.contact');
        $lead = $estimate->deal?->contact ?: $this->leadForClient($estimate->client_id);
        $this->syncLead($lead, 'Lost');

        $this->syncDeal($estimate->deal ?: $lead?->deals()->latest()->first(), 'lost', $reason ?: 'Quotation declined by customer.');
    }

    private function syncLead(?Lead $lead, string $statusType, array $fallbackStatusTypes = []): void
    {
        if (!$lead) {
            return;
        }

        $status = LeadStatus::where('type', $statusType)->first();

        foreach ($fallbackStatusTypes as $fallbackStatusType) {
            if ($status) {
                break;
            }

            $status = LeadStatus::where('type', $fallbackStatusType)->first();
        }

        if ($status) {
            $lead->status_id = $status->id;
            $lead->saveQuietly();
        }
    }

    private function syncDeal(?Deal $deal, string $stageSlug, ?string $reason = null): void
    {
        if (!$deal) {
            return;
        }

        $stage = PipelineStage::where('lead_pipeline_id', $deal->lead_pipeline_id)
            ->where('slug', $stageSlug)
            ->first();

        if (!$stage) {
            return;
        }

        $deal->pipeline_stage_id = $stage->id;

        if (in_array($stageSlug, ['win', 'lost'], true) && !$deal->close_date) {
            $deal->close_date = now(company()?->timezone ?: config('app.timezone'))->toDateString();
        }

        $deal->saveQuietly();

        if ($stageSlug === 'lost' && $reason) {
            DealNote::firstOrCreate(
                [
                    'deal_id' => $deal->id,
                    'title' => 'Lost Reason',
                ],
                [
                    'details' => $reason,
                ]
            );
        }
    }

    private function leadForClient(?int $clientId): ?Lead
    {
        if (!$clientId) {
            return null;
        }

        return Lead::where('client_id', $clientId)->latest()->first();
    }
}
