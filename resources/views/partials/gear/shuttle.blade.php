{{-- Shuttlecock, cork down. Original drawing. --}}
@php($u = $id ?? 'sh')
<svg class="gear gear-shuttle {{ $class ?? '' }}" viewBox="0 0 120 210" aria-hidden="true">
  <defs>
    <linearGradient id="{{ $u }}-f" x1="0" x2="1"><stop offset="0" stop-color="#D9D9DE"/><stop offset=".45" stop-color="#FFFFFF"/><stop offset="1" stop-color="#C9C9CF"/></linearGradient>
    <radialGradient id="{{ $u }}-c" cx=".35" cy=".3" r=".8"><stop offset="0" stop-color="#FFFFFF"/><stop offset=".6" stop-color="#ECE7DF"/><stop offset="1" stop-color="#B9B2A6"/></radialGradient>
  </defs>
  <path d="M40.0,148 L6.0,18 Q9.4,6 12.8,18 Q16.1,6 19.5,18 Q22.9,6 26.2,18 Q29.6,6 33.0,18 Q36.4,6 39.8,18 Q43.1,6 46.5,18 Q49.9,6 53.2,18 Q56.6,6 60.0,18 Q63.4,6 66.8,18 Q70.1,6 73.5,18 Q76.9,6 80.2,18 Q83.6,6 87.0,18 Q90.4,6 93.8,18 Q97.1,6 100.5,18 Q103.9,6 107.2,18 Q110.6,6 114.0,18 L80.0,148 Z" fill="url(#{{ $u }}-f)" stroke="#BDBDC4" stroke-width=".8" stroke-linejoin="round"/>
  <g stroke="#A9A9B1" stroke-width=".7" fill="none" opacity=".9"><path d="M42.5,148 L12.8,17"/><path d="M45.0,148 L19.5,17"/><path d="M47.5,148 L26.2,17"/><path d="M50.0,148 L33.0,17"/><path d="M52.5,148 L39.8,17"/><path d="M55.0,148 L46.5,17"/><path d="M57.5,148 L53.2,17"/><path d="M60.0,148 L60.0,17"/><path d="M62.5,148 L66.8,17"/><path d="M65.0,148 L73.5,17"/><path d="M67.5,148 L80.2,17"/><path d="M70.0,148 L87.0,17"/><path d="M72.5,148 L93.8,17"/><path d="M75.0,148 L100.5,17"/><path d="M77.5,148 L107.2,17"/></g>
  <g stroke="#8E8E96" stroke-width="1.2" fill="none" opacity=".8"><path d="M18.5,62 Q60,69 101.5,62" /><path d="M29.0,104 Q60,111 91.0,104" /></g>
  <path d="M39.0,148 h42 v10 h-42 z" fill="#E5233A"/>
  <path d="M39.0,158 h42 v4 a21.0,30 0 0 1 -42,0 z" fill="url(#{{ $u }}-c)"/>
</svg>
