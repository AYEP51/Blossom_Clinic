@extends('layouts.guest')
@section('content')
<section class="panel email-challenge-card">
    @unless($requiresSecondFactor)
        <a class="challenge-close" href="{{ route(auth()->user()->role . '.profile') }}" aria-label="Close verification and return to profile"><i data-lucide="x"></i></a>
    @endunless
    <h1>Verify your email</h1>
    <p>We will send a six-digit code through the clinic's Google mail service to <strong>{{ auth()->user()->email }}</strong>.</p>
    @if($requiresSecondFactor)<p class="muted">This security check is required before your dashboard opens.</p>@endif
    @if(session('status'))<p class="challenge-status" role="status">{{ session('status') }}</p>@endif
    @foreach($errors->all() as $error)<p class="field-error">{{ $error }}</p>@endforeach
    @if($mailReady)
        <form method="POST" action="{{ route('account.challenge.send') }}">@csrf<button class="btn btn-secondary" type="submit"><i data-lucide="send" aria-hidden="true"></i> Send verification code</button></form>
        <form class="form-stack" method="POST" action="{{ route('account.challenge.verify') }}">
            @csrf
            <div class="field"><label for="code">6-digit code</label><input id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" required></div>
            <button class="btn btn-primary" type="submit"><i data-lucide="shield-check" aria-hidden="true"></i> Verify email</button>
        </form>
    @else
        <p class="field-error">The clinic Gmail sender is not connected yet. An administrator needs to connect it in Account & security.</p>
    @endif
    @unless($requiresSecondFactor)<a class="challenge-back" href="{{ route(auth()->user()->role . '.profile') }}">Back to profile</a>@endunless
</section>
@endsection
