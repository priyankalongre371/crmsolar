<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Models\SolarInstallation;
use App\Models\Ticket;
use App\Models\User;
use App\Notifications\SolarReminderNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

class SendSolarReminderAlerts extends Command
{

    protected $signature = 'send-solar-reminder-alerts';

    protected $description = 'Send solar CRM installation, service, and warranty reminder alerts';

    public function handle()
    {
        Company::active()->select(['id', 'timezone', 'date_format', 'company_name', 'header_color'])->chunk(50, function ($companies) {
            foreach ($companies as $company) {
                $admins = $this->adminUsers($company);

                if ($admins->isEmpty()) {
                    continue;
                }

                $this->sendInstallationScheduleAlerts($company, $admins);
                $this->sendServiceDueAlerts($company, $admins);
                $this->sendWarrantyExpiryAlerts($company, $admins);
            }
        });

        return Command::SUCCESS;
    }

    private function sendInstallationScheduleAlerts(Company $company, Collection $admins): void
    {
        $today = now($company->timezone)->startOfDay();

        foreach ([1, 0] as $daysAhead) {
            $targetDate = $today->copy()->addDays($daysAhead)->toDateString();

            SolarInstallation::with('project')
                ->where('company_id', $company->id)
                ->whereDate('scheduled_date', $targetDate)
                ->whereNotIn('installation_status', ['completed', 'cancelled', 'canceled'])
                ->chunk(50, function ($installations) use ($company, $admins, $daysAhead) {
                    foreach ($installations as $installation) {
                        $projectName = $installation->project?->project_name ?: __('app.project');
                        $date = $installation->scheduled_date?->format($company->date_format);
                        $title = $daysAhead === 0 ? __('app.installationDueToday') : __('app.installationDueTomorrow');
                        $body = __('app.installationScheduleAlertBody', ['project' => $projectName, 'date' => $date]);
                        $url = route('projects.show', $installation->project_id) . '?tab=installation';

                        Notification::send($admins, new SolarReminderNotification($company, $title, $body, $url, 'installation_schedule', $installation->id));
                    }
                });
        }
    }

    private function sendServiceDueAlerts(Company $company, Collection $admins): void
    {
        $today = now($company->timezone)->startOfDay();

        foreach ([1, 0] as $daysAhead) {
            $targetDate = $today->copy()->addDays($daysAhead)->toDateString();

            Ticket::with('agent')
                ->where('company_id', $company->id)
                ->whereDate('service_scheduled_at', $targetDate)
                ->where('status', '!=', 'closed')
                ->chunk(50, function ($tickets) use ($company, $admins, $daysAhead) {
                    foreach ($tickets as $ticket) {
                        $recipients = $this->mergeRecipients($admins, $ticket->agent ? collect([$ticket->agent]) : collect());
                        $ticketTitle = $ticket->subject ?: ('#' . $ticket->ticket_number);
                        $date = $ticket->service_scheduled_at?->timezone($company->timezone)->format($company->date_format);
                        $title = $daysAhead === 0 ? __('app.serviceDueToday') : __('app.serviceDueTomorrow');
                        $body = __('app.serviceDueAlertBody', ['ticket' => $ticketTitle, 'date' => $date]);
                        $url = route('tickets.show', $ticket->ticket_number);

                        Notification::send($recipients, new SolarReminderNotification($company, $title, $body, $url, 'service_due', $ticket->id));
                    }
                });
        }
    }

    private function sendWarrantyExpiryAlerts(Company $company, Collection $admins): void
    {
        $today = now($company->timezone)->startOfDay();

        foreach ([30, 15, 7, 1, 0] as $daysAhead) {
            $targetDate = $today->copy()->addDays($daysAhead)->toDateString();

            SolarInstallation::with('project')
                ->where('company_id', $company->id)
                ->whereDate('warranty_expiry_date', $targetDate)
                ->chunk(50, function ($installations) use ($company, $admins, $daysAhead) {
                    foreach ($installations as $installation) {
                        $projectName = $installation->project?->project_name ?: __('app.project');
                        $date = $installation->warranty_expiry_date?->format($company->date_format);
                        $title = $daysAhead === 0 ? __('app.warrantyExpiresToday') : __('app.warrantyExpiryAlert');
                        $body = __('app.warrantyExpiryAlertBody', ['project' => $projectName, 'date' => $date, 'days' => $daysAhead]);
                        $url = route('projects.show', $installation->project_id) . '?tab=installation';

                        Notification::send($admins, new SolarReminderNotification($company, $title, $body, $url, 'warranty_expiry', $installation->id));
                    }
                });
        }
    }

    private function adminUsers(Company $company): Collection
    {
        return User::where('company_id', $company->id)
            ->where('status', 'active')
            ->whereHas('roles', function ($query) {
                $query->where('name', 'admin');
            })
            ->get();
    }

    private function mergeRecipients(Collection ...$groups): Collection
    {
        return collect($groups)
            ->flatten()
            ->filter()
            ->unique('id')
            ->values();
    }

}
