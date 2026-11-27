<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Choose workspace · QUBYX</title>
<style>body{margin:0;background:#171b25;color:#f3f5f8;font:16px/1.5 system-ui,sans-serif}main{max-width:800px;margin:10vh auto;padding:24px}nav{display:grid;grid-template-columns:repeat(auto-fit,minmax(250px,1fr));gap:16px}a.card{display:block;padding:28px;border:1px solid #536276;border-radius:16px;background:#252b38;color:#f3f5f8;text-decoration:none}a.card:hover,a.card:focus-visible{border-color:#70c7ee}small{display:block;color:#bbc2cf;margin-top:8px}</style></head>
<body><main><p>QUBYX Remote</p><h1>Choose an authorized workspace</h1><nav aria-label="Workspaces">
@foreach ($products as $key)
<a class="card" href="{{ route('product.workspace', $key) }}">{{ $key === 'perfectchroma' ? 'PerfectChroma' : 'PerfectLum' }}<small>{{ app(\App\Services\Administration\ProductPresentation::class)->availableForWorkspace($key, request()) ? ($key === 'perfectchroma' ? 'Creative display color management' : 'Medical display monitoring and QA') : 'Coming soon' }}</small></a>
@endforeach
</nav></main></body></html>
