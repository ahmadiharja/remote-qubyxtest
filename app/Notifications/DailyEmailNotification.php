<?php

namespace App\Notifications;

use App\Exports\DailyReportExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Maatwebsite\Excel\Excel as ExcelFormat;
use Maatwebsite\Excel\Facades\Excel;

class DailyEmailNotification extends Notification
{
    use Queueable;

    private string $facilityName;
    private array $report;

    public function __construct(string $facilityName, array $report = [])
    {
        $this->facilityName = $facilityName;
        $this->report = $report;
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        $dateLabel = $this->report['date_label'] ?? now()->format('Y-m-d');
        $safeFacility = preg_replace('/[^A-Za-z0-9\-_]+/', '_', $this->facilityName) ?: 'facility';
        $excelName = 'daily_report_' . $safeFacility . '_' . str_replace([' ', '.'], ['_', ''], $dateLabel) . '.xlsx';
        $pdfName = 'daily_report_' . $safeFacility . '_' . str_replace([' ', '.'], ['_', ''], $dateLabel) . '.pdf';

        $mail = (new MailMessage)
            ->subject('Daily Facility Brief: ' . $this->facilityName . ', ' . $dateLabel)
            ->view(['html' => 'mail.daily_report_html', 'text' => 'mail._auto_text'], ['autoTextHtmlView' => 'mail.daily_report_html', 
                'facilityName' => $this->facilityName,
                'report' => $this->report,
            ]);

        $excelBinary = Excel::raw(new DailyReportExport($this->facilityName, $this->report), ExcelFormat::XLSX);
        $mail->attachData($excelBinary, $excelName, [
            'mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);

        $pdfBinary = Pdf::loadView('mail.daily_report_pdf', [
            'facilityName' => $this->facilityName,
            'report' => $this->report,
        ])->output();
        $mail->attachData($pdfBinary, $pdfName, [
            'mime' => 'application/pdf',
        ]);

        return $mail;
    }

    public function toArray($notifiable)
    {
        return [];
    }
}
