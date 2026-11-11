@extends('layouts.app')
@section('page_title','Account & security')
@section('content')
<div class="grid"><section class="panel"><h2>Profile and security</h2><a class="btn btn-secondary" href="{{ route(auth()->user()->role . '.profile') }}">Edit profile & avatar</a><a class="btn btn-secondary" href="{{ route('account.challenge') }}">Verify email</a><p>Email: {{ auth()->user()->email }} · {{ auth()->user()->email_verified_at ? 'Verified' : 'Not verified' }}</p>
<form class="form-stack" method="POST" action="{{ route('account.preferences') }}">@csrf
<div class="field"><label for="email_second_factor">Sign-in code protection</label><select id="email_second_factor" name="email_second_factor"><option value="0" @selected(!auth()->user()->email_second_factor)>Off</option><option value="1" @selected(auth()->user()->email_second_factor)>On · email code after sign-in</option></select></div>
<div class="field"><label>Current password to save security settings</label><input type="password" name="current_password" required autocomplete="current-password"></div><button class="btn btn-primary">Save preferences</button></form></section>
@if(auth()->user()->role === 'admin')
<section class="panel"><h2>Clinic email delivery</h2><p>Gmail sender: {{ $mailReady ? 'Connected' : 'Connection required' }}</p><a class="btn btn-primary" href="{{ route('account.gmail.connect') }}">Connect clinic Gmail</a></section>
<section class="panel"><h2>Identity review desk</h2>@forelse($reviews as $review)<details><summary>#{{ $review->id }} · {{ $review->name }} · {{ $review->status }}</summary><a class="btn btn-secondary" target="_blank" rel="noopener" href="{{ route('account.identity.document',$review->id) }}">View private document</a><form class="form-stack" method="POST" action="{{ route('account.identity.review',$review->id) }}">@csrf<div class="field"><label>Decision</label><select name="status"><option value="verified">Verified</option><option value="rejected">Rejected</option></select><label>Review notes</label><textarea name="review_note" required maxlength="500"></textarea></div><label><input type="checkbox" name="original_checked" value="1" required> I checked the original document and account details in person.</label><button class="btn btn-primary">Save review</button></form></details>@empty<p>No identity submissions.</p>@endforelse</section>
@endif</div>
@endsection
