<?php

namespace App\Notifications;

use App\Models\Company;

class SolarReminderNotification extends BaseNotification
{

    public function __construct(
        private readonly Company $targetCompany,
        private readonly string $title,
        private readonly string $body,
        private readonly string $url,
        private readonly string $type,
        private readonly int $recordId
    ) {
        $this->company = $targetCompany;
    }

    public function via($notifiable): array
    {
        $via = ['database'];

        if ($notifiable->email_notifications && $notifiable->email != '') {
            $via[] = 'mail';
        }

        return $via;
    }

    public function toMail($notifiable)
    {
        $build = parent::build($notifiable);

        $build
            ->subject($this->title . ' - ' . config('app.name'))
            ->markdown('mail.email', [
                'url' => getDomainSpecificUrl($this->url, $this->company),
                'content' => $this->body,
                'themeColor' => $this->company->header_color,
                'actionText' => __('app.view'),
                'notifiableName' => $notifiable->name
            ]);

        parent::resetLocale();

        return $build;
    }

    public function toArray($notifiable): array
    {
        return [
            'id' => $this->recordId,
            'type' => $this->type,
            'heading' => $this->title,
            'body' => $this->body,
            'url' => $this->url,
            'created_at' => now($this->company->timezone)->format('Y-m-d H:i:s'),
        ];
    }

}
