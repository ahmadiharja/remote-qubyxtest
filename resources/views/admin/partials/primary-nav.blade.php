@php
    $primaryNavGroups = \App\Support\ShellNavigation::groups($role ?? session('role'));
    $primaryNavActiveMenu = \App\Support\ShellNavigation::activeMenu($activeMenu ?? $title ?? 'Dashboard');
    $primaryNavActiveParent = \App\Support\ShellNavigation::activeParent($primaryNavActiveMenu, $primaryNavGroups);
@endphp
<nav id="desktop-primary-nav" aria-label="{{ __('Primary navigation') }}"
     x-effect="activeMenu; $nextTick(() => {
        const scroller = $el.querySelector('.primary-nav-scroll');
        const item = scroller?.querySelector('.is-active');
        if (!item) return;
        const bounds = scroller.getBoundingClientRect();
        const target = item.getBoundingClientRect();
        if (target.left < bounds.left) scroller.scrollLeft -= (bounds.left - target.left) / (Number(getComputedStyle(document.body).zoom) || 1);
        else if (target.right > bounds.right) scroller.scrollLeft += (target.right - bounds.right) / (Number(getComputedStyle(document.body).zoom) || 1);
     })">
    <div class="primary-nav-scroll no-scrollbar">
        @foreach ($primaryNavGroups as $group)
            <a href="{{ \App\Support\ShellNavigation::landingFor($group['name'], $primaryNavGroups) }}"
               @if ($group['name'] === 'Quality Assurance') data-quality-assurance-entry @endif
               aria-label="{{ __($group['name']) }}" title="{{ __($group['name']) }}"
               class="primary-nav-item{{ $group['name'] === $primaryNavActiveParent ? ' is-active' : '' }}"
               @if ($group['name'] === $primaryNavActiveParent) aria-current="page" @endif
               :aria-current="(sidebarGroupForMenu(activeMenu) || @js($primaryNavGroups[0]['name'] ?? 'Dashboard')) === @js($group['name']) ? 'page' : null"
               :class="{ 'is-active': (sidebarGroupForMenu(activeMenu) || @js($primaryNavGroups[0]['name'] ?? 'Dashboard')) === @js($group['name']) }">
                <i data-lucide="{{ $group['icon'] }}" aria-hidden="true"></i>
                <span>{{ __($group['name']) }}</span>
            </a>
        @endforeach
    </div>
</nav>
