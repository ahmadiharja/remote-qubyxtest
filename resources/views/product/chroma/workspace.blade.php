@php($workspaceBrand = app(\App\Services\Administration\ProductPresentation::class)->brand('perfectchroma'))
<!doctype html>
<html lang="en">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="theme-color" content="#50657a">
  <title>PerfectChroma &mdash; Creative workspace</title>
  <link rel="icon" type="image/svg+xml" href="{{ asset($workspaceBrand['icon']) }}?v=20261027sync1">
  <link rel="stylesheet" href="{{ asset('assets/chroma/workspace.css') }}?v=20261027sync1">
  <link rel="stylesheet" href="{{ asset('assets/chroma/rail-reference-20261019.css') }}">
  <link rel="stylesheet" href="{{ asset('assets/chroma/soft-slate.css') }}?v=20261104-sticky-targets">
  <script>window.CHROMA_DATA = {{ Illuminate\Support\Js::from($workspaceData) }}; window.CHROMA_CONFIG = {{ Illuminate\Support\Js::from(['asset'=>asset('assets/chroma/spectral-ribbon.png'),'base'=>route('product.workspace','perfectchroma'),'switch'=>route('product.workspaces'),'logout'=>url('logout'),'syncAvailable'=>$syncAvailable,'connectionUrl'=>$connectionUrl ?? null]) }};</script><script src="{{ asset('assets/chroma/workspace.js') }}?v=20261104-client-connection" defer></script>
<link rel="stylesheet" href="{{ asset('assets/table-workspace.css') }}?v=20261103-14">
<script defer src="{{ asset('assets/table-workspace.js') }}?v=20261103-14"></script>
  <link rel="stylesheet" href="{{ asset('assets/chroma/main-content.css') }}?v=20261104">
  <link rel="stylesheet" href="{{ asset('assets/chroma/main-content-inventory.css') }}?v=20261104">
  <link rel="stylesheet" href="{{ asset('assets/chroma/main-content-results.css') }}?v=20261104">
  <link rel="stylesheet" href="{{ asset('assets/chroma/client-connection.css') }}?v=20261104-client-connection">
</head>
<body data-table-user="{{ (int)session('id') }}" class="operator-ui soft-slate reference-shell clean-operations">
<a class="skip-link" href="#main">Skip to workspace</a>
<svg class="svg-defs" aria-hidden="true" xmlns="http://www.w3.org/2000/svg"><defs>
 <symbol id="i-plus" viewBox="0 0 24 24"><path d="M12 4v16M4 12h16"/></symbol>
 <symbol id="i-calendar" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 11h18m-12 4h2m3 0h2"/></symbol>
 <symbol id="i-grid" viewBox="0 0 24 24"><rect x="3" y="3" width="7" height="7" rx="1.4"/><rect x="14" y="3" width="7" height="7" rx="1.4"/><rect x="3" y="14" width="7" height="7" rx="1.4"/><rect x="14" y="14" width="7" height="7" rx="1.4"/></symbol>
 <symbol id="i-display" viewBox="0 0 24 24"><rect x="2.5" y="3.5" width="19" height="13" rx="2"/><path d="M8 21h8m-4-4.5V21"/></symbol>
 <symbol id="i-chart" viewBox="0 0 24 24"><path d="M4 3v17h17M7 14l4-5 4 3 5-7"/></symbol>
 <symbol id="i-target" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8.5"/><circle cx="12" cy="12" r="4"/><path d="M12 1v4m0 14v4M1 12h4m14 0h4"/></symbol>
 <symbol id="i-arrow" viewBox="0 0 24 24"><path d="M5 12h14m-6-6 6 6-6 6"/></symbol>
 <symbol id="i-diagonal" viewBox="0 0 24 24"><path d="m5 19 14-14M6 5h13v13"/></symbol>
 <symbol id="i-clock" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></symbol>
 <symbol id="i-sync" viewBox="0 0 24 24"><path d="M20 8a8 8 0 0 0-14-3L3 8m0-5v5h5M4 16a8 8 0 0 0 14 3l3-3m-5 0h5v5"/></symbol>
 <symbol id="i-check" viewBox="0 0 24 24"><path d="m5 12 4 4L19 6"/></symbol>
 <symbol id="i-info" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path d="M12 11v6m0-10v1"/></symbol>
 <symbol id="i-alert" viewBox="0 0 24 24"><path d="m12 3 10 18H2L12 3Z"/><path d="M12 9v5m0 3v1"/></symbol>
 <symbol id="i-download" viewBox="0 0 24 24"><path d="M12 3v12m-5-5 5 5 5-5M4 16v5h16v-5"/></symbol>
 <symbol id="i-close" viewBox="0 0 24 24"><path d="m6 6 12 12M6 18 18 6"/></symbol>
 <symbol id="i-chevron" viewBox="0 0 24 24"><path d="m9 5 7 7-7 7"/></symbol>
 <symbol id="i-sliders" viewBox="0 0 24 24"><path d="M4 7h5m4 0h7M4 17h9m4 0h3"/><circle cx="11" cy="7" r="2"/><circle cx="15" cy="17" r="2"/></symbol>
 <symbol id="rail-home" viewBox="0 0 24 24"><path d="m12 3 7.8 4.5v9L12 21l-7.8-4.5v-9Z"/><path d="m8.5 11 3.5-3 3.5 3v5h-7Z"/></symbol>
 <symbol id="rail-overview" viewBox="0 0 24 24"><rect x="4" y="5.5" width="16" height="12" rx="4"/><circle cx="9" cy="11.5" r="1.5"/><path d="M14 10h3m-3 3h2M9 20h6"/></symbol>
 <symbol id="rail-displays" viewBox="0 0 24 24"><rect x="3" y="7" width="13" height="10" rx="2"/><path d="M7 7V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-3M6 21h7m-3.5-4v4"/></symbol>
 <symbol id="rail-calibration" viewBox="0 0 24 24"><path d="M4 19h16M5 15l4-4 3 2 6-7"/><circle cx="18" cy="6" r="2"/></symbol>
 <symbol id="rail-conformance" viewBox="0 0 24 24"><path d="M5 3h9l5 5v13H5ZM14 3v6h5M8 15l2.5 2.5L16 12"/></symbol>
 <symbol id="rail-targets" viewBox="0 0 24 24"><circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="3"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3"/></symbol>
 <symbol id="rail-sync" viewBox="0 0 24 24"><path d="M5 8a7.5 7.5 0 0 1 12-2l2 2M14 8h5V3M19 16a7.5 7.5 0 0 1-12 2l-2-2m5 0H5v5"/></symbol>
 <symbol id="rail-account" viewBox="0 0 24 24"><circle cx="12" cy="8" r="3"/><path d="M5 20v-2a7 7 0 0 1 14 0v2"/></symbol>
</defs></svg>
<div class="workspace-frame">
<aside class="sidebar mini-rail reference-rail" aria-label="PerfectChroma navigation">
<a class="rail-product-symbol" href="#overview" aria-label="PerfectChroma home"><img src="{{ asset($workspaceBrand['icon']) }}" alt="" width="48" height="48"></a>
<div class="rail-dock">
<nav aria-label="Workspace pages">
<a href="#overview" data-nav="overview" class="rail-item rail-primary" aria-label="Overview" data-tip="Overview"><svg aria-hidden="true"><use href="#rail-overview"/></svg></a>
<a href="#displays" data-nav="displays" class="rail-item" aria-label="Inventory" data-tip="Inventory"><svg aria-hidden="true"><use href="#rail-displays"/></svg></a>
<a href="#tasks" data-nav="tasks" class="rail-item" aria-label="Tasks & schedules" data-tip="Tasks & schedules"><svg aria-hidden="true"><use href="#i-calendar"/></svg></a>
<a href="#history-reports" data-nav="history-reports" class="rail-item" aria-label="History & Reports" data-tip="History & Reports"><svg aria-hidden="true"><use href="#rail-calibration"/></svg></a>
<a href="#conformance" data-nav="conformance" class="rail-item" aria-label="Conformance" data-tip="Conformance"><svg aria-hidden="true"><use href="#rail-conformance"/></svg></a>
<button data-action="targets" class="rail-item" aria-label="Targets" data-tip="Targets"><svg aria-hidden="true"><use href="#rail-targets"/></svg></button>
<button data-action="activity" class="rail-item" aria-label="Sync activity" data-tip="Sync activity"><svg aria-hidden="true"><use href="#rail-sync"/></svg></button>
<button data-action="about" class="rail-item" aria-label="Workspace account" data-tip="Workspace account"><svg aria-hidden="true"><use href="#rail-account"/></svg></button>
</nav>
<div class="rail-launcher"><button id="menu-toggle" class="brand rail-item" aria-label="Expand navigation" aria-controls="navigation-menu" aria-expanded="false" data-tip="Open menu"><svg aria-hidden="true"><use href="#i-grid"/></svg></button></div>
</div></aside>
<dialog id="navigation-menu" class="workspace-launcher" aria-labelledby="navigation-title">
  <div class="menu-heading"><h2 id="navigation-title">Workspace</h2><button type="button" data-menu-close aria-label="Close navigation" class="icon-button"><svg aria-hidden="true"><use href="#i-close"/></svg></button></div>
  <label class="launcher-search"><svg aria-hidden="true" viewBox="0 0 24 24"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4.5 4.5"/></svg><input id="launcher-search" type="search" placeholder="Find a page or action" aria-label="Find a page or action" autocomplete="off" spellcheck="false"></label>
  <nav class="launcher-grid" aria-label="Expanded navigation">
    <a href="#overview" class="launcher-item" data-keywords="home dashboard"><span class="launcher-symbol" data-launcher-entity="overview"></span><span>Overview</span></a>
    <a href="#studio" class="launcher-item" data-keywords="facility inventory"><span class="launcher-symbol" data-launcher-entity="studio"></span><span>Studio</span></a>
    <a href="#workgroups" class="launcher-item" data-keywords="groups inventory"><span class="launcher-symbol" data-launcher-entity="workgroup"></span><span>Workgroups</span></a>
    <a href="#workstations" class="launcher-item" data-keywords="computers inventory"><span class="launcher-symbol" data-launcher-entity="workstation"></span><span>Workstations</span></a>
    <a href="#displays" class="launcher-item" data-keywords="monitors inventory"><span class="launcher-symbol" data-launcher-entity="display"></span><span>Displays</span></a>
    <a href="#tasks" class="launcher-item" data-keywords="scheduler scheduled tasks"><span class="launcher-symbol" data-launcher-entity="schedule"></span><span>Tasks &amp; schedules</span></a>
    <a href="#history-reports" class="launcher-item" data-keywords="results calibration scheduler pdf"><span class="launcher-symbol" data-launcher-entity="report"></span><span>History &amp; Reports</span></a>
    <a href="#conformance" class="launcher-item" data-keywords="results verification"><span class="launcher-symbol" data-launcher-entity="conformance"></span><span>Conformance</span></a>
    <button type="button" data-action="targets" class="launcher-item" data-keywords="settings gamma luminance white point gamut"><span class="launcher-symbol" data-launcher-entity="targets"></span><span>Targets</span></button>
    <button type="button" data-action="activity" class="launcher-item" data-keywords="connection client workstation"><span class="launcher-symbol" data-launcher-entity="sync"></span><span>Sync activity</span></button>
    <button type="button" data-action="new-calibration-task" class="launcher-item launcher-create" data-keywords="add create calibration task"><span class="launcher-symbol" data-launcher-entity="calibration-task"></span><span>Add calibration task</span></button>
    <button type="button" data-action="new-scheduler-task" class="launcher-item launcher-create" data-keywords="add create scheduler task"><span class="launcher-symbol" data-launcher-entity="scheduler-task"></span><span>Add scheduler task</span></button>
  </nav>
  <p class="launcher-empty" id="launcher-empty" role="status" hidden>No matching page or action.</p>
  <div class="launcher-footer"><button type="button" data-action="about"><span class="launcher-account" data-launcher-entity="account"></span><span id="launcher-workspace-name">Workspace account</span></button><button type="button" data-action="refresh" aria-label="Reload latest server data"><span data-launcher-entity="sync"></span><span>Refresh data</span></button><button type="button" data-action="task-guide"><span data-launcher-entity="guide"></span><span>Task guide</span></button></div>
</dialog>
<div class="app-shell">
<header class="topbar"><div class="breadcrumb"><a href="#overview" class="official-logo" aria-label="PerfectChroma overview"><img src="{{ asset(app(\App\Services\Administration\ProductPresentation::class)->configuration()['branding']['perfectchroma']['logo'] ?? 'assets/chroma/perfectchroma-wordmark-light.svg') }}" alt="{{ $workspaceBrand['name'] }}"></a><svg aria-hidden="true"><use href="#i-chevron"/></svg><b id="breadcrumb-current">Workspace</b></div><div class="topbar-right"><button class="button header-add-task" data-action="add-task" aria-label="Add task"> <svg aria-hidden="true"><use href="#i-plus"/></svg><span>Add task</span></button><button class="avatar small" data-action="about" aria-label="Workspace account">PC</button></div></header>
<main id="main" tabindex="-1"></main><noscript><p>JavaScript is required to view this workspace. Enable JavaScript and reload this page.</p></noscript>
 @include('product.chroma.footer')
</div>
</div>
<dialog id="inspector" aria-labelledby="dialog-title"><div class="dialog-header"><div class="dialog-identity"><span id="dialog-entity-icon" hidden></span><div class="dialog-title-copy"><span class="eyebrow" id="dialog-eyebrow">WORKSPACE</span><h2 id="dialog-title"></h2></div></div><button class="icon-button" data-action="close-dialog" aria-label="Close panel"><svg><use href="#i-close"/></svg></button></div><div id="dialog-body"></div></dialog>
<div class="toast" role="status" id="toast"></div>
</body>
</html>
