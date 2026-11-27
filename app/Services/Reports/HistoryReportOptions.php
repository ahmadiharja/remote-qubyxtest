<?php

namespace App\Services\Reports;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

/** Print-time preferences only. Never updates a history or a display. */
final class HistoryReportOptions
{
    public const SECTIONS = ['charts', 'measurements', 'questions', 'comments', 'signature'];

    public static function defaults(string $template = 'template2'): array
    {
        return ['template' => $template, 'paper' => 'A4',
            'orientation' => $template === 'template1' ? 'portrait' : 'landscape',
            'grid' => '2x3',
            'sections' => self::SECTIONS];
    }

    public static function fromInput(array $input): array
    {
        $values = Validator::make($input, [
            'template' => ['sometimes', 'string', Rule::in(['template1', 'template2'])],
            'paper' => ['sometimes', 'string', Rule::in(['A4', 'A3', 'Letter'])],
            'orientation' => ['sometimes', 'string', Rule::in(['portrait', 'landscape'])],
            'grid' => ['sometimes', 'string', Rule::in(array_keys(HistoryReportLayout::GRIDS))],
            'sections' => ['sometimes', 'array', 'min:1', 'max:5'],
            'sections.*' => ['string', 'distinct', Rule::in(self::SECTIONS)],
        ])->validate();
        return array_replace(self::defaults($values['template'] ?? 'template2'), $values);
    }
}
