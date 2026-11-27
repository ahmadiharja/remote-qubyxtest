@props([
    'title'       => 'Page Title',
    'description' => '',
    'icon'        => 'layout-dashboard',
])

{{--
    USAGE:
    <x-page-header title="User Management" icon="users">
        <x-slot name="actions">
            <button ...>Add User</button>
        </x-slot>
    </x-page-header>

    Props:
      title       — string   — page heading text
      description — string   — retained for existing callers; not rendered
      icon        — string   — lucide icon name (default: layout-dashboard)
    Slots:
      titleActions — optional — compact actions beside the page title
      actions     — optional — buttons/dropdowns rendered on the right side
--}}

<header class="page-heading flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div class="flex min-w-0 items-start gap-3">
        <i data-lucide="{{ $icon }}" class="mt-2 h-5 w-5 shrink-0 text-sky-600"></i>
        <div class="flex min-w-0 flex-wrap items-center gap-2">
            <h1 class="type-page-title font-semibold tracking-tight" :class="theme === 'perfectlum' ? 'text-slate-900' : 'text-white'">{{ __($title) }}</h1>
            @if(isset($titleActions))
                {{ $titleActions }}
            @endif
        </div>
    </div>

    @if(isset($actions))
        <div class="page-heading-actions flex shrink-0 flex-wrap items-center gap-2">{{ $actions }}</div>
    @endif
</header>
