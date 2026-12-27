@extends('layouts.app')

@section('title', 'Expense Ledger - Blossom Clinic')
@section('eyebrow', 'Blossom Clinic · Administration')
@section('page_title', 'Clinic Expense Ledger')

@section('content')
    <div class="grid expense-page">
        <section class="kpi-strip kpi-strip-slim" style="grid-template-columns:repeat(auto-fit,minmax(170px,1fr));" aria-label="Expense and net profit totals">
            <article class="metric-card kpi-glow-rose">
                <span class="metric-icon"><i data-lucide="clock-4"></i></span>
                <div>
                    <div class="metric-value">RM {{ number_format((float) ($latestExpense?->amount ?? 0), 2) }}</div>
                    <span class="muted">Latest Expense</span>
                    <small>{{ $latestExpense ? $latestExpense->title . ' · ' . $latestExpense->expense_date->format('d M Y') : 'No entries yet' }}</small>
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
                <span class="metric-icon"><i data-lucide="trending-up"></i></span>
                <div>
                    <div class="metric-value">RM {{ number_format($netProfitMonth, 2) }}</div>
                    <span class="muted">This Month Net Profit</span>
                    <small>Rev RM {{ number_format($revenueMonth, 2) }} &minus; Exp</small>
                </div>
            </article>
            <article class="metric-card {{ $netProfitYear < 0 ? 'kpi-glow-coral' : 'kpi-glow-teal' }}">
                <span class="metric-icon"><i data-lucide="chart-no-axes-combined"></i></span>
                <div>
                    <div class="metric-value">RM {{ number_format($netProfitYear, 2) }}</div>
                    <span class="muted">YTD Net Profit ({{ now()->year }})</span>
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
                    <span class="muted">All-Time Net Profit</span>
                    <small>Total Rev RM {{ number_format($allTimeRevenue, 2) }}</small>
                </div>
            </article>
        </section>

        {{-- Annual Profit & Expense Summary --}}
        <section class="panel doc-slim-panel">
            <div class="panel-title">
                <div>
                    <span class="eyebrow">Yearly P&amp;L Roll-Up</span>
                    <h2>Annual Revenue, Expenses &amp; Ready-Subtracted Net Profit</h2>
                </div>
                <div class="action-bar no-print-ledger">
                    <a class="btn btn-primary btn-small btn-icon-only" href="{{ route('admin.expenses.print', array_merge(request()->query(), ['view' => $viewMode ?? 'expenses_only'])) }}" title="Print Expense Ledger" aria-label="Print Expense Ledger"><i data-lucide="printer" aria-hidden="true"></i></a>
                    <a class="btn btn-secondary btn-small btn-icon-only" href="{{ route('admin.payments.print') }}" title="Payment &amp; Profit Sheet" aria-label="Payment &amp; Profit Sheet"><i data-lucide="file-spreadsheet" aria-hidden="true"></i></a>
                </div>
            </div>
            <div class="table-wrap">
                <table class="data-table compact-table table-slim-aligned">
                    <thead>
                        <tr>
                            <th>Year</th>
                            <th>Paid Revenue (RM)</th>
                            <th>Recorded Expenses (RM)</th>
                            <th>Net Profit / Loss (RM)</th>
                            <th>Profit Margin</th>
                            <th>Expense Entries</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($annualLedgerSummary as $yr)
                            <tr>
                                <td><strong>{{ $yr['year'] }}</strong></td>
                                <td>RM {{ number_format($yr['revenue'], 2) }}</td>
                                <td>RM {{ number_format($yr['expenses'], 2) }}</td>
                                <td><strong style="color:{{ $yr['net_profit'] < 0 ? '#b91c1c' : '#047857' }};">RM {{ number_format($yr['net_profit'], 2) }}</strong></td>
                                <td><span class="status-pill pill-compact {{ $yr['net_profit'] < 0 ? 'warning' : 'success' }}">{{ $yr['margin_pct'] !== null ? number_format($yr['margin_pct'], 1) . '%' : '—' }}</span></td>
                                <td>{{ $yr['entry_count'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6">No annual financial data recorded yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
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
                            <button class="btn btn-primary" type="submit"><i data-lucide="{{ $editExpense ? 'save' : 'plus' }}"></i> {{ $editExpense ? 'Save changes' : 'Add to expense ledger' }}</button>
                            @if($editExpense)<a class="btn btn-secondary" href="{{ route('admin.expenses.index') }}"><i data-lucide="x" aria-hidden="true"></i> Cancel</a>@endif
                        </div>
                    </div>
                </form>
            </article>

            <article class="panel doc-slim-panel expense-ledger-panel">
                <div class="panel-title">
                    <div>
                        <span class="eyebrow">Separated by month · Latest &amp; current highlighted</span>
                        <h2>Monthly Expense Ledger &amp; Net Profit</h2>
                    </div>
                    <div class="action-bar no-print-ledger">
                        <a class="btn {{ ($viewMode ?? 'expenses_only') === 'expenses_only' ? 'btn-primary' : 'btn-secondary' }} btn-small" href="{{ route('admin.expenses.index', array_merge(request()->except('view'), ['view' => 'expenses_only'])) }}">Expenses Only</a>
                        <a class="btn {{ ($viewMode ?? 'expenses_only') === 'all' ? 'btn-primary' : 'btn-secondary' }} btn-small" href="{{ route('admin.expenses.index', array_merge(request()->except('view'), ['view' => 'all'])) }}">Expenses + Payments</a>
                        <span class="status-pill pill-compact">{{ $monthlyLedgerGroups->count() }} {{ $monthlyLedgerGroups->count() === 1 ? 'month' : 'months' }}</span>
                        <a class="btn btn-primary btn-small btn-icon-only" href="{{ route('admin.expenses.print', array_merge(request()->query(), ['view' => $viewMode ?? 'expenses_only'])) }}" title="Print Detailed Ledger" aria-label="Print Detailed Ledger"><i data-lucide="printer" aria-hidden="true"></i></a>
                    </div>
                </div>

                <form class="search-form search-unified search-inline-bar search-two-row expense-search no-print-ledger" method="GET" action="{{ route('admin.expenses.index') }}">
                    <input type="hidden" name="view" value="{{ $viewMode ?? 'expenses_only' }}">
                    <div class="search-primary-row">
                        <div class="search-input-wrap">
                            <i data-lucide="search" aria-hidden="true"></i>
                            <label class="sr-only" for="expense-search">Search expenses and patient references</label>
                            <input id="expense-search" type="search" name="search" value="{{ $search }}" placeholder="Search #ID, expense title, category, notes, recorded by, date, amount{{ ($viewMode ?? 'expenses_only') === 'all' ? ', patient, ref, bank, or status' : '' }}...">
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
                        <select name="recorded_by" aria-label="Filter recorded by">
                            <option value="">All recorders</option>
                            @foreach (($recordersList ?? collect()) as $recUser)
                                <option value="{{ $recUser->id }}" @selected((string) ($recordedByFilter ?? '') === (string) $recUser->id)>{{ $recUser->name }}</option>
                            @endforeach
                        </select>
                        @if (($viewMode ?? 'expenses_only') === 'all')
                            <select name="payment_status" aria-label="Filter linked payment status">
                                <option value="">All pay statuses</option>
                                <option value="paid" @selected(($paymentStatus ?? '') === 'paid')>Paid</option>
                                <option value="pending" @selected(($paymentStatus ?? '') === 'pending')>Pending</option>
                                <option value="cancelled" @selected(($paymentStatus ?? '') === 'cancelled')>Cancelled</option>
                                <option value="failed" @selected(($paymentStatus ?? '') === 'failed')>Failed</option>
                                <option value="refunded" @selected(($paymentStatus ?? '') === 'refunded')>Refunded</option>
                            </select>
                        @endif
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
                                            <th>Expense &amp; Notes</th>
                                            <th>Category</th>
                                            <th>Date</th>
                                            <th>Recorded By</th>
                                            <th>Amount (RM)</th>
                                            <th class="no-print-ledger">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($group['items'] as $expense)
                                            <tr>
                                                <td><strong>#{{ $expense->id }}</strong></td>
                                                <td class="cell-wrap"><strong>{{ $expense->title }}</strong>@if($expense->notes)<br><span class="muted">{{ $expense->notes }}</span>@endif</td>
                                                <td><span class="status-pill pill-compact">{{ $expense->category }}</span></td>
                                                <td>{{ $expense->expense_date->format('d M Y') }}</td>
                                                <td>{{ $expense->recordedBy?->name ?? 'Clinic admin' }}</td>
                                                <td><strong>RM {{ number_format((float) $expense->amount, 2) }}</strong></td>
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
                                            <td colspan="5" style="text-align:right;font-weight:800;">{{ $group['month_label'] }} Total Expenses (Subtracted from Revenue RM {{ number_format($group['month_revenue'], 2) }})</td>
                                            <td colspan="2" style="font-weight:800;">RM {{ number_format($group['month_expenses'], 2) }}</td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    @empty
                        <div class="empty-state">
                            <i data-lucide="receipt"></i>
                            <strong>No expenses found</strong>
                            <span>{{ $search ? 'Try another search term.' : 'Add your first clinic cost to start tracking monthly net profit.' }}</span>
                        </div>
                    @endforelse
                </div>

                @if (($viewMode ?? 'expenses_only') === 'all')
                <div class="settings-section-divider" style="margin:12px 0 10px;"></div>
                <div class="panel-title" style="margin-bottom:6px;">
                    <div>
                        <span class="eyebrow">Instant Patient &amp; Gateway Reference Lookup</span>
                        <h3 style="margin:0;font-size:.86rem;">Linked Patient Payments &amp; References</h3>
                    </div>
                    <span class="status-pill pill-compact">{{ ($linkedPayments ?? collect())->count() }} payments</span>
                </div>
                <div class="table-wrap table-scroll-20" data-live-results>
                    <table class="data-table compact-table table-slim-aligned">
                        <thead>
                            <tr>
                                <th>#Pay / #Appt</th>
                                <th>Patient &amp; IC</th>
                                <th>Queue / Type</th>
                                <th>Doctor</th>
                                <th>Bank / Ref</th>
                                <th>Date</th>
                                <th>Amount (RM)</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse (($linkedPayments ?? collect()) as $lp)
                                @php($lpTone = match ($lp->payment_status) { 'paid' => 'success', 'pending' => 'warning', 'failed', 'cancelled' => 'danger', 'refunded' => 'violet', default => '' })
                                <tr>
                                    <td class="nowrap-cell"><strong>#{{ $lp->id }}</strong><br><span class="muted">Apt #{{ $lp->appointment_id }}</span></td>
                                    <td><strong>{{ $lp->appointment?->patient?->patient_name ?? 'Patient' }}</strong><br><span class="muted">{{ $lp->appointment?->patient?->ic_number ?? '—' }}</span></td>
                                    <td class="nowrap-cell"><strong>{{ $lp->appointment?->queue?->queue_number ?? '—' }}</strong> <span class="status-pill pill-compact {{ $lp->appointment?->isMedicalCheckup() ? 'warning' : 'success' }}">{{ $lp->appointment?->isMedicalCheckup() ? 'B' : 'A' }}</span></td>
                                    <td class="nowrap-cell">{{ $lp->appointment?->doctor?->doctor_name ?? '—' }}</td>
                                    <td>{{ $lp->payment_method }}<br><span class="muted">{{ $lp->gateway_reference ?? '—' }}</span></td>
                                    <td class="nowrap-cell">{{ ($lp->payment_date ?? $lp->appointment?->appointment_date)?->format('d M Y') ?? '—' }}</td>
                                    <td class="nowrap-cell"><strong>RM {{ number_format((float) $lp->payment_amount, 2) }}</strong></td>
                                    <td class="nowrap-cell"><span class="status-pill pill-compact {{ $lpTone }}">{{ ucfirst($lp->payment_status) }}</span></td>
                                </tr>
                            @empty
                                <tr data-empty-row><td colspan="8">No patient payments matched this search or period.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @endif
            </article>
        </section>
    </div>
@endsection
