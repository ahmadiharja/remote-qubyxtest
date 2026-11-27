<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Super Admin · RemoteQA</title><link rel="stylesheet" href="{{ asset('assets/administration/console.css') }}?v=20261103-1">@stack('styles')</head>
<body class="admin-console"><header class="console-header"><a href="{{ url('installation') }}"><img src="{{ asset('assets/images/qubyx-logo.png') }}" alt="QUBYX"><span>RemoteQA <small>Super Admin</small></span></a>@isset($admin)<div class="console-account"><span>{{ $admin->email }}</span><form method="post" action="{{ url('installation/logout') }}">@csrf<button class="secondary">Sign out</button></form></div>@endisset</header>
<main>@if(session('status'))<p class="notice" role="status">{{ session('status') }}</p>@endif
@if($errors->any())<div class="error" role="alert">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
@yield('content')</main><footer class="console-footer">RemoteQA administration <span>PerfectLum · PerfectChroma</span></footer></body></html>
