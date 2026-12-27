@php
    $avatarLabels = [
        1 => 'Sakura Blossom',
        2 => 'Pink Tulip',
        3 => 'Soft Rose',
        4 => 'Lavender Sprig',
        5 => 'Morning Daisy',
        6 => 'Peach Blossom',
    ];
@endphp
<fieldset class="avatar-picker avatar-picker-slim">
    <legend>Floral Avatar (optional — uploaded photo takes priority)</legend>
    <div class="avatar-options avatar-options-slim">
        @foreach ($avatarLabels as $avatarNumber => $avatarName)
            <label class="avatar-option-card" title="{{ $avatarName }}">
                <input type="radio" name="avatar_choice" value="{{ $avatarNumber }}">
                <img src="{{ asset('images/avatars/bloom-' . $avatarNumber . '.svg') }}" alt="{{ $avatarName }}">
                <span>{{ $avatarName }}</span>
            </label>
        @endforeach
    </div>
</fieldset>
