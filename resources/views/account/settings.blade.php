@extends('layouts.app')
@section('page_title','Account & security')
@section('content')
<div class="grid">
    <section class="panel">
        <h2>Account details</h2>
        <p>{{ auth()->user()->email }}</p>
        <a class="btn btn-secondary" href="{{ route(auth()->user()->role . '.profile') }}"><i data-lucide="user-pen"></i> Edit profile and password</a>
    </section>
@if(auth()->user()->role === 'admin')
<section class="panel"><h2>Clinic email delivery</h2><p>Gmail sender: {{ $mailReady ? 'Connected' : 'Connection required' }}</p><a class="btn btn-primary" href="{{ route('account.gmail.connect') }}"><i data-lucide="link" aria-hidden="true"></i> Connect clinic Gmail</a></section>
<section class="panel"><h2>Identity review desk</h2>@forelse($reviews as $review)<details><summary>#{{ $review->id }} · {{ $review->name }} · {{ $review->status }}</summary><a class="btn btn-secondary" target="_blank" rel="noopener" href="{{ route('account.identity.document',$review->id) }}">View private document</a><form class="form-stack" method="POST" action="{{ route('account.identity.review',$review->id) }}">@csrf<div class="field"><label>Decision</label><select name="status"><option value="verified">Verified</option><option value="rejected">Rejected</option></select><label>Review notes</label><textarea name="review_note" required maxlength="500"></textarea></div><label><input type="checkbox" name="original_checked" value="1" required> I checked the original document and account details in person.</label><button class="btn btn-primary"><i data-lucide="save" aria-hidden="true"></i> Save review</button></form></details>@empty<p>No identity submissions.</p>@endforelse</section>
@endif</div>
@include('partials.profile-account-extras')
@endsection
