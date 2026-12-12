@php($u = $id ?? 'tennis')
<svg class="gear gear-tennis {{ $class ?? '' }}" viewBox="0 0 100 100" aria-hidden="true">
  <defs><radialGradient id="{{ $u }}-b" cx=".4" cy=".35" r=".8"><stop offset="0" stop-color="#E9F56A"/><stop offset="1" stop-color="#A9C21C"/></radialGradient><clipPath id="{{ $u }}-k"><circle cx="50" cy="50" r="48"/></clipPath>
  <radialGradient id="{{ $u }}-s" cx=".35" cy=".3" r=".75"><stop offset="0" stop-color="#fff" stop-opacity=".45"/><stop offset=".5" stop-color="#fff" stop-opacity="0"/><stop offset="1" stop-color="#000" stop-opacity=".45"/></radialGradient></defs>
  <circle cx="50" cy="50" r="48" fill="url(#{{ $u }}-b)"/>
  <g clip-path="url(#{{ $u }}-k)"><g fill="none" stroke="#F7F8EC" stroke-width="4.5" stroke-linecap="round"><path d="M8,22 C34,34 34,66 8,78"/><path d="M92,22 C66,34 66,66 92,78"/></g></g>
  <circle cx="50" cy="50" r="48" fill="url(#{{ $u }}-s)"/>
</svg>
