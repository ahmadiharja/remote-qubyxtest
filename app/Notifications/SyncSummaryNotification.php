<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SyncSummaryNotification extends Notification
{
    public function __construct(public array $summary) {}

    public function via($notifiable): array { return ['mail']; }

    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject(config('app.name').' Sync Summary: '.$this->summary['workstation'].' ('.$this->summary['report_count'].' reports)')
            ->view(['html' => 'mail.sync_summary_html', 'text' => 'mail._auto_text'], [
                'summary' => $this->summary, 'autoTextHtmlView' => 'mail.sync_summary_html',
            ]);
    }
}
