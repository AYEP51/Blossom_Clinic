@php
    $heroActions = $actions ?? [];
@endphp
<section class="sakura-hero sakura-hero-slim" role="region" aria-label="Welcome greeting">
    <div class="sakura-hero-copy">
        <span class="sakura-slim-flower" aria-hidden="true">✿</span>
        <div class="sakura-slim-text">
            <strong>{{ $greeting }}</strong>
            @if (! empty($subtitle))
                <span>{{ $subtitle }}</span>
            @endif
        </div>
    </div>

    <div class="sakura-hero-actions">
        @if (! empty($badge))
            <span class="status-pill" style="background:rgba(255,255,255,.88);border:1px solid #f0cde0;color:#7a214b;">{{ $badge }}</span>
        @endif
        @if (! empty($ctaUrl) && ! empty($ctaLabel))
            <a class="btn btn-primary btn-small" href="{{ $ctaUrl }}">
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
</section>
