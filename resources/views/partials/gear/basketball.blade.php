@php($u = $id ?? 'basketball')
<svg class="gear gear-basketball {{ $class ?? '' }}" viewBox="0 0 100 100" aria-hidden="true">
  <defs><radialGradient id="{{ $u }}-b" cx=".4" cy=".35" r=".8"><stop offset="0" stop-color="#F28B3C"/><stop offset="1" stop-color="#A9461A"/></radialGradient><clipPath id="{{ $u }}-k"><circle cx="50" cy="50" r="48"/></clipPath>
  <radialGradient id="{{ $u }}-s" cx=".35" cy=".3" r=".75"><stop offset="0" stop-color="#fff" stop-opacity=".45"/><stop offset=".5" stop-color="#fff" stop-opacity="0"/><stop offset="1" stop-color="#000" stop-opacity=".45"/></radialGradient></defs>
  <circle cx="50" cy="50" r="48" fill="url(#{{ $u }}-b)"/>
  <g clip-path="url(#{{ $u }}-k)"><g fill="none" stroke="#2A1408" stroke-width="2.4"><path d="M50,0 V100"/><path d="M0,50 H100"/><path d="M16,8 C34,30 34,70 16,92"/><path d="M84,8 C66,30 66,70 84,92"/></g></g>
  <circle cx="50" cy="50" r="48" fill="url(#{{ $u }}-s)"/>
</svg>
