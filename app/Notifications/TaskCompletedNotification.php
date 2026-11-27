<?php

namespace App\Notifications;

use App\Http\Controllers\HistoriesController;
use App\Models\Alert;
use App\Models\History;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class TaskCompletedNotification extends Notification
{
    use Queueable;

    protected $history;

    public function __construct(History $history)
    {
        $this->history = $history;
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        $history = $this->history->loadMissing('display.workstation.workgroup.facility', 'syncResolution.display');
        $resultText = $history->status_text;
        $productName = config('app.name');
        $recipientName = 'Recipient';

        if ($notifiable instanceof Alert && $notifiable->user) {
            $recipientName = $notifiable->user->fullname ?: $notifiable->user->name;
        }

        $report = null;
        $payload = $this->fallbackPayload($history);

        try {
            /** @var HistoriesController $historyReports */
            $historyReports = app(HistoriesController::class);
            $report = $historyReports->generatePrintableHistoryPdfPackage($history);
            $payload = $report['payload'] ?? $payload;
        } catch (\Throwable $e) {
            logger()->error('TaskCompletedNotification PDF generation failed: ' . $e->getMessage(), [
                'history_id' => $history->id,
                'display_id' => $history->display_id,
            ]);
        }

        $displayMeta = $payload['display'] ?? [];
        $resultTone = $payload['resultTone'] ?? ((int) $history->result === 3 ? 'danger' : 'success');
        $performedDate = substr((string) ($payload['performedAt'] ?? $history->getTimeDisplay()), 0, 11);
        $subject = "{$productName} Report: {$history->name} finished as {$resultText} on {$performedDate}";
        $isInternalRecipient = $this->isInternalRecipient($notifiable, (int) optional(optional(optional($history->display)->workstation)->workgroup)->facility_id);

        $message = (new MailMessage)
            ->subject($subject)
            ->view(['html' => 'mail.task_completed_html', 'text' => 'mail._auto_text'], ['autoTextHtmlView' => 'mail.task_completed_html', 
                'history' => $history,
                'payload' => $payload,
                'recipientName' => $recipientName,
                'productName' => $productName,
                'resultText' => $resultText,
                'resultTone' => $resultTone,
                'displayMeta' => $displayMeta,
                'actionUrl' => $isInternalRecipient ? (url('/history-reports') . '?history_id=' . $history->id) : null,
                'isInternalRecipient' => $isInternalRecipient,
            ]);

        if ($report && !empty($report['bytes']) && !empty($report['filename'])) {
            $message->attachData($report['bytes'], $report['filename'], [
                'mime' => 'application/pdf',
            ]);
        }

        return $message;
    }

    private function fallbackPayload(History $history): array
    {
        $display = $history->display;
        $workstation = $display?->workstation;
        $workgroup = $workstation?->workgroup;
        $facility = $workgroup?->facility;

        return [
            'performedAt' => $history->getTimeDisplay(),
            'resultText' => $history->status_text,
            'resultTone' => (int) $history->result === 3 ? 'danger' : 'success',
            'display' => [
                'name' => $display?->treetext ?: '-',
                'workstation' => $workstation?->workstation_name ?: $workstation?->name ?: '-',
                'workgroup' => $workgroup?->name ?: '-',
                'facility' => $facility?->name ?: '-',
            ],
        ];
    }

    public function toArray($notifiable)
    {
        return [];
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
