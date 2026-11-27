<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Activation pending · QUBYX</title>
<style>body{margin:0;background:#171b25;color:#f3f5f8;font:16px/1.6 system-ui,sans-serif}main{max-width:750px;margin:8vh auto;padding:32px}h1{font-size:clamp(30px,5vw,48px);line-height:1.15}.panel{background:#252b38;border:1px solid #3a4351;border-radius:18px;padding:28px}.muted{color:#bbc2cf}a{color:#70c7ee}li{margin:12px 0}</style></head>
<body><main><p>QUBYX Remote · {{ $product === 'perfectchroma' ? 'PerfectChroma' : 'PerfectLum' }}</p><h1>Product activation pending</h1>
<div class="panel"><p>Your QUBYX account is active. Remote access for {{ $product === 'perfectchroma' ? 'PerfectChroma' : 'PerfectLum' }} has not been verified or granted.</p>
<ul class="muted"><li>License activation — awaiting QUBYX licensing integration.</li><li>Trial activation — not available yet.</li><li>Administrator-approved grant — contact QUBYX support; no self-service grant is available.</li><li>Desktop installation connection — available after product access is verified.</li></ul>
<p><a href="{{ route('product.workspaces') }}">View available workspaces</a> · <a href="{{ url('logout') }}">Sign out</a></p></div></main></body></html>
