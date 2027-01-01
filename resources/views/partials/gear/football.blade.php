@php($u = $id ?? 'football')
<svg class="gear gear-football {{ $class ?? '' }}" viewBox="0 0 100 100" aria-hidden="true">
  <defs><clipPath id="{{ $u }}-k"><circle cx="50" cy="50" r="48"/></clipPath>
  <radialGradient id="{{ $u }}-s" cx=".35" cy=".3" r=".75"><stop offset="0" stop-color="#fff" stop-opacity=".45"/><stop offset=".5" stop-color="#fff" stop-opacity="0"/><stop offset="1" stop-color="#000" stop-opacity=".45"/></radialGradient></defs>
  <circle cx="50" cy="50" r="48" fill="#F4F4F6"/>
  <g clip-path="url(#{{ $u }}-k)"><g fill="#1C1C1E"><polygon points="50.0,35.0 64.3,45.4 58.8,62.1 41.2,62.1 35.7,45.4"/><polygon points="85.9,24.9 68.2,24.9 62.8,8.1 77.0,-2.2 91.3,8.1"/><polygon points="84.9,76.4 79.5,59.6 93.7,49.2 108.0,59.6 102.6,76.4"/><polygon points="35.7,91.4 50.0,81.0 64.3,91.4 58.8,108.1 41.2,108.1"/><polygon points="6.3,49.2 20.5,59.6 15.1,76.4 -2.6,76.4 -8.0,59.6"/><polygon points="37.2,8.1 31.8,24.9 14.1,24.9 8.7,8.1 23.0,-2.2"/></g><g stroke="#9A9AA2" stroke-width="1" fill="none"><path d="M50.0,35.0 L50.0,17.0"/><path d="M64.3,45.4 L81.4,39.8"/><path d="M58.8,62.1 L69.4,76.7"/><path d="M41.2,62.1 L30.6,76.7"/><path d="M35.7,45.4 L18.6,39.8"/></g></g>
  <circle cx="50" cy="50" r="48" fill="url(#{{ $u }}-s)"/>
</svg>
