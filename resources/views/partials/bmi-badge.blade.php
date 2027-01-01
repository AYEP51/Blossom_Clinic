@php
    $bmiCat = \App\Support\BmiCategory::classify($bmi ?? null);
    $showValue = $showValue ?? true;
    $compact = $compact ?? false;
    $emptyText = $empty ?? 'Not recorded';
@endphp
@if ($bmiCat)
    <span class="bmi-inline-wrap">
        @if ($showValue)<strong>{{ number_format((float) $bmi, 2) }}</strong>@endif
        <span class="bmi-pill {{ $bmiCat['class'] }}">{{ $compact ? $bmiCat['short'] : $bmiCat['label'] }}</span>
    </span>
@else
    {{ $emptyText }}
@endif
