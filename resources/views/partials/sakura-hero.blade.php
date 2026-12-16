@php
    $heroActions = $actions ?? [];
@endphp
<section class="sakura-hero">
    <div class="sakura-hero-copy">
        @if (! empty($eyebrow))
            <span class="eyebrow">{{ $eyebrow }}</span>
        @endif
        <h2>{{ $greeting }}</h2>
        <p>{{ $subtitle }}</p>
    </div>

    <div class="sakura-hero-actions">
        @if (! empty($badge))
            <span class="status-pill" style="background:rgba(255,255,255,.88);border:1px solid #f0cde0;color:#7a214b;">{{ $badge }}</span>
        @endif
        @if (! empty($ctaUrl) && ! empty($ctaLabel))
            <a class="btn btn-primary" href="{{ $ctaUrl }}">
                @if (! empty($ctaIcon))<i data-lucide="{{ $ctaIcon }}" aria-hidden="true"></i>@endif
                {{ $ctaLabel }}
            </a>
        @endif
        @foreach ($heroActions as $action)
            <a class="btn {{ $action['class'] ?? 'btn-secondary btn-small' }}" href="{{ $action['url'] }}">
                @if (! empty($action['icon']))<i data-lucide="{{ $action['icon'] }}" aria-hidden="true"></i>@endif
                {{ $action['label'] }}
            </a>
        @endforeach
    </div>

    {{-- Lightweight inline vector sakura blossom accent (~1 KB, zero external asset load). --}}
    <svg class="sakura-hero-art" viewBox="0 0 260 150" aria-hidden="true">
        <defs>
            <linearGradient id="sakuraPetalGrad" x1="0" y1="0" x2="1" y2="1">
                <stop offset="0%" stop-color="#ffd5e7"/>
                <stop offset="100%" stop-color="#f472b6"/>
            </linearGradient>
        </defs>
        <g transform="translate(178 66)">
            <g fill="url(#sakuraPetalGrad)" fill-opacity=".86" stroke="#f9a8d4" stroke-width=".9">
                <path d="M0-10 C-14-44 14-44 0-10 Z" transform="rotate(0)"/>
                <path d="M0-10 C-14-44 14-44 0-10 Z" transform="rotate(72)"/>
                <path d="M0-10 C-14-44 14-44 0-10 Z" transform="rotate(144)"/>
                <path d="M0-10 C-14-44 14-44 0-10 Z" transform="rotate(216)"/>
                <path d="M0-10 C-14-44 14-44 0-10 Z" transform="rotate(288)"/>
            </g>
            <circle cx="0" cy="0" r="8" fill="#fbcfe8"/>
            <circle cx="0" cy="0" r="3.5" fill="#db2777"/>
        </g>
        <g transform="translate(115 110) scale(.62)">
            <g fill="#fbcfe8" fill-opacity=".82">
                <path d="M0-10 C-14-44 14-44 0-10 Z" transform="rotate(20)"/>
                <path d="M0-10 C-14-44 14-44 0-10 Z" transform="rotate(92)"/>
                <path d="M0-10 C-14-44 14-44 0-10 Z" transform="rotate(164)"/>
                <path d="M0-10 C-14-44 14-44 0-10 Z" transform="rotate(236)"/>
                <path d="M0-10 C-14-44 14-44 0-10 Z" transform="rotate(308)"/>
            </g>
            <circle cx="0" cy="0" r="5" fill="#f472b6"/>
        </g>
        <g fill="#f9a8d4" fill-opacity=".55">
            <ellipse cx="64" cy="48" rx="7" ry="4" transform="rotate(-24 64 48)"/>
            <ellipse cx="236" cy="116" rx="8" ry="4.5" transform="rotate(18 236 116)"/>
            <ellipse cx="92" cy="128" rx="5.5" ry="3" transform="rotate(-12 92 128)"/>
        </g>
    </svg>
</section>
