<?php

namespace Tests\Unit;

use App\Services\Operations\NativeHistoryTimestamp;
use DateTimeImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class NativeHistoryTimestampTest extends TestCase
{
    private function payload(string $local, ?int $timestamp = null): array
    {
        return ['time' => $timestamp ?? (new DateTimeImmutable($local.' UTC'))->getTimestamp(), 'header' => ['elements' => [
            'Software Version' => 'PerfectLum 4.1.20.r2610123',
            'Date Report Created' => str_replace('-', '.', substr($local, 0, 16)),
        ]]];
    }

    public static function zones(): array
    {
        return [
            ['Asia/Jakarta', '2026-10-18 01:00:10', '2026-10-17 18:00:10 UTC'],
            ['Asia/Kolkata', '2026-10-18 00:15:45', '2026-10-17 18:45:45 UTC'],
            ['Asia/Kathmandu', '2026-10-18 00:15:45', '2026-10-17 18:30:45 UTC'],
            ['America/New_York', '2026-10-18 01:00:10', '2026-10-18 05:00:10 UTC'],
            ['America/New_York', '2026-12-18 01:00:10', '2026-12-18 06:00:10 UTC'],
            ['Europe/Berlin', '2026-07-18 01:00:10', '2026-07-17 23:00:10 UTC'],
            ['Australia/Adelaide', '2026-10-18 01:00:10', '2026-10-17 14:30:10 UTC'],
        ];
    }

    #[DataProvider('zones')]
    public function test_corroborated_wall_clock_epoch_uses_historical_facility_offset(string $zone, string $local, string $expected): void
    {
        $payload = $this->payload($local);
        $result = (new NativeHistoryTimestamp)->resolve($payload, $zone);
        $this->assertSame((new DateTimeImmutable($expected))->getTimestamp(), $result['timestamp']);
        $this->assertSame($payload['time'], $result['client_timestamp']);
        $this->assertSame('local_wall_clock', $result['encoding']);
        $payload['time'] = $result['timestamp'];
        $this->assertSame($result['timestamp'], (new NativeHistoryTimestamp)->resolve($payload, $zone)['timestamp']);
    }

    public function test_genuine_utc_and_utc_facility_are_never_shifted(): void
    {
        $epoch = (new DateTimeImmutable('2026-10-17 18:00:10 UTC'))->getTimestamp();
        $payload = $this->payload('2026-10-18 01:00:10', $epoch);
        $this->assertSame('utc', (new NativeHistoryTimestamp)->resolve($payload, 'Asia/Jakarta')['encoding']);
        $this->assertSame($epoch, (new NativeHistoryTimestamp)->resolve($payload, 'Asia/Jakarta')['timestamp']);
        $payload = $this->payload('2026-10-18 01:00:10');
        $this->assertSame($payload['time'], (new NativeHistoryTimestamp)->resolve($payload, 'UTC')['timestamp']);
    }

    public function test_missing_invalid_or_uncorroborated_metadata_does_not_guess(): void
    {
        $original = $this->payload('2026-10-18 01:00:10');
        $cases = [];
        $p = $original; unset($p['header']); $cases[] = $p;
        $p = $original; $p['header']['elements']['Date Report Created'] = '2026.02.30 01:00'; $cases[] = $p;
        $p = $original; $p['header']['elements']['Date Report Created'] = '2026.10.19 01:00'; $cases[] = $p;
        $p = $original; $p['header']['elements']['Date Report Created'] = '2026.10.18'; $cases[] = $p;
        $p = $original; $p['header']['elements']['Software Version'] = 'Other client'; $cases[] = $p;
        foreach ($cases as $payload) {
            $this->assertSame($original['time'], (new NativeHistoryTimestamp)->resolve($payload, 'Asia/Jakarta')['timestamp']);
        }
        foreach ([null, 'not/a-timezone'] as $zone) {
            $this->assertSame($original['time'], (new NativeHistoryTimestamp)->resolve($original, $zone)['timestamp']);
        }
    }

    public function test_dst_overlap_and_gap_require_more_evidence(): void
    {
        foreach (['2026-11-01 01:30:10', '2026-03-08 02:30:10'] as $local) {
            $payload = $this->payload($local);
            $result = (new NativeHistoryTimestamp)->resolve($payload, 'America/New_York');
            $this->assertSame($payload['time'], $result['timestamp']);
            $this->assertSame('ambiguous_or_nonexistent_local_time', $result['reason']);
        }
    }

    public function test_empty_pattern_header_uses_only_verified_native_build_contract(): void
    {
        $payload = ['time' => 1792288294, 'header' => ['elements' => []]];
        foreach (['4.1.20.r2610123', '4.1.22.r2610160'] as $version) {
            $result = (new NativeHistoryTimestamp)->resolve($payload, 'Asia/Jakarta', $version);
            $this->assertSame(1792263094, $result['timestamp']);
            $this->assertSame('verified_native_build_local_clock_epoch', $result['reason']);
        }
        foreach ([null, 'unknown', '4.1.22.r9999999'] as $version) {
            $this->assertSame($payload['time'], (new NativeHistoryTimestamp)->resolve($payload, 'Asia/Jakarta', $version)['timestamp']);
        }
    }

    public function test_new_client_report_can_confirm_a_correct_utc_epoch_without_reconversion(): void
    {
        $payload = $this->payload('2026-10-18 01:51:34', 1792263094);
        $payload['header']['elements']['Software Version'] = 'PerfectLum 4.1.22.r2610160';
        $this->assertSame(1792263094, (new NativeHistoryTimestamp)->resolve($payload, 'Asia/Jakarta', '4.1.22.r2610160')['timestamp']);
    }

    public function test_chroma_report_corrects_only_a_corroborated_local_wall_clock_epoch(): void
    {
        $payload = $this->payload('2026-10-25 20:12:29');
        $payload['header']['elements']['Software Version'] = 'PerfectChroma 1.0.10.r2610123';
        $result = (new NativeHistoryTimestamp)->resolve($payload, 'Asia/Jakarta');
        $this->assertSame((new DateTimeImmutable('2026-10-25 13:12:29 UTC'))->getTimestamp(), $result['timestamp']);
        $this->assertSame('perfectchroma_report_confirms_local_clock_epoch', $result['reason']);

        $payload['time'] = $result['timestamp'];
        $this->assertSame('utc', (new NativeHistoryTimestamp)->resolve($payload, 'Asia/Jakarta')['encoding']);
        $payload['header']['elements']['Date Report Created'] = '2026.10.24 20:12';
        $this->assertSame($payload['time'], (new NativeHistoryTimestamp)->resolve($payload, 'Asia/Jakarta')['timestamp']);
    }
}
