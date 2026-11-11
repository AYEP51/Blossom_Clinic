<fieldset class="avatar-picker"><legend>Choose a Blossom avatar or upload your own photo</legend><div class="avatar-options">
@foreach (range(1, 6) as $avatarNumber)
<label><input type="radio" name="avatar_choice" value="{{ $avatarNumber }}"><img src="{{ asset('images/avatars/bloom-' . $avatarNumber . '.svg') }}" alt="Blossom avatar {{ $avatarNumber }}"></label>
@endforeach
</div><small>An uploaded photo takes priority over the selected avatar.</small></fieldset>