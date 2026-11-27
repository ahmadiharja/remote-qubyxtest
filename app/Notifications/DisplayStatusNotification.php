<?php

namespace App\Notifications;

use App\Models\EmailTemplate;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DisplayStatusNotification extends Notification
{
    use Queueable;

    protected $display;
    protected $oldStatus;
    protected $newStatus;

    public function __construct($display, $oldStatus, $newStatus)
    {
        $this->display = $display;
        $this->oldStatus = $oldStatus;
        $this->newStatus = $newStatus;
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        $email = EmailTemplate::where(['name' => 'Displays', 'status' => 1])->first();
        $display = $this->display->loadMissing('workstation.workgroup.facility');
        $facility = $display->workstation?->workgroup?->facility;
        $rawErrors = json_decode((string) $display->errors, true);
        if (!is_array($rawErrors)) {
            $rawErrors = array_filter([trim((string) $display->errors)]);
        }
        $errorLines = array_values(array_filter(array_map(function ($line) {
            return trim((string) $line);
        }, $rawErrors)));
        $isFailed = (int) $this->newStatus === 2;

        $displayLabel = $display->treetext ?: ($display->serial ?: 'Display');
        $subject = 'Threshold Alert: ' . $displayLabel . ' exceeded configured limits';

        return (new MailMessage)
            ->subject($subject)
            ->view(['html' => 'mail.display_attention_html', 'text' => 'mail._auto_text'], ['autoTextHtmlView' => 'mail.display_attention_html', 
                'headline' => $isFailed ? 'Display threshold alert' : 'Display threshold status cleared',
                'subheadline' => $isFailed
                    ? 'A synchronized display exceeded one or more configured error limits.'
                    : 'A synchronized display returned within the configured error limits.',
                'displayLabel' => $displayLabel,
                'serial' => $display->serial,
                'model' => trim(($display->manufacturer ?: '') . ' ' . ($display->model ?: '')),
                'facilityName' => $facility?->name ?: '-',
                'workgroupName' => $display->workstation?->workgroup?->name ?: '-',
                'workstationName' => $display->workstation?->workstation_name ?: '-',
                'statusText' => $this->statusLabel($this->newStatus),
                'oldStatusText' => $this->statusLabel($this->oldStatus),
                'performedAt' => null,
                'detailLines' => [
                    'Status source: synchronized display status evaluation',
                    'Previous status: ' . $this->statusLabel($this->oldStatus),
                ],
                'errorLines' => $errorLines,
                'actionUrl' => \App\Support\ModalNavigation::url('display', $display->id, 'settings'),
                'actionLabel' => 'Open display',
                'statusTone' => $isFailed ? 'danger' : 'success',
                'sourceLabel' => 'Threshold evaluation',
            ]);
    }

    public function toArray($notifiable)
    {
        return [];
    }

    private function statusLabel($status): string
    {
        return ((int) $status === 2) ? 'Failed' : 'OK';
    }
}
