<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>{{ $product === 'perfectchroma' ? 'PerfectChroma' : 'PerfectLum' }} workspace · QUBYX</title>
<style>body{margin:0;background:#171b25;color:#f3f5f8;font:16px/1.6 system-ui,sans-serif}main{max-width:800px;margin:8vh auto;padding:24px}.panel{background:#252b38;border:1px solid #3a4351;border-radius:18px;padding:28px}a{color:#70c7ee}.muted{color:#bbc2cf}</style></head>
<body><main><p>QUBYX Remote · {{ $product === 'perfectchroma' ? 'PerfectChroma' : 'PerfectLum' }}</p><h1>{{ $product === 'perfectchroma' ? 'PerfectChroma' : 'PerfectLum' }} workspace</h1>
<div class="panel">
@if ($product === 'perfectlum')
<p>Your PerfectLum workspace is authorized.</p><a href="{{ url('dashboard') }}">Open existing PerfectLum dashboard</a>
@else
<p>Your PerfectChroma workspace authorization is active.</p>
@if ($syncAvailable)
<p class="muted">PerfectChroma desktop synchronization is enabled for this workspace. Use Sync Now in the desktop app to test the connection.</p>
@else
<p class="muted">PerfectChroma desktop synchronization and remote results are not available yet. Client protocol validation is still required.</p>
@endif
@endif
<p><a href="{{ route('product.workspaces') }}">Switch workspace</a> · <a href="{{ url('logout') }}">Sign out</a></p>
</div></main></body></html>
