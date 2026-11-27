@php
    $qualityWorkspace = request()->routeIs('operations.overview', 'operations.policies', 'operations.programs', 'operations.programs.assignments', 'operations.programs.preview', 'operations.policies.library');
    $operationsScope = \App\Services\Operations\ScopeAccess::fromRequest(request());
    $operationsScope->authorizeRead();
    $user = $operationsScope->user();
    $role = $operationsScope->isSuper() ? 'super' : ($operationsScope->canWrite() ? 'admin' : 'user');
    $operationsHeaderIcon = $operationsHeaderIcon ?? match (request()->route()?->getName()) {
        'operations.overview' => 'scan-eye',
        'operations.remote-actions' => 'play-circle',
        'operations.incidents' => 'shield-alert',
        'operations.my-dashboard' => 'panels-top-left',
        default => 'layout-dashboard',
    };
@endphp
@include('common.navigations.header')
<style>
        [x-cloak] { display:none!important }
        .op-panel { min-width:0;max-width:100%;border:1px solid #d8e2ea;background:#fff;border-radius:14px;box-shadow:0 2px 14px rgba(15,23,42,.03) }
        .op-panel form,.op-panel label { min-width:0 }
        .op-input { width:100%;min-width:0;max-width:100%;min-height:38px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;padding:7px 10px;color:#0f172a;font-size: var(--type-small) }
        .op-input:focus { outline:2px solid #60a5fa;outline-offset:1px }
        .op-input:disabled { background:#f1f5f9;color:#64748b }
        .op-label { display:block;margin-bottom:5px;color:#334155;font-size: var(--type-caption);font-weight: var(--type-weight-medium) }
        .op-btn { display:inline-flex;align-items:center;justify-content:center;gap:6px;min-height:36px;padding:7px 12px;border:1px solid #cbd5e1;border-radius:8px;background:#fff;color:#0f172a;font-size: var(--type-caption);font-weight: var(--type-weight-medium);line-height:1.2 }
        .op-btn:hover { background:#f1f5f9 }
        .op-btn:focus-visible { outline:2px solid #0284c7;outline-offset:2px }
        .op-btn-primary { background:#075985;border-color:#075985;color:#fff }
        .op-btn-primary:hover { background:#0369a1 }
        .op-btn-danger { color:#991b1b;border-color:#fecaca }
        .op-btn-danger:hover { background:#fef2f2 }
        .op-table { width:100%;border-collapse:collapse;font-size: var(--type-small) }
        .op-table th { padding:10px 12px;border-bottom:1px solid #cbd5e1;background:#f8fafc;color:#475569;text-align:left;font-size: var(--type-caption);font-weight: var(--type-weight-medium);letter-spacing:.04em;text-transform:uppercase;white-space:nowrap }
        .op-table td { padding:10px 12px;border-bottom:1px solid #e2e8f0;vertical-align:top;color:#334155 }
        .op-table tr:hover td { background:#f8fafc }
        .op-badge { display:inline-flex;align-items:center;border-radius:999px;padding:3px 8px;background:#e2e8f0;color:#334155;font-size: var(--type-caption);font-weight: var(--type-weight-medium);white-space:nowrap }
        .op-badge[data-tone="good"] { background:#dcfce7;color:#166534 }
        .op-badge[data-tone="bad"] { background:#fee2e2;color:#991b1b }
        .op-badge[data-tone="warn"] { background:#fef3c7;color:#92400e }
        .op-badge[data-tone="info"] { background:#e0f2fe;color:#075985 }
        .op-muted { color:#64748b;font-size: var(--type-caption) }
        .op-link { color:#0369a1;text-decoration:underline;text-decoration-color:#bae6fd;text-underline-offset:2px }
        .op-link:hover { color:#075985;text-decoration-color:currentColor }
        .op-card-title { color:#0f172a;font-size: var(--type-body);font-weight: var(--type-weight-strong) }
        .theme-chroma .op-panel { border-color:#334155;background:#111827;box-shadow:none }
        .theme-chroma .op-input,.theme-chroma .op-btn { border-color:#475569;background:#1f2937;color:#f1f5f9 }
        .theme-chroma .op-btn:hover { background:#334155 }
        .theme-chroma .op-btn-primary { background:#0369a1;border-color:#0369a1 }
        .theme-chroma .op-label,.theme-chroma .op-table td { color:#e2e8f0 }
        .theme-chroma .op-table th { background:#1e293b;border-color:#334155;color:#cbd5e1 }
        .theme-chroma .op-table td { border-color:#334155 }
        .theme-chroma .op-table tr:hover td { background:#1e293b }
        .theme-chroma .op-card-title { color:#f8fafc }
        .theme-chroma .op-muted { color:#94a3b8 }
        .theme-chroma .op-link { color:#7dd3fc;text-decoration-color:#0369a1 }
        .theme-chroma .op-link:hover { color:#bae6fd }
        .theme-chroma .op-test-row { border-color:#475569;background:#1e293b }
        .theme-chroma .op-panel ol.text-slate-600 { color:#cbd5e1 }
        @media (max-width:1023px) {
            #desktop-sidebar-shell { position:fixed!important;z-index:60;top:0;left:0;width:300px!important;max-width:85vw;transform:translateX(-105%);transition:transform .2s ease }
            #desktop-sidebar-shell[data-collapsed="false"] { transform:translateX(0) }
            #desktop-page-stage { min-width:0 }
            #desktop-scroll-area { padding-left:16px;padding-right:16px }
        }
    </style>
@if($qualityWorkspace)<link rel="stylesheet" href="{{ asset('assets/qa-workspace.css') }}?v=20261101.3">@endif
@if($compactPoliciesWorkspace ?? false)<link rel="stylesheet" href="{{ asset('assets/policies-layout.css') }}?v={{ filemtime(public_path('assets/policies-layout.css')) }}">@endif
@if($compactPoliciesWorkspace ?? false)
<link rel="stylesheet" href="{{ asset('assets/policy-preset-panes.css') }}?v={{ @filemtime(public_path('assets/policy-preset-panes.css')) ?: '20261106' }}">
<link rel="stylesheet" href="{{ asset('assets/policy-preset-edit.css') }}?v={{ @filemtime(public_path('assets/policy-preset-edit.css')) ?: '20261106' }}">
@endif
<div class="operations-page min-w-0 space-y-5 pb-8 {{ $qualityWorkspace ? 'qa-workspace-shell' : '' }} {{ ($compactPoliciesWorkspace ?? false) ? 'qaw-policies-page' : '' }}">
    @unless($hideOperationsHeading ?? false)
        <div class="operations-heading-row">
            <div class="operations-heading-copy">
                <x-page-header :title="$title" :icon="$operationsHeaderIcon" />
                @if(isset($subtitle))<p class="op-muted mt-2 pl-8">{{ $subtitle }}</p>@endif
            </div>
            @yield('heading-actions')
        </div>
    @endunless
    @if(session('status'))<div role="status" class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900">{{ session('status') }}</div>@endif
    @if($errors->any())
        <div role="alert" class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900">
            <strong>Check the form:</strong>
            <ul class="mt-1 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    @yield('content')
</div>
@if($qualityWorkspace)@include('operations.partials.policy-guide')@endif
@include('common.navigations.footer')
