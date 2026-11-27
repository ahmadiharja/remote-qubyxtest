<?php

namespace Tests\Unit;

use App\Services\LuminanceAssessment;
use PHPUnit\Framework\TestCase;

class LuminanceAssessmentTest extends TestCase
{
    private function report(string $target, float $measured): array
    {
        return ['steps' => [['scores' => [['name' => 'Result Max Luminance', 'limit' => $target, 'measured' => $measured.' cd/m2']]]]];
    }

    public function test_unconfigured_limits_remain_disabled_instead_of_using_a_default(): void
    {
        $report = $this->report('200 cd/m2', 100);
        $this->assertSame(['state' => 'disabled', 'status' => null], LuminanceAssessment::assess($report, null));
        $this->assertNull(LuminanceAssessment::assess($report, (object) ['luminance_limit' => null])['status']);
    }

    public function test_percent_uses_each_displays_own_numeric_target(): void
    {
        $setting = (object) ['luminance_limit' => 5, 'luminance_unit' => 'percent'];
        $twoHundred = LuminanceAssessment::assess($this->report('200 cd/m2', 180), $setting);
        $fourHundred = LuminanceAssessment::assess($this->report('400 cd/m2', 380), $setting);
        $this->assertSame(2, $twoHundred['status']);
        $this->assertSame(10.0, $twoHundred['value']);
        $this->assertSame(1, $fourHundred['status']);
        $this->assertSame(5.0, $fourHundred['value']);
        $setting->luminance_unit = 'absolute';
        $setting->luminance_limit = 20;
        $this->assertSame(1, LuminanceAssessment::assess($this->report('200 cd/m2', 180), $setting)['status']);
        $this->assertSame(1, LuminanceAssessment::assess($this->report('400 cd/m2', 380), $setting)['status']);
    }

    public function test_native_and_unavailable_targets_never_produce_a_guessed_percentage(): void
    {
        $setting = (object) ['luminance_limit' => 5, 'luminance_unit' => 'percent'];
        foreach (['native', '', '0 cd/m2', '200 fL'] as $target) {
            $result = LuminanceAssessment::assess($this->report($target, 180), $setting);
            $this->assertSame('unavailable', $result['state']);
            $this->assertNull($result['status']);
        }
    }
}
