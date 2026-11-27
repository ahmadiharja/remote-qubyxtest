<?php

namespace App\Notifications;

use App\Models\EmailTemplate;
use App\Models\Alert;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DisplayStatusChangedNotification extends Notification
{
    use Queueable;

    protected $display;
    protected $oldStatus;
    protected $newStatus;
    protected $history;

    public function __construct($display, $oldStatus, $newStatus, $history)
    {
        $this->display = $display;
        $this->oldStatus = $oldStatus;
        $this->newStatus = $newStatus;
        $this->history = $history;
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
        $timezone = $facility?->timezone ?: config('app.timezone', 'UTC');
        $history = $this->history;
        $detailLines = [];

        if (!empty($history?->name)) {
            $detailLines[] = 'Latest assessment: ' . $history->name;
        }
        if (!empty($history?->regulation_name)) {
            $detailLines[] = 'Regulation: ' . $history->regulation_name;
        }
        if (!empty($history?->classification_name)) {
            $detailLines[] = 'Classification: ' . $history->classification_name;
        }
        if (!empty($history?->result_desc)) {
            $detailLines[] = 'Assessment result: ' . $history->result_desc;
        }

        $performedAt = null;
        if (!empty($history?->time)) {
            $performedAt = Carbon::createFromTimestampUTC((int) $history->time)
                ->setTimezone($timezone)
                ->format('d M Y H:i');
        }

        $statusText = $this->statusLabel($this->newStatus);
        $oldStatusText = $this->statusLabel($this->oldStatus);
        $isFailed = (int) $this->newStatus === 2;
        $isInternalRecipient = $this->isInternalRecipient($notifiable, (int) ($facility?->id ?? 0));

        $displayLabel = $display->treetext ?: ($display->serial ?: 'Display');
        $subject = 'Display Alert: ' . $displayLabel . ' changed from ' . $oldStatusText . ' to ' . $statusText;

        return (new MailMessage)
            ->subject($subject)
            ->view(['html' => 'mail.display_attention_html', 'text' => 'mail._auto_text'], ['autoTextHtmlView' => 'mail.display_attention_html', 
                'headline' => $isFailed ? 'Display needs attention' : 'Display recovered',
                'subheadline' => $isFailed
                    ? 'A display reported a failed assessment result and now requires review.'
                    : 'A display returned to an OK state after the latest assessment.',
                'displayLabel' => $displayLabel,
                'serial' => $display->serial,
                'model' => trim(($display->manufacturer ?: '') . ' ' . ($display->model ?: '')),
                'facilityName' => $facility?->name ?: '-',
                'workgroupName' => $display->workstation?->workgroup?->name ?: '-',
                'workstationName' => $display->workstation?->workstation_name ?: '-',
                'statusText' => $statusText,
                'oldStatusText' => $oldStatusText,
                'performedAt' => $performedAt,
                'detailLines' => $detailLines,
                'errorLines' => [],
                'actionUrl' => $isInternalRecipient ? (url('/displays-management') . '?display_id=' . $display->id) : null,
                'actionLabel' => 'Open display',
                'isInternalRecipient' => $isInternalRecipient,
                'statusTone' => $isFailed ? 'danger' : 'success',
                'sourceLabel' => 'Assessment update',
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

    private function isInternalRecipient($notifiable, ?int $facilityId): bool
    {
        if (!$facilityId) {
            return false;
        }

        $email = $notifiable instanceof Alert
            ? trim((string) $notifiable->email)
            : '';

        if ($email === '') {
            return false;
        }

        return User::query()
            ->where('email', $email)
            ->where('facility_id', $facilityId)
            ->where(function ($query) {
                $query->whereNull('status')->orWhere('status', 1);
            })
            ->exists();
    }
}
