document.addEventListener('DOMContentLoaded', () => {
    const dataEl = document.getElementById('doctor-analytics-data');
    const root = document.querySelector('[data-doctor-chart]');
    if (!dataEl || !root) return;

    let seriesData;
    try {
        seriesData = JSON.parse(dataEl.textContent || '{}');
    } catch (_) {
        return;
    }

    const svg = root.querySelector('.doc-chart-svg');
    const readout = root.querySelector('[data-doc-readout]');
    const periodButtons = Array.from(root.querySelectorAll('[data-doc-period]'));
    const legendButtons = Array.from(root.querySelectorAll('[data-doc-series]'));
    const resetBtn = root.querySelector('[data-doc-series-reset]');
    if (!svg || !readout) return;

    const SERIES = [
        { key: 'profit', label: 'Profit (RM)', color: '#10b981', axis: 'profit' },
        { key: 'completed', label: 'Completed', color: '#e11d74', axis: 'count' },
        { key: 'pending', label: 'Pending', color: '#0284c7', axis: 'count' },
        { key: 'unpaid', label: 'Unpaid', color: '#f59e0b', axis: 'count' },
        { key: 'cancelled', label: 'Cancelled', color: '#ef4444', axis: 'count' },
    ];

    const W = 760;
    const H = 192;
    const PAD_L = 36;
    const PAD_R = 54;
    const PAD_T = 16;
    const PAD_B = 28;
    const plotW = W - PAD_L - PAD_R;
    const plotH = H - PAD_T - PAD_B;
    const NS = 'http://www.w3.org/2000/svg';

    let currentPeriod = 'day';
    const selectedSeries = new Set();
    let selectedIndex = null;

    const hasFilter = () => selectedSeries.size > 0;
    const isDimmedSeries = (key) => hasFilter() && !selectedSeries.has(key);
    const isHighlightedSeries = (key) => hasFilter() && selectedSeries.has(key);

    const el = (tag, attrs = {}, text = null) => {
        const node = document.createElementNS(NS, tag);
        Object.entries(attrs).forEach(([k, v]) => node.setAttribute(k, String(v)));
        if (text !== null) node.textContent = text;
        return node;
    };

    const fmtRM = (val) => 'RM ' + Number(val || 0).toLocaleString('en-MY', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });

    const updateReadout = (point) => {
        if (!point) return;
        readout.replaceChildren();
        const dateEl = document.createElement('span');
        dateEl.className = 'doc-readout-date';
        dateEl.textContent = point.full_label || point.label;
        readout.append(dateEl);

        const chips = [
            ['profit', 'is-profit', `Profit: ${fmtRM(point.profit)}`],
            ['completed', 'is-completed', `Completed: ${point.completed}`],
            ['pending', 'is-pending', `Pending: ${point.pending}`],
            ['unpaid', 'is-unpaid', `Unpaid: ${point.unpaid}`],
            ['cancelled', 'is-cancelled', `Cancelled: ${point.cancelled}`],
        ];
        chips.forEach(([key, cls, text]) => {
            const chip = document.createElement('span');
            chip.className = `doc-readout-chip ${cls}${isDimmedSeries(key) ? ' is-dimmed' : ''}`;
            chip.textContent = text;
            readout.append(chip);
        });
    };

    const render = () => {
        const points = Array.isArray(seriesData[currentPeriod]) ? seriesData[currentPeriod] : [];
        if (!points.length) {
            svg.replaceChildren(el('text', { x: W / 2, y: H / 2, 'text-anchor': 'middle', fill: '#8a6d7c', 'font-size': 12 }, 'No trend data available yet.'));
            return;
        }

        if (selectedIndex === null || selectedIndex >= points.length) {
            let latestActive = points.length - 1;
            for (let i = points.length - 1; i >= 0; i--) {
                const p = points[i];
                if ((p.profit || 0) > 0 || (p.completed || 0) > 0 || (p.pending || 0) > 0 || (p.unpaid || 0) > 0 || (p.cancelled || 0) > 0) {
                    latestActive = i;
                    break;
                }
            }
            selectedIndex = latestActive;
        }

        const maxCount = Math.max(4, ...points.flatMap((p) => [p.completed || 0, p.pending || 0, p.unpaid || 0, p.cancelled || 0]));
        const maxProfit = Math.max(100, ...points.map((p) => p.profit || 0));

        const xAt = (idx) => points.length === 1 ? PAD_L + plotW / 2 : PAD_L + (idx / (points.length - 1)) * plotW;
        const yCount = (val) => PAD_T + plotH - ((val || 0) / maxCount) * plotH;
        const yProfit = (val) => PAD_T + plotH - ((val || 0) / maxProfit) * plotH;

        svg.setAttribute('viewBox', `0 0 ${W} ${H}`);
        svg.replaceChildren();

        // Subtle horizontal grid + dual Y axis labels (count left, RM profit right)
        const steps = 4;
        for (let i = 0; i <= steps; i++) {
            const y = PAD_T + (plotH / steps) * i;
            svg.append(el('line', {
                x1: PAD_L, y1: y, x2: W - PAD_R, y2: y,
                stroke: 'rgba(180, 120, 150, 0.22)', 'stroke-width': 1,
                'stroke-dasharray': i === steps ? 'none' : '3 3',
            }));
            const cVal = Math.round(maxCount - (maxCount / steps) * i);
            svg.append(el('text', {
                x: PAD_L - 7, y: y + 3, 'text-anchor': 'end',
                fill: '#8b6e7d', 'font-size': 9.5, 'font-weight': 600,
            }, String(cVal)));

            const pVal = Math.round(maxProfit - (maxProfit / steps) * i);
            svg.append(el('text', {
                x: W - PAD_R + 7, y: y + 3, 'text-anchor': 'start',
                fill: '#059669', 'font-size': 9.5, 'font-weight': 700,
            }, pVal >= 1000 ? `${(pVal / 1000).toFixed(1)}k` : `${pVal}`));
        }

        // X-axis labels
        const labelStep = points.length > 10 ? 2 : 1;
        points.forEach((p, idx) => {
            if (idx % labelStep === 0 || idx === points.length - 1 || idx === selectedIndex) {
                svg.append(el('text', {
                    x: xAt(idx), y: H - 8, 'text-anchor': 'middle',
                    fill: idx === selectedIndex ? '#be185d' : '#7a5f6e',
                    'font-size': idx === selectedIndex ? 10 : 9.5,
                    'font-weight': idx === selectedIndex ? 800 : 600,
                }, p.label));
            }
        });

        // Selected vertical highlight guide
        const selX = xAt(selectedIndex);
        svg.append(el('line', {
            x1: selX, y1: PAD_T, x2: selX, y2: PAD_T + plotH,
            stroke: 'rgba(212, 28, 107, 0.35)', 'stroke-width': 1.5, 'stroke-dasharray': '4 3',
        }));

        // Straight-line series polylines & data nodes
        SERIES.forEach((s) => {
            const isDimmed = isDimmedSeries(s.key);
            const isHighlighted = isHighlightedSeries(s.key);
            const coords = points.map((p, idx) => [
                xAt(idx),
                s.axis === 'profit' ? yProfit(p[s.key]) : yCount(p[s.key]),
            ]);

            if (!isDimmed) {
                svg.append(el('polyline', {
                    points: coords.map((c) => `${c[0].toFixed(1)},${c[1].toFixed(1)}`).join(' '),
                    fill: 'none',
                    stroke: s.color,
                    'stroke-width': isHighlighted ? 5.5 : 4,
                    'stroke-opacity': isHighlighted ? 0.2 : 0.1,
                    'stroke-linejoin': 'round',
                    'stroke-linecap': 'round',
                }));
            }

            svg.append(el('polyline', {
                points: coords.map((c) => `${c[0].toFixed(1)},${c[1].toFixed(1)}`).join(' '),
                fill: 'none',
                stroke: s.color,
                'stroke-width': isHighlighted ? 2.8 : 2,
                'stroke-opacity': isDimmed ? 0.14 : 1,
                'stroke-linejoin': 'round',
                'stroke-linecap': 'round',
            }));

            coords.forEach(([cx, cy], idx) => {
                const isSel = idx === selectedIndex;
                svg.append(el('circle', {
                    cx: cx.toFixed(1),
                    cy: cy.toFixed(1),
                    r: isSel ? (isDimmed ? 3 : 4.8) : 2.3,
                    fill: isSel ? s.color : '#fff',
                    stroke: s.color,
                    'stroke-width': isSel ? 2 : 1.6,
                    opacity: isDimmed ? 0.14 : 1,
                }));
            });
        });

        // Interactive hover/click hit strips
        const colW = points.length === 1 ? plotW : plotW / (points.length - 1);
        points.forEach((p, idx) => {
            const hx = Math.max(PAD_L, xAt(idx) - colW / 2);
            const hw = Math.min(colW, W - PAD_R - hx);
            const hit = el('rect', {
                x: hx, y: PAD_T, width: Math.max(12, hw), height: plotH + PAD_B,
                fill: 'transparent', style: 'cursor:pointer',
            });
            hit.addEventListener('mouseenter', () => {
                selectedIndex = idx;
                render();
            });
            hit.addEventListener('click', () => {
                selectedIndex = idx;
                render();
            });
            svg.append(hit);
        });

        updateReadout(points[selectedIndex]);
    };

    periodButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            currentPeriod = btn.dataset.docPeriod || 'day';
            selectedIndex = null;
            periodButtons.forEach((b) => {
                const active = b === btn;
                b.classList.toggle('is-active', active);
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
            const key = b.dataset.docSeries;
            const active = selectedSeries.has(key);
            b.classList.toggle('is-selected', active);
            b.classList.toggle('is-dimmed', filtering && !active);
            b.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
    };

    legendButtons.forEach((btn) => {
        btn.addEventListener('click', () => {
            const key = btn.dataset.docSeries;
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
    render();
});
