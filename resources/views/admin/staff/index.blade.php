@extends('layouts.app')

@section('title', 'Staff & IoT - Blossom Clinic')
@section('eyebrow', 'Admin / Staff & IoT')
@section('page_title', 'Staff & IoT Accounts')

@section('content')
    <section class="panel panel-slim">
        <div class="panel-title">
            <div>
                <h2>Manage Staff &amp; IoT Accounts</h2>
                <p class="muted" style="margin:2px 0 0;font-size:.78rem;">Reception &amp; screening staff handle QR check-in (A001+ / B001+), IoT sensors, and clinical vitals.</p>
            </div>
            <div class="action-bar">
                <span class="status-pill">{{ $staff->count() }} {{ $staff->count() === 1 ? 'staff' : 'staff' }}</span>
                <a class="btn btn-primary btn-small" href="{{ route('admin.staff.create') }}"><i data-lucide="user-plus" aria-hidden="true"></i> Add Staff</a>
            </div>
        </div>

        <form class="search-form search-unified search-inline-bar" method="GET" action="{{ route('admin.staff.index') }}">
            <div class="search-primary-row">
                <div class="search-input-wrap">
                    <i data-lucide="search" aria-hidden="true"></i>
                    <input name="search" value="{{ $search ?? '' }}" placeholder="Search staff ID (#1), name, or email...">
                </div>
                <button class="btn btn-secondary btn-small" type="submit"><i data-lucide="search" aria-hidden="true"></i> Search</button>
                @if (!empty($search))
                    <a class="text-link" href="{{ route('admin.staff.index') }}">Clear</a>
                @endif
            </div>
            <div class="search-filters-row">
                <select name="sort" aria-label="Sort order">
                    <option value="id" @selected(($sort ?? 'id') === 'id')>ID: 1 &rarr; 10</option>
                    <option value="name" @selected(($sort ?? '') === 'name')>Name: A &rarr; Z</option>
                    <option value="latest" @selected(($sort ?? '') === 'latest')>Newest First</option>
                </select>
            </div>
        </form>

        <div class="table-wrap">
            <table class="data-table table-slim-aligned">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Staff Member</th>
                        <th>Station Access</th>
                        <th>Screenings</th>
                        <th>Temps</th>
                        <th>Checkups</th>
                        <th>Last Activity</th>
                        <th>Joined</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($staff as $member)
                        <tr>
                            <td><strong>#{{ $member->id }}</strong></td>
                            <td>
                                <div style="display:flex;align-items:center;gap:9px;">
                                    @if ($member->avatar)
                                        <img src="{{ asset($member->avatar) }}" alt="{{ $member->name }}" style="width:34px;height:34px;border-radius:50%;object-fit:cover;border:1.5px solid #f0cde0;">
                                    @endif
                                    <div>
                                        <strong>{{ $member->name }}</strong><br>
                                        <span class="muted">{{ $member->email }}</span>
                                    </div>
                                </div>
                            </td>
                            <td><span class="status-pill pill-compact success">QR &amp; Screening Station</span></td>
                            <td><strong>{{ $member->screenings_recorded ?? 0 }}</strong></td>
                            <td>{{ $member->temperatures_recorded ?? 0 }}</td>
                            <td>{{ $member->checkups_screened ?? 0 }}</td>
                            <td>{{ $member->last_screening_at ? \Carbon\Carbon::parse($member->last_screening_at)->format('d M Y, h:i A') : '—' }}</td>
                            <td>{{ $member->created_at?->format('d M Y') ?? '—' }}</td>
                            <td class="action-bar">
                                <a class="btn btn-secondary btn-small btn-icon-only" href="{{ route('admin.staff.show', $member) }}" title="View" aria-label="View"><i data-lucide="eye" aria-hidden="true"></i></a>
                                <a class="btn btn-primary btn-small btn-icon-only" href="{{ route('admin.staff.edit', $member) }}" title="Edit" aria-label="Edit"><i data-lucide="pencil" aria-hidden="true"></i></a>
                                <form class="delete-form" method="POST" action="{{ route('admin.staff.destroy', $member) }}" onsubmit="return confirm('Delete this staff login permanently?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-danger btn-small btn-icon-only" type="submit" title="Delete" aria-label="Delete"><i data-lucide="trash-2" aria-hidden="true"></i></button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr data-empty-row><td colspan="9">No staff accounts matched your search.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
