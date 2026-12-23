<?php

namespace App\Http\Controllers;

use Mail;
use Log;
use Carbon\Carbon;
use Illuminate\Http\Request;
use App\Models\Workgroup;
use App\Models\Facility;
use App\Models\Workstation;
use App\Models\Display;
use App\Models\DisplayPreference;
use App\Models\WorkstationPreference;
use App\Models\DisplayHour;
use App\Models\ErrorLimit;
use App\Models\Alert;
use App\Mail\AlertEmail;
use App\Models\User;
use App\Models\Task;
use App\Models\ScheduleType;
use App\Services\OnceExecutionGuard;
use App\Services\Operations\PerfectLumOnceStop;
use App\Models\TaskType;
use App\Models\SettingsName;
use App\Models\History;
use App\Models\HistorySyncResolution;
use App\Models\QATask;
use App\Models\SyncDisplayMapping;
use DB;
use App\Notifications\DisplayStatusChangedNotification;
use App\Notifications\TaskCompletedNotification;
use App\Notifications\WorkspaceNotification;
use Monolog\Logger;
use Monolog\Handler\StreamHandler;
use App\Events\TreeChanged;
use App\Models\License;
use App\Services\Products\ChromaClientConnection;
use App\Services\Products\ChromaSyncPilot;
use App\Services\Products\ProductAuthorization;

define('AUTH_FAIL', 1);
define('XML_NOT_VALID', 2);
define('NO_ACTION', 3);
define('OK', 4);
define('UNDEFINED_ACTION', 5);
define('NO_WORKSTATION', 6);
define('NO_WS_GROUP', 7);
define('NO_GROUP', 8);
define('NO_SERVER_CONNECTION', 9);
define('DAMAGED_QRSP_PACKAGE', 10);
define('DELETED', 11);
define('LIMITATION_REACHED', 12);

class Synchronize extends Controller
{
    var $req_data = array();
    var $req_header = array();
    var $res_data = array();
    var $res_header = array('result' => OK);
    var $error_code = OK;
    var $action = '';
    var $facility = null; // Object Facility
    var $workstation = null; // Object Workstation
    private string $syncProduct = 'perfectlum';
    private ?ChromaSyncPilot $chromaSyncPilot = null;
    private ?User $chromaConnectionUser = null;
    private ?string $openPerfectLumSyncFrom = null;
    private bool $openPerfectLumEnrollment = false;

    private const PERFECTLUM_ONLY_QA_PREFERENCES = [
        'UsedRegulation',
        'UsedClassification',
        'UsedRegulationForLastScheduling',
        'UsedClassificationForLastScheduling',
    ];
    var $logger;


    /**
     * Index action
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
    }

    /**
     * Get server display from client_display_id
     *
     * @param  string  $client_display_id
     * @return \App\Display
     */
    private function getDisplay($client_id)
    {
        return $this->workstation->displays()
            ->where('client_id', $client_id)
            ->whereNull('deleted_at')
            ->first();
    }

    private function resolveHistoryDisplay($clientId, array $history = [])

    {

        $display = $this->getDisplay($clientId);

        if ($display) {

            return [

                'display' => $display,

                'resolution' => $this->makeHistoryResolutionMeta('exact', 'high', $clientId, $display, $history, [

                    'matched_client_id' => $display->client_id,

                ]),

            ];

        }



        $archived = $this->workstation->displays()->where('client_id', $clientId)

            ->whereNotNull('deleted_at')->orderByDesc('deleted_at')->orderByDesc('id')->first();

        if ($archived) {

            return ['display' => $archived, 'resolution' => ['mode' => 'archived_exact']];

        }



        // Never route a deleted monitor's history into the remaining monitor via a fallback.

        // Unknown IDs are left unresolved when archives exist; exact active IDs still work above.

        if ($this->workstation->displays()->whereNotNull('deleted_at')->exists()) {

            return ['display' => null, 'resolution' => ['mode' => 'archived_display_guard']];

        }



        $fallbackDisplays = $this->workstation->displays()

            ->whereNull('deleted_at')

            ->get();

        $context = $this->buildHistoryResolutionContext($clientId, $history, $fallbackDisplays);



        if ($fallbackDisplays->count() === 1) {

            $fallback = $fallbackDisplays->first();

            $this->logger->info('DEBUG: HISTORY_DISPLAY_FALLBACK ' . json_encode(array_merge($context, [

                'fallback_display_id' => $fallback->id,

                'fallback_client_id' => $fallback->client_id,

                'fallback_serial' => $fallback->serial,

                'fallback_display_name' => $fallback->display_name,

                'fallback_connected' => $fallback->connected,

            ])));



            return [

                'display' => $fallback,

                'resolution' => $this->makeHistoryResolutionMeta(

                    'single_display_fallback',

                    'medium',

                    $clientId,

                    $fallback,

                    $history,

                    ['reason' => 'workstation_has_single_display']

                ),

            ];

        }



        $taskAffinityMatch = $this->resolveHistoryDisplayByTaskAffinity($fallbackDisplays, $history);

        if ($taskAffinityMatch) {

            $this->logger->info('DEBUG: HISTORY_DISPLAY_TASK_AFFINITY_MATCH ' . json_encode(array_merge($context, [

                'matched_display_id' => $taskAffinityMatch['display']->id,

                'matched_client_id' => $taskAffinityMatch['display']->client_id,

                'matched_serial' => $taskAffinityMatch['display']->serial,

                'matched_display_name' => $taskAffinityMatch['display']->display_name,

                'matched_task_type' => $taskAffinityMatch['task_type'],

                'matched_task_ids' => $taskAffinityMatch['task_ids'],

                'score' => $taskAffinityMatch['score'],

            ])));



            return [

                'display' => $taskAffinityMatch['display'],

                'resolution' => $this->makeHistoryResolutionMeta(

                    'task_affinity',

                    $taskAffinityMatch['score'] >= 10 ? 'high' : 'medium',

                    $clientId,

                    $taskAffinityMatch['display'],

                    $history,

                    [

                        'task_type' => $taskAffinityMatch['task_type'],

                        'task_ids' => $taskAffinityMatch['task_ids'],

                        'score' => $taskAffinityMatch['score'],

                    ]

                ),

            ];

        }



        $mapped = $this->resolveHistoryDisplayByStoredMapping($fallbackDisplays, $clientId, $history);

        if ($mapped) {

            $this->logger->info('DEBUG: HISTORY_DISPLAY_MAPPING_MATCH ' . json_encode(array_merge($context, [

                'matched_display_id' => $mapped['display']->id,

                'matched_client_id' => $mapped['display']->client_id,

                'matched_serial' => $mapped['display']->serial,

                'matched_display_name' => $mapped['display']->display_name,

                'mapping_id' => $mapped['mapping']->id,

                'mapping_hit_count' => $mapped['mapping']->hit_count,

                'mapping_confidence' => $mapped['mapping']->confidence,

            ])));



            return [

                'display' => $mapped['display'],

                'resolution' => $this->makeHistoryResolutionMeta(

                    'stored_mapping',

                    $mapped['mapping']->confidence ?: 'medium',

                    $clientId,

                    $mapped['display'],

                    $history,

                    [

                        'mapping_id' => $mapped['mapping']->id,

                        'mapping_hit_count' => $mapped['mapping']->hit_count,

                    ]

                ),

            ];

        }



        $signalMatch = $this->resolveHistoryDisplayByExistingSignal($fallbackDisplays, $history);

        if ($signalMatch) {

            $this->logger->info('DEBUG: HISTORY_DISPLAY_SIGNAL_MATCH ' . json_encode(array_merge($context, [

                'matched_display_id' => $signalMatch['display']->id,

                'matched_client_id' => $signalMatch['display']->client_id,

                'matched_serial' => $signalMatch['display']->serial,

                'matched_display_name' => $signalMatch['display']->display_name,

                'matched_connected' => $signalMatch['display']->connected,

                'score' => $signalMatch['score'],

            ])));



            return [

                'display' => $signalMatch['display'],

                'resolution' => $this->makeHistoryResolutionMeta(

                    'signal_match',

                    $signalMatch['score'] >= 10 ? 'high' : 'medium',

                    $clientId,

                    $signalMatch['display'],

                    $history,

                    ['score' => $signalMatch['score']]

                ),

            ];

        }



        $this->logger->info('DEBUG: HISTORY_DISPLAY_UNRESOLVED ' . json_encode(array_merge($context, [

            'available_displays' => $fallbackDisplays->map(function ($display) {

                return [

                    'id' => $display->id,

                    'client_id' => $display->client_id,

                    'serial' => $display->serial,

                    'display_name' => $display->display_name,

                    'connected' => $display->connected,

                ];

            })->values()->all(),

        ])));



        return [

            'display' => null,

            'resolution' => $this->makeHistoryResolutionMeta(

                'unresolved',

                'low',

                $clientId,

                null,

                $history,

                ['available_display_count' => $fallbackDisplays->count()]

            ),

        ];

    }

    private function buildHistoryResolutionContext($clientId, array $history, $displays)
    {
        return [
            'workstation_id' => $this->workstation?->id,
            'workstation_name' => $this->workstation?->workstation_name,
            'workstation_key' => $this->workstation?->workstation_key,
            'requested_client_id' => (string) $clientId,
            'display_count' => $displays->count(),
            'history_name' => $history['name'] ?? null,
            'history_regulation' => $history['regulation'] ?? null,
            'history_classification' => $history['classification'] ?? null,
            'history_result' => $history['result'] ?? null,
            'history_time' => $history['time'] ?? null,
        ];
    }

    private function normalizeHistorySignalValue($value): string
    {
        return mb_strtolower(trim((string) $value));
    }

    private function buildHistorySignalSignature(array $history): array
    {
        $name = $this->normalizeHistorySignalValue($history['name'] ?? '');
        $regulation = $this->normalizeHistorySignalValue($history['regulation'] ?? '');
        $classification = $this->normalizeHistorySignalValue($history['classification'] ?? '');

        return [
            'name' => $name,
            'regulation' => $regulation,
            'classification' => $classification,
            'hash' => sha1(implode('|', [$name, $regulation, $classification])),
        ];
    }

    private function makeHistoryResolutionMeta(
        string $method,
        string $confidence,
        $clientId,
        ?Display $display,
        array $history,
        array $extra = []
    ): array {
        $context = array_merge([
            'history_name' => $history['name'] ?? null,
            'history_regulation' => $history['regulation'] ?? null,
            'history_classification' => $history['classification'] ?? null,
            'history_result' => $history['result'] ?? null,
            'history_time' => $history['time'] ?? null,
            'workstation_id' => $this->workstation?->id,
            'workstation_name' => $this->workstation?->workstation_name,
            'workstation_key' => $this->workstation?->workstation_key,
        ], $extra);

        $notes = match ($method) {
            'exact' => null,
            'single_display_fallback' => 'Matched by workstation fallback because the client reported a display id that was not present, and this workstation only has one known display.',
            'task_affinity' => 'Matched using a workstation-local scheduled task that strongly fits this history payload.',
            'stored_mapping' => 'Matched using a workstation-local sync mapping learned from previous consistent history patterns.',
            'signal_match' => 'Matched by sync signal because the client reported a non-physical or unmapped display id for this history record.',
            default => 'The client reported a display id that could not be resolved directly.',
        };

        return [
            'method' => $method,
            'confidence' => $confidence,
            'requested_client_id' => (string) $clientId,
            'resolved_display_id' => $display?->id,
            'notes' => $notes,
            'context' => $context,
        ];
    }

    private function resolveHistoryDisplayByStoredMapping($candidateDisplays, $clientId, array $history = [])
    {
        if (!$this->workstation || $candidateDisplays->isEmpty()) {
            return null;
        }

        $signature = $this->buildHistorySignalSignature($history);
        $mapping = SyncDisplayMapping::query()
            ->where('workstation_id', $this->workstation->id)
            ->where('requested_client_id', (string) $clientId)
            ->where('signal_hash', $signature['hash'])
            ->whereIn('resolved_display_id', $candidateDisplays->pluck('id'))
            ->orderByDesc('hit_count')
            ->orderByDesc('last_matched_at')
            ->first();

        if (!$mapping) {
            return null;
        }

        $display = $candidateDisplays->firstWhere('id', $mapping->resolved_display_id);
        if (!$display) {
            return null;
        }

        $mapping->hit_count = (int) $mapping->hit_count + 1;
        $mapping->last_matched_at = now();
        $mapping->save();

        return [
            'display' => $display,
            'mapping' => $mapping,
        ];
    }

    private function resolveHistoryDisplayByTaskAffinity($candidateDisplays, array $history = [])
    {
        if (!$this->workstation || $candidateDisplays->isEmpty()) {
            return null;
        }

        $taskType = $this->inferTaskTypeKeyFromHistory($history);
        if (!$taskType) {
            return null;
        }

        $scored = collect();

        foreach ($candidateDisplays as $candidate) {
            $tasks = Task::query()
                ->where('display_id', $candidate->id)
                ->where('type', $taskType)
                ->orderByDesc('updated_at')
                ->get(['id', 'nextrun', 'lastrun', 'schtype']);

            if ($tasks->isEmpty()) {
                continue;
            }

            $score = 10;
            $score += min(3, $tasks->count());

            if ($tasks->contains(fn ($task) => (int) ($task->lastrun ?? 0) > 0 || (int) ($task->nextrun ?? 0) > 0)) {
                $score += 2;
            }

            $scored->push([
                'display' => $candidate,
                'task_type' => $taskType,
                'task_ids' => $tasks->pluck('id')->values()->all(),
                'score' => $score,
            ]);
        }

        if ($scored->isEmpty()) {
            return null;
        }

        $scored = $scored->sortByDesc('score')->values();
        $top = $scored->first();
        $runnerUp = $scored->get(1);

        if ($runnerUp && $runnerUp['score'] === $top['score']) {
            return null;
        }

        return $top;
    }

    private function inferTaskTypeKeyFromHistory(array $history): ?string
    {
        $haystack = $this->normalizeHistorySignalValue(trim(sprintf(
            '%s %s',
            (string) ($history['name'] ?? ''),
            (string) ($history['regulation'] ?? '')
        )));

        if ($haystack === '') {
            return null;
        }

        $taskTypes = TaskType::query()->get(['key', 'title']);
        $best = null;

        foreach ($taskTypes as $taskType) {
            $needle = $this->normalizeHistorySignalValue($taskType->title ?? '');
            if ($needle === '' || !str_contains($haystack, $needle)) {
                continue;
            }

            $length = mb_strlen($needle);
            if (!$best || $length > $best['length']) {
                $best = [
                    'key' => $taskType->key,
                    'length' => $length,
                ];
            }
        }

        return $best['key'] ?? null;
    }

    private function rememberHistoryDisplayMapping($clientId, Display $display, array $history, array $resolution): void
    {
        if (!$this->workstation) {
            return;
        }

        if (!in_array($resolution['method'] ?? '', ['signal_match', 'stored_mapping'], true)) {
            return;
        }

        $signature = $this->buildHistorySignalSignature($history);

        $mapping = SyncDisplayMapping::firstOrNew([
            'workstation_id' => $this->workstation->id,
            'requested_client_id' => (string) $clientId,
            'signal_hash' => $signature['hash'],
        ]);

        $mapping->signal_name = $signature['name'] !== '' ? $signature['name'] : null;
        $mapping->signal_regulation = $signature['regulation'] !== '' ? $signature['regulation'] : null;
        $mapping->signal_classification = $signature['classification'] !== '' ? $signature['classification'] : null;
        $mapping->resolved_display_id = $display->id;
        $mapping->confidence = $resolution['confidence'] ?? 'medium';
        $mapping->hit_count = $mapping->exists ? ((int) $mapping->hit_count + 1) : 1;
        $mapping->last_matched_at = now();
        $mapping->save();
    }

    private function persistHistoryResolution(History $historyModel, $clientId, ?Display $display, array $resolution): void
    {
        HistorySyncResolution::updateOrCreate(
            ['history_id' => $historyModel->id],
            [
                'workstation_id' => $this->workstation?->id,
                'requested_client_id' => (string) $clientId,
                'resolved_display_id' => $display?->id,
                'method' => $resolution['method'] ?? 'exact',
                'confidence' => $resolution['confidence'] ?? 'high',
                'notes' => $resolution['notes'] ?? null,
                'context' => $resolution['context'] ?? [],
            ]
        );
    }

    private function resolveHistoryDisplayByExistingSignal($candidateDisplays, array $history = [])
    {
        $historyName = trim((string) ($history['name'] ?? ''));
        $historyRegulation = trim((string) ($history['regulation'] ?? ''));
        $historyClassification = trim((string) ($history['classification'] ?? ''));

        $scored = collect();

        foreach ($candidateDisplays as $candidate) {
            $serial = trim((string) ($candidate->serial ?? ''));
            if ($serial === '') {
                continue;
            }

            $peerDisplayIds = Display::query()
                ->where('serial', $serial)
                ->where('id', '!=', $candidate->id)
                ->pluck('id');

            if ($peerDisplayIds->isEmpty()) {
                continue;
            }

            $baseQuery = History::query()->whereIn('display_id', $peerDisplayIds);
            $score = 0;

            if ($historyName !== '' && $historyRegulation !== '' &&
                (clone $baseQuery)->where('name', $historyName)->where('regulation', $historyRegulation)->exists()) {
                $score += 10;
            }

            if ($historyName !== '' &&
                (clone $baseQuery)->where('name', $historyName)->exists()) {
                $score += 4;
            }

            if ($historyRegulation !== '' &&
                (clone $baseQuery)->where('regulation', $historyRegulation)->exists()) {
                $score += 3;
            }

            if ($historyClassification !== '' &&
                (clone $baseQuery)->where('classification', $historyClassification)->exists()) {
                $score += 2;
            }

            if ((clone $baseQuery)->exists()) {
                $score += 1;
            }

            if ($score > 0) {
                $scored->push([
                    'display' => $candidate,
                    'score' => $score,
                    'serial' => $serial,
                ]);
            }
        }

        if ($scored->isEmpty()) {
            return null;
        }

        $scored = $scored->sortByDesc('score')->values();
        $top = $scored->first();
        $runnerUp = $scored->get(1);

        if ($runnerUp && $runnerUp['score'] === $top['score']) {
            $this->logger->info('DEBUG: HISTORY_DISPLAY_SIGNAL_TIE ' . json_encode([
                'workstation_id' => $this->workstation?->id,
                'workstation_key' => $this->workstation?->workstation_key,
                'history_name' => $historyName,
                'history_regulation' => $historyRegulation,
                'history_classification' => $historyClassification,
                'candidates' => $scored->map(function ($item) {
                    return [
                        'display_id' => $item['display']->id,
                        'client_id' => $item['display']->client_id,
                        'serial' => $item['serial'],
                        'score' => $item['score'],
                    ];
                })->all(),
            ]));

            return null;
        }

        return $top;
    }

    private function resolveWorkstationFallback()
    {
        $incomingKey = trim((string) ($this->req_header['workstationid'] ?? ''));
        if ($incomingKey === '' || !$this->facility) {
            return null;
        }

        $workgroupIds = $this->facility->workgroups()->pluck('id');
        if ($workgroupIds->isEmpty()) {
            return null;
        }

        $remoteIp = $_SERVER['REMOTE_ADDR'] ?? null;

        $candidate = Workstation::query()
            ->whereNull('deleted_at')
            ->whereIn('workgroup_id', $workgroupIds)
            ->where(function ($query) {
                $query->whereNull('workstation_key')
                    ->orWhere('workstation_key', '');
            })
            ->when($remoteIp, function ($query) use ($remoteIp) {
                $query->where('ip_address', $remoteIp);
            })
            ->orderByDesc('last_connected')
            ->orderByDesc('updated_at')
            ->first();

        if (!$candidate) {
            return null;
        }

        $candidate->workstation_key = $incomingKey;
        if ($remoteIp) {
            $candidate->ip_address = $remoteIp;
        }
        $candidate->save();

        if ($this->logger) {
            $this->logger->info('DEBUG: WORKSTATION_KEY_BACKFILL ' . json_encode([
                'workstation_id' => $candidate->id,
                'name' => $candidate->name,
                'workstation_key' => $incomingKey,
                'ip_address' => $remoteIp,
            ]));
        }

        return $candidate;
    }

    /**
     * Some client reinstalls generate a brand-new workstation key even though
     * the physical machine name stays the same. When that happens we should
     * adopt the existing workstation row instead of creating a duplicate.
     *
     * To stay conservative, we only auto-adopt when there is a single clear
     * candidate in the same facility by workstation name, or a single exact
     * IP match among multiple same-name candidates.
     */
    private function resolveWorkstationReinstallFallback()
    {
        $incomingKey = trim((string) ($this->req_header['workstationid'] ?? ''));
        $incomingName = trim((string) ($this->req_data['name'] ?? ''));

        if ($incomingKey === '' || $incomingName === '' || !$this->facility) {
            return null;
        }

        $workgroupIds = $this->facility->workgroups()->pluck('id');
        if ($workgroupIds->isEmpty()) {
            return null;
        }

        $remoteIp = $_SERVER['REMOTE_ADDR'] ?? null;
        $incomingApp = trim((string) ($this->req_data['app'] ?? ''));

        $candidates = Workstation::query()
            ->whereNull('deleted_at')
            ->whereIn('workgroup_id', $workgroupIds)
            ->where('name', $incomingName)
            ->where(function ($query) use ($incomingKey) {
                $query->whereNull('workstation_key')
                    ->orWhere('workstation_key', '')
                    ->orWhere('workstation_key', '!=', $incomingKey);
            })
            ->when($incomingApp !== '', function ($query) use ($incomingApp) {
                if ($this->syncProduct === 'perfectchroma') {
                    $query->where('app', $incomingApp);
                    return;
                }
                $query->where(function ($appQuery) use ($incomingApp) {
                    $appQuery->whereNull('app')
                        ->orWhere('app', '')
                        ->orWhere('app', $incomingApp);
                });
            })
            ->orderByDesc('last_connected')
            ->orderByDesc('updated_at')
            ->get();

        if ($candidates->isEmpty()) {
            return null;
        }

        $candidate = null;

        if ($remoteIp) {
            $ipMatches = $candidates->filter(function ($item) use ($remoteIp) {
                return (string) $item->ip_address === (string) $remoteIp;
            })->values();

            if ($ipMatches->count() === 1) {
                $candidate = $ipMatches->first();
            }
        }

        if (!$candidate && $candidates->count() === 1) {
            $candidate = $candidates->first();
        }

        if (!$candidate) {
            if ($this->logger) {
                $this->logger->info('DEBUG: WORKSTATION_REINSTALL_FALLBACK_AMBIGUOUS ' . json_encode([
                    'name' => $incomingName,
                    'workstation_key' => $incomingKey,
                    'ip_address' => $remoteIp,
                    'candidate_ids' => $candidates->pluck('id')->values()->all(),
                    'candidate_keys' => $candidates->pluck('workstation_key')->values()->all(),
                ]));
            }

            return null;
        }

        $oldWorkstationKey = $candidate->workstation_key;

        $candidate->workstation_key = $incomingKey;
        if ($remoteIp) {
            $candidate->ip_address = $remoteIp;
        }
        if ($incomingApp !== '') {
            $candidate->app = $incomingApp;
        }
        $candidate->save();

        if ($this->logger) {
            $this->logger->info('DEBUG: WORKSTATION_REINSTALL_FALLBACK_APPLIED ' . json_encode([
                'workstation_id' => $candidate->id,
                'name' => $candidate->name,
                'old_workstation_key' => $oldWorkstationKey,
                'new_workstation_key' => $incomingKey,
                'ip_address' => $remoteIp,
            ]));
        }

        return $candidate;
    }

    private function resolveDeletedWorkstationReconnectFallback()
    {
        $incomingKey = trim((string) ($this->req_header['workstationid'] ?? ''));
        if ($incomingKey === '' || !$this->facility) {
            return null;
        }

        $workgroupIds = $this->facility->workgroups()->pluck('id');
        if ($workgroupIds->isEmpty()) {
            return null;
        }

        $deletedWorkstation = Workstation::query()
            ->whereIn('workgroup_id', $workgroupIds)
            ->where('workstation_key', $incomingKey)
            ->whereNotNull('deleted_at')
            ->orderByDesc('deleted_at')
            ->orderByDesc('id')
            ->first();

        if (!$deletedWorkstation) {
            return null;
        }

        $remoteIp = $_SERVER['REMOTE_ADDR'] ?? null;
        $incomingName = trim((string) ($this->req_data['name'] ?? ''));
        $incomingApp = trim((string) ($this->req_data['app'] ?? ''));

        $workstation = Workstation::create([
            'workstation_key' => $incomingKey,
            'name' => $incomingName !== '' ? $incomingName : ($deletedWorkstation->name ?: 'New workstation'),
            'workgroup_id' => $deletedWorkstation->workgroup_id,
            'ip_address' => $remoteIp ?: $deletedWorkstation->ip_address,
            'app' => $incomingApp !== '' ? $incomingApp : $deletedWorkstation->app,
            'last_connected' => Carbon::now(),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
            'sync' => 1,
        ]);

        if ($this->logger) {
            $this->logger->info('DEBUG: DELETED_WORKSTATION_RECONNECT_CREATED_FRESH ' . json_encode([
                'deleted_workstation_id' => $deletedWorkstation->id,
                'new_workstation_id' => $workstation->id,
                'workstation_key' => $incomingKey,
                'workgroup_id' => $workstation->workgroup_id,
            ]));
        }

        event(new TreeChanged($this->facility->id));

        return $workstation;
    }

    private function normalizeSyncTimestamp($value)
    {
        if ($value === null || $value === '' || $value === 'Never') {
            return null;
        }

        if (!is_numeric($value)) {
            return $value;
        }

        $timestamp = (int) $value;

        // Legacy/sentinel max-int placeholders are not meaningful schedule
        // runtimes and should never be treated as real due dates.
        if (in_array($timestamp, [2147483647, 4294967295], true)) {
            return null;
        }

        return $timestamp;
    }

    private function activeWorkstationBirthTimestamp(): int
    {
        if (!$this->workstation || !$this->workstation->created_at) {
            return 0;
        }

        try {
            return Carbon::parse($this->workstation->created_at, 'UTC')->timestamp;
        } catch (\Throwable $e) {
            return 0;
        }
    }

    private function isBeforeActiveWorkstationBirth($value): bool
    {
        $timestamp = $this->normalizeSyncTimestamp($value);
        if (!is_numeric($timestamp)) {
            return false;
        }

        $birth = $this->activeWorkstationBirthTimestamp();

        return $birth > 0 && (int) $timestamp < $birth;
    }

    private function isUtcMidnightTimestamp($value)
    {
        return is_int($value) && $value > 0 && ($value % 86400) === 0;
    }

    private function qaTaskPreserveWindowSeconds($freq, $freqCodes)
    {
        $haystack = strtolower(trim(sprintf('%s %s', (string) $freq, (string) $freqCodes)));

        return match (true) {
            str_contains($haystack, 'quarter') => 100 * 86400,
            str_contains($haystack, 'month') => 35 * 86400,
            str_contains($haystack, 'week') => 8 * 86400,
            str_contains($haystack, 'day') => 2 * 86400,
            default => 2 * 86400,
        };
    }

    private function preferenceKeysRequiringClientAck(): array
    {
        return [
            'WorkstationName',
            'DataBaseSynchronizationInterval',
            'UsedRegulation',
            'UsedClassification',
            'UsedRegulationForLastScheduling',
            'UsedClassificationForLastScheduling',
            'bodyRegion',
            'AutoDailyTests',
        ];
    }

    private function normalizePreferenceValueForComparison(string $name, $value): string
    {
        $normalized = trim((string) $value);

        if ($name === 'AutoDailyTests') {
            if (is_bool($value)) return $value ? '1' : '0';
            return match (strtolower($normalized)) {
                '1', 'true', 'yes', 'on' => '1',
                '0', 'false', 'no', 'off' => '0',
                default => $normalized,
            };
        }

        return $normalized;
    }

    private function workstationPreferenceRequiresAck(string $name): bool
    {
        $chromaTargets = ['CalibrationType', 'Gamma', 'gamut_name', 'WhiteLevel', 'ColorTemperatureAdjustment'];
        return in_array($name, $this->preferenceKeysRequiringClientAck(), true)
            || ($this->syncProduct === 'perfectchroma' && in_array($name, $chromaTargets, true));
    }

    private function workstationPreferenceEchoMatches($preference, array $incomingData): bool
    {
        $name = $preference->name;
        return isset($incomingData[$name])
            && $this->normalizePreferenceValueForComparison($name, $preference->value)
                === $this->normalizePreferenceValueForComparison($name, $incomingData[$name]);
    }

    private function syncWorkstationNameFromPreference(bool $markPending = false): void
    {
        if (!$this->workstation) {
            return;
        }

        $preference = $this->workstation->preferences()->where('name', 'WorkstationName')->first();
        $preferredName = trim((string) optional($preference)->value);

        if ($preferredName === '') {
            return;
        }

        $dirty = false;

        if ($this->workstation->name !== $preferredName) {
            $this->workstation->name = $preferredName;
            $dirty = true;
        }

        if ($dirty) {
            $this->workstation->save();
        }

        if ($markPending && $preference && (int) $preference->sync !== 0) {
            $preference->sync = 0;
            $preference->save();
        }
    }

    /**
     * Keep QA day-anchor timestamps canonical in UTC so the server never
     * stores mixed precision in nextdate/nextdateFixed for the same task.
     */
    private function canonicalizeQaTaskNextdateFixed(?int $nextdate, ?int $nextdateFixed): ?int
    {
        if (is_int($nextdateFixed) && $this->isUtcMidnightTimestamp($nextdateFixed)) {
            return $nextdateFixed;
        }

        if (!is_int($nextdate) || $nextdate <= 0) {
            return $nextdateFixed;
        }

        return Carbon::createFromTimestampUTC($nextdate)
            ->startOfDay()
            ->timestamp;
    }

    /**
     * When the server still has a pending QA task change (sync=0) but its
     * stored nextdate is only a midnight UTC day-anchor, do not push that
     * stale anchor back to the client if the client is already sending a more
     * precise runtime for the same task.
     */
    private function shouldDeferPendingServerQaOverride($serverTask, array $incomingTask): bool
    {
        if (!$serverTask || (int) ($serverTask->sync ?? 1) !== 0) {
            return false;
        }

        $serverNextdate = $this->normalizeSyncTimestamp($serverTask->getRawOriginal('nextdate'));
        $incomingNextdate = $this->normalizeSyncTimestamp($incomingTask['nextdate'] ?? null);

        if (!is_int($serverNextdate) || !is_int($incomingNextdate)) {
            return false;
        }

        if (!$this->isUtcMidnightTimestamp($serverNextdate)) {
            return false;
        }

        if ($this->isUtcMidnightTimestamp($incomingNextdate)) {
            return false;
        }

        $windowSeconds = $this->qaTaskPreserveWindowSeconds(
            $incomingTask['freq'] ?? $serverTask->freq,
            $incomingTask['freqCodes'] ?? $serverTask->freqCodes
        );

        return abs($incomingNextdate - $serverNextdate) <= $windowSeconds;
    }

    /**
     * Preserve the existing exact next run when the client only sends a
     * day-anchor timestamp at 00:00:00 UTC for a periodic QA task.
     */
    private function shouldPreserveQaTaskExactNextdate($existingTask, $incomingTask)
    {
        if (!$existingTask) {
            return false;
        }

        $incomingNextdate = $this->normalizeSyncTimestamp($incomingTask['nextdate'] ?? null);
        $existingNextdate = $this->normalizeSyncTimestamp($existingTask->getRawOriginal('nextdate'));

        if (!is_int($incomingNextdate) || !is_int($existingNextdate)) {
            return false;
        }

        if (!$this->isUtcMidnightTimestamp($incomingNextdate)) {
            return false;
        }

        if ($this->isUtcMidnightTimestamp($existingNextdate)) {
            return false;
        }

        // If the new timestamp moves forward to a deliberate midnight schedule,
        // let it through. We only protect the case where a precise runtime is
        // collapsed back to a day anchor.
        if ($incomingNextdate > $existingNextdate) {
            return false;
        }

        $windowSeconds = $this->qaTaskPreserveWindowSeconds(
            $incomingTask['freq'] ?? $existingTask->freq,
            $incomingTask['freqCodes'] ?? $existingTask->freqCodes
        );

        return abs($existingNextdate - $incomingNextdate) <= $windowSeconds;
    }

    /**
     * Resolve which QA timestamps should be stored.
     *
     * nextdate:
     * - exact runtime when we have a precise timestamp
     * - preserved runtime when the client only sends a midnight UTC anchor
     *
     * nextdateFixed:
     * - day-anchor sent by client/remote
     * - falls back to nextdate when no explicit anchor exists
     */
    private function resolveQaTaskScheduleTimestamps($existingTask, array $incomingTask): array
    {
        $incomingNextdate = $this->normalizeSyncTimestamp($incomingTask['nextdate'] ?? null);
        $incomingNextdateFixed = $this->normalizeSyncTimestamp($incomingTask['nextdateFixed'] ?? null);

        $resolved = [
            'nextdate' => $incomingNextdate,
            'nextdateFixed' => $incomingNextdateFixed,
            'preserved' => false,
        ];

        if ($this->shouldPreserveQaTaskExactNextdate($existingTask, $incomingTask)) {
            $resolved['nextdate'] = (int) $existingTask->getRawOriginal('nextdate');
            $resolved['nextdateFixed'] = $this->canonicalizeQaTaskNextdateFixed(
                $resolved['nextdate'],
                $incomingNextdateFixed ?? $incomingNextdate
            );
            $resolved['preserved'] = true;
            return $resolved;
        }

        if ($resolved['nextdateFixed'] === null && $this->isUtcMidnightTimestamp($incomingNextdate)) {
            $resolved['nextdateFixed'] = $incomingNextdate;
        }

        $resolved['nextdateFixed'] = $this->canonicalizeQaTaskNextdateFixed(
            $resolved['nextdate'],
            $resolved['nextdateFixed']
        );

        return $resolved;
    }

    private function resolveCalibrationTaskNextRun(Display $display, array $task): ?int

    {

        if (($task['deleted'] ?? 0) == 1) {

            return null;

        }



        if (($task['disabled'] ?? 0) == 1) {

            return 0;

        }



        // A native zero is an explicit stop, not missing schedule metadata.

        if (array_key_exists('nextrun', $task) && is_numeric($task['nextrun']) && (int) $task['nextrun'] <= 0) {

            return 0;

        }



        $scheduleType = (string) ($task['schtype'] ?? '');

        if ($scheduleType === '' || $scheduleType === '0') {

            return null;

        }



        $clientNextRun = (int) ($task['nextrun'] ?? 0);

        if ($clientNextRun > 0) {

            return $clientNextRun;

        }



        $startDate = trim((string) ($task['startdate'] ?? ''));

        $startTime = trim((string) ($task['starttime'] ?? ''));

        if ($startDate === '' || $startTime === '') {

            return null;

        }



        $normalizedDate = str_replace('.', '-', $startDate);

        $normalizedTime = substr($startTime, 0, 5);

        $timezone = optional(optional(optional($display->workstation)->workgroup)->facility)->timezone

            ?: config('app.timezone', 'UTC');



        try {

            return Carbon::createFromFormat('Y-m-d H:i', "{$normalizedDate} {$normalizedTime}", $timezone)

                ->utc()

                ->timestamp;

        } catch (\Throwable $e) {

            $this->logger->info('DEBUG: CALTASK_NEXTRUN_RESOLVE_FAILED ' . json_encode([

                'display_id' => $display->id,

                'client_display_id' => $display->client_id,

                'client_nextrun' => $clientNextRun,

                'startdate' => $startDate,

                'starttime' => $startTime,

                'timezone' => $timezone,

                'message' => $e->getMessage(),

            ]));



            return null;

        }

    }

    private function shouldIgnoreSuspiciousHistoryLastRun(Display $display, Task $task, int $runTimestamp): bool
    {
        $currentLastRun = (int) ($task->lastrun ?? 0);
        if ($currentLastRun <= 0 || $runTimestamp <= $currentLastRun) {
            return false;
        }

        $timezone = optional(optional(optional($display->workstation)->workgroup)->facility)->timezone
            ?: config('app.timezone', 'UTC');

        try {
            $offsetSeconds = Carbon::createFromTimestampUTC($currentLastRun)
                ->setTimezone($timezone)
                ->offset;
        } catch (\Throwable $e) {
            return false;
        }

        if (abs($offsetSeconds) < 1800) {
            return false;
        }

        $delta = $runTimestamp - $currentLastRun;
        $tolerance = 180;

        if (abs($delta - $offsetSeconds) > $tolerance) {
            return false;
        }

        $this->logger->info('DEBUG: HISTORY_TASK_SYNC_SKIPPED_SUSPECTED_TZ_SHIFT ' . json_encode([
            'task_id' => $task->id,
            'display_id' => $display->id,
            'current_lastrun' => $currentLastRun,
            'history_time' => $runTimestamp,
            'delta' => $delta,
            'timezone' => $timezone,
            'offset_seconds' => $offsetSeconds,
        ]));

        return true;
    }

    private function shouldCloseCompletedOneShotCalibrationTask(array $task, ?Task $existingTask = null): bool

    {

        $scheduleType = (int) ($task['schtype'] ?? ($existingTask->schtype ?? -1));

        if (!in_array($scheduleType, [ScheduleType::STARTUP, ScheduleType::ONCE], true)) {

            return false;

        }



        $incomingLastRun = (int) ($task['lastrun'] ?? 0);

        $existingLastRun = (int) ($existingTask->lastrun ?? 0);

        $lastRun = max($incomingLastRun, $existingLastRun);

        if ($lastRun <= 0) return false;

        if ($scheduleType === ScheduleType::STARTUP) return true;

        $nextRun = (int) ($task['nextrun'] ?? ($existingTask->nextrun ?? 0));

        if ($existingTask && (int) $existingTask->nextrun === 0 && $existingLastRun > 0 && $incomingLastRun <= $existingLastRun
            && (!$existingTask->getRawOriginal('created_at') || $existingLastRun >= Carbon::parse($existingTask->getRawOriginal('created_at'), 'UTC')->timestamp)) return true;
        if ($existingTask && $incomingLastRun > $existingLastRun && $incomingLastRun <= now()->timestamp + 300) {
            $registered = $existingTask->getRawOriginal('created_at');
            if (!$registered || $incomingLastRun >= Carbon::parse($registered, 'UTC')->timestamp) return true;
        }
        if ($nextRun > $lastRun) return false; // Explicit future rescheduling retains the previous execution.
        if ($nextRun > 0 && $lastRun >= $nextRun) return true;

        // Native new tasks inherit the display's previous execution time.

        // Only a new execution, or one after this row was registered, closes it.

        if ($existingTask) {

            if ($existingTask->created_at) {

                try { return $lastRun >= Carbon::parse($existingTask->created_at, 'UTC')->timestamp; }

                catch (\Throwable $e) { return false; }

            }

            if ($incomingLastRun > $existingLastRun) return true;

            return (int) $existingTask->nextrun === 0 && !$existingTask->disabled && $existingLastRun > 0;

        }

        return false;

    }

    private function resolveHistoryTaskTypeKeys(array $history): array
    {
        if ($this->syncProduct === 'perfectlum' && !$this->chromaSyncPilot
            && \App\Support\PerfectLumClient::matches($this->workstation?->app)) {
            $key = OnceExecutionGuard::reportType($history);
            if ($key !== null) return [$key];
        }

        $terms = collect([
            trim((string) ($history['regulation'] ?? '')),
            trim((string) ($history['name'] ?? '')),
            trim((string) ($history['classification'] ?? '')),
        ])->filter()->unique()->values();

        if ($terms->isEmpty()) {
            return [];
        }

        $taskTypes = TaskType::query()->get(['key', 'title']);
        $matches = $taskTypes->filter(function ($taskType) use ($terms) {
            $title = strtolower(trim((string) ($taskType->title ?? '')));
            $key = strtolower(trim((string) ($taskType->key ?? '')));

            foreach ($terms as $term) {
                $needle = strtolower(trim((string) $term));
                if ($needle === '') {
                    continue;
                }

                if ($needle === $title || $needle === $key) {
                    return true;
                }

                if ($title !== '' && str_contains($needle, $title)) {
                    return true;
                }

                if ($title !== '' && str_contains($title, $needle)) {
                    return true;
                }
            }

            return false;
        });

        return $matches
            ->pluck('key')
            ->filter(fn ($value) => trim((string) $value) !== '')
            ->unique()
            ->values()
            ->all();
    }

    private function syncCalibrationTaskRunFromHistory(Display $display, array $history, History $stored, bool $created, int $completionWindow = 10): void
    {
        $link = DB::table('native_history_task_links')->where('history_id', $stored->id)->first();
        if (!$link) {
            // Existing histories without a receipt predate this feature; replay
            // must not consume a schedule created after the original import.
            DB::table('native_history_task_links')->insert([
                'history_id' => $stored->id, 'display_id' => $display->id, 'task_id' => null, 'created_at' => now(),
            ]);
            if (!$created) return;
        }
        if ($stored->disabled || $this->isBeforeActiveWorkstationBirth($stored->time)) return;
        $result = (int) ($history['result'] ?? 0);
        $timezone = $display->workstation?->workgroup?->facility?->timezone ?: 'UTC';
        $runTimestamp = \App\Services\SyncAlertService::eventTime($history, $timezone);
        if (!in_array($result, [2, 3], true) || $runTimestamp <= 0) {
            return;
        }

        $taskTypeKeys = $this->resolveHistoryTaskTypeKeys(['type' => $stored->type] + $history);
        if (empty($taskTypeKeys)) {
            $this->logger->info('DEBUG: HISTORY_TASK_SYNC_SKIPPED_NO_MATCH ' . json_encode([
                'display_id' => $display->id,
                'history_name' => $history['name'] ?? null,
                'history_regulation' => $history['regulation'] ?? null,
            ]));
            return;
        }

        $eligibleTasks = Task::query()
            ->when(\App\Support\IntegrationSafety::enabled(), fn ($q) => $q->where('id', '>=', (int) config('integration_safety.task_min_id', PHP_INT_MAX)))
            ->where('display_id', $display->id)
            ->where('deleted', 0)
            ->where('disabled', 0)
            ->whereIn('type', $taskTypeKeys)
            // A later manual run is a separate report. A finished once task
            // already owns its execution; only an explicit reschedule can
            // make it eligible for a new history again.
            ->whereNot(fn ($q) => $q->where('schtype', ScheduleType::ONCE)
                ->where('nextrun', 0)->where('lastrun', '>', 0)
                ->whereExists(fn ($linkQuery) => $linkQuery->selectRaw('1')
                    ->from('native_history_task_links as completed_link')
                    ->whereColumn('completed_link.task_id', 'tasks.id')))
            ->where(fn ($q) => $q->whereNull('created_at')->orWhere('created_at', '<=', Carbon::createFromTimestampUTC($runTimestamp)->toDateTimeString()));
        // Native writes the report before recording task completion (observed
        // gap: 2 seconds). CALTASKS may arrive first. Match only one confirmed
        // completion within the bounded caller-selected window, preserving timestamps.
        $reportedCompletions = (clone $eligibleTasks)
            ->whereBetween('lastrun', [$runTimestamp, $runTimestamp + $completionWindow])
            ->whereExists(fn ($q) => $q->selectRaw('1')->from('native_task_deliveries as d')
                ->whereColumn('d.task_id', 'tasks.id')->where(fn ($seen) => $seen->whereNotNull('d.observed_at')
                    ->orWhere(fn ($run) => $run->whereNotNull('d.execution_observed_at')->whereColumn('d.last_observed_lastrun', 'tasks.lastrun'))))
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('native_history_task_links as l')
                ->join('histories as h', 'h.id', '=', 'l.history_id')->whereColumn('l.task_id', 'tasks.id')
                ->where('l.history_id', '!=', $stored->id)->whereBetween('h.time', [(int) $stored->time - 10, (int) $stored->time + 10]))
            ->limit(2)->get();
        if (!$link?->task_id && $reportedCompletions->count() > 1) return;
        // An existing unassigned report may only be reconciled by this specific
        // confirmed completion. Replaying old history cannot consume a new task.
        if ($link && !$link->task_id && $reportedCompletions->count() !== 1) return;
        // Without a scheduler receipt, a measurement cannot identify which
        // of several due Once tasks ran. Wait for the bound native Finish.
        $guarded = $this->syncProduct === 'perfectlum'
            && \App\Support\PerfectLumClient::matches($this->workstation->app)
            && array_intersect($taskTypeKeys, OnceExecutionGuard::TYPES);
        if ($guarded && !$link?->task_id && $reportedCompletions->isEmpty()) {
            $due = (clone $eligibleTasks)->where('schtype', ScheduleType::ONCE)
                ->where('nextrun', '>', 0)->where('nextrun', '<=', $runTimestamp)
                ->limit(2)->pluck('id');
            if ($due->count() > 1) return;
        }
        $task = $link?->task_id ? Task::where('display_id', $display->id)->where('deleted', 0)->find($link->task_id)
            : ($reportedCompletions->first() ?: (clone $eligibleTasks)
            ->where(function ($query) use ($runTimestamp) {
                $query->whereNull('lastrun')
                    ->orWhere('lastrun', '<', $runTimestamp);
            })
            ->orderByRaw('CASE WHEN nextrun > 0 AND nextrun <= ? THEN 0 ELSE 1 END', [$runTimestamp])
            ->orderByRaw('CASE WHEN nextrun > 0 THEN ABS(nextrun - ?) ELSE 2147483647 END', [$runTimestamp])
            ->orderByDesc('id')
            ->first());

        if (!$task) {
            $this->logger->info('DEBUG: HISTORY_TASK_SYNC_SKIPPED_NO_TASK ' . json_encode([
                'display_id' => $display->id,
                'task_type_keys' => $taskTypeKeys,
                'history_name' => $history['name'] ?? null,
                'history_regulation' => $history['regulation'] ?? null,
            ]));
            return;
        }

        $sameReportedExecution = (int) $task->lastrun <= $runTimestamp + $completionWindow
            && ($link?->task_id || $reportedCompletions->contains('id', $task->id));
        if ((int) $task->lastrun > $runTimestamp && !$sameReportedExecution) return;
        $scheduleType = (int) ($task->schtype ?? 0);
        $isOneShot = in_array($scheduleType, [ScheduleType::STARTUP, ScheduleType::ONCE], true);
        // A report may precede its compact Finish. Leave it unassigned until
        // the bound task's own timestamp is observed, even if only one row is due.
        if ($guarded && !$link?->task_id && !$sameReportedExecution && $task->type === 'con'
            && PerfectLumOnceStop::forStation($this->workstation)?->covers($task)) return;
        $taskDueAt = (int) ($task->nextrun ?? 0);
        if ($taskDueAt <= 0) {
            $fallbackDueAt = $this->resolveCalibrationTaskNextRun($display, [
                'schtype' => $task->schtype,
                'nextrun' => $task->nextrun,
                'startdate' => $task->startdate,
                'starttime' => $task->starttime,
            ]);
            $taskDueAt = (int) ($fallbackDueAt ?? 0);
        }

        // Do not close or rewrite one-shot tasks that are still scheduled in the future.
        // History rows can include older runs of the same task type and must not consume
        // newly scheduled future runs.
        if ($guarded && $scheduleType === ScheduleType::ONCE && !$sameReportedExecution
            && ($taskDueAt <= 0 || $runTimestamp < $taskDueAt)) return;
        if ($isOneShot && $taskDueAt > 0 && $runTimestamp < ($taskDueAt - 300)
            && !($sameReportedExecution && $this->policyCompletionWindow($task) > 0)) {
            $this->logger->info('DEBUG: HISTORY_TASK_SYNC_SKIPPED_FUTURE_ONESHOT ' . json_encode([
                'task_id' => $task->id,
                'task_type' => $task->type,
                'task_due_at' => $taskDueAt,
                'history_time' => $runTimestamp,
                'history_name' => $history['name'] ?? null,
                'history_regulation' => $history['regulation'] ?? null,
            ]));
            return;
        }

        $before = [
            'task_id' => $task->id,
            'task_type' => $task->type,
            'previous_lastrun' => $task->lastrun,
            'previous_nextrun' => $task->nextrun,
        ];

        if ($this->shouldIgnoreSuspiciousHistoryLastRun($display, $task, $runTimestamp)) {
            return;
        }

        // History already comes from the client runtime, so we should only
        // mirror the latest execution timestamp here. Re-triggering the task
        // observer from this path can corrupt nextrun for periodic tasks when
        // the row also carries future schedule metadata from the client.
        DB::table('native_history_task_links')->where('history_id', $stored->id)->update(['task_id' => $task->id]);
        $receipt = DB::table('native_task_deliveries')->where('task_id', $task->id)->first();
        $pendingCorrection = ($sameReportedExecution && $receipt && !$receipt->observed_at
            && $receipt->execution_observed_at && (int) $receipt->last_observed_lastrun === (int) $task->lastrun)
            || ($isOneShot && $receipt && $task->client_id && (int) $task->nextrun > 0);
        $task->status = $result === 2 ? 0 : 1;
        $task->lastrun = max((int) $task->lastrun, $runTimestamp);
        if ($isOneShot) {
            $task->nextrun = 0;
        }
        $task->sync = $pendingCorrection ? 0 : 1;
        $task->updated_at = now();
        $task->saveQuietly();
        if (!$pendingCorrection) DB::table('native_task_deliveries')->where('task_id', $task->id)->update(['observed_at' => now(), 'updated_at' => now()]);
        app(\App\Services\Operations\NativeCalibrationScheduleService::class)->observe((int) $task->id);

        $this->logger->info('DEBUG: HISTORY_TASK_SYNC_APPLIED ' . json_encode(array_merge($before, [
            'new_lastrun' => $task->lastrun,
            'new_nextrun' => $task->nextrun,
            'history_time' => $runTimestamp,
            'history_name' => $history['name'] ?? null,
            'history_regulation' => $history['regulation'] ?? null,
        ])));
    }

    // Native clients may upload HISTORY before the scheduler reports Finish.
    // Refine only a provisional report timestamp, never an observed execution.
    private function firstMeasurementFinish(Task $task, array $echo): bool
    {
        $finish = (int) ($echo['lastrun'] ?? 0);
        $reportTime = (int) $task->lastrun;
        $reportType = match ($task->type) { 'cal' => 2, 'con' => 3, 'awl' => 10, 'vwl' => 11, default => null };
        if (!$reportType || !$task->user_id || $task->deleted || $task->disabled
            || (int) $task->client_id < 1 || !ctype_digit((string) ($echo['taskId'] ?? ''))
            || (int) $echo['taskId'] !== (int) $task->client_id || !ctype_digit((string) ($echo['lastrun'] ?? ''))
            || !empty($echo['disabled'])
            || !in_array($echo['nextrun'] ?? null, [0, '0'], true) || !empty($echo['deleted'])
            || $finish <= $reportTime || $finish > $reportTime + OnceExecutionGuard::finishWindow($task->type) || $finish > now()->timestamp + 300
            || !\App\Support\PerfectLumClient::matches($this->workstation->app)
            || ($this->workstation->preference('appversion') !== '4.0'
                && strcasecmp(trim((string) $this->workstation->app), 'PerfectLum 4 for Olorin') !== 0)) return false;

        foreach (['type', 'schtype', 'startdate', 'starttime', 'testpattern'] as $field) {
            if (array_key_exists($field, $echo)
                && !$this->sameManagedScheduleField($field, $echo[$field], $task->getRawOriginal($field))) return false;
        }
        $report = DB::table('native_task_deliveries as d')
            ->join('native_history_task_links as l', 'l.task_id', '=', 'd.task_id')
            ->join('histories as h', 'h.id', '=', 'l.history_id')
            ->where('d.task_id', $task->id)->where('d.workstation_id', $this->workstation->id)
            ->where('d.display_id', $task->display_id)->where('d.deleted', 0)
            ->whereNull('d.execution_observed_at')->where('d.last_observed_lastrun', 0)
            ->where('h.display_id', $task->display_id)->where('h.type', $reportType)
            ->where('h.disabled', 0)->whereIn('h.result', [2, 3])->first(['h.*']);
        $zone = $this->workstation->workgroup?->facility?->timezone ?: 'UTC';
        return $report && \App\Support\ViewerClock::historyTimestamp($report, $zone) === $reportTime;
    }

    private function reconcileUnlinkedCalibrationHistory(Display $display, Task $task): void
    {
        $completedAt = (int) $task->lastrun;
        if ($completedAt <= 0) return;
        // Calibration saves its report before the operator dismisses completion
        // dialogs. On 4.1.27 the observed Finish delay was 24 seconds. Reconcile
        // only a completed Once calibration, after all reports have been stored;
        // ambiguous reports or competing completion receipts remain unassigned.
        $policyWindow = $this->policyCompletionWindow($task);
        $onceFinished = (int) $task->schtype === ScheduleType::ONCE && (int) $task->nextrun === 0;
        $window = $policyWindow ?: ($onceFinished && ($task->type !== 'con'
            || ($this->syncProduct === 'perfectlum' && $task->client_id && \App\Support\PerfectLumClient::matches($this->workstation->app)))
            ? OnceExecutionGuard::finishWindow((string) $task->type) : OnceExecutionGuard::FINISH_DELAY);
        $timezone = $display->workstation?->workgroup?->facility?->timezone ?: 'UTC';
        $wallCompletedAt = $completedAt + Carbon::createFromTimestampUTC($completedAt)->setTimezone($timezone)->offset;
        $reports = History::query()->join('native_history_task_links as l', 'l.history_id', '=', 'histories.id')
            ->where('histories.display_id', $display->id)->where('histories.disabled', 0)->whereNull('l.task_id')
            ->where(fn ($q) => $q->whereBetween('histories.time', [$completedAt - $window, $completedAt])
                ->orWhereBetween('histories.time', [$wallCompletedAt - $window, $wallCompletedAt]))
            ->select('histories.*')->get()->filter(function ($report) use ($timezone, $completedAt, $window, $task) {
                $at = \App\Support\ViewerClock::historyTimestamp($report, $timezone);
                $createdAt = $task->getRawOriginal('created_at');
                return $at >= $completedAt - $window && $at <= $completedAt
                    && (!$createdAt || $at >= Carbon::parse($createdAt, 'UTC')->timestamp)
                    && in_array($task->type, $this->resolveHistoryTaskTypeKeys([
                        'type' => $report->type,
                        'name' => $report->name, 'regulation' => $report->regulation, 'classification' => $report->classification]), true);
            });
        if ($reports->count() !== 1) return;
        $report = $reports->first();
        $this->syncCalibrationTaskRunFromHistory($display, [
            'name' => $report->name, 'regulation' => $report->regulation, 'classification' => $report->classification,
            'time' => (int) $report->time, 'result' => (int) $report->result,
            'header' => ['elements' => $report->header],
        ], $report, false, $window);
    }

    private function policyCompletionWindow(Task $task): int
    {
        if (!in_array($task->type, ['cal', 'awl'], true) || (int) $task->schtype !== ScheduleType::ONCE
            || (int) $task->lastrun <= 0 || (int) $task->lastrun > now()->timestamp + 300) return 0;
        $managed = DB::table('operations_native_schedule_targets')->where('task_id', $task->id)
            ->whereIn('state', ['queued', 'sent_unconfirmed', 'observed', 'completed'])->exists();
        if (!$managed) return 0;
        $receipt = DB::table('native_task_deliveries')->where('task_id', $task->id)->where('deleted', 0)->first();
        if (!$receipt || !$receipt->execution_observed_at || (int) $receipt->last_observed_lastrun !== (int) $task->lastrun) return 0;
        $sent = json_decode($receipt->payload, true);
        if ((int) $task->lastrun <= (int) ($sent['lastrun'] ?? 0) || !$receipt->last_sent_at
            || (int) $task->lastrun < Carbon::parse($receipt->last_sent_at, 'UTC')->timestamp) return 0;
        // Only a uniquely correlated report following a confirmed native run
        // can close an early policy calibration. Ordinary/manual tasks retain
        // the narrower window and future schedules without evidence stay open.
        return 1800;
    }

    /**
     * Main processing
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function action(Request $request)
    {
        $this->req_data = [];
        $this->req_header = [];
        $this->res_data = [];
        $this->res_header = ['result' => OK];
        $this->error_code = OK;
        $this->action = '';
        $this->facility = null;
        $this->workstation = null;
        $this->syncProduct = 'perfectlum';
        $this->chromaSyncPilot = null;
        $this->chromaConnectionUser = null;
        $this->openPerfectLumSyncFrom = null;
        $this->openPerfectLumEnrollment = false;
        $this->logger = \App\Support\SyncLog::make();
        if (strlen($request->getContent()) > 16 * 1024 * 1024) {
            return response()->json(['header' => ['result' => XML_NOT_VALID], 'data' => []], 413);
        }
        try {
            $raw = $request->getContent();
            if (!mb_check_encoding($raw, 'UTF-8')) $raw = mb_convert_encoding($raw, 'UTF-8', 'ISO-8859-1');
            $json = json_decode($raw, true, 128, JSON_THROW_ON_ERROR);
        } catch (\JsonException $exception) {
            return response()->json(['header' => ['result' => XML_NOT_VALID], 'data' => []], 400);
        }
        $validator = validator(is_array($json) ? $json : [], [
            'header' => 'required|array', 'header.login' => 'required|string|max:150',
            'header.pwd' => 'required|string|max:255', 'header.workstationid' => 'required|string|max:255',
            'header.action' => 'required|string|max:32', 'data' => 'present|array',
        ]);
        if ($validator->fails()) {
            return response()->json(['header' => ['result' => XML_NOT_VALID], 'data' => []], 400);
        }
        $this->req_header = $json['header'];
        $this->req_data = $json['data'];
        if (!$this->checkLoginAuth()) {
            return $this->getResponse(AUTH_FAIL);
        }
        $this->action = strtoupper($this->req_header['action']);
        $actions = ['GROUPS', 'SELECTGROUP', 'DISPLAY', 'DISPLAYPREFS', 'PREFERENCES', 'DISPLAYHOURS',
            'DISPLAYSTATUSES', 'CALTASKS', 'QATASKS', 'QASTEPS', 'SETTINGSNAMES', 'HISTORY'];
        if (!in_array($this->action, $actions, true)) {
            return $this->getResponse(NO_ACTION);
        }
        if (!$this->validPreferencePayload()) return $this->getResponse(XML_NOT_VALID);
        $this->logger->info('Sync request', ['action' => $this->action, 'facility_id' => $this->facility->id]);
        $specificRules = match ($this->action) {
            'GROUPS' => ['name' => 'required|string|max:255', 'app' => 'required|string|max:100'],
            'SELECTGROUP' => ['id' => 'required|integer'],
            // DISPLAYHOURS uses the shared native date/duration validator below.
            'DISPLAYSTATUSES' => ['*' => 'array', '*.*' => 'numeric', '*.all_qa_steps_ok' => 'sometimes|in:0,1'],
            'DISPLAY' => ['*' => 'array:id,model,manufacturer,serial,width,height,commode,active,isactive,errors,status,purchase_date,initial_value,expected_value,annual_straight_line,monthly_straight_line,current_value,expected_replacement_date',
                '*.id' => 'required|integer'],
            'CALTASKS' => ['tasks' => 'sometimes|array', 'tasks.*' => 'array',
                'tasks.*.displayId' => 'required|integer', 'tasks.*.display_id' => 'prohibited',
                'tasks.*.taskId' => 'sometimes|nullable|integer|min:0|max:2147483647',
                'tasks.*.serverTaskId' => 'sometimes|nullable|integer|min:0|max:2147483647'],
            'QATASKS' => ['*' => 'array', '*.displayid' => 'required|integer',
                '*.taskKey' => 'required|string|max:191', '*.name' => 'required|string|max:191',
                '*.freq' => 'required', '*.freqCodes' => 'present', '*.lastrundate' => 'present',
                '*.taskStatus' => 'present', '*.exceptions' => 'present', '*.stepsIds' => 'present'],
            'HISTORY' => ['*' => 'array', '*.displayid' => 'required|integer', '*.time' => 'required|integer',
                '*.type' => 'required', '*.result' => 'required', '*.name' => 'required|string|max:255', '*.isdisabled' => 'required'],
            default => [],
        };
        if (validator($this->req_data, $specificRules)->fails()) {
            return response()->json(['header' => ['result' => XML_NOT_VALID], 'data' => []], 400);
        }
        if ($this->action === 'GROUPS') {
            $declaredProduct = mb_strtolower(trim((string) $this->req_data['app']));
            if (($this->syncProduct === 'perfectchroma' && $declaredProduct !== 'perfectchroma')
                || ($this->syncProduct === 'perfectlum' && $declaredProduct === 'perfectchroma')) {
                return $this->getResponse(AUTH_FAIL);
            }
        }
        if ($this->chromaConnectionUser) {
            $this->chromaSyncPilot = app(ChromaClientConnection::class)->station(
                $this->chromaConnectionUser, $this->req_header['workstationid'],
                $this->action === 'GROUPS' ? $this->req_data['name'] : null,
            );
            if (!$this->chromaSyncPilot) return $this->getResponse(AUTH_FAIL);
        }
        if ($this->chromaSyncPilot) {
            return $this->processChromaSyncPilot();
        }
        $process = function () {
            $existing = Workstation::where('workstation_key', $this->req_header['workstationid'])->first();
            if ($existing && (int) $existing->workgroup?->facility_id !== (int) $this->facility->id) {
                return $this->getResponse(AUTH_FAIL);
            }
            if ($existing && !$this->workstationMatchesSyncProduct($existing)) {
                return $this->getResponse(AUTH_FAIL);
            }

            $this->workstation = $this->activeWorkstationForSync();
            if (!$this->workstation && $this->syncRegistrationIsDeleted()) {
                $this->workstation = $this->reenrollArchivedStagingWorkstation();
                if (!$this->workstation) {
                    return $this->getResponse(DELETED);
                }
            }
            if (!$this->workstation && $this->syncProduct !== 'perfectchroma' && !$this->openPerfectLumEnrollment) {
                $this->workstation = $this->resolveWorkstationFallback();
            }
            if ($this->workstation && !$this->workstationMatchesSyncProduct($this->workstation)) {
                return $this->getResponse(AUTH_FAIL);
            }

            if (!$this->workstation && $this->syncRegistrationIsDeleted()) { return $this->getResponse(DELETED); }
            if ($this->workstation && !$this->workstationMatchesSyncProduct($this->workstation)) {
                return $this->getResponse(AUTH_FAIL);
            }
            if (!$this->workstation && $this->action !== 'GROUPS') {
                return $this->getResponse(NO_WORKSTATION);
            }

            $this->{$this->action}();
            if ($this->workstation && $this->action === 'DISPLAY') {
                foreach ($this->workstation->displays()->whereNull('deleted_at')->get() as $display) app(\App\Services\SyncAlertService::class)->ensureState($display);
            }
            try { app(\App\Services\SyncNotificationOutbox::class)->flushDue((int) $this->workstation?->id, 2); }
            catch (\Throwable $e) { logger()->error('Sync summary recovery failed'); }
            return $this->getResponse();
        };

        // Each writer owns its atomic transaction. An outer transaction would
        // prevent the bounded 1020/deadlock retry from obtaining a fresh snapshot
        // and would run post-sync notification recovery before the commit.
        return $process();
    }

    private function processChromaSyncPilot()
    {
        $this->syncStateTransaction(function () {
            // Use only the bound registration and recheck it under the workstation lock.
            $this->workstation = $this->chromaSyncPilot->workstation(true);
            if (!$this->workstation) {
                $this->error_code = AUTH_FAIL;
                return;
            }

            switch ($this->action) {
                case 'GROUPS':
                    $group = $this->workstation->workgroup;
                    $this->res_data = [['id' => $group->id, 'name' => $group->name]];
                    return;
                case 'SELECTGROUP':
                    if ((int) $this->req_data['id'] !== (int) $this->workstation->workgroup_id) {
                        $this->error_code = NO_WS_GROUP;
                    }
                    return;
                case 'DISPLAYSTATUSES':
                    // Observe telemetry without applying clinical alert thresholds.
                    $this->logger->info('chroma_sync_pilot_observed', [
                        'action' => $this->action,
                        'rows' => count($this->req_data),
                    ]);
                    return;
                case 'CALTASKS':
                    if ($this->chromaConnectionUser) {
                        if (!app(\App\Services\Products\ChromaClientScheduleImport::class)->receive($this->workstation, $this->req_data)) {
                            $this->error_code = NO_ACTION;
                        }
                        return;
                    }
                    if ($this->chromaSyncPilot->scheduleDisplayId() !== null) {
                        $payloads = app(\App\Services\Products\ChromaPilotSchedule::class)
                            ->exchange($this->chromaSyncPilot, $this->workstation, $this->req_data);
                        if ($payloads === null) {
                            $this->error_code = NO_ACTION;
                        } elseif ($payloads) {
                            $this->res_data['tasks'] = $payloads;
                        }
                        return;
                    }
                    if (!empty($this->req_data['tasks'])) $this->error_code = NO_ACTION;
                    return;
                case 'QATASKS':
                case 'QASTEPS':
                    // Allow a poll to continue. Never acknowledge discarded changes.
                    if (!empty($this->req_data)) $this->error_code = NO_ACTION;
                    return;
                case 'DISPLAY':
                case 'DISPLAYPREFS':
                case 'PREFERENCES':
                case 'DISPLAYHOURS':
                case 'SETTINGSNAMES':
                    $this->{$this->action}();
                    return;
                case 'HISTORY':
                    $ids = array_unique(array_map(fn ($row) => (int) $row['displayid'], $this->req_data));
                    $displays = $this->workstation->displays()->whereIn('client_id', $ids)
                        ->whereNull('deleted_at')->where('is_deleted', 0)->orderBy('id')
                        ->lockForUpdate()->pluck('client_id');
                    if ($displays->count() !== count($ids) || $displays->unique()->count() !== count($ids)) {
                        // Never acknowledge a measurement that did not resolve
                        // uniquely to inventory from this pilot workstation.
                        $this->error_code = XML_NOT_VALID;
                        return;
                    }
                    $this->HISTORY();
                    return;
                default:
                    $this->error_code = NO_ACTION;
            }
        });

        return $this->getResponse();
    }

    /**
     * Get JSON response to send to client
     *
     * @return String
     */
    private function getResponse($error_code = 0)

    {

        // If pass error_code then set it to global variable

        if ($error_code > 0) {

            $this->error_code = $error_code;

        }



        $this->res_header = array('result' => $this->error_code);



        // Result failed, then clear data

        if ($this->error_code !== OK) {

            $this->res_data = array();

        }



        // Result OK

        // wrap the result into JSON

        $res = array(

            'header' => $this->res_header,

            'data' => $this->res_data

        );



        if (in_array($this->error_code, [AUTH_FAIL, NO_WORKSTATION], true)) {

            $this->logger->info('sync_rejection', array_merge([

                'action' => $this->action,

                'result' => $this->error_code,

                'facility_id' => $this->facility?->id,

            ], $this->syncRejectionDiagnostic()));

        }



        $this->logger->info('sync_response', [

            'action' => $this->action, 'result' => $this->error_code,

            'facility_id' => $this->facility?->id, 'workstation_id' => $this->workstation?->id,

            'rows' => count($this->res_data),

        ]);

        if ($this->error_code === OK && $this->facility && $this->syncProduct === 'perfectlum') {
            app(\App\Services\Operations\LiveRevision::class)->touch((int) $this->facility->id);
        }
        return response()->json($res, 200);

    }

    /**
     * Check for user login authentication
     * Get the current facility of the user
     *
     * @return Boolean
     */
    private function checkLoginAuth()
    {
        // The distinct staging login leaves the legacy PerfectLum lookup and password intact.
        if (app()->environment('staging') && str_starts_with($this->req_header['login'], ChromaClientConnection::USER_PREFIX)) {
            $user = app(ChromaClientConnection::class)->authenticate($this->req_header['login'], $this->req_header['pwd']);
            if (!$user || !$user->facility) return false;
            $this->chromaConnectionUser = $user;
            $this->syncProduct = 'perfectchroma';
            $this->facility = $user->facility;

            return true;
        }

        $user = User::where([
            'sync_user' => $this->req_header['login'],
            'sync_password' => $this->req_header['pwd'],
            'status' => 1,
            'enabled' => 1
        ])->first();

        if (!$user || !$user->facility) {
            return false;
        }

        $key = (string) $this->req_header['workstationid'];
        $admitted = \App\Support\IntegrationSafety::permitsUser((int) $user->id)
            && \App\Support\IntegrationSafety::permitsNativeKey($key);
        $openFrom = $admitted ? null : \App\Support\IntegrationSafety::perfectLumSyncOpenedAt();
        $openProductTesting = \App\Support\IntegrationSafety::openProductTesting();
        if (!$admitted && (!$openFrom || $user->deleted_at || $user->facility->deleted_at
            || (!$openProductTesting && !in_array($user->registration_product, [null, '', 'perfectlum'], true))
            || trim($key) === '')) {
            return false;
        }

        if (ChromaSyncPilot::isPilotAccount($user)) {
            $this->chromaSyncPilot = ChromaSyncPilot::forRequest($user, $this->req_header['workstationid']);
            if (!$this->chromaSyncPilot || !config('multi_product.enabled')) {
                return false;
            }
        }

        // A PerfectChroma sync credential is accepted only while its product
        // entitlement and member grant explicitly include remote:sync.
        // Keep the existing PerfectLum credential contract for legacy clients.
        if (config('multi_product.enabled') && $user->registration_product === 'perfectchroma'
            && (!$openProductTesting || $this->chromaSyncPilot)) {
            if (!app(ProductAuthorization::class)->decide($user, 'perfectchroma', 'remote:sync', nativePilot: $this->chromaSyncPilot)->allowed) {
                return false;
            }
            $this->syncProduct = 'perfectchroma';
        }

        if (config('multi_product.enabled') && $this->syncProduct === 'perfectlum') {
            $legacyProduct = app(\App\Services\Products\LegacyNativeAccess::class)
                ->product($user, (string) $this->req_header['workstationid']);
            if ($legacyProduct) $this->syncProduct = $legacyProduct;
        }

        if (!$admitted) {
            if ($this->syncProduct !== 'perfectlum') {
                return false;
            }
            $groups = strtoupper($this->req_header['action']) === 'GROUPS';
            $declared = $this->req_data['app'] ?? null;
            $knownKey = Workstation::query()->where('workstation_key', $key)->exists();
            if ($groups ? (!is_string($declared) || strcasecmp(trim($declared), 'PerfectLum') !== 0) : !$knownKey) {
                return false;
            }

            $this->openPerfectLumSyncFrom = $openFrom;
            $this->openPerfectLumEnrollment = !$knownKey;
        }
        $this->facility = $user->facility;

        return true;
    }

    private function permitsOpenPerfectLumOutboundChange(?string $updatedAt): bool
    {
        // Pending rows from the source snapshot must never be pushed to
        // workstations that are only now joining the staging test.
        return $this->openPerfectLumSyncFrom === null
            || ($updatedAt !== null && $updatedAt >= $this->openPerfectLumSyncFrom);
    }

    private function workstationMatchesSyncProduct(Workstation $workstation): bool
    {
        $app = mb_strtolower(trim((string) $workstation->app));
        return $this->syncProduct === 'perfectchroma'
            ? $app === 'perfectchroma'
            : $app !== 'perfectchroma';
    }

    /**
     * Return the group list of the user's facility
     * Then add new workstation
     *
     * @return Boolean
     */
    private function GROUPS()
    {
        return $this->syncStateTransaction(function () {
            Facility::whereKey($this->facility->id)->lockForUpdate()->firstOrFail();
            $this->workstation = $this->activeWorkstationForSync(true);
            if (!$this->workstation && $this->syncRegistrationIsDeleted()) {
                $this->error_code = DELETED;
                $this->res_data = [];
                return false;
            }
            // Get list of workgroups under the current facility, only get name and id fields
            $wg = $this->facility->workgroups->map(function ($item) {
                return ['name' => $item['name'], 'id' => $item['id']];
            })->toArray();
            if (!$wg) {
                $this->error_code = NO_GROUP;
                $this->res_data = [];
                return false;
            }
            // If workstation does not exist, then add new workstation
            if (!$this->workstation && !$this->openPerfectLumEnrollment) {
                $this->workstation = $this->resolveWorkstationReinstallFallback();
            }
            if (!$this->workstation) {
                // check connection limitation
                $license = License::find(1);
                // $maxconn = hexdec(substr($license->activation_code, 10, 2));
                $maxconn = (int) ($license->max_connections ?? 0);
                $numconn = Workstation::whereNull('deleted_at')->count();
                $this->logger->info('<<: maxconn=' . $maxconn . ' - numconn=' . $numconn);
                if ($maxconn <= $numconn) {
                    return $this->getResponse(LIMITATION_REACHED);
                }
                $initialGroup = Workgroup::where('facility_id', $this->facility->id)->whereNull('deleted_at')->orderBy('id')->lockForUpdate()->first();
                if (!$initialGroup) { $this->error_code = NO_GROUP; return false; }
                $attributes = [
                    'workstation_key' => $this->req_header['workstationid'],
                    'workgroup_id' => $initialGroup->id,
                    'created_at' => Carbon::now(),
                    'updated_at' => Carbon::now(),
                    'name' => $this->req_data['name'],
                    'last_connected' => Carbon::now(),
                    'ip_address' => request()->ip(),
                    'app' => $this->req_data['app'],
                ];
                if ($this->openPerfectLumEnrollment) {
                    // Let the database allocate IDs across simultaneous first contacts.
                    $existing = Workstation::query()->where('workstation_key', $attributes['workstation_key'])
                        ->lockForUpdate()->first();
                    if ($existing) {
                        $this->error_code = AUTH_FAIL;
                        return false;
                    }
                    $id = DB::table('workstations')->insertGetId($attributes);
                    $this->workstation = Workstation::query()->findOrFail($id);
                } else {
                    $this->workstation = Workstation::create($attributes);
                }
            } else {
                if ($this->openPerfectLumSyncFrom !== null && $this->workstation->app !== 'PerfectLum') {
                    // This authenticated GROUPS handshake explicitly declared PerfectLum.
                    $this->workstation->app = 'PerfectLum';
                    $this->workstation->save();
                }
                $preferredWorkstationName = trim((string) $this->workstation->preference('WorkstationName'));
                $desiredWorkstationName = $preferredWorkstationName !== ''
                    ? $preferredWorkstationName
                    : trim((string) ($this->req_data['name'] ?? ''));
                if ($desiredWorkstationName !== '' && $this->workstation->name != $desiredWorkstationName) {
                    $this->workstation->name = $desiredWorkstationName;
                    $this->workstation->app = $this->req_data['app'];
                    //$this->workstation->app_version = $this->req_data['appversion'];
                    $this->workstation->save();
                    event(new TreeChanged($this->facility->id));
                }
            }
            // return list of workgroups
            $this->res_data = $wg;
            if ($this->syncProduct === 'perfectlum') { app(\App\Services\Operations\NativePolicyMaterializer::class)->reconcileWorkstation((int) $this->workstation->id, 'client_registration'); }
return true;
        });
    }

    /**
     * Connect the workstation to the selected group
     *
     * @return Boolean
     */
    private function SELECTGROUP()
    {
        $selected = DB::transaction(function () {
            $workstation = Workstation::whereKey($this->workstation->id)->lockForUpdate()->first();
            if (!$workstation || $workstation->deleted_at !== null) {
                $this->error_code = DELETED;
                return false;
            }
            if ($workstation->workgroup_managed_by_server) { $this->workstation = $workstation; return true; }
$group = Workgroup::whereNull('deleted_at')->where('facility_id', $this->facility->id)
                ->whereKey($this->req_data['id'])->lockForUpdate()->first();
            if (!$group) { return false; }
            $workstation->workgroup_id = $group->id;
            $workstation->save();
            $this->workstation = $workstation;
            return true;
        });
        if (!$selected) {
            if ($this->error_code === OK) { $this->error_code = NO_WS_GROUP; }
            return false;
        }
        if ($this->syncProduct === 'perfectlum') { app(\App\Services\Operations\NativePolicyMaterializer::class)->reconcileWorkstation((int) $this->workstation->id, 'client_group_selection'); }
return true;
    }

    /**
     * Synchronize displays
     *
     * @return Boolean
     */
    private function DISPLAY()
    {
        return DB::transaction(function () {
            $workstation = Workstation::whereKey($this->workstation->id)->lockForUpdate()->first();
            if (!$workstation || $workstation->deleted_at !== null) {
                $this->error_code = DELETED;
                return false;
            }
            $this->workstation = $workstation;
            $this->logger->info('DEBUG:workstation-id: ' . $this->workstation->id);
            // firstly we disconnect all displays, then connect the ones that sent from client
            Display::whereWorkstation_id($this->workstation->id)->whereNull('deleted_at')->update(['connected' => false]);
            // update or create displays under $this->workstation
            foreach ($this->req_data as $data) {
                $d = Display::where(['client_id' => $data['id'], 'workstation_id' => $this->workstation->id])
                    ->whereNull('deleted_at')
                    ->first();
                if (!$d && app(\App\Services\EntityArchiveService::class)->blocksDisplay(
                    (int) $this->workstation->id, $data['id'], $data['serial'] ?? null
                )) { continue; }
                if (!$d) $d = new Display();
                $old = $d->serial;
                // remap
                //$data['active'] = $data['isactive'];
                $data['client_id'] = $data['id'];
                $data['connected'] = true;
                $data['workstation_id'] = $this->workstation->id;
                $data['sync'] = 1;
                $data['app'] = $this->workstation->app;
                //$data['app_version'] = $this->workstation->appversion;
                unset($data['isactive']);
                unset($data['id'], $data['deleted_at'], $data['is_deleted'], $data['created_at'], $data['updated_at']);
                foreach ($data as $name => $value) {
                    $d->$name = $value;
                }
                $d->save();
                if ($old != $d->serial) {
                    event(new TreeChanged($this->facility->id));
                }
            }
            // Some client builds only call DISPLAY/SETTINGSNAMES during remote sync,
            // so treat this as a valid heartbeat for workstation connectivity.
            $this->workstation->last_connected = Carbon::now();
            $this->workstation->save();
            if ($this->syncProduct === 'perfectlum') { app(\App\Services\Operations\NativePolicyMaterializer::class)->reconcileWorkstation((int) $this->workstation->id, 'client_display_inventory'); }
return true;
        });
    }

    /**
     * Update display preferences
     * Then send the preferences that changed on server to client
     * If client and server has changes at the same time, change on server is higher priority
     *
     * @return Boolean
     */
    private function DISPLAYPREFS()
    {
        return $this->syncStateTransaction(function () {
        // Serialize incoming echoes with web edits, including empty client polls.
        $this->workstation = Workstation::query()->whereKey($this->workstation->id)->lockForUpdate()->firstOrFail();
        if ($this->workstation->deleted_at !== null) {
            $this->error_code = DELETED;
            return false;
        }
        // These preference names have a value mutator with side effects
        // beyond this row: DisplayPreference::setValueAttribute() also
        // writes to the related Display record's own columns and can fire
        // a TreeChanged event. They must keep going through Eloquent's
        // updateOrCreate() so that mutator still runs; every other
        // preference name is safe to batch as plain SQL below.
        static $namesWithSideEffects = [
            'SerialNumber', 'Model', 'Manufacturer', 'ResolutionHorizontal', 'ResolutionVertical',
        ];
        // Resolve every display referenced in this request in a single
        // query instead of one query per display (was: getDisplay() called
        // once per display inside the loop below).
        $displaysByClientId = $this->lockSyncRows(
            $this->workstation->displays()->whereNull('deleted_at')->getQuery()
        )->whereNull('deleted_at')->keyBy('client_id');
        if ($displaysByClientId->isEmpty()) {
            return true;
        }
        foreach ($displaysByClientId as $display) {
            if (!is_numeric($display->id)) {
                $this->logger->error("Invalid display_id: " . $display->id);
            }
        }
        $displayIds = $displaysByClientId->pluck('id')->unique()->values()->all();
        // Fetch ALL existing preference rows for every display in this
        // request in one query. Previously this was 1 query per display
        // just to read server changes, plus 1 more query per preference
        // name per display inside updateOrCreate() - an N+1 pattern that
        // could add up to hundreds of sequential DB round trips for a
        // single sync request, which is what was starving the shared
        // hosting account's PHP worker pool and causing 408s across other
        // sites on the same account (remote.qbx.info's /api/notifications
        // included).
        $existingByDisplay = $this->lockSyncRows(
            DisplayPreference::whereIn('display_id', $displayIds)
        )->groupBy('display_id');
        $rowsToInsert = [];
        $valueUpdatesById = [];
        $idsToMarkSynced = [];
        foreach ($displaysByClientId as $client_id => $display) {
            $prefs = $this->req_data[$client_id] ?? [];
            $existing = $existingByDisplay->get($display->id, collect());
            // Get changes on server to send to client
            $serverChanges = $existing->where('sync', 0);
            $hardware = $serverChanges->whereIn('name', DisplayPreference::CALIBRATION_HARDWARE_NAMES);
            // A partial echo should retry the whole pair, including the matching value.
            if (!$this->chromaSyncPilot && $hardware->count() === 2 && $hardware->pluck('name')->unique()->count() === 2
                && $hardware->every(fn ($p) => $this->permitsOpenPerfectLumOutboundChange($p->getRawOriginal('updated_at')))) {
                $confirmed = $hardware->every(fn ($p) => array_key_exists($p->name, $prefs)
                    && $this->sameDisplayPreference($p->name, $p->value, $prefs[$p->name]));
                foreach ($hardware as $p) {
                    if ($confirmed) {
                        $idsToMarkSynced[] = $p->id;
                    } else {
                        $this->res_data[$client_id][$p->name] = $p->value;
                    }
                    unset($prefs[$p->name]);
                }
                $serverChanges = $serverChanges->diff($hardware);
            }
            foreach ($serverChanges as $p) {
                if (!$this->chromaSyncPilot && $this->permitsOpenPerfectLumOutboundChange($p->getRawOriginal('updated_at'))) {
                    $matches = array_key_exists($p->name, $prefs)
                        && $this->sameDisplayPreference($p->name, $p->value, $prefs[$p->name]);
                    if ($matches) $idsToMarkSynced[] = $p->id;
                    else $this->res_data[$client_id][$p->name] = $p->value;
                }
                // unset p['name'] so it does not update value from client
                unset($prefs[$p['name']]);
            }
            // DISPLAYPREFS is incremental; omitted fields retain visibility.
            // Index existing rows by name for lookup (first match wins,
            // same as the old updateOrCreate()'s implicit ->first()).
            $existingByName = [];
            foreach ($existing as $row) {
                if (!array_key_exists($row->name, $existingByName)) {
                    $existingByName[$row->name] = $row;
                }
            }
            // Update data from client
            // prefer server change: only update if server did not change
            // (guaranteed above, since a matched name was already unset()
            // from $prefs)
            foreach ($prefs as $name => $value) {
                if (in_array($name, $namesWithSideEffects, true)) {
                    $where = array('display_id' => $display->id, 'name' => $name);
                    $update_data = array('value' => $value, 'visible' => 1, 'sync' => 1);
                    DisplayPreference::updateOrCreate($where, $update_data);
                    continue;
                }
                if (isset($existingByName[$name])) {
                    $id = $existingByName[$name]->id;
                    $valueUpdatesById[$id] = $value;
                } else {
                    $rowsToInsert[] = [
                        'display_id' => $display->id,
                        'name' => $name,
                        'value' => $value,
                        'visible' => 1,
                        'sync' => 1,
                        'created_at' => now()->toDateTimeString(),
                        'updated_at' => now()->toDateTimeString(),
                    ];
                }
            }
        }
        if (!empty($valueUpdatesById)) {
            $this->bulkUpdatePreferenceValues('display_preferences', $valueUpdatesById, ['visible' => 1, 'sync' => 1]);
        }
        if (!empty($rowsToInsert)) {
            DB::table('display_preferences')->insert($rowsToInsert);
        }
        if (!empty($idsToMarkSynced)) {
            DisplayPreference::whereIn('id', $idsToMarkSynced)->update(['sync' => 1]);
        }
        return true;
        });
    }

    private function sameDisplayPreference(string $name, mixed $expected, mixed $reported): bool
    {
        if (in_array($name, ['exclude', 'InternalSensor'], true)) {
            $boolean = static fn ($value) => filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
            return $boolean($expected) !== null && $boolean($expected) === $boolean($reported);
        }
        if ($name === 'InstalationDate') {
            return str_replace('-', '.', (string) $expected) === str_replace('-', '.', (string) $reported);
        }
        return (string) ($expected ?? '') === (string) ($reported ?? '');
    }


    /**
     * Update the workstation preferences from client
     * Then send the preferences that changed on server to client
     * If client and server has changes at the same time, change on server is higher priority
     *
     * @return Boolean
     */
    private function retryOnDeadlock(\Closure $callback, int $attempts = 5)
    {
        for ($attempt = 1; ; $attempt++) {
            try {
                return $callback();
            } catch (\Illuminate\Database\QueryException $e) {
                $deadlock = ($e->getCode() === '40001') || (strpos($e->getMessage(), 'Deadlock found') !== false) || (strpos($e->getMessage(), '1213') !== false);
                if (!$deadlock || $attempt >= $attempts) { throw $e; }
                usleep(random_int(50000, 250000));
            }
        }
    }

    /**
     * Update the "value" column (plus any extra static columns, e.g.
     * visible/sync) for many preference rows in a single UPDATE statement,
     * keyed by the table's primary key `id` (guaranteed unique - unlike
     * display_id/name or workstation_id/name, neither of which has a
     * unique constraint in the current schema, so a native MySQL
     * "INSERT ... ON DUPLICATE KEY UPDATE" upsert cannot be used safely
     * here without a schema migration).
     *
     * @param string $table
     * @param array<int, mixed> $valueById id => new value
     * @param array<string, mixed> $staticColumns extra column => value applied to every row
     */
    private function bulkUpdatePreferenceValues(string $table, array $valueById, array $staticColumns = []): void
    {
        if (empty($valueById)) {
            return;
        }

        $ids = array_keys($valueById);

        $valueCase = 'CASE id ';
        $bindings = [];
        foreach ($valueById as $id => $value) {
            $valueCase .= 'WHEN ? THEN ? ';
            $bindings[] = $id;
            $bindings[] = $value;
        }
        $valueCase .= 'END';

        $setSql = "value = {$valueCase}";
        foreach ($staticColumns as $column => $value) {
            $setSql .= ", {$column} = ?";
            $bindings[] = $value;
        }
        $setSql .= ', updated_at = ?';
        $bindings[] = now()->toDateTimeString();

        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        DB::update(
            "UPDATE {$table} SET {$setSql} WHERE id IN ({$placeholders})",
            array_merge($bindings, $ids)
        );
    }

    private function PREFERENCES()
    {
        return $this->syncStateTransaction(function () {
        // The native policy writer, legacy manual settings editor and this sync
        // path serialize on the same workstation row before touching preferences.
        $this->workstation = Workstation::query()->whereKey($this->workstation->id)->lockForUpdate()->firstOrFail();
        if ($this->workstation->deleted_at !== null) { $this->error_code = DELETED; return false; }
        if ($this->syncProduct === 'perfectchroma') {
            // The shared desktop client still sends PerfectLum's medical QA
            // keys. Never retain or return them for a Chroma workstation.
            if (!$this->chromaSyncPilot) {
                $this->workstation->preferences()
                    ->whereIn('name', self::PERFECTLUM_ONLY_QA_PREFERENCES)->delete();
            }
            $this->req_data = array_diff_key(
                $this->req_data,
                array_flip(self::PERFECTLUM_ONLY_QA_PREFERENCES)
            );
        }
        $nativeBridge = $this->syncProduct === 'perfectlum'
            ? app(\App\Services\Operations\NativePolicyMaterializer::class) : null;
        $this->req_data = $nativeBridge?->canonicalIncomingPreferences((int) $this->workstation->id, $this->req_data)
            ?? $this->req_data;
        $incomingData = $this->req_data;
        // A policy mutation may have committed before a later target reconcile
        // failed. Rebuild authoritative desired values before considering echo.
        $nativeBridge?->reconcileWorkstation((int) $this->workstation->id, 'sync_preflight');
        $nativeObservation = $nativeBridge?->observeIncoming((int) $this->workstation->id, $incomingData)
            ?? ['managed' => [], 'matched' => []];

        // Get server changes to send to client
        $existingRows = $this->lockSyncRows($this->workstation->preferences()->getQuery());
        $blockedPreferences = app(\App\Services\PreferenceConflictService::class)->reconcile($this->workstation, $existingRows, $this->req_data, $nativeObservation['managed']);
        $serverChanges = $existingRows->where('sync', 0)->reject(fn ($pref) => in_array($pref->name, $blockedPreferences, true));
        // Pending server values remain authoritative even if a conflict or
        // the QA bundle rules keep them out of this response.
        foreach ($serverChanges as $pending) unset($this->req_data[$pending->name]);
        $eligible = $existingRows->reject(fn ($pref) => in_array($pref->name, $blockedPreferences, true))->filter(
            fn ($preference) => $this->permitsOpenPerfectLumOutboundChange($preference->getRawOriginal('updated_at'))
        );
        $serverChanges = $eligible->where('sync', 0);
        $idsToMarkSynced = [];
        if (!$this->chromaSyncPilot) {
            foreach ($serverChanges as $key => $preference) {
                $matched = in_array($preference->name, $nativeObservation['managed'], true)
                    ? isset($nativeObservation['matched'][$preference->name])
                    : $this->workstationPreferenceEchoMatches($preference, $incomingData);
                if ($matched) {
                    $idsToMarkSynced[] = $preference->id;
                    $serverChanges->forget($key);
                }
            }
        }

        // Only pending work can trigger a QA bundle. Its eligible companions
        // are still available if part of the bundle needs delivery.
        $serverChanges = $nativeBridge?->outboundPreferences((int) $this->workstation->id, $serverChanges, $incomingData, $eligible, $blockedPreferences)
            ?? $serverChanges;

        if ($this->chromaSyncPilot) {
            $gammaRows = $serverChanges->where('name', 'Gamma');
            $pilotGamma = $this->chromaSyncPilot->allowsGammaTargets() && $gammaRows->count() === 1
                ? $gammaRows->first() : null;
            $curves = $existingRows->where('name', 'CalibrationType');
            $gammaIsActive = $curves->count() === 1 && (bool) $curves->first()->sync
                && $curves->first()->value === 'Gamma'
                && ($incomingData['CalibrationType'] ?? 'Gamma') === 'Gamma';
            if ($pilotGamma && $gammaIsActive && is_numeric($pilotGamma->value)) {
                $echo = $incomingData['Gamma'] ?? null;
                if (is_numeric($echo) && (float) $echo === (float) $pilotGamma->value) {
                    $idsToMarkSynced[] = $pilotGamma->id;
                } else {
                    $this->res_data['Gamma'] = $pilotGamma->value;
                }
            }
        }
        foreach ($this->chromaSyncPilot ? [] : $serverChanges as $p) {
            if (in_array($p->name, ['WhiteLevel', 'BlackLevel', 'ColorTemperature', 'ColorTemperatureAdjustment'], true) && trim((string) $p->value) === '') { unset($this->req_data[$p->name]); continue; }
            $this->res_data[$p->name] = $p->value;
            // unset p['name'] so it does not update value from client
            unset($this->req_data[$p->name]);
            if ($p->id && !in_array($p->name, $nativeObservation['managed'], true)
                && !$this->workstationPreferenceRequiresAck($p->name)) {
                $idsToMarkSynced[] = $p->id;
            }
        }
        // WorkstationPreference has no value mutator/observer side effects
        // (unlike DisplayPreference), so a plain mass update is safe here.
        if (!empty($idsToMarkSynced)) {
            WorkstationPreference::whereIn('id', $idsToMarkSynced)->toBase()->update(['sync' => 1]);
        }
        $nativeBridge?->markSent((int) $this->workstation->id, array_keys($this->res_data));

        if (!empty($this->req_data)) {
            // Fetch every existing row this request could touch in one
            // query, instead of one query per preference name inside
            // updateOrCreate() (was: 1 query per $name below).


            // Index by name (first match wins, same as the old
            // updateOrCreate()'s implicit ->first()).
            $existingByName = [];
            foreach ($existingRows as $row) {
                if (!array_key_exists($row->name, $existingByName)) {
                    $existingByName[$row->name] = $row;
                }
            }

            $rowsToInsert = [];
            $valueUpdatesById = [];

            foreach ($this->req_data as $name => $value) {
                if (isset($existingByName[$name])) {
                    // Repeated values are sync traffic, not new user edits.
                    if ((string) $existingByName[$name]->value === (string) $value) continue;
                    $valueUpdatesById[$existingByName[$name]->id] = $value;
                } else {
                    $rowsToInsert[] = [
                        'workstation_id' => $this->workstation->id,
                        'name' => $name,
                        'value' => $value,
                        'sync' => 1,
                        'created_at' => now()->toDateTimeString(),
                        'updated_at' => now()->toDateTimeString(),
                    ];
                }
            }

            if (!empty($valueUpdatesById)) {
                $this->bulkUpdatePreferenceValues('workstation_preferences', $valueUpdatesById, ['sync' => 1]);
            }
            if (!empty($rowsToInsert)) {
                DB::table('workstation_preferences')->insert($rowsToInsert);
            }
        }

        if (!$this->chromaSyncPilot
            && (array_key_exists('WorkstationName', $incomingData) || $this->workstation->preferences()->where('name', 'WorkstationName')->exists())) {
            $this->syncWorkstationNameFromPreference();
        }

        // LastScheduling is client evidence, not a mirror of desired policy.

        // update workstation.last_connected
        $this->workstation->last_connected = Carbon::now();
        $this->workstation->save();

        return true;
        });
    }

    /**
     * Add Display working hours
     *
     * @return Boolean
     */
    private function DISPLAYHOURS()
    {
        try {
            $partition = \App\Support\DisplayHoursPayload::partition($this->req_data);
        } catch (\InvalidArgumentException $e) {
            $this->error_code = XML_NOT_VALID;
            $this->logger->warning('sync_display_hours_rejected', [
                'facility_id' => $this->facility?->id, 'workstation_id' => $this->workstation?->id,
                'reason' => $e->getMessage(),
                'date_shapes' => \App\Support\DisplayHoursPayload::dateShapes($this->req_data),
            ]);
            return false;
        }
        // Native clients acknowledge a whole batch. Retain invalid rows durably
        // before acknowledging them; a missing date must never be guessed.
        foreach ($partition['invalid'] as $clientId => $issues) {
            $display = $this->getDisplay($clientId);
            if (!$display) continue;
            foreach ($issues as $issue) {
                try {
                    $created = \App\Support\DisplayHoursQuarantine::retain(
                        (int) $this->workstation->id, (int) $display->id, $issue);
                } catch (\Throwable $e) {
                    $this->error_code = XML_NOT_VALID;
                    logger()->error('Display hours evidence could not be retained');
                    return false;
                }
                if ($created) $this->logger->warning('sync_display_hours_quarantined', [
                    'facility_id' => $this->facility?->id, 'workstation_id' => $this->workstation?->id,
                    'reason' => $issue['reason'],
                    'date_shapes' => \App\Support\DisplayHoursPayload::dateShapes([$clientId => [$issue['record']]]),
                ]);
            }
        }
        foreach ($partition['valid'] as $clientId => $records) {
            DB::transaction(function () use ($clientId, $records) {
                $display = $this->workstation->displays()->where('client_id', $clientId)
                    ->whereNull('deleted_at')->lockForUpdate()->first();
                if (!$display) return;
                foreach ($records as $record) {
                    DisplayHour::updateOrCreate(
                        ['start' => $record['start'], 'display_id' => $display->id],
                        ['duration' => $record['duration'], 'end' => $record['end']]
                    );
                }
            });
        }
        return true;
    }

    /**
     * Update display statuses
     *
     * @return Boolean
     */
    private function DISPLAYSTATUSES()
    {
        foreach ($this->req_data as $client_id => $statuses) {
            $changed = false;
            $statusChanged = false;
            // Get display id
            $display = $this->getDisplay($client_id);
            if (!$display) continue;

            $oldStatus = $display->status;
            $newStatus = Display::STATUS_OK;
            $errors = [];
            $evaluated = false;
            // Compare with error limits values
            foreach ($statuses as $name => $value) {
                if ($name === 'white_dev') continue;
                // Find the error limit
                $limit = ErrorLimit::find($name);
                if (!$limit && $name !== 'all_qa_steps_ok') {
                    $this->logger?->warning('Unknown client status metric', ['metric' => $name]);
                    continue;
                }
                $evaluated = true;
                // Compare $value with the limit value
                // This protocol boolean has an explicit meaning even on a server
                // with no optional error-limit catalog installed.
                if (!($limit ? $limit->eval($value) : (string) $value === '1')) {
                    $newStatus = Display::STATUS_FAILED;
                    if ($name == 'all_qa_steps_ok') {
                        $msg = 'QA Steps Not OK';
                    } else {
                        $msg = $limit->name . ' Error: ' . $value . $limit->ioperator . $limit->value;
                    }
                    $errors[] = $msg;
                }
            }
            // An empty/unsupported status report is not evidence of recovery.
            if (!$evaluated) continue;
            app(\App\Services\SyncAlertService::class)->thresholds($display, $newStatus, $errors);
        }
        return true;
    }

    private function historyCanDriveDisplayStatus($history): bool
    {
        if ((bool) ($history->disabled ?? false) || !in_array((int) ($history->result ?? 0), [2, 3], true)) return false;
        $type = (int) ($history->type ?? 0);
        if (in_array($type, [1, 2, 3, 10, 11, 31, 71], true)) {
            return true;
        }

        if ($type === 41) {
            return false;
        }

        $name = mb_strtolower(trim((string) ($history->name ?? '')));
        $regulation = mb_strtolower(trim((string) ($history->regulation ?? '')));
        $text = trim($name . ' ' . $regulation);

        if ($text === '' || str_contains($text, 'display test pattern') || $regulation === 'smpte') {
            return false;
        }

        foreach (['calibration', 'conformance', 'mqsa', 'everlight', 'full black', 'din ', 'ny pdm', 'tg18-qc qa test'] as $needle) {
            if (str_contains($text, $needle)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Calibration Tasks synchronization
     *
     * @return Bosolean
     */


    private function CALTASKS()
    {
        return $this->syncStateTransaction(function () {
        $this->workstation = Workstation::query()->whereKey($this->workstation->id)->lockForUpdate()->firstOrFail();
        if ($this->workstation->deleted_at !== null) { $this->error_code = DELETED; return false; }
        if ($this->syncProduct === 'perfectlum') {
            app(\App\Services\Operations\NativePolicyMaterializer::class)->reconcileWorkstation((int) $this->workstation->id, 'caltasks_preflight');
            app(\App\Services\Operations\NativeDisplayProgram::class)->reconcileWorkstation((int) $this->workstation->id);
        }
        $delivery = app(\App\Services\Operations\NativeTaskDelivery::class);
        $delivery->capturePending($this->workstation);
        $pilot = $this->syncProduct === 'perfectlum' ? PerfectLumOnceStop::forStation($this->workstation) : null;
        $copies = $pilot?->candidates($this->req_data['tasks'] ?? []) ?? [];
        // Observed 4.1.27 uploads the same positive next run after its local
        // Enable Task checkbox is cleared. Missing activation is not evidence
        // of either state in this build; retain explicit web-owned decisions.
        $cannotInferActivation = $this->syncProduct === 'perfectlum'
            && $this->workstation->preference('appversion') === '4.1.27.b2610270_feature_auto-update';
        if (isset($this->req_data['tasks'])) {
            $batch = $this->req_data['tasks'];
            if ($this->syncProduct === 'perfectlum' && \App\Support\PerfectLumClient::matches($this->workstation->app)) {
                $batch = OnceExecutionGuard::filter($this->workstation, $batch);
            }
            foreach ($batch as $task) {
                $display = $this->getDisplay($task['displayId']);
                if (!$display) continue;

                $isServerTask = ctype_digit((string) ($task['serverTaskId'] ?? '')) && (int) $task['serverTaskId'] > 0;
                if ($isServerTask && $this->openPerfectLumSyncFrom !== null
                    && (!\App\Support\IntegrationSafety::permitsTask((int) $task['serverTaskId'])
                        || !Task::query()->whereKey((int) $task['serverTaskId'])->where('display_id', $display->id)
                            ->where('created_at', '>=', $this->openPerfectLumSyncFrom)->exists())) continue;
                if ($isServerTask && ($tombstone = $delivery->tombstone((int) $task['serverTaskId'], (int) $display->id))) {
                    $this->res_data['tasks'][] = $tombstone;
                    continue;
                }
                if ($isServerTask && $this->isArchivedServerTaskForCurrentDisplay((int) $task['serverTaskId'], $display)) {
                    $deletePayload = $task;
                    $deletePayload['deleted'] = 1;
                    $deletePayload['nextrun'] = 0;
                    $this->res_data['tasks'][] = $deletePayload;
                    $this->logger->info('DEBUG: SEND_DELETE_FOR_ARCHIVED_SERVER_CALTASK ' . json_encode([
                        'workstation_id' => $this->workstation?->id,
                        'display_id' => $display->id,
                        'server_task_id' => $task['serverTaskId'] ?? null,
                    ]));
                    continue;
                }

                if ($isServerTask) { // server task
                    $where = array('id' => $task['serverTaskId'], 'display_id' => $display->id);
                } else { // client task
                    $where = array('client_id' => $task['taskId'], 'display_id' => $display->id);
                }

                $existingTask = Task::where($where)->first();
                if ($existingTask && !\App\Support\IntegrationSafety::permitsTask((int) $existingTask->id)) continue;
                if ($existingTask && $this->syncProduct === 'perfectlum'
                    && !app(\App\Services\Operations\NativeDisplayProgram::class)->acceptsIncoming($existingTask, $task)) continue;
                // A native client may echo a known server row, but cannot allocate its ID.
                if ($isServerTask && !$existingTask) continue;
                if ($this->syncProduct === 'perfectchroma') {
                    $this->normalizeChromaTaskRuntime($task, $existingTask, $display);
                }
                if ($existingTask && $pilot?->pendingMirror($existingTask, $task)) continue;
                if ($existingTask && $this->syncProduct === 'perfectlum') $task = $this->normalizeCalibrationTaskReceipt($existingTask, $task);
                $nativeDisabled = $this->syncProduct === 'perfectlum' ? $this->clientCalibrationTaskDisabled($task, $cannotInferActivation) : null;
                if ($nativeDisabled !== null) $task['disabled'] = $nativeDisabled;
                $sameOnceSchedule = true;
                if ($existingTask && !$isServerTask && $this->syncProduct === 'perfectlum') {
                    foreach (['type', 'schtype', 'startdate', 'starttime', 'testpattern'] as $field) {
                        if (array_key_exists($field, $task) && !$this->sameManagedScheduleField($field, $task[$field], $existingTask->getRawOriginal($field))) {
                            $sameOnceSchedule = false;
                            break;
                        }
                    }
                }
                $explicitClientReschedule = $existingTask && !$isServerTask && !$sameOnceSchedule
                    && $this->syncProduct === 'perfectlum' && (int) ($task['nextrun'] ?? 0) > now()->timestamp
                    && (int) $task['nextrun'] > max((int) $existingTask->lastrun, (int) ($task['lastrun'] ?? 0));
                if ($explicitClientReschedule) {
                    $task['lastrun'] = (int) $existingTask->lastrun;
                    unset($task['status']);
                }
                // Native rows mirror the display-wide latest run, including
                // completed one-shots with no linked report. Preserve a confirmed
                // completion or linked execution until explicitly rescheduled.
                if (($isServerTask || $this->syncProduct === 'perfectlum') && $existingTask && $sameOnceSchedule
                    && (int) $existingTask->schtype === ScheduleType::ONCE
                    && (int) $existingTask->nextrun === 0 && (int) $existingTask->lastrun > 0
                    && (($this->syncProduct === 'perfectlum' && (int) $existingTask->sync === 1)
                        || DB::table('native_history_task_links')->where('task_id', $existingTask->id)->exists())) {
                    if (!$isServerTask || $this->syncProduct !== 'perfectlum' || !$this->firstMeasurementFinish($existingTask, $task)) {
                        $task['lastrun'] = (int) $existingTask->lastrun;
                    }
                    unset($task['status']);
                }
                // Native 4.1.22 seeds a newly received task with the display's
                // previous execution of the same type. That is receipt metadata,
                // not an execution of a task created later on the server.
                $previousDisplayRun = null;
                if ($isServerTask && $existingTask && (int) ($task['lastrun'] ?? 0) > 0
                    && $existingTask->getRawOriginal('created_at')) {
                    $createdAt = Carbon::parse($existingTask->getRawOriginal('created_at'), 'UTC')->timestamp;
                    if ((int) $task['lastrun'] < $createdAt) {
                        if ($this->syncProduct === 'perfectlum' && !$existingTask->lastrun && $existingTask->user_id
                            && in_array($existingTask->type, ['cal', 'awl', 'con', 'vwl'], true)
                            && \App\Support\PerfectLumClient::matches($this->workstation->app)
                            && $this->workstation->preference('appversion') === '4.0') {
                            $previousDisplayRun = (int) $task['lastrun'];
                        }
                        $task['lastrun'] = (int) $existingTask->lastrun;
                        unset($task['status']);
                    }
                }
                if (!$isServerTask && !$existingTask && $delivery->replacingClientTask((int) $display->id, (int) ($task['taskId'] ?? 0))) continue;
                $managedSchedule = $isServerTask && $existingTask
                    ? DB::table('operations_native_schedule_targets')->where('task_id', $existingTask->id)->first()
                    : null;
                if ($managedSchedule && !(int) $existingTask->sync && !$delivery->acceptEcho($existingTask, $task)) continue;
                if ($managedSchedule && !in_array($managedSchedule->state, ['released', 'removal_unconfirmed', 'retire_queued'], true)) {
                    $scheduleFields = ['type', 'testpattern', 'schtype', 'startdate', 'starttime', 'dayofmonth',
                        'daysofweek', 'everynday', 'everynweek', 'monthes', 'nthflag', 'weekofmonth', 'disabled'];
                    $changed = (int) ($task['deleted'] ?? 0) === 1;
                    foreach ($scheduleFields as $field) {
                        if (array_key_exists($field, $task)
                            && !$this->sameManagedScheduleField($field, $task[$field], $existingTask->getRawOriginal($field))) {
                            $changed = true;
                        }
                    }
                    if ($changed) {
                        DB::table('operations_native_schedule_targets')->where('id', $managedSchedule->id)->update([
                            'state' => 'conflict', 'reason' => 'Client reported changed or removed managed schedule', 'updated_at' => now(),
                        ]);
                        continue;
                    }
                    if (!$delivery->acceptEcho($existingTask, $task)) continue;
                    // The client can report run outcome, but its task payload
                    // must not replace the policy-owned schedule definition.
                    $observed = ['updated_at' => now()];
                    foreach (['status', 'lastrun'] as $field) {
                        if (array_key_exists($field, $task)) $observed[$field] = $task[$field];
                    }
                    if ((int) $existingTask->lastrun > 0 && (int) ($task['lastrun'] ?? 0) <= (int) $existingTask->lastrun) {
                        unset($observed['status']);
                        $observed['lastrun'] = (int) $existingTask->lastrun;
                    }
                    $reportedNext = $this->resolveCalibrationTaskNextRun($display, $task);
                    if ($reportedNext !== null) $observed['nextrun'] = $reportedNext;
                    if ((int) $existingTask->schtype === ScheduleType::ONCE) {
                        $startDate = str_replace('.', '-', (string) $existingTask->getRawOriginal('startdate'));
                        $timezone = $display->workstation?->workgroup?->facility?->timezone ?: 'UTC';
                        try {
                            $due = Carbon::createFromFormat('Y-m-d H:i', $startDate.' '.(string) $existingTask->starttime, $timezone)->timestamp;
                            if ((int) ($task['lastrun'] ?? 0) >= $due && $due > 0) $observed['nextrun'] = 0;
                        } catch (\Throwable) {
                            // Keep the client's reported outcome without inventing a due time.
                        }
                    }
                    DB::table('tasks')->where('id', $existingTask->id)->update($observed);
                    $this->reconcileUnlinkedCalibrationHistory($display, $existingTask->refresh());
                    app(\App\Services\Operations\NativeCalibrationScheduleService::class)->observe((int) $existingTask->id);
                    continue;
                }

                if (in_array($task['deleted'] ?? false, [true, 1, '1'], true)) {
                    if ($existingTask && !$managedSchedule) $delivery->acceptClientDeletion($existingTask, $task);
                    continue;
                }

                // A completed run of an already bound native row remains evidence even
                // while a web edit is pending. This never acknowledges its definition.
                if ($this->syncProduct === 'perfectlum' && $existingTask && !(int) $existingTask->sync
                    && (int) $existingTask->client_id > 0 && (int) ($task['taskId'] ?? 0) === (int) $existingTask->client_id
                    && (int) ($task['lastrun'] ?? 0) > (int) $existingTask->lastrun
                    && (int) $task['lastrun'] <= now()->timestamp + 300
                    && (!$existingTask->getRawOriginal('created_at') || (int) $task['lastrun'] >= Carbon::parse($existingTask->getRawOriginal('created_at'), 'UTC')->timestamp)) {
                    $runtime = ['lastrun' => (int) $task['lastrun']];
                    if (isset($task['status'])) $runtime['status'] = (int) $task['status'];
                    if (in_array((int) $existingTask->schtype, [ScheduleType::ONCE, ScheduleType::STARTUP], true)) $runtime['nextrun'] = 0;
                    DB::table('tasks')->where('id', $existingTask->id)->update($runtime);
                    $existingTask->refresh();
                }
                $activationEdit = $this->syncProduct === 'perfectlum' && $nativeDisabled !== null && $existingTask
                    && (int) $existingTask->sync === 1 && $nativeDisabled !== (int) $existingTask->disabled
                    && $this->isCompleteClientCalibrationTaskPayload($task);
                $clientEdit = $existingTask && !$managedSchedule && $this->isCompleteClientCalibrationTaskPayload($task)
                    && $delivery->acceptsConfirmedClientEdit($existingTask, $task);
                if ($existingTask && !$clientEdit && !$delivery->acceptEcho($existingTask, $task, (bool) $activationEdit)) continue;
                if (!$isServerTask && !$existingTask && !$this->isCompleteClientCalibrationTaskPayload($task)) {
                    $this->logger->info('DEBUG: SKIP_INCOMPLETE_CLIENT_CALTASK ' . json_encode([
                        'display_id' => $display->id,
                        'client_task_id' => $task['taskId'] ?? null,
                        'payload_keys' => array_keys($task),
                    ]));
                    continue;
                }

                // Only client protocol fields may be written; database identities are server-owned.
                $clientFields = array_flip([
                    'displayId', 'serverTaskId', 'taskId', 'type', 'testpattern', 'schtype',
                    'startdate', 'starttime', 'dayofmonth', 'daysofweek', 'everynday',
                    'everynweek', 'monthes', 'nthflag', 'weekofmonth', 'status', 'nextrun',
                    'lastrun', 'deleted', 'disabled',
                ]);
                $update_data = array_intersect_key($task, $clientFields);
                if (array_key_exists('disabled', $task)) {
                    $flag = filter_var($task['disabled'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                    if ($flag !== null) {
                        $update_data['disabled'] = $flag ? 1 : 0;
                        $update_data['activation_known'] = 1;
                    } else {
                        unset($update_data['disabled']);
                        $update_data['activation_known'] = 0;
                    }
                } elseif (!$existingTask || (!$isServerTask && (int) $existingTask->schtype === ScheduleType::STARTUP
                    && !DB::table('native_task_deliveries')->where('task_id', $existingTask->id)->exists())) {
                    $update_data['activation_known'] = 0;
                }
                $update_data['display_id'] = $display->id;
                $update_data['displayId'] = $display->client_id;
                $update_data['sync'] = 1;
                $timestamp = Carbon::now()->toDateTimeString();
                if (!$existingTask) {
                    $update_data['created_at'] = $timestamp;
                }
                $update_data['updated_at'] = $timestamp;
                if ($existingTask) {
                    $update_data['lastrun'] = max((int) $existingTask->lastrun, (int) ($task['lastrun'] ?? 0));
                    // A compact/default task status cannot erase an outcome already
                    // imported from HISTORY at the same or a newer execution time.
                    if ((int) $existingTask->lastrun > 0 && (int) ($task['lastrun'] ?? 0) <= (int) $existingTask->lastrun) {
                        unset($update_data['status']);
                    }
                }


                $resolvedNextRun = $this->resolveCalibrationTaskNextRun($display, $task);
                if ($resolvedNextRun !== null) {
                    $update_data['nextrun'] = $resolvedNextRun;
                }

                if (($nativeDisabled === null && $existingTask?->activation_known && $existingTask?->disabled) || $nativeDisabled === 1) $update_data['nextrun'] = 0;

                $completedOneShot = !$explicitClientReschedule && $this->shouldCloseCompletedOneShotCalibrationTask($task, $existingTask);
                if ($completedOneShot) {
                    $update_data['nextrun'] = 0;
                }

                if ($this->syncProduct === 'perfectchroma') {
                    // Native runtime is authoritative, including an explicit zero.
                    // A previous display result must not close a future Once task.
                    if (array_key_exists('nextrun', $task)) {
                        $update_data['nextrun'] = max(0, (int) $task['nextrun']);
                    }
                    $disabled = array_key_exists('disabled', $task)
                        ? filter_var($task['disabled'], FILTER_VALIDATE_BOOLEAN)
                        : ($existingTask && $existingTask->activation_known && $existingTask->disabled);
                    if ($disabled) $update_data['nextrun'] = 0;
                }

                $previousNextRun = (int) ($existingTask?->nextrun ?? 0);
                $savedTask = Task::updateOrCreate($where, $update_data);
                if ($clientEdit) $delivery->rememberClientEdit($savedTask, $previousNextRun);
                if ($savedTask->wasRecentlyCreated && !$isServerTask && $this->syncProduct === 'perfectlum') {
                    app(\App\Services\Operations\TaskCreationOrigin::class)->record($savedTask, 'pc_client');
                }
                if ($this->syncProduct === 'perfectlum') $delivery->stopExecutedOnce($savedTask);
                if ($completedOneShot && $this->syncProduct === 'perfectlum' && (int) ($task['nextrun'] ?? 0) > 0) {
                    $savedTask->sync = 0; $savedTask->saveQuietly();
                }
                if ($isServerTask) $this->reconcileUnlinkedCalibrationHistory($display, $savedTask);
                // Opening the 4.0 Scheduler restores the last display measurement,
                // even after a zero-time update. Record the accepted echo separately.
                if ($previousDisplayRun && !$managedSchedule && !$savedTask->lastrun && $savedTask->client_id
                    && (int) $savedTask->client_id === (int) ($task['taskId'] ?? 0)) {
                    \App\Services\Operations\PerfectLumPreviousRun::observe($savedTask, $this->workstation, $previousDisplayRun);
                }
            }
        }

        // Clean native rows are omitted from later CALTASKS uploads. A report
        // received after its completion echo must still be reconcilable on an
        // empty retry, without retransmitting or restarting the completed task.
        if ($this->syncProduct === 'perfectlum') {
            $unlinked = Task::query()->with('display')->whereHas('display', fn ($q) => $q->where('workstation_id', $this->workstation->id))
                ->whereIn('type', ['cal', 'awl', 'con', 'vwl', 'dtp', 'tqq'])->where('schtype', ScheduleType::ONCE)
                ->where(fn ($q) => $q->where('nextrun', 0)->orWhereExists(fn ($managed) => $managed->selectRaw('1')
                    ->from('operations_native_schedule_targets as s')->whereColumn('s.task_id', 'tasks.id')
                    ->whereIn('s.state', ['queued', 'sent_unconfirmed', 'observed'])))
                ->where('lastrun', '>', 0)->where('deleted', 0)->where('disabled', 0)
                ->whereExists(fn ($q) => $q->selectRaw('1')->from('native_task_deliveries as d')
                    ->whereColumn('d.task_id', 'tasks.id')->where(fn ($seen) => $seen->whereNotNull('d.observed_at')
                        ->orWhere(fn ($run) => $run->whereNotNull('d.execution_observed_at')->whereColumn('d.last_observed_lastrun', 'tasks.lastrun'))))
                ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('native_history_task_links as l')->whereColumn('l.task_id', 'tasks.id'))
                ->orderByDesc('id')->limit(50)->get();
            foreach ($unlinked as $completed) $this->reconcileUnlinkedCalibrationHistory($completed->display, $completed);
            \App\Services\Operations\PerfectLumConformanceEcho::reconcile($this->workstation);
        }
        $delivery->capturePending($this->workstation);
        foreach ($delivery->pendingPayloads($this->workstation) as $payload) {
            $this->res_data['tasks'][] = $payload;
        }
        if ($copies) {
            foreach ($pilot->corrections($copies, $this->res_data['tasks'] ?? [], $delivery) as $stop) {
                $this->res_data['tasks'][] = $stop;
            }
        }
        // Client-originated deletion has already been observed in this request.
        $this->workstation->tasks()->where(['deleted' => 1, 'tasks.sync' => 1])->toBase()->delete();
        });
    }

    private function normalizeChromaTaskRuntime(array &$task, ?Task $existing, Display $display): void
    {
        // This client seeds tasks with the display's latest result. Only reject
        // a timestamp that demonstrably predates this schedule, not all imports.
        if ((int) ($task['schtype'] ?? $existing?->schtype ?? -1) === ScheduleType::STARTUP) return;
        $date = str_replace('.', '-', (string) ($task['startdate'] ?? $existing?->startdate ?? ''));
        $time = substr((string) ($task['starttime'] ?? $existing?->starttime ?? ''), 0, 5);
        try {
            $start = Carbon::createFromFormat('!Y-m-d H:i', $date.' '.$time,
                $display->workstation?->workgroup?->facility?->timezone ?: 'UTC')->timestamp;
        } catch (\Throwable) { return; }
        // Retain real task-linked history even when an operator reschedules it.
        if ($existing && DB::table('native_history_task_links')->where('task_id', $existing->id)->exists()) return;
        if ((int) ($task['lastrun'] ?? 0) > 0 && (int) $task['lastrun'] < $start) {
            $task['lastrun'] = 0;
            unset($task['status']);
        }
        if ($existing && (int) $existing->lastrun > 0 && (int) $existing->lastrun < $start) {
            $existing->lastrun = 0;
        }
    }

    private function sameManagedScheduleField(string $field, mixed $reported, mixed $stored): bool
    {
        if ($field === 'startdate') {
            return str_replace('.', '-', (string) $reported) === str_replace('.', '-', (string) $stored);
        }
        if ($field === 'starttime') {
            $time = static fn ($value) => preg_match('/\A\d{2}:\d{2}(?::00)?\z/', (string) $value)
                ? substr((string) $value, 0, 5) : (string) $value;
            return $time($reported) === $time($stored);
        }
        if (in_array($field, ['disabled', 'nthflag'], true)) {
            $bool = static fn ($value) => match (strtolower(trim((string) $value))) {
                '1', 'true', 'yes', 'on' => 1,
                '0', 'false', 'no', 'off', '' => 0,
                default => null,
            };
            return $bool($reported) !== null && $bool($reported) === $bool($stored);
        }
        if (in_array($field, ['schtype', 'dayofmonth', 'everynday', 'everynweek', 'weekofmonth'], true)) {
            return (int) ($reported ?: 0) === (int) ($stored ?: 0);
        }
        return (string) ($reported ?? '') === (string) ($stored ?? '');
    }

    private function isArchivedServerTaskForCurrentDisplay(int $serverTaskId, Display $display): bool
    {
        if ($serverTaskId <= 0) {
            return false;
        }

        $task = DB::table('tasks')
            ->leftJoin('displays', 'displays.id', '=', 'tasks.display_id')
            ->leftJoin('workstations', 'workstations.id', '=', 'displays.workstation_id')
            ->where('tasks.id', $serverTaskId)
            ->select([
                'tasks.id',
                'tasks.display_id',
                'tasks.deleted',
                'tasks.deleted_at as task_deleted_at',
                'displays.deleted_at as display_deleted_at',
                'workstations.deleted_at as workstation_deleted_at',
            ])
            ->first();

        if (!$task) {
            return true;
        }

        return (int) $task->display_id !== (int) $display->id
            || (int) $task->deleted === 1
            || !is_null($task->task_deleted_at)
            || !is_null($task->display_deleted_at)
            || !is_null($task->workstation_deleted_at);
    }

    private function isCompleteClientCalibrationTaskPayload(array $task): bool
    {
        if (($task['deleted'] ?? 0) == 1) {
            return true;
        }

        $required = ['type', 'schtype'];
        foreach ($required as $field) {
            if (!array_key_exists($field, $task) || $task[$field] === '' || $task[$field] === null) {
                return false;
            }
        }

        $scheduleType = (string) ($task['schtype'] ?? '');
        if ($scheduleType === '0') {
            return true;
        }

        return !empty($task['startdate']) && !empty($task['starttime']);
    }

    private function QATASKS()
    {
        return DB::transaction(function () {
        $this->workstation = Workstation::query()->whereKey($this->workstation->id)->lockForUpdate()->firstOrFail();
        $incomingTaskIndex = collect((array) $this->req_data)
            ->filter(fn ($task) => is_array($task) && !empty($task['taskKey']) && array_key_exists('displayid', $task))
            ->keyBy(function ($task) {
                return trim((string) ($task['taskKey'] ?? '')) . '|' . trim((string) ($task['displayid'] ?? ''));
            });

        // remove qatasks not exists on client
        $serverTasks = $this->workstation->qatasks()->get();
        $nativeOverrides = DB::table('operations_native_qa_nextdate_overrides')
            ->whereIn('task_id', $serverTasks->pluck('id'))->get()->keyBy('task_id');

        $excludeServers = [];
        $serverTasks = $serverTasks->filter(function ($task, $key) use (&$excludeServers, $incomingTaskIndex, $nativeOverrides) {
            $serverKey = trim((string) $task->taskKey) . '|' . trim((string) optional($task->display)->client_id);

            if (!$incomingTaskIndex->has($serverKey)) {
                $this->logger->info('DEBUG: should delete' . json_encode($serverKey));
                $task->deleted = 1;
                $task->sync = 1;
                $task->save();
                $task->delete();
                DB::table('operations_native_qa_nextdate_overrides')->where('task_id', $task->id)->delete();
                return false;
            }
            // filter server changes to sync back to client
            if ($task->sync == 0 && $this->permitsOpenPerfectLumOutboundChange($task->getRawOriginal('updated_at'))) {
                $incomingKey = trim((string) $task->taskKey) . '|' . trim((string) optional($task->display)->client_id);
                $incomingTask = $incomingTaskIndex->get($incomingKey);
                $override = $nativeOverrides[$task->id] ?? null;
                if ($override && (string) $task->getRawOriginal('nextdate') !== (string) $override->requested_nextdate) {
                    DB::table('operations_native_qa_nextdate_overrides')->where('id', $override->id)->delete();
                    $override = null;
                }

                if ($override && $incomingTask
                    && $this->normalizeSyncTimestamp($incomingTask['nextdate'] ?? null) === (int) $override->requested_nextdate) {
                    DB::table('operations_native_qa_nextdate_overrides')->where('id', $override->id)
                        ->update(['state' => 'observed', 'observed_at' => now(), 'updated_at' => now()]);
                    $task->sync = 1;
                    $task->save();
                    return true;
                }

                if (!$override && $incomingTask && $this->shouldDeferPendingServerQaOverride($task, $incomingTask)) {
                    $this->logger->info('DEBUG: DEFER_STALE_SERVER_QATASK_OVERRIDE' . json_encode([
                        'taskKey' => $task->taskKey,
                        'display_id' => $task->display_id,
                        'server_nextdate' => $task->getRawOriginal('nextdate'),
                        'incoming_nextdate' => $this->normalizeSyncTimestamp($incomingTask['nextdate'] ?? null),
                    ]));

                    return true;
                }

                $res = [
                    'displayid' => strval($task->display->client_id),
                    'nextdate' => $task->nextdate_timestamp,
                    'taskKey' => $task->taskKey,
                ];
                $excludeServers[] = $incomingKey;
                $this->res_data[] = $res;
                if ($override) {
                    // Keep the server's requested next run, but continue ingesting
                    // independent client result evidence during lost-response retries.
                    if ($incomingTask) {
                        DB::table('qa_tasks')->where('id', $task->id)->update([
                            'name' => $incomingTask['name'], 'freq' => $incomingTask['freq'],
                            'freqCodes' => $incomingTask['freqCodes'],
                            'lastrundate' => in_array($incomingTask['lastrundate'], ['Never', ''], true)
                                ? null : $incomingTask['lastrundate'],
                            'taskStatus' => $incomingTask['taskStatus'],
                            'exceptions' => json_encode($incomingTask['exceptions']),
                            'stepsIds' => json_encode($incomingTask['stepsIds']), 'updated_at' => now(),
                        ]);
                    }
                    DB::table('operations_native_qa_nextdate_overrides')->where('id', $override->id)
                        ->update(['state' => 'sent_unconfirmed', 'sent_at' => now(), 'updated_at' => now()]);
                } else {
                    $task->sync = 1;
                    $task->save();
                }
            }

            return true;
        });

        $this->logger->info('DEBUG: excludeServers' . json_encode($excludeServers));
        $this->logger->info('DEBUG: res_data' . json_encode($this->res_data));
        if (isset($this->req_data)) {
            foreach ($this->req_data as $task) {

                $display = $this->getDisplay($task['displayid']);
                if (!$display) continue;

                // Do not update if server changed
                if (in_array(trim((string) $task['taskKey']).'|'.trim((string) $task['displayid']), $excludeServers, true)) {
                    $this->logger->info('IGNORE' . $task['taskKey']);
                    continue;
                }
                $where = ['taskKey' => $task['taskKey'], 'display_id' => $display->id];
                $existingTask = QATask::where($where)->first();

                $resolvedSchedule = $this->resolveQaTaskScheduleTimestamps($existingTask, $task);
                $incomingNextdate = $resolvedSchedule['nextdate'];
                $incomingNextdateFixed = $resolvedSchedule['nextdateFixed'];

                // IMPORTANT - reset update_data for each task
                $update_data = [
                    'name' => $task['name'],
                    'freq' => $task['freq'],
                    'freqCodes' => $task['freqCodes'],
                    'lastrundate' => $task['lastrundate'],
                    'nextdate' => $incomingNextdate,
                    'nextdateFixed' => $incomingNextdateFixed,
                    'taskStatus' => $task['taskStatus'],
                    'exceptions' => json_encode($task['exceptions']),
                    'stepsIds' => json_encode($task['stepsIds'])
                ];

                if ($resolvedSchedule['preserved']) {
                    $this->logger->info('DEBUG: PRESERVE_QATASK_NEXTDATE' . json_encode([
                        'taskKey' => $task['taskKey'],
                        'display_id' => $display->id,
                        'freq' => $task['freq'] ?? null,
                        'incoming_nextdate' => $this->normalizeSyncTimestamp($task['nextdate'] ?? null),
                        'incoming_nextdateFixed' => $incomingNextdateFixed,
                        'preserved_nextdate' => $incomingNextdate,
                    ]));
                }

                // special case handle
                $update_data['sync'] = 1;
                $this->logger->info('DEBUG: UPDATE DATA' . json_encode($update_data));
                QATask::updateOrCreate($where, $update_data);
            }
        }

        });
    }

    private function QASTEPS()
    {
        if (!$this->workstation) {
            return;
        }
        return DB::transaction(function () {
        $this->workstation = Workstation::query()->whereKey($this->workstation->id)->lockForUpdate()->firstOrFail();
        \App\Models\WorkstationPreference::updateOrCreate(
            [
                'name' => 'QA_steps_catalog',
                'workstation_id' => $this->workstation->id,
            ],
            [
                'value' => json_encode([
                    'received_at' => Carbon::now()->toIso8601String(),
                    'steps' => $this->req_data,
                ], JSON_UNESCAPED_UNICODE),
                // Client-owned read-only catalog; do not push it back as a pending preference.
                'sync' => 1,
            ]
        );
        });
    }

    /**
     * Update the changed preferences from clientend
     * Then send the preferences that changed on server to client
     * If client and server has changes at the same time, change on server is higher priority
     *
     * @return Bosolean
     */
    private function QATASKS_OLD()
    {

        foreach ($this->req_data as $task) {
            $display = $this->getDisplay($task['displayid']);
            if (!$display) continue;

            // delete old data before adding new ones
            //QATask::where(['display_id' => $display->id])->delete();
            $update_data = [
                'name' => $task['name'],
                'freq' => $task['freq'],
                'freqCodes' => $task['freqCodes'],
                'lastrundate' => $task['lastrundate'],
                'nextdate' => $task['nextdate'],
                'nextdateFixed' => $task['nextdateFixed'],
                'taskStatus' => $task['taskStatus'],
                'exceptions' => json_encode($task['exceptions']),
                'stepsIds' => json_encode($task['stepsIds'])
            ];
            $where = ['taskKey' => $task['taskKey'], 'display_id' => $display->id];
            QATask::updateOrCreate($where, $update_data);
        }
    }

    /**
     * Update the settings names
     *
     * @return Bosolean
     */
    private function SETTINGSNAMES()
    {
        DB::transaction(function () {
        $this->workstation = Workstation::query()->whereKey($this->workstation->id)->lockForUpdate()->firstOrFail();
        foreach ($this->req_data as $setting_name => $setting_value) {
            $parsed = app(\App\Services\Operations\NativeSettingsCatalog::class)->parse((string) $setting_name, $setting_value);
            if ($parsed['issue']) {
                $this->logger->warning('Client catalog validation', [
                    'workstation_id' => $this->workstation->id,
                    'catalog' => $setting_name, 'issue' => $parsed['issue'],
                ]);
            }
            // A partial/broken catalog must not replace the last valid catalog.
            if ($parsed['options'] === null) continue;
            $update_data = ['setting_value' => json_encode($parsed['options'], JSON_UNESCAPED_UNICODE)];
            $where = array('setting_name' => $setting_name, 'workstation_id' => $this->workstation->id);
            //$this->logger->error("Settings update where: " . json_encode($where, 1));
            //$this->logger->error("Settings update data: " . json_encode($update_data, 1));
            SettingsName::updateOrCreate($where, $update_data);
        }

        // Older/limited clients may never call PREFERENCES, so keep the
        // workstation heartbeat fresh when SETTINGSNAMES arrives.
        $this->workstation->last_connected = Carbon::now();
        $this->workstation->save();
        }, 3);
        if ($this->syncProduct === 'perfectlum') {
            app(\App\Services\Operations\NativePolicyMaterializer::class)->reconcileWorkstation((int) $this->workstation->id, 'client_catalog');
        }
    }

    /**
     * Update the history
     *
     * @return Bosolean
     */
    private function HISTORY()
    {
        $events = $this->syncStateTransaction(function () {
        $this->workstation = Workstation::whereKey($this->workstation->id)->lockForUpdate()->firstOrFail();
        if ($this->workstation->deleted_at !== null) { $this->error_code = DELETED; return []; }
        $events = [];

        $histories = is_array($this->req_data) ? $this->req_data : [];
        $historyTimezone = $this->workstation->workgroup?->facility?->timezone;
        $historyClientVersion = strcasecmp((string) $this->workstation->app, 'PerfectLum') === 0
            ? $this->workstation->preference('appversion') : null;
        $timestampResolver = app(\App\Services\Operations\NativeHistoryTimestamp::class);
        $histories = array_map(function ($history) use ($timestampResolver, $historyTimezone, $historyClientVersion) {
            $history['_timestamp'] = $timestampResolver->resolve($history, $historyTimezone, $historyClientVersion);
            $history['time'] = $history['_timestamp']['timestamp'];
            return $history;
        }, $histories);
        $historyNotBefore = $this->chromaSyncPilot?->historyNotBefore;
        if ($historyNotBefore !== null) {
            foreach ($histories as $history) {
                if ($history['time'] < $historyNotBefore
                    || !in_array($history['_timestamp']['encoding'], ['utc', 'local_wall_clock'], true)) {
                    // Legacy clients acknowledge the whole batch. Reject rather
                    // than silently acknowledging an unsaved older history.
                    $this->error_code = XML_NOT_VALID;
                    return [];
                }
            }
        }
        if (!$this->chromaSyncPilot && empty($histories)) {
            $this->logger->info('DEBUG: HISTORY_EMPTY_PAYLOAD ' . json_encode([
                'workstation_id' => $this->workstation?->id,
                'workstation_name' => $this->workstation?->workstation_name,
                'workstation_key' => $this->workstation?->workstation_key,
                'sync_user' => $this->req_header['login'] ?? null,
            ]));
        }

        usort($histories, function ($left, $right) {
            return (int) ($right['time'] ?? 0) <=> (int) ($left['time'] ?? 0);
        });

        foreach ($histories as $history) {
            $isBackfilledHistory = $this->isBeforeActiveWorkstationBirth($history['time'] ?? null);
            if (!$this->chromaSyncPilot && $isBackfilledHistory) {
                $this->logger->info('DEBUG: BACKFILL_PRE_RECONNECT_HISTORY ' . json_encode([
                    'workstation_id' => $this->workstation?->id,
                    'workstation_created_at' => optional($this->workstation?->created_at)->toDateTimeString(),
                    'display_client_id' => $history['displayid'] ?? null,
                    'history_time' => $history['time'] ?? null,
                    'name' => $history['name'] ?? null,
                ]));
            }

            $client_id = $history['displayid'];
            // get the server display
            $resolved = $this->resolveHistoryDisplay($client_id, $history);
            $display = $resolved['display'] ?? null;
            $resolution = $resolved['resolution'] ?? [];
            if (!$display) continue;
            // Serialize with deletion and keep pre-deletion offline measurements
            // under the original registration without reviving or notifying it.
            $display = Display::whereKey($display->id)->lockForUpdate()->first();
            if (!$display) continue;
            $archived = $display->deleted_at !== null;
            $resolution['context']['timestamp'] = $history['_timestamp'];

            if(!isset($history['regulation'])) $history['regulation']='';
            if(!isset($history['classification'])) $history['classification']='';

            $update_data = [
                'type' => $history['type'],
                'result' => $history['result'],
                'name' => $history['name'],
                'disabled' => $history['isdisabled'],
                'header' => isset($history['header']) ? json_encode($history['header']) : '{}',
                'steps' => isset($history['steps']) ? json_encode($history['steps']) : '{}',
                'levels' => isset($history['levels']) ? json_encode($history['levels']) : '{}',
                'measurements' => isset($history['measurements']) ? json_encode($history['measurements']) : '{}',
                'regulation' => $history['regulation'],
                'classification' => $history['classification'],
                'scores' => isset($history['scores']) ? json_encode($history['scores']) : '{}'

            ];


            // More than one run can finish in the same second on a display.
            $where = [
                'display_id' => $display->id,
                'time' => $history['time'],
                'type' => $history['type'],
                'name' => $history['name'],
            ];
            if ($archived) {
                $performedAt = \App\Services\SyncAlertService::eventTime($history, $this->facility->timezone ?: 'UTC');
                $deletedAt = Carbon::parse($display->deleted_at, 'UTC')->timestamp;
                if ($performedAt > 0 && $performedAt <= $deletedAt && !History::where($where)->exists()) {
                    $archivedRow = History::create(array_merge($where, $update_data));
                    $archivedRow->deleted_at = $display->deleted_at;
                    $archivedRow->save();
                }
                continue;
            }

            $createdHistory = false;
            $previousResult = null;
            $newHist = History::where($where)->first();
            if (!$newHist && $history['_timestamp']['encoding'] === 'local_wall_clock') {
                // A retry of a record received before this fix must repair the
                // original row, preserving its ID and all report links.
                $legacyWhere = array_merge($where, ['time' => $history['_timestamp']['client_timestamp']]);
                $legacy = History::where($legacyWhere)->first();
                if ($legacy) {
                    $legacyTiming = $timestampResolver->resolve([
                        'time' => $legacy->time,
                        'header' => ['elements' => $legacy->header],
                    ], $historyTimezone, $historyClientVersion);
                    if ($legacyTiming['timestamp'] === $history['time']) $newHist = $legacy;
                }
            }
            if (!$newHist) {
                $newHist = History::create(array_merge($where, $update_data));
                $createdHistory = true;
            } else {
                $previousResult = (int) $newHist->result;
                $newHist->update(array_merge($update_data, ['time' => $history['time']]));
            }
            $newHist->refresh();

            $this->persistHistoryResolution($newHist, $client_id, $display, $resolution);
            $this->rememberHistoryDisplayMapping($client_id, $display, $history, $resolution);

            if ($this->chromaSyncPilot) continue;
            $this->syncCalibrationTaskRunFromHistory($display, $history, $newHist, $createdHistory);

            $events[] = [(int) $display->id, (int) $newHist->id, $history,
                $createdHistory || $previousResult !== (int) $history['result'],
                !$isBackfilledHistory && $this->historyCanDriveDisplayStatus($newHist)];
        }
        if ($this->syncProduct === 'perfectlum' && $events) {
            \App\Services\Operations\PerfectLumConformanceEcho::reconcile($this->workstation);
        }
        return $events;
        });
        // Notification decisions run after the HISTORY transaction has committed.
        usort($events, fn ($a, $b) => [$a[2]['time'], (int) ($a[2]['result'] ?? 0)] <=> [$b[2]['time'], (int) ($b[2]['result'] ?? 0)]);
        foreach ($events as [$displayId, $historyId, $payload, $changed, $canDriveStatus]) {
            $display = Display::whereNull('deleted_at')->find($displayId);
            $history = History::whereNull('deleted_at')->find($historyId);
            if ($display && $history) app(\App\Services\SyncAlertService::class)->history($display, $history, $payload, $changed, $canDriveStatus);
        }
    }



    private function normalizeCalibrationTaskReceipt(Task $task, array $incoming): array

    {

        if (!array_key_exists('lastrun', $incoming) || !is_numeric($incoming['lastrun'])) return $incoming;

        $old = (int) $task->lastrun;

        $reported = (int) $incoming['lastrun'];

        if ($old <= 0 || $old === $reported) return $incoming;

        $ceiling = now()->timestamp + 300;

        // A current receipt cannot erase an already recorded execution.

        if ($reported < $old && $old <= $ceiling) {

            $incoming['lastrun'] = $old;

            return $incoming;

        }

        if ($reported > $ceiling || $old > $ceiling) {

            try {

                $timezone = $task->display?->workstation?->workgroup?->facility?->timezone ?: config('app.timezone', 'UTC');

                $offset = abs(Carbon::createFromTimestampUTC(min($old, $reported))->setTimezone($timezone)->offset);

                if ($offset >= 1800 && abs(abs($reported - $old) - $offset) <= 180) {

                    if ($reported > $ceiling && $old <= $ceiling) $incoming['lastrun'] = $old;

                    elseif ($old > $ceiling && $reported > 0 && $reported <= $ceiling) $task->lastrun = $reported;

                }

            } catch (\Throwable $e) { /* Keep unknown time formats unchanged. */ }

        }

        return $incoming;

    }







    private function clientCalibrationTaskDisabled(array $task, bool $cannotInferActivation = false): ?int

    {

        if (array_key_exists('disabled', $task)) {

            $value = filter_var($task['disabled'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

            return $value === null ? null : (int) $value;

        }

        if ($cannotInferActivation) return null;

        // Legacy full scheduled tasks encode the checkbox only as nextrun=0.

        // Start-up also uses zero when enabled; sparse receipts carry no intent.

        if (!$this->isCompleteClientCalibrationTaskPayload($task)

            || (int) ($task['schtype'] ?? 0) === ScheduleType::STARTUP

            || !array_key_exists('nextrun', $task) || !is_numeric($task['nextrun'])) {

            return null;

        }

        if ((int) ($task['schtype'] ?? -1) === ScheduleType::ONCE && (int) ($task['lastrun'] ?? 0) > 0 && (int) $task['nextrun'] === 0) return null;
        return (int) $task['nextrun'] === 0 ? 1 : 0;

    }

    private function syncStateTransaction(\Closure $callback)

    {

        $incoming = $this->req_data;

        $response = $this->res_data;

        $nested = DB::transactionLevel() > 0;

        for ($attempt = 1; ; $attempt++) {

            $this->req_data = $incoming;

            $this->res_data = $response;

            try {

                return DB::transaction($callback, 1);

            } catch (\Illuminate\Database\QueryException $e) {

                $code = (int) ($e->errorInfo[1] ?? 0);

                // MariaDB 11.8 snapshot conflicts (1020) and deadlocks (1213)

                // need a fresh transaction. Do not amplify lock timeouts,

                // connection failures or permission denials with tight retries.

                if ($nested || !in_array($code, [1020, 1213], true) || $attempt >= 2) {

                    $this->req_data = $incoming;

                    $this->res_data = $response;

                    throw $e;

                }

                usleep(random_int(50000, 150000));

            }

        }

    }

    private function lockSyncRows(\Illuminate\Database\Eloquent\Builder $scope): \Illuminate\Database\Eloquent\Collection

    {

        $model = $scope->getModel();

        $key = $model->getKeyName();

        $ids = (clone $scope)->reorder()->pluck($model->qualifyColumn($key))->all();

        sort($ids, SORT_NUMERIC);

        $rows = $model->newCollection();

        foreach (array_chunk(array_unique($ids), 250) as $chunk) {

            $query = $model->newQuery()->whereKey($chunk)->orderBy($key);

            if ($model->getConnection()->getDriverName() === 'mysql') {

                $query->forceIndex('PRIMARY');

            }

            foreach ($query->lockForUpdate()->get() as $row) {

                $rows->push($row);

            }

        }

        return $rows;

    }

    private function syncRejectionDiagnostic(): array

    {

        $diagnostic = ['reason' => 'diagnostics_unavailable'];

        try {

            $key = (string) config('app.key');

            if ($key === '') { return $diagnostic; }

            foreach (['login' => 'username_token', 'workstationid' => 'workstation_token'] as $input => $output) {

                $value = mb_strtolower(trim((string) ($this->req_header[$input] ?? '')));

                $diagnostic[$output] = substr(hash_hmac('sha256', 'sync-rejection-v1:'.$input.':'.$value, $key), 0, 24);

            }



            if ($this->error_code === AUTH_FAIL) {

                // Let the DB compare credentials using the same collation as login.

                // Passwords/hashes are neither selected nor written into diagnostics.

                $users = User::where('sync_user', $this->req_header['login'])

                    ->select(['id', 'facility_id', 'status', 'enabled'])

                    ->selectRaw('sync_password = ? AS credential_matches', [$this->req_header['pwd']])

                    ->get();

                $diagnostic['username_user_ids'] = $users->pluck('id')->map(fn ($id) => (int) $id)->all();

                $diagnostic['username_facility_ids'] = $users->pluck('facility_id')->filter(fn ($id) => $id !== null)->map(fn ($id) => (int) $id)->all();

                $matches = $users->filter(fn ($user) => (int) $user->credential_matches === 1);

                $active = $matches->filter(fn ($user) => (int) $user->status === 1 && (int) $user->enabled === 1);

                $diagnostic['reason'] = $users->isEmpty() ? 'login_not_found'

                    : ($matches->isEmpty() ? 'credential_mismatch' : ($active->isEmpty() ? 'account_disabled' : 'auth_state_changed'));

            }



            $workstations = DB::table('workstations as w')

                ->leftJoin('workgroups as g', 'g.id', '=', 'w.workgroup_id')

                ->where('w.workstation_key', $this->req_header['workstationid'])

                ->get(['w.id', 'g.facility_id']);

            $diagnostic['exact_key_workstation_ids'] = $workstations->pluck('id')->map(fn ($id) => (int) $id)->all();

            $diagnostic['exact_key_facility_ids'] = $workstations->pluck('facility_id')->filter(fn ($id) => $id !== null)->map(fn ($id) => (int) $id)->all();

            if ($this->error_code === NO_WORKSTATION) {

                $diagnostic['reason'] = $workstations->isEmpty() ? 'unregistered_workstation_key'

                    : ($workstations->contains(fn ($row) => (int) $row->facility_id === (int) $this->facility?->id)

                        ? 'registration_state_changed' : 'workstation_registered_elsewhere');

            }

        } catch (\Throwable $e) {

            // Diagnostics must never replace the original protocol result or leak SQL.

            $diagnostic['reason'] = 'diagnostics_unavailable';

        }

        return $diagnostic;

    }

    private function validPreferencePayload(): bool

    {

        $flat = static function (array $values): bool {

            foreach ($values as $value) if (!is_scalar($value) && $value !== null) return false;

            return true;

        };

        if ($this->action === 'PREFERENCES') return $flat($this->req_data);

        if ($this->action === 'DISPLAYPREFS') {

            foreach ($this->req_data as $values) if (!is_array($values) || !$flat($values)) return false;

        }

        if ($this->action === 'DISPLAY') {

            foreach ($this->req_data as $display) {

                if (!is_array($display) || !$flat($display) || !isset($display['id']) || (string) $display['id'] === '') return false;

            }

        }

        if ($this->action === 'CALTASKS') {

            if (isset($this->req_data['tasks']) && !is_array($this->req_data['tasks'])) return false;

            foreach ($this->req_data['tasks'] ?? [] as $task) {

                if (!is_array($task) || !$flat($task) || !isset($task['displayId']) ||

                    (!isset($task['serverTaskId']) && !isset($task['taskId']))) return false;

            }

        }

        return true;

    }

    private function reenrollArchivedStagingWorkstation(): ?Workstation
    {
        if ($this->action !== 'GROUPS' || $this->syncProduct !== 'perfectlum'
            || !\App\Support\IntegrationSafety::openProductTesting()) {
            return null;
        }

        return DB::transaction(function () {
            Facility::whereKey($this->facility->id)->lockForUpdate()->firstOrFail();
            $active = $this->activeWorkstationForSync(true);
            if ($active) {
                return $active;
            }

            $group = Workgroup::where('facility_id', $this->facility->id)
                ->whereNull('deleted_at')->orderBy('id')->first();
            if (!$group) {
                return null;
            }

            // Explicit re-enrollment creates a fresh row while preserving archived history.
            $id = DB::table('workstations')->insertGetId([
                'workstation_key' => $this->req_header['workstationid'],
                'workgroup_id' => $group->id,
                'name' => $this->req_data['name'],
                'app' => $this->req_data['app'],
                'ip_address' => request()->ip(),
                'created_at' => now(),
                'updated_at' => now(),
                'last_connected' => now(),
            ]);

            return Workstation::findOrFail($id);
        }, 3);
    }

    private function syncRegistrationIsDeleted(): bool

    {

        return app(\App\Services\EntityArchiveService::class)->blocksWorkstation(

            (int) $this->facility->id, (string) ($this->req_header['workstationid'] ?? '')

        );

    }

    private function activeWorkstationForSync(bool $lock = false)

    {

        $query = Workstation::where('workstation_key', $this->req_header['workstationid'])

            ->whereNull('workstations.deleted_at')

            ->where(function ($q) {

                $q->whereHas('workgroup', fn ($g) => $g->where('facility_id', $this->facility->id)->whereNull('workgroups.deleted_at'));

            });

        if (!$lock) { return $query->orderBy('id')->first(); }



        // Registration keys are not necessarily indexed. Resolve the candidate

        // without locks, then revalidate current ownership under primary-key locks.

        $candidate = $query->orderBy('id')->first(['workstations.id']);

        if (!$candidate) {

            // Keep the legacy absent-key registration lock: new workstations

            // still use a shared ID allocator. Existing PCs need only their PK.

            return $query->lockForUpdate()->first();

        }

        $workstation = Workstation::whereKey($candidate->id)->lockForUpdate()->first();

        if (!$workstation || $workstation->deleted_at !== null) { return null; }

        $group = Workgroup::whereKey($workstation->workgroup_id)->lockForUpdate()->first();

        if (!$group || $group->deleted_at !== null || (int) $group->facility_id !== (int) $this->facility->id) {

            return null;

        }

        return $workstation;

    }
}
