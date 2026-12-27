<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Blossom Clinic · Payment &amp; Profit Statement</title>
    <style>
        @page { size: A4 landscape; margin: 5mm; }
        * { box-sizing: border-box; }
        body {
            margin: 0; font-family: system-ui, -apple-system, Segoe UI, sans-serif;
            color: #2f1f29; background: #fff; font-size: 8.8px; line-height: 1.28;
            -webkit-print-color-adjust: exact; print-color-adjust: exact;
        }
        .toolbar {
            display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 8px;
            padding: 9px 14px; background: #fff2f7; border-bottom: 1.5px solid #ecc6d7; margin-bottom: 8px; font-size: 11px;
        }
        .toolbar form { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin: 0; }
        .toolbar label { display: inline-flex; align-items: center; gap: 4px; font-weight: 700; color: #6d2649; font-size: 10.5px; }
        .toolbar input, .toolbar select { border: 1px solid #d9b2c5; border-radius: 6px; padding: 4px 6px; font-size: 10.5px; background: #fff; color: #2f1f29; }
        .toolbar a, .toolbar button {
            border: 1px solid #c986a5; background: #9b275b; color: #fff; text-decoration: none;
            padding: 5px 10px; border-radius: 7px; font-weight: 700; font-size: 10.5px; cursor: pointer; white-space: nowrap;
        }
        .toolbar a.ghost, .toolbar button.ghost { background: #fff; color: #7a214b; transition: all .14s ease; }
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
        .sheet { max-width: 100%; margin: 0 auto; padding: 4px 10px 8px; }
        .head { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #e6a8c3; padding-bottom: 5px; margin-bottom: 6px; }
        .head-left { display: flex; align-items: center; gap: 8px; }
        .head h1 { margin: 0; font-size: 13.5px; color: #7a214b; }
        .muted { color: #6f5563; }
        .kpi-strip { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: 5px; margin-bottom: 6px; }
        .kpi-box { border: 1px solid #ead1dd; border-radius: 6px; padding: 5px 7px; background: #fff9fc; }
        .kpi-box.is-profit { background: #ecfdf5; border-color: #6ee7b7; }
        .kpi-box.is-loss { background: #fef2f2; border-color: #fca5a5; }
        .kpi-box span { display: block; font-size: 7.4px; text-transform: uppercase; letter-spacing: .04em; color: #7b5d6d; }
        .kpi-box strong { font-size: 10.8px; color: #7a214b; font-variant-numeric: tabular-nums; }
        .kpi-box.is-profit strong { color: #065f46; }
        .kpi-box.is-loss strong { color: #991b1b; }
        .split-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; margin-bottom: 7px; }
        section { margin-bottom: 7px; }
        h2 { margin: 0 0 3px; font-size: 9.4px; color: #7a214b; text-transform: uppercase; letter-spacing: .04em; }
        table { width: 100%; border-collapse: collapse; table-layout: auto; }
        thead { display: table-header-group; }
        tfoot { display: table-row-group; }
        tr { page-break-inside: avoid; }
        th, td { border: 1px solid #e6d1dc; padding: 3px 5px; text-align: left; vertical-align: top; }
        th { background: #fdf1f6; color: #6d2649; font-weight: 700; font-size: 8px; }
        tfoot td, .summary-total-row td { background: #fff4f9; font-weight: 800; color: #4f1833; }
        .num { text-align: right; font-variant-numeric: tabular-nums; white-space: nowrap; }
        .nowrap { white-space: nowrap; }
        .footer { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 8px; padding-top: 5px; border-top: 1px dashed #dfbfd0; page-break-inside: avoid; }
        .table-scroll { width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
        @media screen and (max-width: 767px) {
            body { font-size: 7.6px; }
            .toolbar { padding: 6px 8px; gap: 5px; font-size: 10px; }
            .toolbar input, .toolbar select, .toolbar a, .toolbar button { font-size: 9.5px; padding: 3px 6px; }
            .sheet { padding: 4px 5px 8px; }
            .head h1 { font-size: 11px; }
            .kpi-strip { grid-template-columns: repeat(4, minmax(0, 1fr)); gap: 3px; }
            .kpi-box { padding: 3px 4px; }
            .kpi-box span { font-size: 6.2px; }
            .kpi-box strong { font-size: 8.6px; }
            .split-2 { grid-template-columns: 1fr; gap: 5px; }
            .table-scroll table { min-width: 760px; table-layout: auto; }
            th, td { font-size: 7.2px; padding: 3px 4px; word-break: normal; }
            .nowrap { white-space: nowrap; }
        }
        @media print {
            .toolbar { display: none !important; }
            .table-scroll { overflow: visible !important; }
            .table-scroll table { min-width: 0 !important; width: 100% !important; table-layout: auto !important; }
            html, body { width: 100%; margin: 0; padding: 0; font-size: 7.6px; line-height: 1.24; }
            .sheet { width: 100%; max-width: 100%; margin: 0; padding: 0; }
            .kpi-strip { grid-template-columns: repeat(7, minmax(0, 1fr)) !important; gap: 5px !important; }
            .split-2 { grid-template-columns: 1fr 1fr !important; gap: 8px !important; }
            table { width: 100% !important; table-layout: auto !important; }
            th, td { padding: 2.5px 4px !important; font-size: 7.2px !important; }
            th { font-size: 7px !important; }
            tr { break-inside: avoid; page-break-inside: avoid; }
        }
    </style>
</head>
<body>
    @php
        $thisMonthStart = today()->startOfMonth()->toDateString();
        $thisMonthEnd = today()->endOfMonth()->toDateString();
        $lastMonthStart = today()->subMonthNoOverflow()->startOfMonth()->toDateString();
        $lastMonthEnd = today()->subMonthNoOverflow()->endOfMonth()->toDateString();
        $thisYearStart = today()->startOfYear()->toDateString();
        $todayStr = today()->toDateString();
        $activePreset = match (true) {
            empty($selectedMonth) && empty($dateFrom) && empty($dateTo) => 'all',
            empty($selectedMonth) && $dateFrom === $thisMonthStart && in_array($dateTo, [$thisMonthEnd, $todayStr], true) => 'this_month',
            empty($selectedMonth) && $dateFrom === $lastMonthStart && $dateTo === $lastMonthEnd => 'last_month',
            empty($selectedMonth) && $dateFrom === $thisYearStart && $dateTo === $todayStr => 'this_year',
            default => '',
        };
    @endphp

    <div class="toolbar">
        <div style="display:flex;align-items:center;gap:6px;flex-wrap:wrap;">
            <a class="ghost" href="{{ route('admin.payments.index', request()->query()) }}">&larr; Back to Payments</a>
            <a class="ghost {{ $activePreset === 'all' ? 'is-active' : '' }}" data-preset="all" href="{{ route('admin.payments.print') }}" @if($activePreset === 'all') aria-current="page" @endif>All Time</a>
            <a class="ghost {{ $activePreset === 'this_month' ? 'is-active' : '' }}" data-preset="this_month" href="{{ route('admin.payments.print', ['date_from' => $thisMonthStart, 'date_to' => $thisMonthEnd]) }}" @if($activePreset === 'this_month') aria-current="page" @endif>This Month</a>
            <a class="ghost {{ $activePreset === 'last_month' ? 'is-active' : '' }}" data-preset="last_month" href="{{ route('admin.payments.print', ['date_from' => $lastMonthStart, 'date_to' => $lastMonthEnd]) }}" @if($activePreset === 'last_month') aria-current="page" @endif>Last Month</a>
            <a class="ghost {{ $activePreset === 'this_year' ? 'is-active' : '' }}" data-preset="this_year" href="{{ route('admin.payments.print', ['date_from' => $thisYearStart, 'date_to' => $todayStr]) }}" @if($activePreset === 'this_year') aria-current="page" @endif>This Year</a>
        </div>
        <form method="GET" action="{{ route('admin.payments.print') }}" data-print-live-form>
            <label>Month <input type="month" name="month" value="{{ $selectedMonth ?? '' }}"></label>
            <label>From <input type="date" name="date_from" value="{{ $dateFrom ?? '' }}"></label>
            <label>To <input type="date" name="date_to" value="{{ $dateTo ?? '' }}"></label>
            <select name="status" aria-label="Status">
                <option value="">All Statuses</option>
                <option value="paid" @selected(($statusFilter ?? '') === 'paid')>Paid</option>
                <option value="pending" @selected(($statusFilter ?? '') === 'pending')>Pending</option>
                <option value="failed" @selected(($statusFilter ?? '') === 'failed')>Failed</option>
                <option value="cancelled" @selected(($statusFilter ?? '') === 'cancelled')>Cancelled</option>
            </select>
            <button type="submit" class="ghost">Apply</button>
            <button type="button" onclick="window.print()" title="Print Report" aria-label="Print Report" style="width:30px;height:30px;padding:0;display:inline-flex;align-items:center;justify-content:center;border-radius:999px;"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M6 9V3a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v6"/><rect x="6" y="14" width="12" height="8" rx="1"/></svg></button>
        </form>
    </div>

    <main class="sheet">
        <header class="head">
            <div class="head-left">
                <img src="{{ asset('images/blossom-logo-pdf.png') }}" alt="Blossom Clinic" width="44" height="44" style="width:44px;height:44px;object-fit:contain;display:block;flex:0 0 44px;">
                <div>
                    <h1>Blossom Clinic · Payment Register, Expense Ledger &amp; Profit / Loss Statement</h1>
                    <div class="muted">
                        Period: <strong>{{ $dateFrom ?: 'All Dates' }} &rarr; {{ $dateTo ?: 'Today' }}</strong>
                        @if ($statusFilter) · Status Filter: <strong>{{ strtoupper($statusFilter) }}</strong>@endif
                        @if ($search) · Search: <strong>{{ $search }}</strong>@endif
                    </div>
                </div>
            </div>
            <div style="text-align:right;">
                <strong>Generated:</strong> {{ now()->format('d M Y, h:i A') }}<br>
                <span class="muted">Ref: BC-PAY-{{ now()->format('Ymd-Hi') }}</span>
            </div>
        </header>

        <section class="kpi-strip">
            <div class="kpi-box"><span>Unique Patients</span><strong>{{ $uniquePatientCount }}</strong></div>
            <div class="kpi-box"><span>Transactions</span><strong>{{ $payments->count() }} ({{ $payments->where('payment_status', 'paid')->count() }} paid)</strong></div>
            <div class="kpi-box"><span>Paid Revenue</span><strong>RM {{ number_format($paidTotal, 2) }}</strong></div>
            <div class="kpi-box"><span>Period Expenses</span><strong>RM {{ number_format($periodExpensesTotal, 2) }}</strong></div>
            <div class="kpi-box {{ $periodNetProfit < 0 ? 'is-loss' : 'is-profit' }}"><span>Net {{ $periodNetProfit < 0 ? 'Loss' : 'Profit' }}</span><strong>RM {{ number_format($periodNetProfit, 2) }}</strong></div>
            <div class="kpi-box"><span>Profit Margin</span><strong>{{ $periodMarginPct !== null ? number_format($periodMarginPct, 1) . '%' : '—' }}</strong></div>
            <div class="kpi-box"><span>Pending Amount</span><strong>RM {{ number_format($pendingTotal, 2) }}</strong></div>
        </section>

        <section class="split-2">
            <div>
                <h2>Payment Method / Bank Breakdown (Paid)</h2>
                <table>
                    <thead><tr><th>Bank / Payment Method</th><th class="num">Count</th><th class="num">Amount (RM)</th></tr></thead>
                    <tbody>
                        @forelse ($paymentMethodSummary as $pm)
                            <tr><td>{{ $pm['method'] }}</td><td class="num">{{ $pm['count'] }}</td><td class="num">{{ number_format($pm['amount'], 2) }}</td></tr>
                        @empty
                            <tr><td colspan="3">No paid transactions in selected period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>
                <h2>Outpatient (A) vs Medical Checkup (B) Paid Revenue</h2>
                <table>
                    <thead><tr><th>Service Category</th><th class="num">Paid Revenue (RM)</th><th class="num">Share</th></tr></thead>
                    <tbody>
                        @php($splitTotal = max(0.01, $outpatientPaidTotal + $checkupPaidTotal))
                        <tr><td>Outpatient Consultations (A001+)</td><td class="num">{{ number_format($outpatientPaidTotal, 2) }}</td><td class="num">{{ $paidTotal > 0 ? number_format(($outpatientPaidTotal / $splitTotal) * 100, 1).'%' : '—' }}</td></tr>
                        <tr><td>Medical Checkup Screenings (B001+)</td><td class="num">{{ number_format($checkupPaidTotal, 2) }}</td><td class="num">{{ $paidTotal > 0 ? number_format(($checkupPaidTotal / $splitTotal) * 100, 1).'%' : '—' }}</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section>
            <h2>Expense Ledger for Selected Period ({{ $periodExpenses->count() }} entries)</h2>
            <table>
                <thead><tr><th>#Exp ID</th><th>Date</th><th>Category</th><th>Title &amp; Notes</th><th>Recorded By</th><th class="num">Amount (RM)</th></tr></thead>
                <tbody>
                    @forelse ($periodExpenses as $exp)
                        <tr>
                            <td class="nowrap">#{{ $exp->id }}</td>
                            <td class="nowrap">{{ $exp->expense_date->format('d/m/Y') }}</td>
                            <td class="nowrap">{{ $exp->category }}</td>
                            <td><strong>{{ $exp->title }}</strong>@if($exp->notes) — <span class="muted">{{ $exp->notes }}</span>@endif</td>
                            <td class="nowrap">{{ $exp->recordedBy?->name ?? 'Clinic admin' }}</td>
                            <td class="num">{{ number_format((float) $exp->amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6">No expenses recorded in this period.</td></tr>
                    @endforelse
                    <tr class="summary-total-row"><td colspan="5" class="num">TOTAL PERIOD EXPENSES</td><td class="num">RM {{ number_format($periodExpensesTotal, 2) }}</td></tr>
                </tbody>
            </table>
        </section>

        <section>
            <h2>Complete Patient Payment Register ({{ $payments->count() }} rows)</h2>
            <div class="table-scroll">
            <table>
                <thead>
                    <tr>
                        <th class="nowrap">#Pay</th>
                        <th class="nowrap">#Appt</th>
                        <th class="nowrap">#Pt</th>
                        <th>Patient Name &amp; IC</th>
                        <th class="nowrap">Queue</th>
                        <th class="nowrap">Type</th>
                        <th>Doctor</th>
                        <th class="nowrap">Visit Date</th>
                        <th class="nowrap">Paid Date</th>
                        <th>Bank / Method</th>
                        <th class="nowrap">Reference</th>
                        <th class="nowrap">Status</th>
                        <th class="num">Amount (RM)</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $p)
                        <tr>
                            <td class="nowrap">#{{ $p->id }}</td>
                            <td class="nowrap">#{{ $p->appointment_id }}</td>
                            <td class="nowrap">#{{ $p->appointment?->patient_id ?? '—' }}</td>
                            <td><strong>{{ $p->appointment?->patient?->patient_name ?? 'Patient' }}</strong><br><span class="muted">{{ $p->appointment?->patient?->ic_number ?? '—' }}</span></td>
                            <td class="nowrap"><strong>{{ $p->appointment?->queue?->queue_number ?? '—' }}</strong></td>
                            <td class="nowrap">{{ $p->appointment?->isMedicalCheckup() ? 'Checkup B' : 'Outp. A' }}</td>
                            <td class="nowrap">{{ $p->appointment?->doctor?->doctor_name ?? '—' }}</td>
                            <td class="nowrap">{{ $p->appointment?->appointment_date?->format('d/m/Y') ?? '—' }}</td>
                            <td class="nowrap">{{ $p->payment_date?->format('d/m/Y H:i') ?? '—' }}</td>
                            <td>{{ $p->payment_method }}</td>
                            <td class="nowrap">{{ $p->gateway_reference ?? '—' }}</td>
                            <td class="nowrap">{{ strtoupper($p->payment_status) }}</td>
                            <td class="num">{{ number_format((float) $p->payment_amount, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="13">No payment records matched the selected period.</td></tr>
                    @endforelse
                    <tr class="summary-total-row"><td colspan="12" class="num">TOTAL PAID REVENUE (COLLECTED)</td><td class="num">RM {{ number_format($paidTotal, 2) }}</td></tr>
                    <tr class="summary-total-row"><td colspan="12" class="num">LESS: PERIOD EXPENSES</td><td class="num">- RM {{ number_format($periodExpensesTotal, 2) }}</td></tr>
                    <tr class="summary-total-row"><td colspan="12" class="num">NET {{ $periodNetProfit < 0 ? 'LOSS' : 'PROFIT' }} ({{ $periodMarginPct !== null ? number_format($periodMarginPct, 1).'% margin' : 'N/A' }})</td><td class="num">RM {{ number_format($periodNetProfit, 2) }}</td></tr>
                </tbody>
            </table>
            </div>
        </section>

        <footer class="footer">
            <div class="muted">Blossom Clinic Official Financial Statement · Includes Patient IDs, Payment IDs, Bank Methods, Expense Ledger &amp; Net Profit/Loss.</div>
            <div style="border-top:1px solid #9d5c7c;padding-top:2px;min-width:150px;text-align:center;">
                <strong style="color:#7a214b;font-family:Georgia,serif;font-style:italic;">Blossom Clinic</strong><br>
                <span class="muted">Authorized Finance Seal</span>
            </div>
        </footer>
    </main>
    <script>
    (() => {
        const form = document.querySelector('[data-print-live-form]');
        const sheet = document.querySelector('main.sheet');
        const presetLinks = [...document.querySelectorAll('.toolbar a[data-preset]')];
        if (!form || !sheet) return;

        const presets = {
            all: ['', ''],
            this_month: ['{{ $thisMonthStart }}', '{{ $thisMonthEnd }}'],
            last_month: ['{{ $lastMonthStart }}', '{{ $lastMonthEnd }}'],
            this_year: ['{{ $thisYearStart }}', '{{ $todayStr }}'],
        };

        const syncActiveStates = () => {
            const monthVal = (form.querySelector('[name="month"]')?.value || '').trim();
            const fromVal = (form.querySelector('[name="date_from"]')?.value || '').trim();
            const toVal = (form.querySelector('[name="date_to"]')?.value || '').trim();
            form.querySelectorAll('select, input').forEach((ctrl) => {
                const v = (ctrl.value || '').trim();
                const isActive = v !== '';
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

        let controller, seq = 0;
        const refreshSheet = async (targetUrl = null) => {
            controller?.abort();
            controller = new AbortController();
            const mySeq = ++seq;
            const url = new URL(targetUrl || form.action || window.location.href, window.location.href);
            if (!targetUrl) {
                url.search = '';
                new FormData(form).forEach((val, key) => {
                    const t = String(val).trim();
                    if (t !== '') url.searchParams.set(key, t);
                });
            }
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

        form.querySelectorAll('select, input[type="date"], input[type="month"]').forEach((ctrl) => {
            ctrl.addEventListener('change', () => {
                syncActiveStates();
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

        syncActiveStates();
    })();
    </script>
</body>
</html>
