document.addEventListener('DOMContentLoaded', () => {
    const root = document.querySelector('[data-finance-chart]');
    const dataNode = document.getElementById('finance-chart-data');
    if (!root || !dataNode) return;

    let seriesData;
    try {
        seriesData = JSON.parse(dataNode.textContent || '{}');
    } catch (_) {
        return;
    }

    const stage = root.querySelector('[data-admin-chart-stage]');
    const svg = root.querySelector('.admin-chart-svg');
    const tooltip = root.querySelector('[data-admin-tooltip]');
    const inspector = root.querySelector('[data-admin-inspector]');
    const periodButtons = Array.from(root.querySelectorAll('[data-period]'));
    const legendButtons = Array.from(root.querySelectorAll('[data-admin-series]'));
    const resetBtn = root.querySelector('[data-admin-series-reset]');
    if (!stage || !svg || !tooltip || !inspector) return;

    const NS = 'http://www.w3.org/2000/svg';
    const SERIES = [
        { key: 'revenue', label: 'Collected (RM)', color: '#db2777', axis: 'money', type: 'line' },
        { key: 'expenses', label: 'Expenses (RM)', color: '#f59e0b', axis: 'money', type: 'line' },
        { key: 'profit', label: 'Net Profit (RM)', color: '#16a34a', axis: 'money', type: 'line' },
        { key: 'unpaid_amount', label: 'Unpaid (RM)', color: '#7c3aed', axis: 'money', type: 'line', dash: '5 4' },
        { key: 'completed', label: 'Completed', color: '#0891b2', axis: 'count', type: 'line' },
        { key: 'pending', label: 'Pending', color: '#2563eb', axis: 'count', type: 'line' },
        { key: 'cancelled', label: 'Cancelled', color: '#dc2626', axis: 'count', type: 'line' },
    ];

    let currentPeriod = 'day';
    const selectedSeries = new Set();
    let selectedIndex = null;
    let hoverVisible = false;

    const hasFilter = () => selectedSeries.size > 0;
    const isDimmedSeries = (key) => hasFilter() && !selectedSeries.has(key);
    const isHighlightedSeries = (key) => hasFilter() && selectedSeries.has(key);

    const el = (tag, attrs = {}, text = null) => {
        const node = document.createElementNS(NS, tag);
        Object.entries(attrs).forEach(([k, v]) => node.setAttribute(k, String(v)));
        if (text !== null) node.textContent = text;
        return node;
    };

    const htmlEl = (tag, cls = '', text = null) => {
        const node = document.createElement(tag);
        if (cls) node.className = cls;
        if (text !== null) node.textContent = text;
        return node;
    };

    const fmtRM = (val) => 'RM ' + Number(val || 0).toLocaleString('en-MY', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

    const fmtShortRM = (val) => {
        const num = Number(val || 0);
        const abs = Math.abs(num);
        if (abs >= 1000) return (num < 0 ? '-' : '') + 'RM ' + (abs / 1000).toFixed(1) + 'k';
        return 'RM ' + num.toFixed(0);
    };

    const makeRow = (label, value, tone = '') => {
        const row = htmlEl('div', 'ai-kv');
        const k = htmlEl('span', '', label);
        const v = htmlEl('strong', tone ? `tone-${tone}` : '', value);
        row.append(k, v);
        return row;
    };

    const updateInspector = (row) => {
        if (!row) return;
        const periodLabel = currentPeriod === 'day' ? 'Daily Snapshot' : (currentPeriod === 'week' ? 'Weekly Snapshot' : 'Monthly Snapshot');
        inspector.replaceChildren();

        // Header bar
        const head = htmlEl('div', 'admin-inspector-head');
        const titleWrap = htmlEl('div', '');
        titleWrap.append(
            htmlEl('span', 'eyebrow', periodLabel),
            htmlEl('strong', 'admin-inspector-date', row.date || row.label)
        );
        const pills = htmlEl('div', 'admin-inspector-pills');
        pills.append(
            htmlEl('span', `status-pill pill-compact ${Number(row.profit) < 0 ? 'warning' : 'success'}`, `Net Profit: ${fmtRM(row.profit)}`),
            htmlEl('span', 'status-pill pill-compact', `Margin: ${row.margin_pct !== null && row.margin_pct !== undefined ? row.margin_pct.toFixed(1) + '%' : '—'}`),
            htmlEl('span', 'status-pill pill-compact', `Peak Slot: ${row.peak_slot || '—'}`)
        );
        head.append(titleWrap, pills);
        inspector.append(head);

        // 4 compact deep-dive cards
        const grid = htmlEl('div', 'admin-inspector-grid');

        // Card 1: Financial Breakdown
        const c1 = htmlEl('div', 'admin-inspector-card is-fin');
        c1.append(htmlEl('div', 'ai-card-title', 'Financial Breakdown'));
        c1.append(
            makeRow('Collected Revenue', fmtRM(row.revenue), 'rose'),
            makeRow('Recorded Expenses', fmtRM(row.expenses), 'amber'),
            makeRow('Net Profit / Loss', fmtRM(row.profit), Number(row.profit) < 0 ? 'coral' : 'emerald'),
            makeRow(`Unpaid (${row.unpaid_count || 0} inv.)`, fmtRM(row.unpaid_amount), 'violet'),
            makeRow('Avg Paid Invoice', fmtRM(row.avg_bill)),
            makeRow('Paid Tx / Exp. Entries', `${row.transactions || 0} / ${row.expense_entries || 0}`),
            makeRow('Top Expense', row.top_expense_category || 'None')
        );

        // Card 2: Patient & Queue Breakdown
        const c2 = htmlEl('div', 'admin-inspector-card is-ops');
        c2.append(htmlEl('div', 'ai-card-title', 'Patient & Queue Breakdown'));
        c2.append(
            makeRow('Total Bookings', String(row.total_bookings || 0)),
            makeRow('Unique Patients', String(row.patients || 0)),
            makeRow('Completed', `${row.completed || 0} (${row.completion_rate || 0}%)`, 'emerald'),
            makeRow('Pending Active', String(row.pending || 0), 'sky'),
            makeRow('Cancelled', `${row.cancelled || 0} (${row.missed_checkin || 0} missed QR)`, (row.cancelled || 0) > 0 ? 'coral' : ''),
            makeRow('Peak 2-Hr Slot', row.peak_slot || '—')
        );

        // Card 3: Outpatient (A) vs Medical Checkup (B)
        const c3 = htmlEl('div', 'admin-inspector-card is-mix');
        c3.append(htmlEl('div', 'ai-card-title', 'Outpatient (A) vs Checkup (B)'));
        const outCnt = Number(row.outpatient || 0);
        const chkCnt = Number(row.medical_checkup || 0);
        const mixTotal = Math.max(1, outCnt + chkCnt);
        const outPct = Math.round((outCnt / mixTotal) * 100);
        const chkPct = outCnt + chkCnt > 0 ? 100 - outPct : 0;

        const bar = htmlEl('div', 'admin-mix-bar');
        const segA = htmlEl('span', 'seg-a');
        segA.style.width = `${outCnt + chkCnt > 0 ? outPct : 0}%`;
        const segB = htmlEl('span', 'seg-b');
        segB.style.width = `${outCnt + chkCnt > 0 ? chkPct : 0}%`;
        bar.append(segA, segB);
        c3.append(
            bar,
            makeRow(`Outpatient A (${outPct}%)`, `${outCnt} visits · ${fmtRM(row.outpatient_revenue)}`, 'rose'),
            makeRow(`Checkup B (${chkPct}%)`, `${chkCnt} visits · ${fmtRM(row.checkup_revenue)}`, 'amber')
        );
        const methodList = Array.isArray(row.payment_methods) ? row.payment_methods : [];
        const pmTitle = htmlEl('div', 'ai-sub-title', 'Payment Banks / Methods');
        c3.append(pmTitle);
        if (!methodList.length) {
            c3.append(htmlEl('div', 'ai-empty', 'No paid transactions in this period.'));
        } else {
            methodList.forEach((m) => {
                c3.append(makeRow(`${m.method} (${m.count})`, fmtRM(m.amount)));
            });
        }

        // Card 4: Doctor Activity Breakdown
        const c4 = htmlEl('div', 'admin-inspector-card is-doc');
        c4.append(htmlEl('div', 'ai-card-title', 'Doctors Active in Period'));
        const docs = Array.isArray(row.doctors) ? row.doctors : [];
        if (!docs.length) {
            c4.append(htmlEl('div', 'ai-empty', 'No doctor activity recorded in this period.'));
        } else {
            docs.forEach((d) => {
                const docRow = htmlEl('div', 'ai-doc-row');
                const left = htmlEl('div', '');
                left.append(
                    htmlEl('strong', '', d.name),
                    htmlEl('small', '', `${d.room} · ${d.visits} visit${d.visits === 1 ? '' : 's'} · ${d.completed} done`)
                );
                docRow.append(left, htmlEl('span', 'ai-doc-amt', fmtRM(d.revenue)));
                c4.append(docRow);
            });
        }

        grid.append(c1, c2, c3, c4);
        inspector.append(grid);
    };

    const updateTooltip = (row, xPx, widthPx, heightPx = 248) => {
        if (!hoverVisible || !row) {
            tooltip.hidden = true;
            return;
        }
        tooltip.hidden = false;
        tooltip.replaceChildren();
        tooltip.append(htmlEl('div', 'act-date', row.date || row.label));

        const items = [
            ['#db2777', 'Collected', fmtRM(row.revenue)],
            ['#f59e0b', 'Expenses', fmtRM(row.expenses)],
            ['#16a34a', 'Net Profit', fmtRM(row.profit)],
            ['#7c3aed', 'Unpaid', `${fmtRM(row.unpaid_amount)} (${row.unpaid_count || 0})`],
            ['#0891b2', 'Completed', `${row.completed || 0} (${row.completion_rate || 0}%)`],
            ['#2563eb', 'Pending / Cancel', `${row.pending || 0} / ${row.cancelled || 0}`],
            ['#dc2626', 'A / B Mix', `${row.outpatient || 0} Out · ${row.medical_checkup || 0} Chk`],
        ];
        items.forEach(([color, label, value]) => {
            const line = htmlEl('div', 'act-row');
            const left = htmlEl('span', 'act-label');
            const dot = htmlEl('i', '');
            dot.style.background = color;
            left.append(dot, document.createTextNode(label));
            line.append(left, htmlEl('strong', '', value));
            tooltip.append(line);
        });

        const tipW = tooltip.offsetWidth || 208;
        const tipH = tooltip.offsetHeight || 160;
        const placeRight = xPx < widthPx * 0.58;
        const leftPos = placeRight
            ? Math.max(8, Math.min(widthPx - tipW - 8, xPx + 14))
            : Math.max(8, Math.min(widthPx - tipW - 8, xPx - tipW - 14));
        const maxTop = Math.max(8, heightPx - tipH - 8);
        tooltip.style.left = `${leftPos}px`;
        tooltip.style.top = `${Math.min(10, maxTop)}px`;
    };

    const render = () => {
        const rows = Array.isArray(seriesData[currentPeriod]) ? seriesData[currentPeriod] : [];
        const isDark = document.documentElement.dataset.theme === 'dark';
        const stageW = Math.round(stage.getBoundingClientRect().width || 900);
        const width = Math.max(360, stageW);
        const height = Math.max(185, Math.round(svg.getBoundingClientRect().height || 248));
        const PAD_L = 66;
        const PAD_R = 44;
        const PAD_T = 22;
        const PAD_B = 30;
        const plotW = Math.max(120, width - PAD_L - PAD_R);
        const plotH = Math.max(90, height - PAD_T - PAD_B);

        const gridStroke = isDark ? 'rgba(244, 180, 210, 0.16)' : 'rgba(180, 120, 150, 0.22)';
        const moneyAxisFill = isDark ? '#e8c7d8' : '#6f4e60';
        const countAxisFill = isDark ? '#67e8f9' : '#0e7490';
        const moneyCapFill = isDark ? '#f9a8d4' : '#9d174d';
        const xLabelFill = isDark ? '#d8b7c9' : '#7a5f6e';
        const xActiveFill = isDark ? '#f472b6' : '#be185d';
        const nodeHollowFill = isDark ? '#23171f' : '#fff';

        svg.setAttribute('viewBox', `0 0 ${width} ${height}`);
        svg.replaceChildren();

        if (!rows.length) {
            svg.append(el('text', { x: width / 2, y: height / 2, 'text-anchor': 'middle', fill: xLabelFill, 'font-size': 13 }, 'No analytics data available for this range yet.'));
            return;
        }

        if (selectedIndex === null || selectedIndex >= rows.length) {
            let best = rows.length - 1;
            for (let i = rows.length - 1; i >= 0; i--) {
                const r = rows[i];
                if ((r.revenue || 0) > 0 || (r.expenses || 0) > 0 || (r.total_bookings || 0) > 0) {
                    best = i;
                    break;
                }
            }
            selectedIndex = best;
        }

        const moneyValues = rows.flatMap((r) => [Number(r.revenue || 0), Number(r.expenses || 0), Number(r.profit || 0), Number(r.unpaid_amount || 0)]);
        const rawMinMoney = Math.min(0, ...moneyValues);
        const rawMaxMoney = Math.max(100, ...moneyValues);
        const padMoney = Math.max(20, (rawMaxMoney - rawMinMoney) * 0.06);
        const minMoney = rawMinMoney < 0 ? rawMinMoney - padMoney * 0.35 : 0;
        const maxMoney = rawMaxMoney + padMoney;
        const moneyRange = Math.max(1, maxMoney - minMoney);

        const maxCount = Math.max(4, Math.ceil(Math.max(...rows.flatMap((r) => [Number(r.completed || 0), Number(r.pending || 0), Number(r.cancelled || 0)])) * 1.1));

        const xAt = (idx) => rows.length === 1 ? PAD_L + plotW / 2 : PAD_L + (idx / (rows.length - 1)) * plotW;
        const yMoney = (v) => PAD_T + ((maxMoney - Number(v || 0)) / moneyRange) * plotH;
        const yCount = (v) => PAD_T + plotH - (Number(v || 0) / maxCount) * plotH;
        const yZero = Math.min(PAD_T + plotH, Math.max(PAD_T, yMoney(0)));

        // Defs gradient for profit area
        const defs = el('defs');
        const grad = el('linearGradient', { id: 'adminProfitFill', x1: '0', y1: '0', x2: '0', y2: '1' });
        grad.append(
            el('stop', { offset: '0%', 'stop-color': '#16a34a', 'stop-opacity': '0.14' }),
            el('stop', { offset: '100%', 'stop-color': '#16a34a', 'stop-opacity': '0.01' })
        );
        defs.append(grad);
        svg.append(defs);

        // Grid + Left axis (RM) + Right axis (Visits)
        const steps = 4;
        for (let i = 0; i <= steps; i++) {
            const frac = i / steps;
            const y = PAD_T + plotH * frac;
            svg.append(el('line', {
                x1: PAD_L, y1: y, x2: width - PAD_R, y2: y,
                stroke: gridStroke, 'stroke-width': 1,
                'stroke-dasharray': i === steps ? 'none' : '3 3',
            }));
            svg.append(el('text', {
                x: PAD_L - 8, y: y + 3.5, 'text-anchor': 'end',
                fill: moneyAxisFill, 'font-size': 10, 'font-weight': 700,
            }, fmtShortRM(maxMoney - moneyRange * frac)));

            svg.append(el('text', {
                x: width - PAD_R + 8, y: y + 3.5, 'text-anchor': 'start',
                fill: countAxisFill, 'font-size': 10, 'font-weight': 700,
            }, String(Math.round(maxCount - maxCount * frac))));
        }

        // Subtle zero reference line when negative profit exists
        if (minMoney < 0) {
            svg.append(el('line', {
                x1: PAD_L, y1: yZero, x2: width - PAD_R, y2: yZero,
                stroke: isDark ? 'rgba(248, 113, 113, 0.35)' : 'rgba(159, 18, 57, 0.28)',
                'stroke-width': 1, 'stroke-dasharray': '2 3',
            }));
        }

        // Axis captions
        svg.append(el('text', { x: 8, y: 13, fill: moneyCapFill, 'font-size': 9, 'font-weight': 800 }, 'MYR'));
        svg.append(el('text', { x: width - 8, y: 13, 'text-anchor': 'end', fill: countAxisFill, 'font-size': 9, 'font-weight': 800 }, 'Visits'));

        // Active vertical highlight column & guide
        const selX = xAt(selectedIndex);
        const colW = rows.length === 1 ? plotW : plotW / (rows.length - 1);
        svg.append(el('rect', {
            x: Math.max(PAD_L, selX - Math.min(18, colW * 0.42)),
            y: PAD_T,
            width: Math.min(36, colW * 0.84),
            height: plotH,
            fill: isDark ? 'rgba(244, 114, 182, 0.1)' : 'rgba(219, 39, 119, 0.06)',
            rx: 4,
        }));
        svg.append(el('line', {
            x1: selX, y1: PAD_T, x2: selX, y2: PAD_T + plotH,
            stroke: isDark ? 'rgba(244, 114, 182, 0.6)' : 'rgba(219, 39, 119, 0.5)', 'stroke-width': 1.5, 'stroke-dasharray': '4 3',
        }));

        // Soft area fill under Net Profit line (lines-only design, no bar boxes)
        if (!isDimmedSeries('profit')) {
            const profitPts = rows.map((r, idx) => `${xAt(idx).toFixed(1)},${yMoney(r.profit).toFixed(1)}`).join(' ');
            svg.append(el('polygon', {
                points: `${xAt(0).toFixed(1)},${yZero.toFixed(1)} ${profitPts} ${xAt(rows.length - 1).toFixed(1)},${yZero.toFixed(1)}`,
                fill: 'url(#adminProfitFill)',
                opacity: isHighlightedSeries('profit') ? 1 : 0.72,
            }));
        }

        // All 7 series rendered as crisp lines only (zero vertical bars/boxes)
        SERIES.forEach((s) => {
            const isDim = isDimmedSeries(s.key);
            const isHi = isHighlightedSeries(s.key);
            const coords = rows.map((r, idx) => [
                xAt(idx),
                s.axis === 'money' ? yMoney(r[s.key]) : yCount(r[s.key]),
            ]);

            if (!isDim) {
                svg.append(el('polyline', {
                    points: coords.map((c) => `${c[0].toFixed(1)},${c[1].toFixed(1)}`).join(' '),
                    fill: 'none',
                    stroke: s.color,
                    'stroke-width': isHi ? 5.5 : 3.6,
                    'stroke-opacity': isHi ? 0.2 : 0.09,
                    'stroke-linejoin': 'round',
                    'stroke-linecap': 'round',
                }));
            }

            const lineAttrs = {
                points: coords.map((c) => `${c[0].toFixed(1)},${c[1].toFixed(1)}`).join(' '),
                fill: 'none',
                stroke: s.color,
                'stroke-width': isHi ? 2.8 : 2,
                'stroke-opacity': isDim ? 0.14 : 1,
                'stroke-linejoin': 'round',
                'stroke-linecap': 'round',
            };
            if (s.dash) lineAttrs['stroke-dasharray'] = s.dash;
            svg.append(el('polyline', lineAttrs));

            coords.forEach(([cx, cy], idx) => {
                const isSel = idx === selectedIndex;
                svg.append(el('circle', {
                    cx: cx.toFixed(1),
                    cy: cy.toFixed(1),
                    r: isSel ? (isDim ? 2.6 : 4.6) : 2.1,
                    fill: isSel ? s.color : nodeHollowFill,
                    stroke: s.color,
                    'stroke-width': isSel ? 2 : 1.5,
                    opacity: isDim ? 0.14 : 1,
                }));
            });
        });

        // X-axis labels
        const interval = currentPeriod === 'day' ? (width < 520 ? 5 : 4) : 1;
        rows.forEach((r, idx) => {
            if (idx % interval === 0 || idx === rows.length - 1 || idx === selectedIndex) {
                svg.append(el('text', {
                    x: xAt(idx), y: height - 9, 'text-anchor': 'middle',
                    fill: idx === selectedIndex ? xActiveFill : xLabelFill,
                    'font-size': idx === selectedIndex ? 10 : 9.5,
                    'font-weight': idx === selectedIndex ? 800 : 600,
                }, r.label));
            }
        });

        // Full-stage pointer/touch scrubbing overlay
        const overlay = el('rect', {
            x: PAD_L, y: PAD_T, width: plotW, height: plotH + PAD_B,
            fill: 'transparent', style: 'cursor:crosshair;touch-action:pan-y;',
        });

        const pickByClientX = (clientX, showTip) => {
            const rect = svg.getBoundingClientRect();
            const relX = ((clientX - rect.left) / Math.max(1, rect.width)) * width;
            const ratio = Math.max(0, Math.min(1, (relX - PAD_L) / Math.max(1, plotW)));
            const nextIdx = rows.length === 1 ? 0 : Math.round(ratio * (rows.length - 1));
            hoverVisible = showTip;
            if (nextIdx !== selectedIndex || showTip) {
                selectedIndex = nextIdx;
                render();
            }
        };

        overlay.addEventListener('pointermove', (e) => {
            if (e.pointerType === 'mouse') pickByClientX(e.clientX, true);
        });
        overlay.addEventListener('pointerdown', (e) => pickByClientX(e.clientX, true));
        overlay.addEventListener('touchstart', (e) => {
            if (e.touches[0]) pickByClientX(e.touches[0].clientX, true);
        }, { passive: true });
        overlay.addEventListener('touchmove', (e) => {
            if (e.touches[0]) pickByClientX(e.touches[0].clientX, true);
        }, { passive: true });
        overlay.addEventListener('mouseleave', () => {
            hoverVisible = false;
            tooltip.hidden = true;
        });
        svg.append(overlay);

        const activeRow = rows[selectedIndex];
        updateInspector(activeRow);
        updateTooltip(activeRow, selX, width, height);
    };

    periodButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            currentPeriod = btn.dataset.period || 'day';
            selectedIndex = null;
            hoverVisible = false;
            periodButtons.forEach((b) => {
                const active = b === btn;
                b.classList.toggle('active', active);
                b.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            render();
        });
    });

    const syncLegendState = () => {
        const filtering = hasFilter();
        if (resetBtn) {
            resetBtn.classList.toggle('is-selected', !filtering);
            resetBtn.setAttribute('aria-pressed', !filtering ? 'true' : 'false');
        }
        legendButtons.forEach((b) => {
            const key = b.dataset.adminSeries;
            const active = selectedSeries.has(key);
            b.classList.toggle('is-selected', active);
            b.classList.toggle('is-dimmed', filtering && !active);
            b.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
    };

    legendButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const key = btn.dataset.adminSeries;
            if (!key) return;
            if (selectedSeries.has(key)) {
                selectedSeries.delete(key);
            } else {
                selectedSeries.add(key);
            }
            syncLegendState();
            render();
        });
    });

    if (resetBtn) {
        resetBtn.addEventListener('click', () => {
            selectedSeries.clear();
            syncLegendState();
            render();
        });
    }

    syncLegendState();

    stage.addEventListener('mouseleave', () => {
        hoverVisible = false;
        tooltip.hidden = true;
    });

    let resizeTimer;
    window.addEventListener('resize', () => {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(render, 120);
    }, { passive: true });

    const themeObserver = new MutationObserver(() => render());
    themeObserver.observe(document.documentElement, { attributes: true, attributeFilter: ['data-theme'] });

    render();
});
