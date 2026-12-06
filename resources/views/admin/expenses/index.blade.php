@extends('layouts.app')

@section('title', 'Expense Ledger - Blossom Clinic')
@section('eyebrow', 'Blossom Clinic · Administration')
@section('page_title', 'Clinic Expense Ledger')

@section('content')
    <div class="grid expense-page">
        <section class="role-hero admin-hero expense-hero">
            <div class="role-hero-mark"><i data-lucide="receipt-text"></i></div>
            <div class="role-hero-copy">
                <span class="eyebrow">Clearer financial decisions</span>
                <h2>Record the costs behind your clinic's net result</h2>
                <p>Keep operating expenses in one place. Entries recorded here are included in the dashboard's profit calculation.</p>
            </div>
            <div class="role-hero-meta"><a class="btn btn-secondary btn-small" href="{{ route('admin.dashboard') }}"><i data-lucide="arrow-left"></i> Back to dashboard</a></div>
        </section>

        <section class="admin-stat-grid expense-stat-grid" aria-label="Expense totals">
            <article class="metric-card luxury-metric metric-rose"><span class="metric-icon"><i data-lucide="calendar-days"></i></span><div><strong class="metric-value">RM {{ number_format($expenseToday, 2) }}</strong><span class="muted">Recorded today</span><small>{{ now()->format('d M Y') }}</small></div></article>
            <article class="metric-card luxury-metric metric-sage"><span class="metric-icon"><i data-lucide="calendar-range"></i></span><div><strong class="metric-value">RM {{ number_format($expenseMonth, 2) }}</strong><span class="muted">This month</span><small>{{ now()->format('F Y') }}</small></div></article>
            <article class="metric-card luxury-metric metric-amber"><span class="metric-icon"><i data-lucide="chart-no-axes-combined"></i></span><div><strong class="metric-value">RM {{ number_format($expenseYear, 2) }}</strong><span class="muted">Year to date</span><small>{{ now()->year }}</small></div></article>
            <article class="metric-card luxury-metric metric-blue"><span class="metric-icon"><i data-lucide="file-spreadsheet"></i></span><div><strong class="metric-value">{{ number_format($expenseCount) }}</strong><span class="muted">Ledger entries</span><small>All recorded periods</small></div></article>
        </section>

        <section class="dashboard-grid expense-workspace">
            <article class="panel expense-form-panel">
                <div class="panel-title"><div><span class="eyebrow">{{ $editExpense ? 'Update a ledger entry' : 'New ledger entry' }}</span><h2>{{ $editExpense ? 'Edit expense' : 'Record an expense' }}</h2></div><span class="expense-form-icon"><i data-lucide="file-plus-2"></i></span></div>
                <form class="form-stack" method="POST" action="{{ $editExpense ? route('admin.expenses.update', $editExpense) : route('admin.expenses.store') }}">
                    @csrf
                    @if($editExpense) @method('PUT') @endif
                    <div class="field"><label for="title">Expense description</label><input id="title" name="title" value="{{ old('title', $editExpense?->title) }}" maxlength="140" placeholder="e.g. Examination room supplies" required></div>
                    <div class="expense-form-row">
                        <div class="field"><label for="category">Category</label><select id="category" name="category" required>@foreach($categories as $category)<option value="{{ $category }}" @selected(old('category', $editExpense?->category) === $category)>{{ $category }}</option>@endforeach</select></div>
                        <div class="field"><label for="amount">Amount (RM)</label><input id="amount" name="amount" type="number" min="0.01" max="99999999.99" step="0.01" value="{{ old('amount', $editExpense?->amount) }}" placeholder="0.00" required></div>
                    </div>
                    <div class="field"><label for="expense_date">Date paid</label><input id="expense_date" name="expense_date" type="date" max="{{ today()->toDateString() }}" value="{{ old('expense_date', $editExpense?->expense_date?->toDateString() ?? today()->toDateString()) }}" required></div>
                    <div class="field"><label for="notes">Notes <span class="muted">(optional)</span></label><textarea id="notes" name="notes" rows="3" maxlength="2000" placeholder="Supplier, invoice reference, or other context">{{ old('notes', $editExpense?->notes) }}</textarea></div>
                    <button class="btn btn-primary btn-wide" type="submit"><i data-lucide="{{ $editExpense ? 'save' : 'plus' }}"></i> {{ $editExpense ? 'Save changes' : 'Add to expense ledger' }}</button>
                    @if($editExpense)<a class="btn btn-secondary btn-wide" href="{{ route('admin.expenses.index') }}"><i data-lucide="x" aria-hidden="true"></i> Cancel editing</a>@endif
                </form>
                <p class="expense-form-note"><i data-lucide="info"></i> Profit reflects successful payments minus costs entered in this ledger. Add all relevant expenses for a more complete view.</p>
            </article>

            <article class="panel expense-ledger-panel">
                <div class="panel-title"><div><span class="eyebrow">{{ $expenseCount }} total records</span><h2>Recent expenses</h2></div><a class="text-link" href="{{ route('admin.dashboard') }}">Financial dashboard <i data-lucide="arrow-up-right"></i></a></div>
                <form class="search-form expense-search" method="GET" action="{{ route('admin.expenses.index') }}">
                    <label class="sr-only" for="expense-search">Search expenses</label><i data-lucide="search"></i><input id="expense-search" type="search" name="search" value="{{ $search }}" placeholder="Search title, category, amount or note"><button class="btn btn-secondary btn-small" type="submit"><i data-lucide="search" aria-hidden="true"></i> Search</button>
                    @if($search)<a class="text-link" href="{{ route('admin.expenses.index') }}">Clear</a>@endif
                </form>
                <div class="table-wrap expense-table-wrap">
                    <table class="data-table">
                        <thead><tr><th>Expense</th><th>Category</th><th>Date</th><th>Recorded by</th><th>Amount</th><th>Actions</th></tr></thead>
                        <tbody>
                            @forelse($expenses as $expense)
                                <tr>
                                    <td><strong>{{ $expense->title }}</strong>@if($expense->notes)<br><span class="muted">{{ $expense->notes }}</span>@endif</td>
                                    <td><span class="status-pill">{{ $expense->category }}</span></td>
                                    <td>{{ $expense->expense_date->format('d M Y') }}</td>
                                    <td>{{ $expense->recordedBy?->name ?? 'Clinic admin' }}</td>
                                    <td><strong>RM {{ number_format((float) $expense->amount, 2) }}</strong></td>
                                    <td><div class="expense-row-actions"><a class="btn btn-secondary btn-small" href="{{ route('admin.expenses.index', ['edit' => $expense->id, 'search' => $search ?: null]) }}"><i data-lucide="pencil"></i><span class="sr-only">Edit {{ $expense->title }}</span></a><form method="POST" action="{{ route('admin.expenses.destroy', $expense) }}" onsubmit="return confirm('Remove this expense from the ledger?')">@csrf @method('DELETE')<button class="btn btn-secondary btn-small danger-button" type="submit" aria-label="Remove {{ $expense->title }}"><i data-lucide="trash-2"></i></button></form></div></td>
                                </tr>
                            @empty
                                <tr><td colspan="6"><div class="empty-state"><i data-lucide="receipt"></i><strong>No expenses found</strong><span>{{ $search ? 'Try another search term.' : 'Add your first clinic cost to start tracking net profit.' }}</span></div></td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                <div class="expense-pagination">{{ $expenses->links() }}</div>
            </article>
        </section>
    </div>
@endsection
