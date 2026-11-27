<?php
namespace App\Http\Controllers\Mobile;
use App\Http\Controllers\Controller;
use App\Jobs\BuildVersionJob;
use App\Models\Alert;
use App\Models\Display;
use App\Models\ErrorLimit;
use App\Models\Facility;
use App\Models\QATask;
use App\Models\Setting;
use App\Models\SettingSMTP;
use App\Models\Task;
use App\Models\User;
use App\Models\Workgroup;
use App\Models\Workstation;
use App\Support\ClientSurface;
use App\Support\SessionActivity;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
class AppController extends Controller
{
    protected function staleQaTaskCutoff(): string
    {
        return now()->subDays(60)->toDateTimeString();
    }
    protected function applyQaTaskVisibilityGuard($query)
    {
        $cutoff = $this->staleQaTaskCutoff();
        return $query->where(function ($q) use ($cutoff) {
            $q->where('qa_tasks.updated_at', '>=', $cutoff)
                ->orWhereHas('display.workstation', function ($workstationQuery) use ($cutoff) {
                    $workstationQuery->whereNotNull('last_connected')
                        ->where('last_connected', '>=', $cutoff);
                });
        });
    }
    protected function loadSettings(): array
    {
        if (!Schema::hasTable('settings')) {
            return [];
        }
        return Setting::pluck('value', 'title')->toArray();
    }
    protected function resolveUser(Request $request): ?User
    {
        $userId = $request->session()->get('id');
        return $userId ? User::find($userId) : null;
    }
    protected function redirectIfNotReady(Request $request): ?RedirectResponse
    {
        ClientSurface::remember($request, ClientSurface::MOBILE);
        if (SessionActivity::isExpired($request)) {
            SessionActivity::clearAuthenticatedState($request);
            $request->session()->flash('idle_logout_notice', 'Your session expired due to inactivity. Please sign in again.');
            return redirect()->route('mobile.login', ['surface' => ClientSurface::MOBILE]);
        }
        $user = $this->resolveUser($request);
        if (!$user) {
            return redirect()->route('mobile.login');
        }
        // Mobile routes do not pass through the desktop auth middleware.
        $scope = \App\Services\Operations\ScopeAccess::fromRequest($request);
        $scope->authorizeRead();
        $request->session()->put('role', $scope->isSuper() ? 'super' : ($scope->canWrite() ? 'admin' : 'user'));
        if ($user->platform === 'both' && !$request->session()->get('platform')) {
            return redirect()->route('mobile.choose-platform');
        }
        if (!$request->session()->get('platform')) {
            $request->session()->put('platform', $user->platform === 'perfectchroma' ? 'perfectchroma' : 'perfectlum');
        }
        SessionActivity::touch($request);
        return null;
    }
    protected function mobileView(Request $request, string $view, array $data = [])
    {
        $settings = $this->loadSettings();
        $user = $this->resolveUser($request);
        $platform = $request->session()->get('platform', 'perfectlum');
        $role = $this->resolveRole($request, $user);
        return view($view, array_merge([
            'title' => $data['screenTitle'] ?? 'Mobile Workspace',
            'settings' => $settings,
            'siteName' => $settings['Site name'] ?? 'PerfectLum',
            'mobileUser' => $user,
            'mobileRole' => $role,
            'mobilePlatform' => $platform,
            'platformLabel' => $platform === 'perfectchroma' ? 'PerfectChroma' : 'PerfectLum',
        ], $data));
    }
    protected function resolveRole(Request $request, ?User $user = null): string
    {
        if (!$user) {
            return 'user';
        }
        $scope = \App\Services\Operations\ScopeAccess::fromRequest($request);
        $scope->authorizeRead();
        return $scope->isSuper() ? 'super' : ($scope->canWrite() ? 'admin' : 'user');
    }
    protected function canAccessMobileSettings(string $role): bool
    {
        return in_array($role, ['super', 'admin'], true);
    }
    protected function canAccessMobileSiteSettings(string $role): bool
    {
        return $role === 'super';
    }
    protected function settingOptionPayloadHasMeaningfulValues($value): bool
    {
        if ($value === null || $value === '') {
            return false;
        }
        $decoded = $value;
        if (is_string($value)) {
            $decoded = json_decode($value, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return trim($value) !== '';
            }
        }
        if (is_array($decoded)) {
            foreach ($decoded as $key => $item) {
                if ((string) $key !== '' || (string) $item !== '') {
                    return true;
                }
            }
            return false;
        }
        return (string) $decoded !== '';
    }
    protected function mergeSettingOptionPayloads($existing, $incoming)
    {
        if (!$this->settingOptionPayloadHasMeaningfulValues($existing)) {
            return $incoming;
        }
        if (!$this->settingOptionPayloadHasMeaningfulValues($incoming)) {
            return $existing;
        }
        if (!is_string($existing) || !is_string($incoming)) {
            return $existing;
        }
        $existingDecoded = json_decode($existing, true);
        $incomingDecoded = json_decode($incoming, true);
        if (
            json_last_error() !== JSON_ERROR_NONE ||
            !is_array($existingDecoded) ||
            !is_array($incomingDecoded)
        ) {
            return $existing;
        }
        $merged = $existingDecoded;
        foreach ($incomingDecoded as $key => $value) {
            if (!array_key_exists($key, $merged) || $merged[$key] === '' || $merged[$key] === null) {
                $merged[$key] = $value;
            }
        }
        return json_encode($merged, JSON_UNESCAPED_UNICODE);
    }
    protected function buildWorkstationOptionCatalog(array $workstationIds): array
    {
        $settingNames = [
            'Language',
            'DataBaseSynchronizationInterval',
            'RemindMinutes',
            'backupPeriod',
            'units',
            'LumUnits',
            'AmbientStable',
            'CalibrationPresents',
            'CalibrationType',
            'ColorTemperatureAdjustment',
            'WhiteLevel_u_extcombo',
            'UsedRegulation',
        ];
        $rows = \App\Models\SettingsName::whereIn('setting_name', $settingNames)
            ->where(function ($query) use ($workstationIds) {
                $query->whereNull('workstation_id');
                if (!empty($workstationIds)) {
                    $query->orWhereIn('workstation_id', $workstationIds);
                }
            })
            ->get(['setting_name', 'setting_value']);
        $catalog = [];
        foreach ($rows as $row) {
            $catalog[$row->setting_name] = $this->mergeSettingOptionPayloads(
                $catalog[$row->setting_name] ?? null,
                $row->setting_value
            );
        }
        return $catalog;
    }
    protected function settingsSummary(Request $request, User $user): array
    {
        $role = $this->resolveRole($request, $user);
        $facilityId = $role === 'super' ? null : $user->facility_id;
        $facilityCount = Facility::query()
            ->when($facilityId, fn ($query) => $query->where('id', $facilityId))
            ->count();
        $workgroupCount = Workgroup::query()
            ->when($facilityId, fn ($query) => $query->where('facility_id', $facilityId))
            ->count();
        $workstationCount = Workstation::query()
            ->when($facilityId, function ($query) use ($facilityId) {
                return $query->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
                    ->where('workgroups.facility_id', $facilityId);
            })
            ->count();
        $displayCount = Display::query()
            ->when($facilityId, function ($query) use ($facilityId) {
                return $query->join('workstations', 'workstations.id', '=', 'displays.workstation_id')
                    ->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
                    ->where('workgroups.facility_id', $facilityId);
            })
            ->count();
        $alerts = Alert::query()
            ->when($facilityId, fn ($query) => $query->where('facility_id', $facilityId));
        $smtp = SettingSMTP::query()->first();
        $errorLimits = ErrorLimit::query()->whereNotIn('id', ['all_qa_steps_ok', 'white_dev'])->get();
        return [
            'role' => $role,
            'siteName' => Setting::query()->where('title', 'Site name')->value('value') ?: 'PerfectLum',
            'smtp' => [
                'senderName' => $smtp?->sendername ?: '-',
                'senderEmail' => $smtp?->senderemail ?: '-',
                'host' => $smtp?->host ?: '-',
                'port' => $smtp?->port ?: '-',
                'username' => $smtp?->username ?: '-',
                'encryption' => $smtp?->encryption ?: 'None',
            ],
            'application' => [
                'facilityCount' => $facilityCount,
                'workgroupCount' => $workgroupCount,
                'workstationCount' => $workstationCount,
                'displayCount' => $displayCount,
                'scopeLabel' => $role === 'super'
                    ? 'All facilities'
                    : ($user->facility?->name ?: 'Current facility'),
            ],
            'alerts' => [
                'total' => (clone $alerts)->count(),
                'active' => (clone $alerts)->where('actived', 1)->count(),
                'daily' => (clone $alerts)->where('daily_report', 1)->count(),
                'emails' => (clone $alerts)->orderByDesc('actived')->orderBy('email')->limit(3)->pluck('email')->filter()->values()->all(),
                'thresholdCount' => $errorLimits->count(),
                'thresholdPreview' => $errorLimits->take(3)->map(fn ($item) => [
                    'title' => $item->title,
                    'operator' => $item->operator,
                    'value' => $item->value,
                ])->values()->all(),
            ],
        ];
    }
    protected function mobileApplicationSettingsPayload(User $user, string $role): array
    {
        $facilities = $role === 'super'
            ? Facility::all()
            : ($user->facility ? collect([$user->facility]) : collect());
        $facilityIds = $facilities->pluck('id')->filter()->values();
        $treeFacilities = Facility::with([
            'workgroups' => function ($query) {
                $query->select('id', 'facility_id', 'name')->orderBy('name');
            },
            'workgroups.workstations' => function ($query) {
                $query->select('id', 'workgroup_id', 'name')->orderBy('name');
            },
        ])
            ->when($facilityIds->isNotEmpty(), function ($query) use ($facilityIds) {
                $query->whereIn('id', $facilityIds);
            }, function ($query) {
                $query->whereRaw('1 = 0');
            })
            ->orderBy('name')
            ->get(['id', 'name']);
        $treeData = [];
        foreach ($treeFacilities as $facility) {
            $facilityKey = 'fa-' . $facility->id;
            $treeData[] = [
                'id' => $facilityKey,
                'parent' => '#',
                'text' => $facility->name,
                'type' => 'facility',
                'state' => ['opened' => true],
            ];
            foreach ($facility->workgroups as $workgroup) {
                $workgroupKey = 'wg-' . $workgroup->id;
                $treeData[] = [
                    'id' => $workgroupKey,
                    'parent' => $facilityKey,
                    'text' => $workgroup->name,
                    'type' => 'workgroup',
                    'state' => ['opened' => true],
                ];
                foreach ($workgroup->workstations as $workstation) {
                    $treeData[] = [
                        'id' => 'ws-' . $workstation->id,
                        'parent' => $workgroupKey,
                        'text' => $workstation->name,
                        'type' => 'workstation',
                        'state' => ['opened' => true],
                    ];
                }
            }
        }
        $workstationIds = Workstation::query()
            ->when($role !== 'super', function ($query) use ($user) {
                return $query->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
                    ->where('workgroups.facility_id', '=', $user->facility_id);
            })
            ->pluck('workstations.id')
            ->toArray();
        return [
            'treeData' => $treeData,
            'optionCatalog' => $this->buildWorkstationOptionCatalog($workstationIds),
        ];
    }
    protected function dashboardSummary(Request $request, ?User $user): array
    {
        if (!$user) {
            return [
                'dashboardSummary' => [
                    'displaysOk' => 0,
                    'displaysFailed' => 0,
                    'workstations' => 0,
                    'dueTasks' => 0,
                    'staleWorkstations' => 0,
                ],
            ];
        }
        $desktopView = app(\App\Http\Controllers\DashboardController::class)->dashboard($request);
        $desktopData = method_exists($desktopView, 'getData') ? $desktopView->getData() : [];
        return [
            'dashboardSummary' => [
                'displaysOk' => (int) ($desktopData['d_ok'] ?? 0),
                'displaysFailed' => (int) ($desktopData['d_fail'] ?? 0),
                'workstations' => (int) ($desktopData['workstations'] ?? 0),
                'dueTasks' => (int) ($desktopData['due_tasks'] ?? 0),
                'staleWorkstations' => (int) ($desktopData['stale_workstations'] ?? 0),
            ],
        ];
    }
    protected function displayFilters(Request $request, ?User $user): array
    {
        if (!$user) {
            return [
                'canChooseFacility' => false,
                'facilities' => [],
                'workgroupsByFacility' => [],
                'workstationsByWorkgroup' => [],
                'selectedFacilityId' => '',
                'selectedWorkgroupId' => '',
                'selectedWorkstationId' => '',
            ];
        }
        $role = $request->session()->get('role');
        $facilities = Facility::query()
            ->when($role !== 'super', function ($query) use ($user) {
                return $query->where('id', $user->facility_id);
            })
            ->orderBy('name')
            ->get(['id', 'name']);
        $workgroupsByFacility = Workgroup::query()
            ->when($role !== 'super', function ($query) use ($user) {
                return $query->where('facility_id', $user->facility_id);
            })
            ->orderBy('name')
            ->get(['id', 'name', 'facility_id'])
            ->groupBy('facility_id')
            ->map(function ($items) {
                return $items->map(fn ($item) => [
                    'id' => $item->id,
                    'name' => $item->name,
                ])->values();
            });
        $workstationsByWorkgroup = Workstation::query()
            ->whereNull('deleted_at')
            ->when($role !== 'super', function ($query) use ($user) {
                return $query->whereHas('workgroup', function ($groupQuery) use ($user) {
                    $groupQuery->where('facility_id', $user->facility_id);
                });
            })
            ->orderBy('name')
            ->get(['id', 'name', 'workgroup_id'])
            ->groupBy('workgroup_id')
            ->map(function ($items) {
                return $items->map(fn ($item) => [
                    'id' => $item->id,
                    'name' => $item->name,
                ])->values();
            });
        return [
            'canChooseFacility' => $role === 'super',
            'facilities' => $facilities->map(fn ($facility) => [
                'id' => $facility->id,
                'name' => $facility->name,
            ])->values(),
            'workgroupsByFacility' => $workgroupsByFacility,
            'workstationsByWorkgroup' => $workstationsByWorkgroup,
            'selectedFacilityId' => $role === 'super'
                ? (string) $request->get('facility_id', '')
                : (string) $user->facility_id,
            'selectedWorkgroupId' => (string) $request->get('workgroup_id', ''),
            'selectedWorkstationId' => (string) $request->get('workstation_id', ''),
        ];
    }
    protected function facilityFilters(Request $request, ?User $user): array
    {
        if (!$user) {
            return [
                'canChooseFacility' => false,
                'facilities' => [],
                'selectedFacilityId' => '',
                'selectedFacilityName' => '',
            ];
        }
        $role = $request->session()->get('role');
        $facilities = Facility::query()
            ->when($role !== 'super', function ($query) use ($user) {
                return $query->where('id', $user->facility_id);
            })
            ->orderBy('name')
            ->get(['id', 'name']);
        $selectedFacilityId = $role === 'super'
            ? (string) $request->get('facility_id', '')
            : (string) $user->facility_id;
        $selectedFacilityName = $selectedFacilityId !== ''
            ? (string) $facilities->firstWhere('id', (int) $selectedFacilityId)?->name
            : '';
        return [
            'canChooseFacility' => $role === 'super' && $facilities->count() > 1,
            'facilities' => $facilities->map(fn ($facility) => [
                'id' => (string) $facility->id,
                'name' => $facility->name,
            ])->values(),
            'selectedFacilityId' => $selectedFacilityId,
            'selectedFacilityName' => $selectedFacilityName,
        ];
    }
    protected function workstationFilters(Request $request, ?User $user): array
    {
        if (!$user) {
            return [
                'canChooseFacility' => false,
                'facilities' => [],
                'workgroupsByFacility' => [],
                'selectedFacilityId' => '',
                'selectedFacilityName' => '',
                'selectedWorkgroupId' => '',
                'selectedWorkgroupName' => '',
            ];
        }
        $role = $request->session()->get('role');
        $facilities = Facility::query()
            ->when($role !== 'super', function ($query) use ($user) {
                return $query->where('id', $user->facility_id);
            })
            ->orderBy('name')
            ->get(['id', 'name']);
        $workgroups = Workgroup::query()
            ->when($role !== 'super', function ($query) use ($user) {
                return $query->where('facility_id', $user->facility_id);
            })
            ->orderBy('name')
            ->get(['id', 'name', 'facility_id']);
        $workgroupsByFacility = $workgroups
            ->groupBy('facility_id')
            ->map(function ($items) {
                return $items->map(fn ($item) => [
                    'id' => (string) $item->id,
                    'name' => $item->name,
                ])->values();
            });
        $selectedFacilityId = $role === 'super'
            ? (string) $request->get('facility_id', '')
            : (string) $user->facility_id;
        $selectedWorkgroupId = (string) $request->get('workgroup_id', '');
        if ($selectedFacilityId === '' && $selectedWorkgroupId !== '') {
            $derivedFacilityId = (string) $workgroups->firstWhere('id', (int) $selectedWorkgroupId)?->facility_id;
            if ($derivedFacilityId !== '') {
                $selectedFacilityId = $derivedFacilityId;
            }
        }
        $selectedFacilityName = $selectedFacilityId !== ''
            ? (string) ($request->get('facility_name')
                ?: $facilities->firstWhere('id', (int) $selectedFacilityId)?->name
                ?: '')
            : '';
        $selectedWorkgroupName = $selectedWorkgroupId !== ''
            ? (string) ($request->get('workgroup_name')
                ?: $workgroups->firstWhere('id', (int) $selectedWorkgroupId)?->name
                ?: '')
            : '';
        return [
            'canChooseFacility' => $role === 'super' && $facilities->count() > 1,
            'facilities' => $facilities->map(fn ($facility) => [
                'id' => (string) $facility->id,
                'name' => $facility->name,
            ])->values(),
            'workgroupsByFacility' => $workgroupsByFacility,
            'selectedFacilityId' => $selectedFacilityId,
            'selectedFacilityName' => $selectedFacilityName,
            'selectedWorkgroupId' => $selectedWorkgroupId,
            'selectedWorkgroupName' => $selectedWorkgroupName,
        ];
    }
    protected function safeMobileReturnUrl(Request $request, ?string $fallback = null): ?string
    {
        $returnTo = $request->query('return_to');
        if (!is_string($returnTo) || trim($returnTo) === '') {
            return $fallback;
        }
        $returnTo = trim($returnTo);
        if (str_starts_with($returnTo, '/m/')) {
            return $returnTo;
        }
        $parsed = parse_url($returnTo);
        if (!is_array($parsed)) {
            return $fallback;
        }
        $path = (string) ($parsed['path'] ?? '');
        if (!str_starts_with($path, '/m/')) {
            return $fallback;
        }
        $query = isset($parsed['query']) && $parsed['query'] !== '' ? ('?' . $parsed['query']) : '';
        return $path . $query;
    }
    protected function scopedFacilityId(Request $request, ?User $user): mixed
    {
        if (!$user) {
            return null;
        }
        $role = $request->session()->get('role');
        if ($role === 'super') {
            return null;
        }
        return $user->facility_id;
    }
    protected function workspaceSummary(Request $request, ?User $user): array
    {
        $facilityId = $this->scopedFacilityId($request, $user);
        $dashboardSummary = $this->dashboardSummary($request, $user)['dashboardSummary'] ?? [
            'displaysOk' => 0,
            'displaysFailed' => 0,
            'workstations' => 0,
            'dueTasks' => 0,
            'staleWorkstations' => 0,
        ];
        $facilityCount = Facility::query()
            ->when($facilityId, fn ($query) => $query->where('id', $facilityId))
            ->count();
        $workgroupCount = Workgroup::query()
            ->when($facilityId, fn ($query) => $query->where('facility_id', $facilityId))
            ->count();
        $workstationCount = Workstation::query()
            ->when($facilityId, function ($query) use ($facilityId) {
                return $query->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
                    ->where('workgroups.facility_id', '=', $facilityId);
            })
            ->count();
        $displayCount = Display::query()
            ->when($facilityId, function ($query) use ($facilityId) {
                return $query->join('workstations', 'workstations.id', '=', 'displays.workstation_id')
                    ->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
                    ->where('workgroups.facility_id', '=', $facilityId);
            })
            ->count();
        $role = $request->session()->get('role');
        $assignedFacilityName = $user?->facility_id
            ? Facility::query()->whereKey($user->facility_id)->value('name')
            : null;
        $scopeLabel = $role === 'super'
            ? 'All facilities'
            : ($assignedFacilityName ?: 'Assigned facility');
        return [
            'workspaceSummary' => [
                'facilities' => $facilityCount,
                'workgroups' => $workgroupCount,
                'workstations' => $workstationCount,
                'displays' => $displayCount,
                'displayAlerts' => $dashboardSummary['displaysFailed'] ?? 0,
                'staleWorkstations' => $dashboardSummary['staleWorkstations'] ?? 0,
                'dueTasks' => $dashboardSummary['dueTasks'] ?? 0,
                'scopeLabel' => $scopeLabel,
            ],
        ];
    }
    public function index(Request $request)
    {
        if ($redirect = $this->redirectIfNotReady($request)) {
            return $redirect;
        }
        return redirect()->route('mobile.dashboard');
    }
    public function dashboard(Request $request)
    {
        if ($redirect = $this->redirectIfNotReady($request)) {
            return $redirect;
        }
        return $this->mobileView($request, 'mobile.screens.dashboard', array_merge([
            'activeTab' => 'dashboard',
            'eyebrow' => '',
            'screenTitle' => 'Dashboard',
            'screenDescription' => '',
            'seamlessHeader' => true,
        ], $this->dashboardSummary($request, $this->resolveUser($request))));
    }
    public function tasks(Request $request)
    {
        if ($redirect = $this->redirectIfNotReady($request)) {
            return $redirect;
        }
        $requestedView = (string) $request->query('view', 'due');
        $initialTaskView = in_array($requestedView, ['calibrate', 'scheduled', 'due'], true)
            ? $requestedView
            : 'due';
        return $this->mobileView($request, 'mobile.screens.tasks', [
            'activeTab' => 'tasks',
            'eyebrow' => 'Task Scheduler',
            'screenTitle' => 'Tasks',
            'screenDescription' => 'Due tasks and scheduled work in one mobile queue.',
            'backUrl' => $this->safeMobileReturnUrl(
                $request,
                $request->query('from') === 'workspace' ? route('mobile.workspace') : null
            ),
            'initialTaskView' => $initialTaskView,
            'initialTaskDisplayId' => (int) $request->query('display_id', 0),
            'initialTaskDisplayName' => trim((string) $request->query('display_name', '')),
            'taskFilters' => $this->displayFilters($request, $this->resolveUser($request)),
        ]);
    }
    public function workspace(Request $request)
    {
        if ($redirect = $this->redirectIfNotReady($request)) {
            return $redirect;
        }
        return $this->mobileView($request, 'mobile.screens.workspace', array_merge([
            'activeTab' => 'workspace',
            'screenTitle' => 'Workspace',
            'screenDescription' => 'Search, browse, and monitor the operational hierarchy.',
            'seamlessHeader' => true,
        ], $this->workspaceSummary($request, $this->resolveUser($request))));
    }
    protected function reportsViewData(Request $request, ?string $backUrl = null): array
    {
        return [
            'activeTab' => 'reports',
            'eyebrow' => 'History & Reports',
            'screenTitle' => 'Reports',
            'screenDescription' => 'Browse calibration history records and scored report summaries.',
            'backUrl' => $backUrl,
        ];
    }
    public function reports(Request $request)
    {
        if ($redirect = $this->redirectIfNotReady($request)) {
            return $redirect;
        }
        return $this->mobileView($request, 'mobile.screens.reports', $this->reportsViewData($request));
    }
    public function histories(Request $request)
    {
        if ($redirect = $this->redirectIfNotReady($request)) {
            return $redirect;
        }
        return $this->mobileView(
            $request,
            'mobile.screens.reports',
            $this->reportsViewData($request, route('mobile.dashboard'))
        );
    }
    public function scheduler(Request $request)
    {
        if ($redirect = $this->redirectIfNotReady($request)) {
            return $redirect;
        }
        return $this->mobileView($request, 'mobile.screens.tasks', [
            'activeTab' => 'tasks',
            'eyebrow' => 'Task Scheduler',
            'screenTitle' => 'Tasks',
            'screenDescription' => 'Due tasks and scheduled work in one mobile queue.',
            'backUrl' => $this->safeMobileReturnUrl($request, route('mobile.dashboard')),
            'initialTaskView' => 'scheduled',
            'initialTaskDisplayId' => (int) $request->query('display_id', 0),
            'initialTaskDisplayName' => trim((string) $request->query('display_name', '')),
            'taskFilters' => $this->displayFilters($request, $this->resolveUser($request)),
        ]);
    }
    public function schedule(Request $request)
    {
        if ($redirect = $this->redirectIfNotReady($request)) {
            return $redirect;
        }
        $user = $this->resolveUser($request);
        $role = $this->resolveRole($request, $user);
        abort_unless(in_array($role, ['super', 'admin'], true), 403);
        return $this->mobileView($request, 'mobile.screens.schedule', [
            'activeTab' => 'schedule',
            'screenTitle' => 'Schedule',
            'screenDescription' => 'Scheduled display tasks and due work.',
            'seamlessHeader' => true,
            'hideAppbar' => true,
            'scheduleFilters' => $this->displayFilters($request, $user),
            'canManageSchedule' => true,
        ]);
    }
    public function calibration(Request $request)
    {
        if ($redirect = $this->redirectIfNotReady($request)) {
            return $redirect;
        }
        $user = $this->resolveUser($request);
        $role = $this->resolveRole($request, $user);
        abort_unless(in_array($role, ['super', 'admin'], true), 403);
        return $this->mobileView($request, 'mobile.screens.calibration', [
            'activeTab' => 'calibration',
            'screenTitle' => 'Calibration',
            'screenDescription' => 'Calibration tasks and due display work.',
            'seamlessHeader' => true,
            'hideAppbar' => true,
            'calibrationFilters' => $this->displayFilters($request, $user),
            'canManageCalibration' => true,
        ]);
    }
    public function displays(Request $request)
    {
        if ($redirect = $this->redirectIfNotReady($request)) {
            return $redirect;
        }
        $user = $this->resolveUser($request);
        $backUrl = null;
        if ($request->query('from') === 'workspace') {
            $backUrl = route('mobile.workspace');
        } elseif ($request->query('workstation_id')) {
            $backUrl = route('mobile.workstations', array_filter([
                'facility_id' => $request->query('facility_id'),
                'workgroup_id' => $request->query('workgroup_id'),
                'facility_name' => $request->query('facility_name'),
                'workgroup_name' => $request->query('workgroup_name'),
            ], fn ($value) => $value !== null && $value !== ''));
        } elseif ($request->query('workgroup_id')) {
            $backUrl = route('mobile.workgroups', array_filter([
                'facility_id' => $request->query('facility_id'),
                'facility_name' => $request->query('facility_name'),
            ], fn ($value) => $value !== null && $value !== ''));
        }
        return $this->mobileView($request, 'mobile.screens.displays', [
            'activeTab' => 'workspace',
            'eyebrow' => 'Display Fleet',
            'screenTitle' => 'Displays',
            'screenDescription' => 'Search the fleet and open detail.',
            'backUrl' => $this->safeMobileReturnUrl($request, $backUrl),
            'displayFilters' => $this->displayFilters($request, $user),
        ]);
    }
    public function displayDetail(Request $request, int $id)
    {
        if ($redirect = $this->redirectIfNotReady($request)) {
            return $redirect;
        }
        $backUrl = route('mobile.displays', array_filter([
            'facility_id' => $request->query('facility_id'),
            'workgroup_id' => $request->query('workgroup_id'),
            'workstation_id' => $request->query('workstation_id'),
            'facility_name' => $request->query('facility_name'),
            'workgroup_name' => $request->query('workgroup_name'),
            'workstation_name' => $request->query('workstation_name'),
            'status' => $request->query('status'),
            'sort' => $request->query('sort'),
            'order' => $request->query('order'),
            'from' => $request->query('from'),
        ], fn ($value) => $value !== null && $value !== ''));
        if ($request->query('from') === 'workspace' && !$request->query('workstation_id') && !$request->query('workgroup_id') && !$request->query('facility_id')) {
            $backUrl = route('mobile.workspace');
        }
        return $this->mobileView($request, 'mobile.screens.display-detail', [
            'activeTab' => 'workspace',
            'eyebrow' => 'Display Detail',
            'screenTitle' => 'Display Overview',
            'screenDescription' => 'Current health and recent history.',
            'seamlessHeader' => true,
            'displayId' => $id,
            'backUrl' => $this->safeMobileReturnUrl($request, $backUrl),
        ]);
    }
    public function facilities(Request $request)
    {
        if ($redirect = $this->redirectIfNotReady($request)) {
            return $redirect;
        }
        $user = $this->resolveUser($request);
        $role = $this->resolveRole($request, $user);
        $facilityId = $role === 'super' ? null : $user?->facility_id;
        $facilities = Facility::query()
            ->when($facilityId, fn ($query) => $query->where('id', $facilityId))
            ->withCount(['workgroups', 'workstations', 'displays'])
            ->orderBy('name')
            ->get();
        $facilityIds = $facilities->pluck('id')->map(fn ($id) => (int) $id)->filter()->values();
        $displayStatusCounts = DB::table('displays')
            ->join('workstations', 'workstations.id', '=', 'displays.workstation_id')
            ->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
            ->whereNull('displays.deleted_at')
            ->whereNull('workstations.deleted_at')
            ->whereIn('workgroups.facility_id', $facilityIds)
            ->select([
                'workgroups.facility_id',
                DB::raw('SUM(CASE WHEN displays.status = 1 THEN 1 ELSE 0 END) as ok_count'),
                DB::raw('SUM(CASE WHEN displays.status <> 1 THEN 1 ELSE 0 END) as issue_count'),
            ])
            ->groupBy('workgroups.facility_id')
            ->get()
            ->keyBy(fn ($row) => (int) $row->facility_id);
        $pastIssueCounts = DB::table('histories')
            ->join('displays', 'displays.id', '=', 'histories.display_id')
            ->join('workstations', 'workstations.id', '=', 'displays.workstation_id')
            ->join('workgroups', 'workgroups.id', '=', 'workstations.workgroup_id')
            ->whereNull('histories.deleted_at')
            ->whereNull('displays.deleted_at')
            ->whereNull('workstations.deleted_at')
            ->where('histories.result', 3)
            ->where('displays.status', 1)
            ->whereIn('workgroups.facility_id', $facilityIds)
            ->select(['workgroups.facility_id', DB::raw('COUNT(DISTINCT displays.id) as past_issue_count')])
            ->groupBy('workgroups.facility_id')
            ->pluck('past_issue_count', 'facility_id');
        $facilityRows = $facilities->map(fn (Facility $facility) => [
            'id' => $facility->id,
            'name' => $facility->name ?: 'Unnamed facility',
            'timezone' => $facility->timezone ?: 'UTC',
            'location' => $facility->location ?: '',
            'description' => $facility->description ?: '',
            'workgroups' => (int) $facility->workgroups_count,
            'workstations' => (int) $facility->workstations_count,
            'displays' => (int) $facility->displays_count,
            'okDisplays' => (int) optional($displayStatusCounts->get((int) $facility->id))->ok_count,
            'currentIssueCount' => (int) optional($displayStatusCounts->get((int) $facility->id))->issue_count,
            'pastIssueCount' => (int) ($pastIssueCounts[(int) $facility->id] ?? 0),
        ])->values();
        $facilitySummary = [
            'scopeLabel' => $role === 'super' ? 'All facilities' : ($user?->facility?->name ?: 'Current facility'),
            'facilities' => $facilityRows->count(),
            'workgroups' => $facilityRows->sum('workgroups'),
            'workstations' => $facilityRows->sum('workstations'),
            'displays' => $facilityRows->sum('displays'),
        ];
        return $this->mobileView($request, 'mobile.screens.facilities', [
            'activeTab' => '',
            'screenTitle' => 'Facilities',
            'screenDescription' => 'Browse top-level scope and health.',
            'seamlessHeader' => true,
            'hideAppbar' => true,
            'facilityRows' => $facilityRows,
            'facilitySummary' => $facilitySummary,
            'canCreateFacility' => $role === 'super',
            'backUrl' => $this->safeMobileReturnUrl($request, $request->query('from') === 'workspace' ? route('mobile.workspace') : null),
        ]);
    }
    public function facilityDetail(Request $request, int $id)
    {
        if ($redirect = $this->redirectIfNotReady($request)) {
            return $redirect;
        }
        return $this->mobileView($request, 'mobile.screens.facility-detail', [
            'activeTab' => 'workspace',
            'screenTitle' => 'Facility',
            'screenDescription' => 'Facility scope overview.',
            'seamlessHeader' => true,
            'facilityId' => $id,
            'backUrl' => $this->safeMobileReturnUrl($request, route('mobile.facilities', array_filter([
                'from' => $request->query('from'),
            ], fn ($value) => $value !== null && $value !== ''))),
        ]);
    }
    public function workgroups(Request $request)
    {
        if ($redirect = $this->redirectIfNotReady($request)) {
            return $redirect;
        }
        $backUrl = null;
        if ($request->query('from') === 'workspace') {
            $backUrl = route('mobile.workspace');
        } elseif ($request->query('facility_id')) {
            $backUrl = route('mobile.facilities');
        }
        return $this->mobileView($request, 'mobile.screens.workgroups', [
            'activeTab' => '',
            'screenTitle' => 'Workgroups',
            'screenDescription' => 'Browse workgroups within scope.',
            'seamlessHeader' => true,
            'hideAppbar' => true,
            'backUrl' => $this->safeMobileReturnUrl($request, $backUrl),
            'facilityFilters' => $this->facilityFilters($request, $this->resolveUser($request)),
        ]);
    }
    public function workgroupDetail(Request $request, int $id)
    {
        if ($redirect = $this->redirectIfNotReady($request)) {
            return $redirect;
        }
        $fallback = route('mobile.workgroups', array_filter([
            'facility_id' => $request->query('facility_id'),
            'facility_name' => $request->query('facility_name'),
            'from' => $request->query('from'),
        ], fn ($value) => $value !== null && $value !== ''));
        return $this->mobileView($request, 'mobile.screens.workgroup-detail', [
            'activeTab' => 'workspace',
            'screenTitle' => 'Workgroup',
            'screenDescription' => 'Workgroup scope overview.',
            'seamlessHeader' => true,
            'workgroupId' => $id,
            'backUrl' => $this->safeMobileReturnUrl($request, $fallback),
        ]);
    }
    public function workstations(Request $request)
    {
        if ($redirect = $this->redirectIfNotReady($request)) {
            return $redirect;
        }
        $backUrl = null;
        if ($request->query('from') === 'workspace') {
            $backUrl = route('mobile.workspace');
        } elseif ($request->query('workgroup_id')) {
            $backUrl = route('mobile.workgroups', array_filter([
                'facility_id' => $request->query('facility_id'),
                'facility_name' => $request->query('facility_name'),
            ], fn ($value) => $value !== null && $value !== ''));
        }
        return $this->mobileView($request, 'mobile.screens.workstations', [
            'activeTab' => '',
            'screenTitle' => 'Workstations',
            'screenDescription' => 'Browse endpoint health and sync.',
            'seamlessHeader' => true,
            'hideAppbar' => true,
            'backUrl' => $this->safeMobileReturnUrl($request, $backUrl),
            'workstationFilters' => $this->workstationFilters($request, $this->resolveUser($request)),
        ]);
    }
    public function workstationDetail(Request $request, int $id)
    {
        if ($redirect = $this->redirectIfNotReady($request)) {
            return $redirect;
        }
        $fallback = route('mobile.workstations', array_filter([
            'facility_id' => $request->query('facility_id'),
            'workgroup_id' => $request->query('workgroup_id'),
            'facility_name' => $request->query('facility_name'),
            'workgroup_name' => $request->query('workgroup_name'),
            'from' => $request->query('from'),
        ], fn ($value) => $value !== null && $value !== ''));
        return $this->mobileView($request, 'mobile.screens.workstation-detail', [
            'activeTab' => 'workspace',
            'screenTitle' => 'Workstation',
            'screenDescription' => 'Workstation scope overview.',
            'seamlessHeader' => true,
            'workstationId' => $id,
            'backUrl' => $this->safeMobileReturnUrl($request, $fallback),
        ]);
    }
    protected function alertsViewData(Request $request, string $initialAlertsView = 'displays', ?string $backUrl = null): array
    {
        $allowed = ['displays', 'connections', 'inbox'];
        return array_merge([
            'activeTab' => 'alerts',
            'eyebrow' => 'Alerts',
            'screenTitle' => 'Alerts',
            'screenDescription' => 'Displays that need attention, connection watchlist, and unread notifications in one place.',
            'backUrl' => $backUrl,
            'initialAlertsView' => in_array($initialAlertsView, $allowed, true) ? $initialAlertsView : 'displays',
        ], $this->dashboardSummary($request, $this->resolveUser($request)));
    }
    public function alerts(Request $request)
    {
        if ($redirect = $this->redirectIfNotReady($request)) {
            return $redirect;
        }
        return $this->mobileView(
            $request,
            'mobile.screens.alerts',
            $this->alertsViewData($request, (string) $request->query('panel', 'displays'))
        );
    }
    public function notifications(Request $request)
    {
        if ($redirect = $this->redirectIfNotReady($request)) {
            return $redirect;
        }
        return $this->mobileView(
            $request,
            'mobile.screens.alerts',
            $this->alertsViewData($request, 'inbox', route('mobile.dashboard'))
        );
    }
    public function search(Request $request)
    {
        if ($redirect = $this->redirectIfNotReady($request)) {
            return $redirect;
        }
        return redirect()->route('mobile.workspace');
    }
    public function profile(Request $request)
    {
        if ($redirect = $this->redirectIfNotReady($request)) {
            return $redirect;
        }
        return $this->mobileView($request, 'mobile.screens.profile', [
            'activeTab' => 'profile',
            'eyebrow' => 'Account',
            'screenTitle' => 'Profile',
            'screenDescription' => 'Account and workspace context.',
            'seamlessHeader' => true,
            'hideAppbar' => true,
        ]);
    }
    public function settings(Request $request)
    {
        if ($redirect = $this->redirectIfNotReady($request)) {
            return $redirect;
        }
        $user = $this->resolveUser($request);
        if (!$user) {
            return redirect()->route('mobile.login');
        }
        $role = $this->resolveRole($request, $user);
        abort_unless($this->canAccessMobileSettings($role), 403);
        return $this->mobileView($request, 'mobile.screens.settings', [
            'activeTab' => 'profile',
            'eyebrow' => 'Admin Console',
            'screenTitle' => 'Settings',
            'screenDescription' => 'Operational configuration and alert readiness.',
            'backUrl' => route('mobile.profile'),
            'settingsSummary' => $this->settingsSummary($request, $user),
        ]);
    }
    public function settingsSite(Request $request)
    {
        if ($redirect = $this->redirectIfNotReady($request)) {
            return $redirect;
        }
        $user = $this->resolveUser($request);
        if (!$user) {
            return redirect()->route('mobile.login');
        }
        $role = $this->resolveRole($request, $user);
        abort_unless($this->canAccessMobileSiteSettings($role), 403);
        if ($request->isMethod('post')) {
            $action = (string) $request->input('settings_action', 'branding');
            if ($action === 'branding') {
                $siteName = (string) $request->input('site');
                $senderEmail = (string) $request->input('email');
                $senderName = (string) $request->input('sender');
                if ($request->hasFile('site_logo')) {
                    $path = \App\Support\SafeUploads::image($request->file('site_logo'), 'site_logo', 'site_logo');
                    Setting::where('title', 'Site logo')->update(['value' => $path]);
                }
                if ($request->hasFile('favicon')) {
                    $path = \App\Support\SafeUploads::image($request->file('favicon'), 'favicon', 'favicon');
                    Setting::where('title', 'favicon')->update(['value' => $path]);
                }
                Setting::where('title', 'Site name')->update(['value' => $siteName]);
                SettingSMTP::where('id', 1)->update([
                    'sendername' => $senderName,
                    'senderemail' => $senderEmail,
                ]);
                $request->session()->flash('success', 'Site settings updated successfully.');
                return redirect()->route('mobile.settings.site');
            }
            if ($action === 'smtp') {
                SettingSMTP::where('id', 1)->update([
                    'host' => (string) $request->input('host'),
                    'port' => (string) $request->input('port'),
                    'username' => (string) $request->input('username'),
                    'password' => (string) $request->input('password'),
                    'sendername' => (string) $request->input('sender_name'),
                    'senderemail' => (string) $request->input('sender_email'),
                ]);
                $request->session()->flash('success', 'SMTP settings updated successfully.');
                return redirect()->route('mobile.settings.site', ['tab' => 'smtp']);
            }
            if ($action === 'release') {
                \App\Support\ReleaseBuild::validate($request->input('next_version'), $request->input('comment'), $user);
                BuildVersionJob::dispatch(
                    (string) $request->input('next_version'),
                    (string) $request->input('comment'),
                    $user
                );
                $request->session()->flash('success', 'Version ' . $request->input('next_version') . ' is building. You will receive an email when it is completed.');
                return redirect()->route('mobile.settings.site', ['tab' => 'release']);
            }
        }
        return $this->mobileView($request, 'mobile.screens.settings-site', [
            'activeTab' => 'profile',
            'eyebrow' => 'Admin Console',
            'screenTitle' => 'Site Settings',
            'screenDescription' => 'Branding, SMTP delivery, and release creation.',
            'backUrl' => $this->safeMobileReturnUrl($request, route('mobile.settings')),
            'siteSettingsData' => Setting::pluck('value', 'title')->toArray(),
            'smtpDetails' => SettingSMTP::query()->first(),
            'siteSettingsInitialTab' => in_array($request->query('tab'), ['branding', 'smtp', 'release'], true)
                ? $request->query('tab')
                : 'branding',
        ]);
    }
    public function settingsApplication(Request $request)
    {
        if ($redirect = $this->redirectIfNotReady($request)) {
            return $redirect;
        }
        $user = $this->resolveUser($request);
        if (!$user) {
            return redirect()->route('mobile.login');
        }
        $role = $this->resolveRole($request, $user);
        abort_unless($this->canAccessMobileSettings($role), 403);
        return $this->mobileView($request, 'mobile.screens.settings-application', array_merge([
            'activeTab' => 'profile',
            'eyebrow' => 'Admin Console',
            'screenTitle' => 'Application Settings',
            'screenDescription' => 'Bulk workstation settings for the current scope.',
            'backUrl' => $this->safeMobileReturnUrl($request, route('mobile.settings')),
        ], $this->mobileApplicationSettingsPayload($user, $role)));
    }
    public function settingsAlerts(Request $request)
    {
        if ($redirect = $this->redirectIfNotReady($request)) {
            return $redirect;
        }
        $user = $this->resolveUser($request);
        if (!$user) {
            return redirect()->route('mobile.login');
        }
        $role = $this->resolveRole($request, $user);
        abort_unless($this->canAccessMobileSettings($role), 403);
        $facilities = Facility::query()
            ->when($role !== 'super', function ($query) use ($user) {
                return $query->where('id', $user->facility_id);
            })
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($facility) => [
                'id' => (string) $facility->id,
                'name' => $facility->name,
            ])
            ->values();
        return $this->mobileView($request, 'mobile.screens.settings-alerts', [
            'activeTab' => 'profile',
            'eyebrow' => 'Admin Console',
            'screenTitle' => 'Alert Settings',
            'screenDescription' => 'Recipients, thresholds, and SMTP delivery.',
            'backUrl' => $this->safeMobileReturnUrl($request, route('mobile.settings')),
            'mobileAlertRole' => $role,
            'smtpDetails' => SettingSMTP::query()->first(),
            'errorLimits' => ErrorLimit::query()->whereNotIn('id', ['all_qa_steps_ok', 'white_dev'])->get(),
            'alertFacilities' => $facilities,
            'alertDefaultFacilityId' => $role === 'super' ? '' : (string) $user->facility_id,
        ]);
    }
    public function profileSettings(Request $request)
    {
        if ($redirect = $this->redirectIfNotReady($request)) {
            return $redirect;
        }
        $user = $this->resolveUser($request);
        if ($request->isMethod('post')) {
            \App\Support\ProfileUpdate::apply($request, $user);
            return redirect()->route('mobile.profile.settings')->with('success', 'Profile details updated successfully.');
        }
        return $this->mobileView($request, 'mobile.screens.profile-settings', [
            'activeTab' => 'profile', 'eyebrow' => 'Account', 'screenTitle' => 'Profile Settings',
            'screenDescription' => 'Edit account details and remote credentials.',
            'backUrl' => route('mobile.profile'),
        ]);
    }
    public function profileRemoveImage(Request $request)
    {
        if ($redirect = $this->redirectIfNotReady($request)) {
            return response()->json(['success' => 0], 401);
        }
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['success' => 0], 401);
        }
        $profileImage = $user->profile_image;
        if ($profileImage && str_starts_with($profileImage, 'assets/images/profile-images/')) {
            $profileImagePath = public_path($profileImage);
            if (is_file($profileImagePath)) {
                @unlink($profileImagePath);
            }
        }
        User::where('id', $user->id)->update([
            'profile_image' => null,
        ]);
        return response()->json(['success' => 1]);
    }
}
