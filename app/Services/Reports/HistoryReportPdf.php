<?php

namespace App\Services\Reports;

use Mpdf\Mpdf;
use Mpdf\HTMLParserMode;

/** A measured page grid shared by HTML preview and the server PDF. */
final class HistoryReportPdf
{
    public function write(Mpdf $pdf, array $report, array $document, array $options, array $viewData, string $html): void
    {
        preg_match('~<style>(.*?)</style>~s', $html, $matches);
        $css = preg_replace('~@page\s*\{[^}]*\}~', '', $matches[1] ?? '');
        $css = str_replace('page-break-inside:avoid;', '', $css);
        // Native PDF curves preserve Figma's 5pt signature corner radius.
        $css = str_replace('.rp-signature-box{border:.5pt solid #cbd5db;background:#fff}', '.rp-signature-box{border:0;background:transparent}', $css);
        $pdf->WriteHTML($css, HTMLParserMode::HEADER_CSS);
        $pdf->SetAutoPageBreak(false);
        $pdf->shrink_tables_to_fit = 1;
        $layout = HistoryReportLayout::geometry($options);
        preg_match_all('~<!-- report-sheet-start -->\s*<section[^>]*>(.*?)</section>\s*<!-- report-sheet-end -->~s', $html, $pages);
        if (count($pages[1]) !== count($document['pages'])) throw new \RuntimeException('Report page layout is incomplete.');
        $mm = fn ($pt) => $pt * HistoryReportLayout::MM_PER_PT;
        foreach ($pages[1] as $pageIndex => $page) {
            $pdf->AddPage();
            $pdf->SetFillColor(247,247,247);
            $pdf->Rect(0,0,$mm($layout['width']),$mm($layout['height']),'F');
            $pdf->SetFillColor(255,255,255);
            $pdf->Rect(0,0,$mm($layout['sidebar']),$mm($layout['height']),'F');
            $pdf->SetFont('interreport','',6.6);
            $pdf->WriteHTML($page, HTMLParserMode::HTML_BODY);
            if ($document['signature'] && $pageIndex === count($pages[1])-1) {
                $s = $layout['scale'];
                $pdf->SetDrawColor(203,213,219); $pdf->SetLineWidth($mm(.5*$s));
                $pdf->RoundedRect($mm($layout['sideX']+.25*$s),$mm($layout['signatureY']+.25*$s),$mm($layout['sideWidth']-.5*$s),$mm(70.5*$s),$mm(5*$s),'D');
            }
        }
    }
}
