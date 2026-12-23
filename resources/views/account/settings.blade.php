@extends('layouts.app')

@section('title', 'Clinic Email & ID Desk - Blossom Clinic')
@section('eyebrow', 'Account & Security')
@section('page_title', 'Clinic Email & ID Desk')

@section('content')
    <div class="grid">
        <section class="panel panel-slim">
            <div class="panel-title">
                <div>
                    <span class="eyebrow">Signed-In Account</span>
                    <h2>Account Details</h2>
                </div>
                <a class="btn btn-secondary btn-small" href="{{ route(auth()->user()->role . '.profile') }}">
                    <i data-lucide="user-pen" aria-hidden="true"></i> Edit Profile &amp; Password
                </a>
            </div>
            <div class="table-wrap">
                <table class="data-table compact-table table-slim-aligned settings-summary-table">
                    <thead>
                        <tr>
                            <th>Field</th>
                            <th>Value</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="settings-table-label">Name</td>
                            <td><strong>{{ auth()->user()->name }}</strong></td>
                            <td><span class="status-pill pill-compact success">{{ ucfirst(auth()->user()->role) }}</span></td>
                        </tr>
                        <tr>
                            <td class="settings-table-label">Email Address</td>
                            <td>{{ auth()->user()->email }}</td>
                            <td><span class="status-pill pill-compact success">Active</span></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        @if (auth()->user()->role === 'admin')
            <section class="panel panel-slim">
                <div class="panel-title">
                    <div>
                        <span class="eyebrow">Mail Transport</span>
                        <h2>Clinic Email Delivery</h2>
                    </div>
                    <a class="btn btn-primary btn-small" href="{{ route('account.gmail.connect') }}">
                        <i data-lucide="link" aria-hidden="true"></i> Connect Clinic Gmail
                    </a>
                </div>
                <div class="table-wrap">
                    <table class="data-table compact-table table-slim-aligned settings-summary-table">
                        <thead>
                            <tr>
                                <th>Service</th>
                                <th>Description</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="settings-table-label">Gmail Sender (OAuth)</td>
                                <td>Used for verification codes, password resets, and clinic notices.</td>
                                <td><span class="status-pill pill-compact {{ $mailReady ? 'success' : 'warning' }}">{{ $mailReady ? 'Connected' : 'Connection Required' }}</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </section>

            <section class="panel panel-slim">
                <div class="panel-title">
                    <div>
                        <span class="eyebrow">Verification Queue</span>
                        <h2>Identity Review Desk</h2>
                    </div>
                    <span class="status-pill pill-compact">{{ count($reviews) }} submission{{ count($reviews) === 1 ? '' : 's' }}</span>
                </div>
                <div class="table-wrap">
                    <table class="data-table compact-table table-slim-aligned settings-summary-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Applicant</th>
                                <th>Status</th>
                                <th>Document</th>
                                <th>Review Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($reviews as $review)
                                <tr>
                                    <td><strong>#{{ $review->id }}</strong></td>
                                    <td>{{ $review->name }}</td>
                                    <td><span class="status-pill pill-compact {{ $review->status === 'verified' ? 'success' : ($review->status === 'rejected' ? 'danger' : 'warning') }}">{{ ucfirst($review->status) }}</span></td>
                                    <td>
                                        <a class="btn btn-secondary btn-small" target="_blank" rel="noopener" href="{{ route('account.identity.document', $review->id) }}">
                                            <i data-lucide="file-text" aria-hidden="true"></i> View Private Doc
                                        </a>
                                    </td>
                                    <td>
                                        <details>
                                            <summary class="btn btn-primary btn-small" style="display:inline-flex;cursor:pointer;list-style:none;">Review Decision</summary>
                                            <form class="form-stack" method="POST" action="{{ route('account.identity.review', $review->id) }}" style="margin-top:8px;min-width:260px;">
                                                @csrf
                                                <div class="field">
                                                    <label>Decision</label>
                                                    <select name="status">
                                                        <option value="verified">Verified</option>
                                                        <option value="rejected">Rejected</option>
                                                    </select>
                                                </div>
                                                <div class="field">
                                                    <label>Review Notes</label>
                                                    <textarea name="review_note" required maxlength="500"></textarea>
                                                </div>
                                                <label style="display:flex;align-items:center;gap:6px;font-size:.78rem;">
                                                    <input type="checkbox" name="original_checked" value="1" required>
                                                    I checked the original document and account details in person.
                                                </label>
                                                <button class="btn btn-primary btn-small" type="submit">
                                                    <i data-lucide="save" aria-hidden="true"></i> Save Review
                                                </button>
                                            </form>
                                        </details>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="muted">No identity submissions awaiting review.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
    @include('partials.profile-account-extras')
@endsection
