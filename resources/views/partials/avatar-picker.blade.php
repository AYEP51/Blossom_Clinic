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
    <legend>Choose a cute Blossom floral avatar or upload your own photo</legend>
    <div class="avatar-options avatar-options-slim">
        @foreach ($avatarLabels as $avatarNumber => $avatarName)
            <label class="avatar-option-card" title="{{ $avatarName }}">
                <input type="radio" name="avatar_choice" value="{{ $avatarNumber }}">
                <img src="{{ asset('images/avatars/bloom-' . $avatarNumber . '.svg') }}" alt="{{ $avatarName }}">
                <span>{{ $avatarName }}</span>
            </label>
        @endforeach
    </div>
    <small class="muted">An uploaded photo takes priority over the selected floral avatar.</small>
</fieldset>
