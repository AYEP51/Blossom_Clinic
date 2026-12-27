<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Blossom Clinic · Clinic Expense Ledger &amp; P&amp;L Statement</title>
    <style>
        @page { size: A4 landscape; margin: 5mm; }
        * { box-sizing: border-box; }
        body {
            margin: 0; font-family: system-ui, -apple-system, Segoe UI, sans-serif;
            color: #2f1f29; background: #fff; font-size: 8.4px; line-height: 1.28;
            -webkit-print-color-adjust: exact; print-color-adjust: exact;
        }
        .toolbar {
            display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 6px;
            padding: 7px 10px; background: #fff2f7; border-bottom: 1.5px solid #ecc6d7; margin-bottom: 7px; font-size: 10.5px;
        }
        .toolbar-group, .toolbar form { display: flex; flex-wrap: wrap; align-items: center; gap: 5px; margin: 0; }
        .toolbar label {
            display: inline-flex; align-items: center; gap: 4px; height: 29px;
            font-weight: 700; color: #6d2649; font-size: 9.8px; white-space: nowrap;
        }
        .toolbar input, .toolbar select {
            height: 29px; border: 1px solid #d9b2c5; border-radius: 6px; padding: 0 7px;
            font-size: 9.8px; background: #fff; color: #2f1f29; line-height: 27px;
        }
        .toolbar a, .toolbar button {
            display: inline-flex; align-items: center; justify-content: center; height: 29px;
            border: 1px solid #c986a5; background: #9b275b; color: #fff; text-decoration: none;
            padding: 0 9px; border-radius: 7px; font-weight: 700; font-size: 9.8px; cursor: pointer; white-space: nowrap;
            transition: all .14s ease;
        }
        .toolbar a.ghost, .toolbar button.ghost { background: #fff; color: #7a214b; }
        .toolbar a.ghost:hover, .toolbar button.ghost:hover { background: #ffeaf3; border-color: #d41c6b; }
        .toolbar a:active, .toolbar button:active { transform: scale(.95); }
        .toolbar a.is-active, .toolbar a.ghost.is-active {
            background: linear-gradient(135deg, #d41c6b 0%, #9b275b 100%);
            color: #fff; border-color: #9b275b;
            box-shadow: 0 3px 10px rgba(155, 39, 91, .28);
        }
        .toolbar select.is-filter-active, .toolbar input.is-filter-active {
            background: #fff0f6; border-color: #d41c6b; color: #831843; font-weight: 700;
            box-shadow: 0 0 0 2px rgba(212, 28, 107, .14);
        }
        .toolbar label.is-filter-active { color: #be185d; }
        .icon-btn { width: 29px; height: 29px; padding: 0 !important; border-radius: 999px !important; }
        .sheet { max-width: 100%; margin: 0 auto; padding: 4px 10px 8px; }
        .head { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #e6a8c3; padding-bottom: 5px; margin-bottom: 6px; }
        .head-left { display: flex; align-items: center; gap: 8px; }
        .head h1 { margin: 0; font-size: 13px; color: #7a214b; }
        .muted { color: #6f5563; }
        .kpi-strip { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 4px; margin-bottom: 6px; }
        .kpi-box { border: 1px solid #ead1dd; border-radius: 6px; padding: 4px 6px; background: #fff9fc; }
        .kpi-box.is-profit { background: #ecfdf5; border-color: #6ee7b7; }
        .kpi-box.is-loss { background: #fef2f2; border-color: #fca5a5; }
        .kpi-box.is-pending { background: #fffbeb; border-color: #fcd34d; }
        .kpi-box span { display: block; font-size: 6.8px; text-transform: uppercase; letter-spacing: .04em; color: #7b5d6d; }
        .kpi-box strong { font-size: 10px; color: #7a214b; font-variant-numeric: tabular-nums; }
        .kpi-box.is-profit strong { color: #065f46; }
        .kpi-box.is-loss strong { color: #991b1b; }
        .kpi-box.is-pending strong { color: #92400e; }
        .split-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 7px; margin-bottom: 6px; }
        section { margin-bottom: 6px; }
        h2 { margin: 0 0 3px; font-size: 9px; color: #7a214b; text-transform: uppercase; letter-spacing: .04em; }
        table { width: 100%; border-collapse: collapse; table-layout: auto; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th, td { border: 1px solid #e6d1dc; padding: 2.5px 4px; text-align: left; vertical-align: top; }
        th { background: #fdf1f6; color: #6d2649; font-weight: 700; font-size: 7.5px; }
        .summary-total-row td { background: #fff4f9; font-weight: 800; color: #4f1833; }
        .summary-profit-row td { background: #ecfdf5; font-weight: 800; color: #065f46; }
        .summary-loss-row td { background: #fef2f2; font-weight: 800; color: #991b1b; }
        .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .nowrap { white-space: nowrap; }
        .cat-pill { display: inline-block; padding: 1px 6px; border-radius: 999px; font-size: 6.7px; font-weight: 800; border: 1px solid #d9b2c5; background: #fff4f9; color: #7a214b; white-space: nowrap; }
        .cat-pill-staffing { background: #e0f2fe; border-color: #7dd3fc; color: #075985; }
        .cat-pill-rent { background: #ede9fe; border-color: #c4b5fd; color: #5b21b6; }
        .cat-pill-utilities { background: #fef3c7; border-color: #fcd34d; color: #92400e; }
        .cat-pill-supplies { background: #dcfce7; border-color: #86efac; color: #166534; }
        .cat-pill-equipment { background: #fce7f3; border-color: #f9a8d4; color: #9d174d; }
        .cat-pill-pharmacy { background: #ccfbf1; border-color: #5eead4; color: #115e59; }
        .cat-pill-maintenance { background: #ffedd5; border-color: #fdba74; color: #9a3412; }
        .cat-pill-other { background: #f1f5f9; border-color: #cbd5e1; color: #334155; }
        .cat-pill.is-paid { background: #dcfce7; border-color: #4ade80; color: #166534; }
        .cat-pill.is-danger { background: #fee2e2; border-color: #f87171; color: #b91c1c; }
        .footer { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 8px; padding-top: 5px; border-top: 1px dashed #dfbfd0; page-break-inside: avoid; }
        .table-scroll { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
        @media screen and (max-width: 767px) {
            body { font-size: 7.5px; }
            .toolbar { padding: 6px 8px; gap: 5px; }
            .toolbar input, .toolbar select, .toolbar a, .toolbar button, .toolbar label { font-size: 9px; height: 27px; }
            .sheet { padding: 4px 5px 8px; }
            .head h1 { font-size: 10.5px; }
            .kpi-strip { grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 3px; }
            .kpi-box { padding: 3px 4px; }
            .kpi-box span { font-size: 6px; }
            .kpi-box strong { font-size: 8.2px; }
            .split-2 { grid-template-columns: 1fr; gap: 5px; }
            .table-scroll table { min-width: 680px; }
            th, td { font-size: 7px; padding: 2.5px 3.5px; }
        }
        @media print {
            .toolbar { display: none !important; }
            .table-scroll { overflow: visible !important; }
            .table-scroll table { min-width: 0 !important; width: 100% !important; }
            html, body { width: 100%; margin: 0; padding: 0; font-size: 7.2px; line-height: 1.24; }
            .sheet { width: 100%; max-width: 100%; margin: 0; padding: 0; }
            .kpi-strip { grid-template-columns: repeat(7, minmax(0, 1fr)) !important; gap: 4px !important; }
            .split-2 { grid-template-columns: 1fr 1fr !important; gap: 7px !important; }
            th, td { padding: 2px 3.5px !important; font-size: 6.8px !important; }
            tr { break-inside: avoid; page-break-inside: avoid; }
        }
    </style>
</head>
<body>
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
        $thisMonthStart = today()->startOfMonth()->toDateString();
        $thisMonthEnd = today()->endOfMonth()->toDateString();
        $lastMonthStart = today()->subMonthNoOverflow()->startOfMonth()->toDateString();
        $lastMonthEnd = today()->subMonthNoOverflow()->endOfMonth()->toDateString();
        $threeMoStart = today()->subMonthsNoOverflow(2)->startOfMonth()->toDateString();
        $thisYearStart = today()->startOfYear()->toDateString();
        $todayStr = today()->toDateString();
        $activePreset = match (true) {
            empty($selectedMonth) && empty($dateFrom) && empty($dateTo) => 'all',
            empty($selectedMonth) && $dateFrom === $thisMonthStart && in_array($dateTo, [$thisMonthEnd, $todayStr], true) => 'this_month',
            empty($selectedMonth) && $dateFrom === $lastMonthStart && $dateTo === $lastMonthEnd => 'last_month',
            empty($selectedMonth) && $dateFrom === $threeMoStart && $dateTo === $todayStr => 'last_3_mo',
            empty($selectedMonth) && $dateFrom === $thisYearStart && $dateTo === $todayStr => 'this_year',
            default => '',
        };
    @endphp

    <div class="toolbar">
        <div class="toolbar-group">
            <a class="ghost" href="{{ route('admin.expenses.index', request()->query()) }}">&larr; Back to Ledger</a>
            <a class="ghost {{ $activePreset === 'all' ? 'is-active' : '' }}" data-preset="all" href="{{ route('admin.expenses.print') }}" @if($activePreset === 'all') aria-current="page" @endif>All Time</a>
            <a class="ghost {{ $activePreset === 'this_month' ? 'is-active' : '' }}" data-preset="this_month" href="{{ route('admin.expenses.print', ['date_from' => $thisMonthStart, 'date_to' => $thisMonthEnd]) }}" @if($activePreset === 'this_month') aria-current="page" @endif>This Month</a>
            <a class="ghost {{ $activePreset === 'last_month' ? 'is-active' : '' }}" data-preset="last_month" href="{{ route('admin.expenses.print', ['date_from' => $lastMonthStart, 'date_to' => $lastMonthEnd]) }}" @if($activePreset === 'last_month') aria-current="page" @endif>Last Month</a>
            <a class="ghost {{ $activePreset === 'last_3_mo' ? 'is-active' : '' }}" data-preset="last_3_mo" href="{{ route('admin.expenses.print', ['date_from' => $threeMoStart, 'date_to' => $todayStr]) }}" @if($activePreset === 'last_3_mo') aria-current="page" @endif>Last 3 Mo</a>
            <a class="ghost {{ $activePreset === 'this_year' ? 'is-active' : '' }}" data-preset="this_year" href="{{ route('admin.expenses.print', ['date_from' => $thisYearStart, 'date_to' => $todayStr]) }}" @if($activePreset === 'this_year') aria-current="page" @endif>This Year</a>
        </div>
        <form method="GET" action="{{ route('admin.expenses.print') }}" data-print-live-form>
            <input name="search" value="{{ $search ?? '' }}" placeholder="Search expense, day, notes, recorder, date, RM..." style="width:185px;" autocomplete="off">
            <label>Month <input type="month" name="month" value="{{ $selectedMonth ?? '' }}"></label>
            <label>From <input type="date" name="date_from" value="{{ $dateFrom ?? '' }}"></label>
            <label>To <input type="date" name="date_to" value="{{ $dateTo ?? '' }}"></label>
            <select name="category" aria-label="Category">
                <option value="">All Categories</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat }}" @selected(($selectedCategory ?? '') === $cat)>{{ $cat }}</option>
                @endforeach
            </select>
            <select name="day_of_week" aria-label="Day of week">
                <option value="">All Days</option>
                @foreach (($daysOfWeek ?? []) as $dayName)
                    <option value="{{ $dayName }}" @selected(($selectedDay ?? '') === $dayName)>{{ $dayName }}</option>
                @endforeach
            </select>
            <select name="recorded_by" aria-label="Recorded by">
                <option value="">All Recorders</option>
                @foreach (($recordersList ?? collect()) as $recUser)
                    <option value="{{ $recUser->id }}" @selected((string) ($recordedByFilter ?? '') === (string) $recUser->id)>{{ $recUser->name }}</option>
                @endforeach
            </select>
            <button type="submit" class="ghost">Apply</button>
            <button type="button" class="ghost" data-print-reset>Reset</button>
            <button type="button" onclick="window.print()" title="Print Expense Ledger" aria-label="Print Expense Ledger" class="icon-btn"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 9V3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6"/><rect x="6" y="14" width="12" height="8" rx="1"/></svg></button>
        </form>
    </div>

    <main class="sheet">
        <header class="head">
            <div class="head-left">
                <img src="{{ asset('images/blossom-logo-pdf.png') }}" alt="Blossom Clinic" width="44" height="44" style="width:44px;height:44px;object-fit:contain;display:block;flex:0 0 44px;">
                <div>
                    <h1>Blossom Clinic · Clinic Expense Ledger &amp; P&amp;L Statement</h1>
                    <div class="muted">
                        Period: <strong>{{ $dateFrom ?: 'All Dates' }} &rarr; {{ $dateTo ?: 'Today' }}</strong>
                        @if ($selectedMonth) · Month: <strong>{{ $selectedMonth }}</strong>@endif
                        @if ($selectedCategory) · Category: <strong>{{ $selectedCategory }}</strong>@endif
                        @if ($selectedDay) · Day: <strong>{{ $selectedDay }}</strong>@endif
                        @if ($search) · Search: <strong>{{ $search }}</strong>@endif
                    </div>
                </div>
            </div>
            <div style="text-align:right;">
                <strong>Generated:</strong> {{ now()->format('D, d M Y · h:i A') }}<br>
                <span class="muted">Ref: BC-EXP-{{ now()->format('Ymd-Hi') }}</span>
            </div>
        </header>

        <section class="kpi-strip">
            <div class="kpi-box"><span>Entries</span><strong>{{ $allMatchingExpenses->count() }}</strong></div>
            <div class="kpi-box is-pending"><span>Total Expenses</span><strong>RM {{ number_format($periodExpensesTotal, 2) }}</strong></div>
            <div class="kpi-box"><span>Avg Entry</span><strong>RM {{ number_format($avgExpenseEntry, 2) }}</strong></div>
            <div class="kpi-box is-profit"><span>Clinic Revenue</span><strong>RM {{ number_format($periodRevenue, 2) }}</strong></div>
            <div class="kpi-box"><span>Expense Ratio</span><strong>{{ $expenseRatioPct !== null ? number_format($expenseRatioPct, 1) . '%' : '—' }}</strong></div>
            <div class="kpi-box {{ $periodNetProfit < 0 ? 'is-loss' : 'is-profit' }}"><span>Net {{ $periodNetProfit < 0 ? 'Loss' : 'Profit' }}</span><strong>RM {{ number_format($periodNetProfit, 2) }}</strong></div>
            <div class="kpi-box"><span>Profit Margin</span><strong>{{ $periodMarginPct !== null ? number_format($periodMarginPct, 1) . '%' : '—' }}</strong></div>
        </section>

        <section class="split-2">
            <div>
                <h2>Category Breakdown (% Share)</h2>
                <table>
                    <thead><tr><th>Category</th><th class="num">Entries</th><th class="num">Amount (RM)</th><th class="num">Share</th></tr></thead>
                    <tbody>
                        @forelse ($categoryBreakdown as $cb)
                            <tr>
                                <td><span class="cat-pill {{ $categoryClass($cb['category']) }}">{{ $cb['category'] }}</span></td>
                                <td class="num">{{ $cb['count'] }}</td>
                                <td class="num">{{ number_format($cb['amount'], 2) }}</td>
                                <td class="num"><strong>{{ number_format($cb['share_pct'], 1) }}%</strong></td>
                            </tr>
                        @empty
                            <tr><td colspan="4">No expense entries matched.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>
                <h2>Annual P&amp;L Roll-Up</h2>
                <table>
                    <thead><tr><th>Year</th><th class="num">Revenue</th><th class="num">Expenses</th><th class="num">Exp Ratio</th><th class="num">Net Profit / Loss</th><th class="num">Margin</th></tr></thead>
                    <tbody>
                        @forelse ($annualLedgerSummary as $yr)
                            <tr>
                                <td class="nowrap"><strong>{{ $yr['year'] }}</strong></td>
                                <td class="num">{{ number_format($yr['revenue'], 2) }}</td>
                                <td class="num">{{ number_format($yr['expenses'], 2) }}</td>
                                <td class="num">{{ $yr['expense_ratio_pct'] !== null ? number_format($yr['expense_ratio_pct'], 1).'%' : '—' }}</td>
                                <td class="num"><span class="cat-pill {{ $yr['net_profit'] < 0 ? 'is-danger' : 'is-paid' }}">{{ $yr['net_profit'] < 0 ? 'Loss' : 'Profit' }} {{ number_format($yr['net_profit'], 2) }}</span></td>
                                <td class="num">{{ $yr['margin_pct'] !== null ? number_format($yr['margin_pct'], 1).'%' : '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6">No annual summary yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>

        @if ($monthlyLedgerGroups->isNotEmpty())
        <section>
            <h2>Monthly Expense &amp; P&amp;L Breakdown</h2>
            <table>
                <thead>
                    <tr>
                        <th>Month</th>
                        <th class="num">Entries</th>
                        <th class="num">Clinic Revenue (RM)</th>
                        <th class="num">Expenses (RM)</th>
                        <th class="num">Exp Ratio</th>
                        <th class="num">Net Profit / Loss (RM)</th>
                        <th class="num">Margin</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($monthlyLedgerGroups as $mg)
                        <tr>
                            <td class="nowrap"><strong>{{ $mg['month_label'] }}</strong></td>
                            <td class="num">{{ $mg['entry_count'] }}</td>
                            <td class="num">{{ number_format($mg['month_revenue'], 2) }}</td>
                            <td class="num">{{ number_format($mg['month_expenses'], 2) }}</td>
                            <td class="num">{{ $mg['month_expense_ratio_pct'] !== null ? number_format($mg['month_expense_ratio_pct'], 1).'%' : '—' }}</td>
                            <td class="num"><span class="cat-pill {{ $mg['month_net_profit'] < 0 ? 'is-danger' : 'is-paid' }}">{{ $mg['month_net_profit'] < 0 ? 'Loss' : 'Profit' }} · {{ number_format($mg['month_net_profit'], 2) }}</span></td>
                            <td class="num">{{ $mg['month_margin_pct'] !== null ? number_format($mg['month_margin_pct'], 1).'%' : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
        @endif

        <section>
            <h2>Clinic Expense Ledger ({{ $allMatchingExpenses->count() }} entries)</h2>
            <div class="table-scroll">
                <table>
                    <thead>
                        <tr>
                            <th class="nowrap">#Exp</th>
                            <th class="nowrap">Month</th>
                            <th class="nowrap">Date</th>
                            <th class="nowrap">Day</th>
                            <th class="nowrap">Category</th>
                            <th>Title &amp; Notes</th>
                            <th class="nowrap">Recorded By</th>
                            <th class="num">Amount (RM)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($allMatchingExpenses as $exp)
                            <tr>
                                <td class="nowrap"><strong>#{{ $exp->id }}</strong></td>
                                <td class="nowrap">{{ $exp->expense_date->format('M Y') }}</td>
                                <td class="nowrap">{{ $exp->expense_date->format('d/m/Y') }}</td>
                                <td class="nowrap">{{ $exp->expense_date->format('D') }}</td>
                                <td class="nowrap"><span class="cat-pill {{ $categoryClass($exp->category) }}">{{ $exp->category }}</span></td>
                                <td><strong>{{ $exp->title }}</strong>@if($exp->notes) — <span class="muted">{{ $exp->notes }}</span>@endif</td>
                                <td class="nowrap">{{ $exp->recordedBy?->name ?? 'Clinic admin' }}</td>
                                <td class="num"><strong>{{ number_format((float) $exp->amount, 2) }}</strong></td>
                            </tr>
                        @empty
                            <tr><td colspan="8">No clinic expenses matched the selected filters.</td></tr>
                        @endforelse
                        <tr class="summary-total-row">
                            <td colspan="7" class="num">TOTAL PERIOD EXPENSES</td>
                            <td class="num">RM {{ number_format($periodExpensesTotal, 2) }}</td>
                        </tr>
                        <tr class="summary-total-row">
                            <td colspan="7" class="num">CLINIC PAID REVENUE (P&amp;L REFERENCE)</td>
                            <td class="num">RM {{ number_format($periodRevenue, 2) }}</td>
                        </tr>
                        <tr class="{{ $periodNetProfit < 0 ? 'summary-loss-row' : 'summary-profit-row' }}">
                            <td colspan="7" class="num">NET {{ $periodNetProfit < 0 ? 'LOSS' : 'PROFIT' }} ({{ $periodMarginPct !== null ? number_format($periodMarginPct, 1).'% margin' : 'N/A' }} · {{ $expenseRatioPct !== null ? number_format($expenseRatioPct, 1).'% expense ratio' : 'N/A' }})</td>
                            <td class="num">RM {{ number_format($periodNetProfit, 2) }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>

        <footer class="footer">
            <div class="muted">
                Blossom Clinic Official Expense Ledger &amp; P&amp;L Statement · Strictly clinic operating expenses.
                @if ($topCategory) Top Category: <strong>{{ $topCategory['category'] }} (RM {{ number_format($topCategory['amount'], 2) }} · {{ number_format($topCategory['share_pct'], 1) }}%)</strong>.@endif
            </div>
            <div style="display:flex;align-items:center;gap:8px;">
                <img src="{{ asset('images/blossom-logo-pdf.png') }}" alt="Blossom Clinic Seal" width="32" height="32" style="width:32px;height:32px;object-fit:contain;display:block;">
                <div style="border-top:1px solid #9d5c7c;padding-top:2px;min-width:140px;text-align:center;">
                    <strong style="color:#7a214b;font-family:Georgia,serif;font-style:italic;">Blossom Clinic</strong><br>
                    <span class="muted">Authorized Finance Seal</span>
                </div>
            </div>
        </footer>
    </main>
    <script>
    (() => {
        const form = document.querySelector('[data-print-live-form]');
        const sheet = document.querySelector('main.sheet');
        const presetLinks = [...document.querySelectorAll('.toolbar a[data-preset]')];
        const resetBtn = form?.querySelector('[data-print-reset]');
        if (!form || !sheet) return;

        const presets = {
            all: ['', ''],
            this_month: ['{{ $thisMonthStart }}', '{{ $thisMonthEnd }}'],
            last_month: ['{{ $lastMonthStart }}', '{{ $lastMonthEnd }}'],
            last_3_mo: ['{{ $threeMoStart }}', '{{ $todayStr }}'],
            this_year: ['{{ $thisYearStart }}', '{{ $todayStr }}'],
        };

        const buildUrl = () => {
            const url = new URL(form.action || window.location.href, window.location.href);
            url.search = '';
            new FormData(form).forEach((val, key) => {
                const t = String(val).trim();
                if (t !== '') url.searchParams.set(key, t);
            });
            return url;
        };

        const syncActiveStates = () => {
            const monthVal = (form.querySelector('[name="month"]')?.value || '').trim();
            const fromVal = (form.querySelector('[name="date_from"]')?.value || '').trim();
            const toVal = (form.querySelector('[name="date_to"]')?.value || '').trim();
            form.querySelectorAll('select, input').forEach((ctrl) => {
                const isActive = (ctrl.value || '').trim() !== '';
                ctrl.classList.toggle('is-filter-active', isActive);
                const lbl = ctrl.closest('label');
                if (lbl) lbl.classList.toggle('is-filter-active', isActive);
            });
            presetLinks.forEach((link) => {
                const p = link.dataset.preset;
                const match = !monthVal && (p === 'all'
                    ? (!fromVal && !toVal)
                    : (p === 'this_month'
                        ? (fromVal === presets.this_month[0] && (toVal === presets.this_month[1] || toVal === '{{ $todayStr }}'))
                        : (presets[p] && fromVal === presets[p][0] && toVal === presets[p][1])));
                link.classList.toggle('is-active', !!match);
                if (match) link.setAttribute('aria-current', 'page');
                else link.removeAttribute('aria-current');
            });
        };

        const filterLocalRows = (query) => {
            const tokens = String(query || '').toLowerCase().trim().split(/\s+/).filter(Boolean);
            sheet.querySelectorAll('tbody tr').forEach((tr) => {
                if (tr.classList.contains('summary-total-row') || tr.classList.contains('summary-profit-row') || tr.classList.contains('summary-loss-row') || tr.querySelector('td[colspan]')) return;
                const hit = !tokens.length || tokens.every((t) => (tr.textContent || '').toLowerCase().includes(t));
                tr.hidden = !hit;
                tr.style.display = hit ? '' : 'none';
            });
        };

        let timer, controller, seq = 0;
        const refreshSheet = async (targetUrl = null) => {
            controller?.abort();
            controller = new AbortController();
            const mySeq = ++seq;
            const url = targetUrl ? new URL(targetUrl, window.location.href) : buildUrl();
            try {
                const res = await fetch(url, { headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin', cache: 'no-store', signal: controller.signal });
                if (!res.ok) return;
                const doc = new DOMParser().parseFromString(await res.text(), 'text/html');
                const nextSheet = doc.querySelector('main.sheet');
                if (nextSheet && mySeq === seq) {
                    sheet.replaceChildren(...[...nextSheet.childNodes].map((n) => document.importNode(n, true)));
                    window.history.replaceState({}, '', url);
                    syncActiveStates();
                }
            } catch (_) {}
        };

        const searchInput = form.querySelector('input[name="search"]');
        if (searchInput) {
            searchInput.addEventListener('input', () => {
                syncActiveStates();
                filterLocalRows(searchInput.value);
                clearTimeout(timer);
                timer = setTimeout(() => refreshSheet(), 200);
            });
        }
        form.querySelectorAll('select, input[type="date"], input[type="month"]').forEach((ctrl) => {
            ctrl.addEventListener('change', () => {
                syncActiveStates();
                clearTimeout(timer);
                refreshSheet();
            });
        });
        presetLinks.forEach((link) => {
            link.addEventListener('click', (e) => {
                e.preventDefault();
                const url = new URL(link.href, window.location.href);
                const monthInput = form.querySelector('[name="month"]');
                const fromInput = form.querySelector('[name="date_from"]');
                const toInput = form.querySelector('[name="date_to"]');
                if (monthInput) monthInput.value = '';
                if (fromInput) fromInput.value = url.searchParams.get('date_from') || '';
                if (toInput) toInput.value = url.searchParams.get('date_to') || '';
                syncActiveStates();
                refreshSheet(url.href);
            });
        });
        if (resetBtn) {
            resetBtn.addEventListener('click', () => {
                clearTimeout(timer);
                form.querySelectorAll('input:not([type="hidden"])').forEach((inp) => { inp.value = ''; });
                form.querySelectorAll('select').forEach((sel) => { sel.value = ''; });
                syncActiveStates();
                refreshSheet();
            });
        }

        syncActiveStates();
    })();
    </script>
</body>
</html>
