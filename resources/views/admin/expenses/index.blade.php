@extends('layouts.app')

@section('title', 'Expense Ledger - Blossom Clinic')
@section('eyebrow', 'Blossom Clinic · Administration')
@section('page_title', 'Clinic Expense Ledger')

@section('content')
    @php
        $categoryClass = fn (?string $cat) => match (strtolower(trim((string) $cat))) {
            'staffing' => 'cat-pill-staffing',
            'rent' => 'cat-pill-rent',
            'utilities' => 'cat-pill-utilities',
            'medical supplies' => 'cat-pill-supplies',
            'equipment' => 'cat-pill-equipment',
            'pharmacy' => 'cat-pill-pharmacy',
            'maintenance' => 'cat-pill-maintenance',
            default => 'cat-pill-other',
        };
    @endphp
    <div class="grid expense-page">
        <section class="kpi-strip kpi-strip-slim" style="grid-template-columns:repeat(auto-fit,minmax(168px,1fr));" aria-label="Expense and net profit totals">
            <article class="metric-card kpi-glow-rose">
                <span class="metric-icon"><i data-lucide="clock-4"></i></span>
                <div>
                    <div class="metric-value">RM {{ number_format((float) ($latestExpense?->amount ?? 0), 2) }}</div>
                    <span class="muted">Latest Expense</span>
                    <small>{{ $latestExpense ? $latestExpense->title . ' · ' . $latestExpense->expense_date->format('D, d M Y') : 'No entries yet' }}</small>
                </div>
            </article>
            <article class="metric-card kpi-glow-amber">
                <span class="metric-icon"><i data-lucide="calendar-range"></i></span>
                <div>
                    <div class="metric-value">RM {{ number_format($expenseMonth, 2) }}</div>
                    <span class="muted">This Month Expenses</span>
                    <small>{{ now()->format('F Y') }} · Today RM {{ number_format($expenseToday, 2) }}</small>
                </div>
            </article>
            <article class="metric-card {{ $netProfitMonth < 0 ? 'kpi-glow-coral' : 'is-paid-glow' }}">
                <span class="metric-icon"><i data-lucide="{{ $netProfitMonth < 0 ? 'trending-down' : 'trending-up' }}"></i></span>
                <div>
                    <div class="metric-value">RM {{ number_format($netProfitMonth, 2) }}</div>
                    <span class="muted">This Month Net {{ $netProfitMonth < 0 ? 'Loss' : 'Profit' }}</span>
                    <small>Rev RM {{ number_format($revenueMonth, 2) }} &minus; Exp</small>
                </div>
            </article>
            <article class="metric-card {{ $netProfitYear < 0 ? 'kpi-glow-coral' : 'kpi-glow-teal' }}">
                <span class="metric-icon"><i data-lucide="chart-no-axes-combined"></i></span>
                <div>
                    <div class="metric-value">RM {{ number_format($netProfitYear, 2) }}</div>
                    <span class="muted">YTD Net {{ $netProfitYear < 0 ? 'Loss' : 'Profit' }} ({{ now()->year }})</span>
                    <small>Rev RM {{ number_format($revenueYear, 2) }} &minus; Exp RM {{ number_format($expenseYear, 2) }}</small>
                </div>
            </article>
            <article class="metric-card kpi-glow-violet">
                <span class="metric-icon"><i data-lucide="wallet"></i></span>
                <div>
                    <div class="metric-value">RM {{ number_format($allTimeExpenses, 2) }}</div>
                    <span class="muted">All-Time Expenses</span>
                    <small>{{ number_format($expenseCount) }} total ledger entries</small>
                </div>
            </article>
            <article class="metric-card {{ $allTimeNetProfit < 0 ? 'kpi-glow-coral' : 'kpi-glow-sky' }}">
                <span class="metric-icon"><i data-lucide="landmark"></i></span>
                <div>
                    <div class="metric-value">RM {{ number_format($allTimeNetProfit, 2) }}</div>
                    <span class="muted">All-Time Net {{ $allTimeNetProfit < 0 ? 'Loss' : 'Profit' }}</span>
                    <small>Clinic Rev RM {{ number_format($allTimeRevenue, 2) }}</small>
                </div>
            </article>
        </section>

        {{-- Pure Expense Category Breakdown & Annual P&L Roll-Up --}}
        <section class="two-column" style="gap:12px;align-items:stretch;">
            <article class="panel doc-slim-panel" style="margin:0;">
                <div class="panel-title">
                    <div>
                        <span class="eyebrow">Cost Distribution · Active Filter Scope</span>
                        <h2>Category Expense Breakdown</h2>
                    </div>
                    <span class="status-pill pill-compact warning">RM {{ number_format($periodExpensesTotal, 2) }}</span>
                </div>
                <div class="table-wrap">
                    <table class="data-table compact-table table-slim-aligned">
                        <thead>
                            <tr>
                                <th>Category</th>
                                <th class="num-cell">Entries</th>
                                <th class="num-cell">Amount (RM)</th>
                                <th class="num-cell">Share %</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($categoryBreakdown as $cb)
                                <tr>
                                    <td><span class="status-pill pill-compact {{ $categoryClass($cb['category']) }}">{{ $cb['category'] }}</span></td>
                                    <td class="num-cell">{{ $cb['count'] }}</td>
                                    <td class="num-cell"><strong>RM {{ number_format($cb['amount'], 2) }}</strong></td>
                                    <td class="num-cell"><strong>{{ number_format($cb['share_pct'], 1) }}%</strong></td>
                                </tr>
                            @empty
                                <tr><td colspan="4">No expense entries match the current filters.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </article>

            <article class="panel doc-slim-panel" style="margin:0;">
                <div class="panel-title">
                    <div>
                        <span class="eyebrow">Yearly P&amp;L Roll-Up</span>
                        <h2>Annual Profit, Loss &amp; Expense Ratio</h2>
                    </div>
                    <div class="action-bar no-print-ledger">
                        <a class="btn btn-primary btn-small btn-icon-only" href="{{ route('admin.expenses.print', request()->query()) }}" title="Print Expense Ledger" aria-label="Print Expense Ledger"><i data-lucide="printer" aria-hidden="true"></i></a>
                    </div>
                </div>
                <div class="table-wrap">
                    <table class="data-table compact-table table-slim-aligned">
                        <thead>
                            <tr>
                                <th>Year</th>
                                <th class="num-cell">Revenue</th>
                                <th class="num-cell">Expenses</th>
                                <th class="num-cell">Exp Ratio</th>
                                <th class="num-cell">Net P&amp;L</th>
                                <th class="num-cell">Entries</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($annualLedgerSummary as $yr)
                                <tr>
                                    <td><strong>{{ $yr['year'] }}</strong></td>
                                    <td class="num-cell">RM {{ number_format($yr['revenue'], 2) }}</td>
                                    <td class="num-cell">RM {{ number_format($yr['expenses'], 2) }}</td>
                                    <td class="num-cell">{{ $yr['expense_ratio_pct'] !== null ? number_format($yr['expense_ratio_pct'], 1) . '%' : '—' }}</td>
                                    <td class="num-cell">
                                        <span class="status-pill pill-compact {{ $yr['net_profit'] < 0 ? 'danger' : 'success' }}">
                                            {{ $yr['net_profit'] < 0 ? 'Loss' : 'Profit' }} · RM {{ number_format($yr['net_profit'], 2) }}
                                        </span>
                                    </td>
                                    <td class="num-cell">{{ $yr['entry_count'] }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6">No annual financial data recorded yet.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </article>
        </section>

        <section class="expense-workspace-stacked">
            <article class="panel doc-slim-panel expense-form-panel no-print-ledger">
                <div class="panel-title">
                    <div>
                        <span class="eyebrow">{{ $editExpense ? 'Update ledger entry #' . $editExpense->id : 'New ledger entry' }}</span>
                        <h2>{{ $editExpense ? 'Edit expense' : 'Record an expense' }}</h2>
                    </div>
                    <span class="status-pill pill-compact success" data-lock-tone="success">Auto-subtracts from Net Profit</span>
                </div>
                <form class="expense-form-horizontal" method="POST" action="{{ $editExpense ? route('admin.expenses.update', $editExpense) : route('admin.expenses.store') }}">
                    @csrf
                    @if($editExpense) @method('PUT') @endif
                    <div class="expense-form-grid-4">
                        <div class="field"><label for="title">Expense description</label><input id="title" name="title" value="{{ old('title', $editExpense?->title) }}" maxlength="140" placeholder="e.g. Examination room supplies" required></div>
                        <div class="field"><label for="category">Category</label><select id="category" name="category" required>@foreach($categories as $category)<option value="{{ $category }}" @selected(old('category', $editExpense?->category) === $category)>{{ $category }}</option>@endforeach</select></div>
                        <div class="field"><label for="amount">Amount (RM)</label><input id="amount" name="amount" type="number" min="0.01" max="99999999.99" step="0.01" value="{{ old('amount', $editExpense?->amount) }}" placeholder="0.00" required></div>
                        <div class="field"><label for="expense_date">Date paid</label><input id="expense_date" name="expense_date" type="date" max="{{ today()->toDateString() }}" value="{{ old('expense_date', $editExpense?->expense_date?->toDateString() ?? today()->toDateString()) }}" required></div>
                    </div>
                    <div class="expense-form-grid-action">
                        <div class="field"><label for="notes">Notes <span class="muted">(optional)</span></label><input id="notes" name="notes" type="text" maxlength="2000" value="{{ old('notes', $editExpense?->notes) }}" placeholder="Supplier, invoice reference, or other context"></div>
                        <div class="action-bar" style="align-self:end;">
                            <button class="btn btn-primary btn-small" type="submit"><i data-lucide="{{ $editExpense ? 'save' : 'plus' }}"></i> {{ $editExpense ? 'Save changes' : 'Add to expense ledger' }}</button>
                            @if($editExpense)<a class="btn btn-secondary btn-small" href="{{ route('admin.expenses.index') }}"><i data-lucide="x" aria-hidden="true"></i> Cancel</a>@endif
                        </div>
                    </div>
                </form>
            </article>

            <article class="panel doc-slim-panel expense-ledger-panel">
                <div class="panel-title">
                    <div>
                        <span class="eyebrow">Expenses Only · Separated by month, date &amp; day</span>
                        <h2>Monthly Clinic Expense Ledger</h2>
                    </div>
                    <div class="action-bar no-print-ledger">
                        <span class="status-pill pill-compact">{{ $allMatchingExpenses->count() }} {{ $allMatchingExpenses->count() === 1 ? 'entry' : 'entries' }}</span>
                        <span class="status-pill pill-compact">{{ $monthlyLedgerGroups->count() }} {{ $monthlyLedgerGroups->count() === 1 ? 'month' : 'months' }}</span>
                        <a class="btn btn-primary btn-small btn-icon-only" href="{{ route('admin.expenses.print', request()->query()) }}" title="Print Expense Ledger Statement" aria-label="Print Expense Ledger Statement"><i data-lucide="printer" aria-hidden="true"></i></a>
                    </div>
                </div>

                <form class="search-form search-unified search-inline-bar search-two-row expense-search no-print-ledger" method="GET" action="{{ route('admin.expenses.index') }}">
                    <div class="search-primary-row">
                        <div class="search-input-wrap">
                            <i data-lucide="search" aria-hidden="true"></i>
                            <label class="sr-only" for="expense-search">Search expenses</label>
                            <input id="expense-search" type="search" name="search" value="{{ $search }}" placeholder="Search #ID, title, category, notes, day (Mon/Monday), month, date, recorded by, or amount...">
                        </div>
                        <button class="btn btn-secondary btn-small" type="submit"><i data-lucide="search" aria-hidden="true"></i> Filter</button>
                        <button class="btn btn-secondary btn-small btn-reset-filters" type="button" data-reset-filters><i data-lucide="rotate-ccw" aria-hidden="true"></i> Reset</button>
                    </div>
                    <div class="search-filters-row">
                        <label class="filter-date-field"><span>Month</span><input type="month" name="month" value="{{ $selectedMonth ?? '' }}" aria-label="Filter month"></label>
                        <select name="category" aria-label="Filter category">
                            <option value="">All categories</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat }}" @selected(($selectedCategory ?? '') === $cat)>{{ $cat }}</option>
                            @endforeach
                        </select>
                        <select name="day_of_week" aria-label="Filter day of week">
                            <option value="">All days</option>
                            @foreach (($daysOfWeek ?? []) as $dayName)
                                <option value="{{ $dayName }}" @selected(($selectedDay ?? '') === $dayName)>{{ $dayName }}</option>
                            @endforeach
                        </select>
                        <select name="recorded_by" aria-label="Filter recorded by">
                            <option value="">All recorders</option>
                            @foreach (($recordersList ?? collect()) as $recUser)
                                <option value="{{ $recUser->id }}" @selected((string) ($recordedByFilter ?? '') === (string) $recUser->id)>{{ $recUser->name }}</option>
                            @endforeach
                        </select>
                        <label class="filter-date-field"><span>Start</span><input type="date" name="date_from" value="{{ $dateFrom ?? '' }}" aria-label="Start date"></label>
                        <label class="filter-date-field"><span>End</span><input type="date" name="date_to" value="{{ $dateTo ?? '' }}" aria-label="End date"></label>
                    </div>
                </form>

                <div class="expense-ledger-groups" data-live-results>
                    @forelse ($monthlyLedgerGroups as $group)
                        <div class="ledger-month-card" data-searchable-month>
                            <div class="ledger-month-head">
                                <div style="display:flex;align-items:center;gap:7px;flex-wrap:wrap;">
                                    <strong>{{ $group['month_label'] }}</strong>
                                    @if ($group['is_current_month'])
                                        <span class="status-pill pill-compact success">Current Month</span>
                                    @endif
                                    @if ($group['is_latest'])
                                        <span class="status-pill pill-compact warning">Latest</span>
                                    @endif
                                    <span class="muted" style="font-size:.73rem;">{{ $group['entry_count'] }} {{ $group['entry_count'] === 1 ? 'entry' : 'entries' }}</span>
                                </div>
                                <div class="ledger-summary-pills">
                                    <span class="doc-readout-chip is-completed">Rev: RM {{ number_format($group['month_revenue'], 2) }}</span>
                                    <span class="doc-readout-chip is-unpaid">Exp: RM {{ number_format($group['month_expenses'], 2) }}</span>
                                    @if($group['month_expense_ratio_pct'] !== null)
                                        <span class="doc-readout-chip">Ratio: {{ number_format($group['month_expense_ratio_pct'], 1) }}%</span>
                                    @endif
                                    <span class="doc-readout-chip {{ $group['month_net_profit'] < 0 ? 'is-cancelled' : 'is-profit' }}">
                                        Net {{ $group['month_net_profit'] < 0 ? 'Loss' : 'Profit' }}: RM {{ number_format($group['month_net_profit'], 2) }}
                                        @if($group['month_margin_pct'] !== null) ({{ number_format($group['month_margin_pct'], 1) }}%) @endif
                                    </span>
                                </div>
                            </div>
                            <div class="table-wrap">
                                <table class="data-table compact-table table-slim-aligned">
                                    <thead>
                                        <tr>
                                            <th>#ID</th>
                                            <th>Month</th>
                                            <th>Date &amp; Day</th>
                                            <th>Category</th>
                                            <th>Expense &amp; Notes</th>
                                            <th>Recorded By</th>
                                            <th class="num-cell">Amount (RM)</th>
                                            <th class="no-print-ledger">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($group['items'] as $expense)
                                            <tr>
                                                <td class="nowrap-cell"><strong>#{{ $expense->id }}</strong></td>
                                                <td class="nowrap-cell">{{ $expense->expense_date->format('M Y') }}</td>
                                                <td class="nowrap-cell"><strong>{{ $expense->expense_date->format('d M Y') }}</strong><br><span class="muted">{{ $expense->expense_date->format('l') }}</span></td>
                                                <td class="nowrap-cell"><span class="status-pill pill-compact {{ $categoryClass($expense->category) }}">{{ $expense->category }}</span></td>
                                                <td class="cell-wrap"><strong>{{ $expense->title }}</strong>@if($expense->notes)<br><span class="muted">{{ $expense->notes }}</span>@endif</td>
                                                <td class="nowrap-cell">{{ $expense->recordedBy?->name ?? 'Clinic admin' }}</td>
                                                <td class="nowrap-cell num-cell"><strong>RM {{ number_format((float) $expense->amount, 2) }}</strong></td>
                                                <td class="no-print-ledger">
                                                    <div class="expense-row-actions">
                                                        <a class="btn btn-secondary btn-small" href="{{ route('admin.expenses.index', ['edit' => $expense->getRouteKey(), 'search' => $search ?: null]) }}" aria-label="Edit {{ $expense->title }}"><i data-lucide="pencil"></i></a>
                                                        <form method="POST" action="{{ route('admin.expenses.destroy', $expense) }}" onsubmit="return confirm('Remove this expense from the ledger?')">
                                                            @csrf @method('DELETE')
                                                            <button class="btn btn-secondary btn-small danger-button" type="submit" aria-label="Remove {{ $expense->title }}"><i data-lucide="trash-2"></i></button>
                                                        </form>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <td colspan="6" style="text-align:right;font-weight:800;">
                                                {{ $group['month_label'] }} Total Expenses
                                                <span class="muted" style="font-weight:600;">· Clinic Rev RM {{ number_format($group['month_revenue'], 2) }} · Net {{ $group['month_net_profit'] < 0 ? 'Loss' : 'Profit' }} RM {{ number_format($group['month_net_profit'], 2) }}</span>
                                            </td>
                                            <td class="num-cell" style="font-weight:800;">RM {{ number_format($group['month_expenses'], 2) }}</td>
                                            <td class="no-print-ledger"></td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    @empty
                        <div class="empty-state">
                            <i data-lucide="receipt"></i>
                            <strong>No expenses found</strong>
                            <span>{{ $search || $selectedCategory || $selectedDay || $selectedMonth || $recordedByFilter ? 'Try clearing or changing your filters.' : 'Add your first clinic cost to start tracking monthly net profit.' }}</span>
                        </div>
                    @endforelse
                </div>
            </article>
        </section>
    </div>
@endsection
