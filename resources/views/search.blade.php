@extends('layouts.app')
@section('page_title','Search clinic records')
@section('content')
<section class="panel panel-slim"><form class="search-form search-unified" method="GET" action="{{ route('clinic.search') }}"><div class="search-primary-row"><div class="search-input-wrap"><i data-lucide="search" aria-hidden="true"></i><input name="search" value="{{ $search }}" maxlength="200" placeholder="Name, ID, symptom, date, status or queue number" aria-label="Search clinic records"></div><button class="btn btn-primary btn-small" type="submit"><i data-lucide="search" aria-hidden="true"></i> Search</button></div></form><p class="muted">Results respect your account access. Showing up to 50 visits and 30 people per category. Narrow your search for more specific results.</p>
<div data-live-results>@forelse($results as $result)<a class="dropdown-link" href="{{ $result['url'] }}"><strong>{{ $result['title'] }}</strong> · {{ $result['detail'] }}</a>@empty<p>No matching records. Try a name, booking number or status.</p>@endforelse</div></section>
@endsection
