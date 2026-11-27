<?php

namespace App\Services\Operations;

/** Parses the installed client's label|code catalog without inventing task codes. */
final class NativeSettingsCatalog
{
    public function parse(string $name, mixed $raw): array
    {
        if (!is_string($raw) || strlen($raw) > 262144 || !mb_check_encoding($raw, 'UTF-8')) {
            return ['options' => null, 'issue' => 'invalid_value'];
        }
        if ($raw === '') return ['options' => [], 'issue' => null];

        $issue = null;
        // PerfectLum 4.1.20.r2610123: missing delimiter between these exact entries.
        if ($name === 'taskName' && preg_match('/(^|\|)SMPTE US Rad\|surTG18-QC QA Test\|tqq(?=\||$)/', $raw)) {
            $raw = preg_replace('/(^|\|)SMPTE US Rad\|surTG18-QC QA Test\|tqq(?=\||$)/',
                '$1SMPTE US Rad|sur|TG18-QC QA Test|tqq', $raw);
            $issue = 'repaired_smpte_tg18_delimiter';
        }
        $parts = explode('|', $raw);
        if (count($parts) % 2 !== 0) return ['options' => null, 'issue' => 'unpaired_entry'];
        $options = [];
        for ($i = 0; $i < count($parts); $i += 2) {
            [$label, $code] = [$parts[$i], $parts[$i + 1]];
            if (trim($label) === '' || trim($code) === '') return ['options' => null, 'issue' => 'empty_entry'];
            if (array_key_exists($code, $options) && $options[$code] !== $label) {
                return ['options' => null, 'issue' => 'conflicting_code'];
            }
            $options[$code] = $label;
        }
        return ['options' => $options, 'issue' => $issue];
    }
}
