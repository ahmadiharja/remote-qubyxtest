<?php

namespace App\Support;

final class ReportScore
{
    /** Some DICOM sections omit the percent suffix present in Target & Results. */
    public static function withUnit(string $name, string $value): string
    {
        if (!in_array(strtolower(trim($name)), ['gsdf deviation', 'aapm gsdf deviation', 'deviation from dicom gsdf'], true)) {
            return $value;
        }

        return preg_match('/\A(?:[≤≥<>]=?\s*)?[+-]?\d+(?:[.,]\d+)?\z/u', $value) ? $value.'%' : $value;
    }
}
