@php
    $uid = 'screen-'.\Illuminate\Support\Str::uuid();
    $mark = trim((string) ($brand ?? ''));
    if (preg_match('/^(AOC|BOE)\b/i', $mark ?: trim((string) ($model ?? '')), $match)) {
        $mark = strtoupper($match[1]);
    }
    if (mb_strwidth($mark) > 20 || in_array(strtolower($mark), ['n/a','na','unknown','generic','default','none','-','—','unbranded','not specified'], true)) {
        $mark = '';
    }
    $isBoe = $mark === 'BOE';
    $screen = $isBoe ? '#005377' : '#10446c';
@endphp
<svg class="pl-monitor" aria-hidden="true" viewBox="13 4 174 129">
<defs>
<linearGradient id="f{{ $uid }}" x2="0" y2="1">
<stop stop-color="#496378"/>
<stop offset="1" stop-color="#152a3c"/>
</linearGradient>
<linearGradient id="s{{ $uid }}" x2=".85" y2=".9">
<stop stop-color="{{ $screen }}"/>
<stop offset=".55" stop-color="{{ $isBoe ? '#087ba3' : '#237caa' }}"/>
<stop offset="1" stop-color="{{ $isBoe ? '#1c9ecb' : '#39b4df' }}"/>
</linearGradient>
<linearGradient id="w{{ $uid }}" x2=".6" y2=".9">
<stop stop-color="white" stop-opacity=".9"/>
<stop offset="1" stop-color="#d2f6ff" stop-opacity=".08"/>
</linearGradient>
<linearGradient id="p{{ $uid }}" x2="1" y2=".3">
<stop stop-color="#8ca4b7"/>
<stop offset=".5" stop-color="#d5e1eb"/>
<stop offset="1" stop-color="#8297a9"/>
</linearGradient>
<radialGradient id="sh{{ $uid }}">
<stop stop-color="#3c709a" stop-opacity=".33"/>
<stop offset="1" stop-color="#91b4d3" stop-opacity="0"/>
</radialGradient>
<clipPath id="{{ $uid }}">
<rect x="21" y="13" width="158" height="84" rx="2"/>
</clipPath>
</defs>
<ellipse cx="100" cy="124" rx="77" ry="8" fill="url(#sh{{ $uid }})"/>
<path d="M91 97h18l2 21H89Z" fill="url(#p{{ $uid }})"/>
<path d="M90 105h20l.3 4H90Z" fill="#24344e" opacity=".31"/>
<path d="M72 117h56l9 4v2H63v-2Z" fill="url(#p{{ $uid }})"/>
<rect x="63" y="121" width="74" height="2.5" rx="1.25" fill="#8da2b4"/>
<rect x="16" y="8" width="168" height="97" rx="5" fill="url(#f{{ $uid }})"/>
<rect x="17.5" y="9.5" width="165" height="94" rx="4" stroke="#0d263a" fill="none"/>
<rect x="21" y="13" width="158" height="84" fill="url(#s{{ $uid }})"/>
<g clip-path="url(#{{ $uid }})">
<path d="M10 109C77 74 62 83 111 40S179 23 206 7V103Z" fill="url(#w{{ $uid }})" opacity=".38"/>
<path d="M-2 87C40 76 86 100 123 55S177 32 217 15L196 116H6Z" fill="url(#w{{ $uid }})" opacity=".54"/>
<path d="M-20 89Q65 120 116 74T225 49L187 141H-2Z" fill="{{ $screen }}" opacity=".5"/>
    @for ($i = 0; $i < 12; $i++)
        <path d="M0 {{ 54+$i*4 }} C55 {{ 76+$i*4 }},97 {{ 98+$i*2.1 }},142 {{ 49+$i*2.8 }} S176 {{ 38+$i*2.4 }},208 {{ 9+$i*3 }}" fill="none" stroke="#fff" stroke-opacity=".23" stroke-width=".6"/>
    @endfor
    @if ($mark !== '')
        <text x="32" y="33" font-size="{{ mb_strwidth($mark) > 14 ? 9 : 12 }}" fill="#effaff" font-weight="600">{{ $mark }}</text>
    @endif
</g>
<circle cx="175" cy="101" r="1.1" fill="#e7eef2"/>
</svg>
