<?php

namespace App\Support;

/**
 * Single source of truth for the application shell navigation.
 *
 * Structure mirrors the previous sidebar hierarchy exactly — only the
 * presentation changed (parents moved to the horizontal top bar, children
 * render in the contextual sidebar). No routes, labels, or permission
 * checks were altered.
 */
class ShellNavigation
{
    /**
     * Primary navigation groups with their child items.
     *
     * @return array<int, array{name: string, icon: string, items: array<int, array{name: string, icon: string, url: string}>}>
     */
    public static function groups(?string $role): array
    {
        $canManageDesktop = in_array($role, ['super', 'admin'], true);
        $canManageUsersDesktop = $canManageDesktop;
        $groups = [
            [
                'name' => 'Dashboard', 'icon' => 'layout-grid',
                'items' => [
                    ['name' => 'My Dashboard', 'icon' => 'panels-top-left', 'url' => route('operations.my-dashboard')],
                    ['name' => 'Overview', 'icon' => 'layout-dashboard', 'url' => url('dashboard')],
                    ['name' => 'Incidents & Event Log', 'icon' => 'shield-alert', 'url' => route('operations.incidents')],
                ],
            ],
            [
                'name' => 'My Organization', 'icon' => 'building-2',
                'items' => array_values(array_filter([
                    ['name' => 'Organization Info', 'icon' => 'info', 'url' => route('organization.info')],
                    ['name' => 'Hierarchy', 'icon' => 'folder-tree', 'url' => url('scope-explorer')],
                    ['name' => 'Facilities', 'icon' => 'building-2', 'url' => route('facilities.management')],
                    ['name' => 'Workgroups', 'icon' => 'network', 'url' => route('workgroups.management')],
                    ['name' => 'Workstations', 'icon' => 'monitor-speaker', 'url' => route('workstations.management')],
                    ['name' => 'Displays', 'icon' => 'monitor', 'url' => route('displays.management')],
                ])),
            ],
            [
                'name' => 'Assets', 'icon' => 'package',
                'items' => [
                    ['name'=>'Asset Inventory','icon'=>'list','url'=>route('assets.index',['section'=>'inventory'])],
                    ['name'=>'Lifecycle & Warranty','icon'=>'calendar-clock','url'=>route('assets.index',['section'=>'lifecycle'])],
                    ['name'=>'Replacement Planning','icon'=>'replace','url'=>route('assets.index',['section'=>'planning'])],
                    ['name'=>'Asset Reports','icon'=>'chart-no-axes-combined','url'=>route('assets.index',['section'=>'reports'])],
                ],
            ],
            [
                'name' => 'Quality Assurance', 'icon' => 'shield-check',
                'items' => array_values(array_filter([
                    ['name'=>'QA Overview','icon'=>'scan-eye','url'=>route('operations.overview')],
                    ['name'=>'Policies','icon'=>'list-checks','url'=>route('operations.policies',['kind'=>'qa'])],
                    $canManageDesktop ? ['name'=>'Scheduler','icon'=>'calendar-days','url'=>route('displays.scheduler')] : null,
                    $canManageDesktop ? ['name'=>'Calibrate Display','icon'=>'crosshair','url'=>route('displays.calibration')] : null,
                ])),
            ],
            [
                'name' => 'Reports', 'icon' => 'files',
                'items' => [
                    ['name' => 'History & Reports', 'icon' => 'files', 'url' => route('history.reports')],
                    ['name' => 'PDF report', 'icon' => 'file-text', 'url' => route('history.reports', ['export' => 'pdf'])],
                    ['name' => 'Export to Excel', 'icon' => 'sheet', 'url' => route('history.reports', ['export' => 'excel'])],
                ],
            ],
        ];

        if ($canManageDesktop || $role === 'super') {
            $groups[] = [
                'name' => 'Settings', 'icon' => 'settings',
                'items' => array_values(array_filter([
                    $canManageUsersDesktop ? ['name' => 'Users', 'icon' => 'users', 'url' => url('users-management')] : null,
                    $role === 'super' && config('remote_admin.enabled') ? ['name'=>'Super Admin','icon'=>'shield-check','url'=>url('super-admin')] : null,
                    $role === 'super' ? ['name' => 'Site Settings', 'icon' => 'settings-2', 'url' => url('site-settings')] : null,
                    $role === 'super' ? ['name' => 'Client Preferences', 'icon' => 'sliders-horizontal', 'url' => url('global-settings')] : null,
                    $canManageDesktop ? ['name' => 'Alert Settings', 'icon' => 'bell-ring', 'url' => url('alert-settings')] : null,
                ])),
            ];
        }

        return array_values(array_filter($groups, static fn ($group) => !empty($group['items'])));
    }

    /**
     * Resolve the active child menu item from a page title / activeMenu hint.
     * Same mapping the shell previously applied client-side.
     */
    public static function activeMenu(?string $hint): string
    {
        $map = [
            'Dashboard' => 'Overview',
            'User Management' => 'Users',
            'All Facilities' => 'Facilities',
            'All Workgroups' => 'Workgroups',
            'All Workstations' => 'Workstations',
            'All Connected Displays' => 'Displays',
            'Facility Management' => 'Facilities',
            'Facility Information' => 'Facilities',
            'Workstation Information' => 'Workstations',
            'Display Settings' => 'Displays',
            'Histories & Reports' => 'History & Reports',
            'History and Reports' => 'History & Reports',
            'Report' => 'History & Reports',
            'History Print Preview' => 'History & Reports',
            'Displays Not Ok' => 'Overview',
            'Display Not Ok' => 'Overview',
            'Displays Ok' => 'Overview',
            'Display Ok' => 'Overview',
            'Display needs attention' => 'Overview',
            'Search' => 'Overview',
            'Client Monitor' => 'Overview',
            'Schedule Tasks' => 'Scheduler',
            'All Calibration and QA Schedules' => 'Scheduler',
            'Display Calibration Schedules' => 'Scheduler',
            'Display Calibration' => 'Calibrate Display',
            'Global Settings' => 'Client Preferences',
            'Application Settings' => 'Client Preferences',
            'Scope Explorer' => 'Hierarchy',
            'Insights' => 'My Dashboard',
            'Agent Setup' => 'Organization Info',
            'Remote Actions' => 'Displays',
            'Review site settings' => 'Site Settings',
            'Review SMTP delivery' => 'Alert Settings',
            'Workgroup Infromation' => 'Workgroups',
            'Workgroup Information' => 'Workgroups',
        ];

        $hint = trim((string) $hint);
        if (in_array($hint, ['Policies', 'QA Policies', 'Calibration Policies'], true)) return 'Policies';

        return $map[$hint] ?? ($hint !== '' ? $hint : 'Overview');
    }

    /**
     * Find the parent group owning an active child menu item.
     */
    public static function activeParent(string $activeMenu, array $groups): ?string
    {
        foreach ($groups as $group) {
            foreach ($group['items'] as $item) {
                if ($item['name'] === $activeMenu) {
                    return $group['name'];
                }
            }
        }

        if ($activeMenu === 'Dashboard') {
            return 'Dashboard';
        }

        if ($activeMenu === 'Profile Settings' && in_array('Settings', array_column($groups, 'name'), true)) {
            return 'Settings';
        }

        // Orphan pages (e.g. notifications) fall back to the first section
        // so the sidebar never renders empty.
        return $groups[0]['name'] ?? null;
    }

    /**
     * Landing URL for a parent section; Dashboard opens Overview, other sections their first child.
     */
    public static function landingFor(string $parent, array $groups): ?string
    {
        foreach ($groups as $group) {
            if ($group['name'] === $parent) {
                if ($parent === 'Dashboard') {
                    foreach ($group['items'] as $item) {
                        if ($item['name'] === 'Overview') return $item['url'];
                    }
                }
                return $group['items'][0]['url'] ?? null;
            }
        }

        return null;
    }

    /**
     * Children of the active parent section.
     *
     * @return array<int, array{name: string, icon: string, url: string}>
     */
    public static function activeChildren(string $activeParent, array $groups): array
    {
        foreach ($groups as $group) {
            if ($group['name'] === $activeParent) {
                return $group['items'];
            }
        }

        return [];
    }
}
