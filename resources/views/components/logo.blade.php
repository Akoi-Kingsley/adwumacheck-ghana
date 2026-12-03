@props([
    'size' => 44,
    'class' => '',
])

@php
    $uid = 'adwuma-logo-' . \Illuminate\Support\Str::lower(\Illuminate\Support\Str::random(6));
@endphp

<svg
    xmlns="http://www.w3.org/2000/svg"
    viewBox="0 0 120 120"
    width="{{ $size }}"
    height="{{ $size }}"
    role="img"
    aria-label="AdwumaCheck Ghana Emblem"
    {{ $attributes->merge(['class' => trim('shrink-0 select-none ' . $class)]) }}
>
    <defs>
        {{-- Arched text paths: top reads clockwise, bottom reads counter-clockwise upright --}}
        <path id="{{ $uid }}-top-arc" d="M 15.5,60 A 44.5,44.5 0 0,1 104.5,60" />
        <path id="{{ $uid }}-bottom-arc" d="M 6.5,60 A 53.5,53.5 0 0,0 113.5,60" />

        {{-- Clip paths for left and right Ghana flag edge badges --}}
        <clipPath id="{{ $uid }}-flag-left">
            <rect x="4" y="53.5" width="13.5" height="13" rx="2.5" />
        </clipPath>
        <clipPath id="{{ $uid }}-flag-right">
            <rect x="102.5" y="53.5" width="13.5" height="13" rx="2.5" />
        </clipPath>
    </defs>

    {{-- Deep forest green outer circular ring with subtle gold trim --}}
    <circle cx="60" cy="60" r="58" fill="#166534" stroke="#D4A017" stroke-width="2" />
    <circle cx="60" cy="60" r="55" fill="none" stroke="#228B4E" stroke-width="0.75" opacity="0.55" />

    {{-- Arched ADWUMA (top) and CHECK (bottom) --}}
    <text fill="#FFFFFF" font-family="ui-sans-serif, system-ui, -apple-system, sans-serif" font-size="11.2" font-weight="800" letter-spacing="2.2">
        <textPath href="#{{ $uid }}-top-arc" startOffset="50%" text-anchor="middle">ADWUMA</textPath>
    </text>
    <text fill="#FDE68A" font-family="ui-sans-serif, system-ui, -apple-system, sans-serif" font-size="11" font-weight="800" letter-spacing="2.6">
        <textPath href="#{{ $uid }}-bottom-arc" startOffset="50%" text-anchor="middle">CHECK</textPath>
    </text>

    {{-- Left Ghana flag stripes with black star --}}
    <g clip-path="url(#{{ $uid }}-flag-left)">
        <rect x="4" y="53.5" width="13.5" height="4.35" fill="#CE1126" />
        <rect x="4" y="57.85" width="13.5" height="4.3" fill="#FCD116" />
        <rect x="4" y="62.15" width="13.5" height="4.35" fill="#006B3F" />
        <polygon points="10.75,58.1 11.25,59.55 12.8,59.55 11.55,60.45 12.02,61.9 10.75,61.0 9.48,61.9 9.95,60.45 8.7,59.55 10.25,59.55" fill="#111827" />
    </g>
    <rect x="4" y="53.5" width="13.5" height="13" rx="2.5" fill="none" stroke="#FDE68A" stroke-width="0.8" />

    {{-- Right Ghana flag stripes with black star --}}
    <g clip-path="url(#{{ $uid }}-flag-right)">
        <rect x="102.5" y="53.5" width="13.5" height="4.35" fill="#CE1126" />
        <rect x="102.5" y="57.85" width="13.5" height="4.3" fill="#FCD116" />
        <rect x="102.5" y="62.15" width="13.5" height="4.35" fill="#006B3F" />
        <polygon points="109.25,58.1 109.75,59.55 111.3,59.55 110.05,60.45 110.52,61.9 109.25,61.0 107.98,61.9 108.45,60.45 107.2,59.55 108.75,59.55" fill="#111827" />
    </g>
    <rect x="102.5" y="53.5" width="13.5" height="13" rx="2.5" fill="none" stroke="#FDE68A" stroke-width="0.8" />

    {{-- Crisp white inner medallion with gold border --}}
    <circle cx="60" cy="60" r="39.5" fill="#FFFFFF" stroke="#D4A017" stroke-width="2" />
    <circle cx="60" cy="60" r="36.5" fill="#F8FAFC" />

    {{-- Crossed Hammer (bottom-left to top-right) --}}
    <g transform="rotate(-42 60 60)">
        {{-- Hammer handle --}}
        <rect x="57" y="45" width="6" height="39" rx="2.5" fill="#334155" />
        <rect x="57.5" y="67" width="5" height="15" rx="2" fill="#1E293B" />
        {{-- Hammer head & claw --}}
        <path d="M 46,39 C 46,36.5 48,35 51,35 L 70,35 C 72.5,35 74,36.8 74,39 L 74,44 C 74,46 72.2,47 70,47 L 53,47 C 49.5,47 47,48.5 45,51 C 44.5,46.5 45.2,42 46,39 Z" fill="#1E293B" />
    </g>

    {{-- Crossed Spanner / Wrench (top-left to bottom-right) --}}
    <g transform="rotate(42 60 60)">
        {{-- Spanner shaft --}}
        <rect x="56.5" y="43" width="7" height="36" rx="3" fill="#475569" />
        {{-- Upper open-end jaw --}}
        <path d="M 52,32 C 49,35 49,42 53,45 L 67,45 C 71,42 71,35 68,32 L 64.5,38 L 55.5,38 Z" fill="#334155" />
        {{-- Lower ring end --}}
        <circle cx="60" cy="80" r="6" fill="#334155" />
        <circle cx="60" cy="80" r="2.6" fill="#F8FAFC" />
    </g>

    {{-- Intersecting Green-and-Gold Checkmark --}}
    <path
        d="M 35,61 L 52.5,78.5 L 87,41.5"
        fill="none"
        stroke="#FFFFFF"
        stroke-width="11.5"
        stroke-linecap="round"
        stroke-linejoin="round"
    />
    <path
        d="M 35,61 L 52.5,78.5 L 87,41.5"
        fill="none"
        stroke="#166534"
        stroke-width="7.8"
        stroke-linecap="round"
        stroke-linejoin="round"
    />
    <path
        d="M 37.5,60.5 L 52.5,75.5 L 85.5,40.5"
        fill="none"
        stroke="#EAB308"
        stroke-width="2.4"
        stroke-linecap="round"
        stroke-linejoin="round"
    />
</svg>
