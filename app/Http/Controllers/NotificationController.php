<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Notifications\WorkspaceNotification;
use App\Services\SchedulerWorkspaceNotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Carbon\Carbon;

class NotificationController extends Controller
{
    private const OPERATIONAL_TITLES = [
        'Tasks are due today',
        'Overdue tasks require attention',
        'Task completed successfully',
        'Task completed with issues',
        'Display needs attention',
    ];

    public function __construct(protected SchedulerWorkspaceNotificationService $schedulerWorkspaceNotificationService)
    {
    }

    public function page(Request $request)
    {
        return view('notifications.index', [
            'title' => 'Notifications',
        ]);
    }

    public function index(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json([
                'data' => [],
                'unreadCount' => 0,
                'meta' => $this->emptyMeta(),
            ]);
        }

        if ($this->shouldSyncScheduleSignals($user, $request)) {
            $this->schedulerWorkspaceNotificationService->syncForUser($user);
        }

        $filter = $request->get('filter') === 'all' ? 'all' : 'unread';
        $limit = max(1, min((int) $request->get('limit', 8), 20));
        $page = max(1, (int) $request->get('page', 1));

        $query = $this->queryForUser($user);
        if ($filter === 'unread') {
            $query->whereNull('read_at');
        }

        $context = $request->get('context') === 'mobile' ? 'mobile' : 'desktop';
        $visibleItems = $this->visibleNotifications($query, $context);
        $total = $visibleItems->count();
        $lastPage = max(1, (int) ceil($total / $limit));
        $page = min($page, $lastPage);
        $offset = ($page - 1) * $limit;

        $items = $visibleItems
            ->slice($offset, $limit)
            ->values();

        $from = $total > 0 ? ($offset + 1) : 0;
        $to = $total > 0 ? min($offset + $limit, $total) : 0;

        return response()->json([
            'data' => $items,
            'unreadCount' => $this->visibleNotifications(
                $this->queryForUser($user)->whereNull('read_at'),
                $context
            )->count(),
            'meta' => [
                'currentPage' => $page,
                'lastPage' => $lastPage,
                'perPage' => $limit,
                'total' => $total,
                'from' => $from,
                'to' => $to,
            ],
        ]);
    }

    public function read(Request $request, string $id): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['success' => false], 401);
        }

        $notification = $this->queryForUser($user)->where('id', $id)->first();
        if (!$notification) {
            return response()->json(['success' => false], 404);
        }

        if (!$notification->read_at) {
            $notification->markAsRead();
        }

        return response()->json([
            'success' => true,
            'unreadCount' => $this->visibleNotifications(
                $this->queryForUser($user)->whereNull('read_at'),
                $request->get('context') === 'mobile' ? 'mobile' : 'desktop'
            )->count(),
        ]);
    }

    public function readAll(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json(['success' => false], 401);
        }

        $this->queryForUser($user)
            ->whereNull('read_at')
            ->update([
                'read_at' => now(),
                'updated_at' => now(),
            ]);

        return response()->json([
            'success' => true,
            'unreadCount' => 0,
        ]);
    }

    private function resolveUser(Request $request): ?User
    {
        return auth()->user() ?: User::find($request->session()->get('id'));
    }

    private function shouldSyncScheduleSignals(User $user, Request $request): bool
    {
        if ($request->boolean('skip_schedule_sync')) {
            return false;
        }

        // Super admins can span every facility. Running the scheduler signal
        // sync inline makes the notification API wait for all facility scans.
        // Those signals are still generated when non-super users open their
        // scope, while super users read the already persisted notification feed.
        return $user->role !== 'super';
    }

    private function queryForUser(User $user)
    {
        return DatabaseNotification::query()
            ->where('notifiable_id', $user->id)
            ->whereIn('notifiable_type', [
                User::class,
                'App\User',
            ])
            ->where('type', WorkspaceNotification::class)
            ->where(function ($query) {
                foreach (self::OPERATIONAL_TITLES as $title) {
                    $query->orWhere('data', 'like', '%"title":"' . addcslashes($title, '%_\\') . '"%');
                }
            });
    }

    private function present(DatabaseNotification $notification, string $context = 'desktop'): array
    {
        $data = is_array($notification->data)
            ? $notification->data
            : (json_decode($notification->data ?? '{}', true) ?: []);

        $payload = $this->normalizePayload($notification->type, $data, $context, $notification);

        return [
            'id' => $notification->id,
            'category' => $payload['category'],
            'title' => $payload['title'],
            'body' => $payload['body'],
            'severity' => $payload['severity'],
            'icon' => $payload['icon'],
            'url' => $payload['url'],
            'scope' => $payload['scope'],
            'read' => !is_null($notification->read_at),
            'relativeTime' => optional($notification->created_at)->diffForHumans() ?: 'Just now',
            'createdAt' => $notification->created_at ? \Carbon\Carbon::parse($notification->getRawOriginal('created_at'), 'UTC')->setTimezone(\App\Support\ViewerClock::timezone())->format('d M Y H:i') : '-',
        ];
    }

    private function visibleNotifications($query, string $context)
    {
        $seen = [];

        return (clone $query)
            ->latest('created_at')
            ->limit(120)
            ->get()
            ->reject(fn (DatabaseNotification $notification) => $this->isArchivedTargetNotification($notification))
            ->map(fn (DatabaseNotification $notification) => $this->present($notification, $context))
            ->reject(fn (array $item) => $this->isLegacyTaskScheduleNotification($item))
            ->reject(fn (array $item) => $this->isStaleDisplayHealthNotification($item))
            ->filter(function (array $item) use (&$seen) {
                $key = implode('|', [
                    $item['category'] ?? '',
                    $item['title'] ?? '',
                    $item['body'] ?? '',
                    $item['url'] ?? '',
                ]);

                if (isset($seen[$key])) {
                    return false;
                }

                $seen[$key] = true;

                return true;
            })
            ->values();
    }

    private function isArchivedTargetNotification(DatabaseNotification $notification): bool
    {
        $data = $this->notificationData($notification);
        $meta = is_array($data['meta'] ?? null) ? $data['meta'] : [];
        $url = (string) ($data['url'] ?? '');

        $displayId = (int) ($meta['displayId'] ?? 0);
        parse_str(parse_url($url, PHP_URL_QUERY)??'', $modalQuery);
        if(!$displayId && ($modalQuery['modal_type']??'')==='display')$displayId=(int)($modalQuery['modal_id']??0);
        if (!$displayId && preg_match('#/display-settings/(\d+)#', $url, $matches)) {
            $displayId = (int) $matches[1];
        }
        if (!$displayId && preg_match('/[?&]display_id=(\d+)/', $url, $matches)) {
            $displayId = (int) $matches[1];
        }

        if ($displayId > 0 && $this->isDisplayArchived($displayId)) {
            return true;
        }

        $workstationId = (int) ($meta['workstationId'] ?? 0);
        if ($workstationId > 0 && $this->isWorkstationArchived($workstationId)) {
            return true;
        }

        $historyId = (int) ($meta['historyId'] ?? 0);
        if(!$historyId && ($modalQuery['modal_type']??'')==='history')$historyId=(int)($modalQuery['modal_id']??0);
        if (!$historyId && preg_match('#/histories/(\d+)#', $url, $matches)) {
            $historyId = (int) $matches[1];
        }
        if (!$historyId && preg_match('#/histories/0/?$#', $url)) {
            $resolvedHistoryId = $this->resolveHistoryIdFromNotification($data, $notification);
            if (!$resolvedHistoryId) {
                return true;
            }

            $historyId = (int) $resolvedHistoryId;
        }

        return $historyId > 0 && $this->isHistoryArchived($historyId);
    }

    private function notificationData(DatabaseNotification $notification): array
    {
        return is_array($notification->data)
            ? $notification->data
            : (json_decode($notification->data ?? '{}', true) ?: []);
    }

    private function isDisplayArchived(int $displayId): bool
    {
        $display = DB::table('displays')
            ->leftJoin('workstations', 'workstations.id', '=', 'displays.workstation_id')
            ->where('displays.id', $displayId)
            ->select([
                'displays.deleted_at as display_deleted_at',
                'workstations.deleted_at as workstation_deleted_at',
            ])
            ->first();

        return !$display || !is_null($display->display_deleted_at) || !is_null($display->workstation_deleted_at);
    }

    private function isWorkstationArchived(int $workstationId): bool
    {
        $workstation = DB::table('workstations')
            ->where('id', $workstationId)
            ->select('deleted_at')
            ->first();

        return !$workstation || !is_null($workstation->deleted_at);
    }

    private function isHistoryArchived(int $historyId): bool
    {
        $history = DB::table('histories')
            ->leftJoin('displays', 'displays.id', '=', 'histories.display_id')
            ->leftJoin('workstations', 'workstations.id', '=', 'displays.workstation_id')
            ->where('histories.id', $historyId)
            ->select([
                'histories.deleted_at as history_deleted_at',
                'displays.deleted_at as display_deleted_at',
                'workstations.deleted_at as workstation_deleted_at',
            ])
            ->first();

        return !$history
            || !is_null($history->history_deleted_at)
            || !is_null($history->display_deleted_at)
            || !is_null($history->workstation_deleted_at);
    }

    private function isStaleDisplayHealthNotification(array $item): bool
    {
        if (($item['category'] ?? null) !== 'Display Health' || ($item['title'] ?? null) !== 'Display needs attention') {
            return false;
        }

        $url = (string) ($item['url'] ?? '');
        parse_str(parse_url($url, PHP_URL_QUERY)??'', $query);
        $displayId=($query['modal_type']??'')==='display'?(int)($query['modal_id']??0):0;
        if (!$displayId && preg_match('#/display-settings/(\d+)#', $url, $matches)) $displayId=(int)$matches[1];
        if (!$displayId) return false;

        if ($this->isDisplayArchived($displayId)) {
            return true;
        }

        $status = DB::table('displays')->where('id', $displayId)->value('status');

        return (int) $status === 1;
    }

    private function isLegacyTaskScheduleNotification(array $item): bool
    {
        if (($item['category'] ?? null) !== 'Task Schedule') {
            return false;
        }

        return in_array($item['title'] ?? null, [
            'Tasks are due today',
            'Overdue tasks require attention',
        ], true) && !str_contains((string) ($item['url'] ?? ''), 'due_scope=due');
    }

    private function normalizePayload(string $type, array $data, string $context = 'desktop', ?DatabaseNotification $notification = null): array
    {
        if (!empty($data['title'])) {
            return [
                'category' => $data['category'] ?? 'Notification',
                'title' => $data['title'],
                'body' => $data['body'] ?? '',
                'severity' => $data['severity'] ?? 'info',
                'icon' => $data['icon'] ?? 'bell',
                'url' => $this->normalizeUrl($data['url'] ?? null, $data, $notification),
                'scope' => $data['scope'] ?? null,
            ];
        }

        if (str_ends_with($type, 'MessageDBNotification')) {
            return $this->normalizeLegacyMessage($data['message_id'] ?? null, $context);
        }

        return [
            'category' => 'Notification',
            'title' => class_basename($type),
            'body' => 'A new notification was recorded for your workspace.',
            'severity' => 'info',
            'icon' => 'bell',
            'url' => null,
            'scope' => null,
        ];
    }

    private function normalizeUrl(?string $url, array $data, ?DatabaseNotification $notification = null): ?string
    {
        if (!$url || !preg_match('#/histories/0/?$#', $url)) {
            return $url;
        }

        $historyId = $this->resolveHistoryIdFromNotification($data, $notification);

        return $historyId ? \App\Support\ModalNavigation::url('history', $historyId) : url('history-reports');
    }

    private function resolveHistoryIdFromNotification(array $data, ?DatabaseNotification $notification = null): ?int
    {
        $body = (string) ($data['body'] ?? '');
        if (!preg_match('/^(.*?) finished for (.*?)\.$/u', $body, $matches)) {
            return null;
        }

        $taskName = trim($matches[1]);
        $displayName = trim($matches[2]);
        if ($taskName === '' || $displayName === '') {
            return null;
        }

        $createdAt = optional($notification?->created_at)->format('Y-m-d H:i:s');

        $baseQuery = DB::table('histories')
            ->join('displays', 'displays.id', '=', 'histories.display_id')
            ->join('workstations', 'workstations.id', '=', 'displays.workstation_id')
            ->where('histories.name', $taskName)
            ->whereNull('histories.deleted_at')
            ->whereNull('displays.deleted_at')
            ->whereNull('workstations.deleted_at');

        if ($createdAt) {
            $createdAtCarbon = Carbon::parse($createdAt);
            $baseQuery
                ->where('histories.created_at', '>=', $createdAtCarbon->copy()->subMinutes(30)->format('Y-m-d H:i:s'))
                ->where('histories.created_at', '<=', $createdAtCarbon->copy()->addMinutes(30)->format('Y-m-d H:i:s'));
        }

        $query = (clone $baseQuery)
            ->whereRaw(
                "TRIM(CONCAT(TRIM(CONCAT_WS(' ', displays.manufacturer, displays.model)), ' (', displays.serial, ')')) = ?",
                [$displayName]
            );

        if ($createdAt) {
            $query->orderByRaw('ABS(TIMESTAMPDIFF(SECOND, histories.created_at, ?))', [$createdAt]);
        } else {
            $query->orderByDesc('histories.id');
        }

        $historyId = $query->value('histories.id');
        if (!$historyId) {
            $fallback = clone $baseQuery;
            if ($createdAt) {
                $fallback->orderByRaw('ABS(TIMESTAMPDIFF(SECOND, histories.created_at, ?))', [$createdAt]);
            } else {
                $fallback->orderByDesc('histories.id');
            }

            $historyId = $fallback->value('histories.id');
        }

        return $historyId ? (int) $historyId : null;
    }

    private function normalizeLegacyMessage(?string $messageId, string $context = 'desktop'): array
    {
        $isMobile = $context === 'mobile';

        return match ($messageId) {
            'edit_profile_reminder' => [
                'category' => 'Account',
                'title' => 'Complete your profile',
                'body' => 'Review your profile details and confirm your remote access credentials.',
                'severity' => 'info',
                'icon' => 'user-round',
                'url' => $isMobile ? route('mobile.profile.settings') : url('profile-settings'),
                'scope' => null,
            ],
            'site_settings_reminder' => [
                'category' => 'Site Setup',
                'title' => 'Review site settings',
                'body' => 'Check branding, mail delivery, and release configuration for this workspace.',
                'severity' => 'info',
                'icon' => 'settings-2',
                'url' => $isMobile ? null : url('site-settings'),
                'scope' => null,
            ],
            'smtp_reminder' => [
                'category' => 'Mail Delivery',
                'title' => 'Review SMTP delivery',
                'body' => 'Confirm the outbound mail configuration used for alerts, reports, and test messages.',
                'severity' => 'warning',
                'icon' => 'mail-search',
                'url' => $isMobile ? null : url('site-settings?tab=smtp'),
                'scope' => null,
            ],
            default => [
                'category' => 'Notification',
                'title' => $messageId ? Str::headline($messageId) : 'New workspace notification',
                'body' => $messageId
                    ? 'Review the linked workspace flow for more details.'
                    : 'A new notification was added to your account.',
                'severity' => 'info',
                'icon' => 'bell',
                'url' => $isMobile ? route('mobile.notifications') : url('notifications'),
                'scope' => null,
            ],
        };
    }

    private function emptyMeta(): array
    {
        return [
            'currentPage' => 1,
            'lastPage' => 1,
            'perPage' => 0,
            'total' => 0,
            'from' => 0,
            'to' => 0,
        ];
    }
}
