<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Blossom Clinic · Clinical Report &amp; Invoice</title>
    <link rel="stylesheet" href="{{ asset('css/blossom.css') }}">
    <style>
        @page { size: A4 portrait; margin: 10mm; }
        body { background: #fdf6f9; color: #2b1824; font-family: system-ui, -apple-system, Segoe UI, sans-serif; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .print-page { width: min(100%, 960px); margin: 0 auto; padding: 20px; }
        .print-toolbar { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 16px; flex-wrap: wrap; }
        .print-toolbar-group { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        .print-report { break-inside: avoid; page-break-inside: avoid; margin-bottom: 16px; background: #fff; }
        .report-table-box { width: 100%; overflow: visible; }
        .print-report table.data-table { width: 100%; border-collapse: collapse; table-layout: auto; }
        .print-report table.data-table th,
        .print-report table.data-table td { border: 1px solid #e4cad7; padding: 6px 9px; font-size: 12px; text-align: left; vertical-align: top; }
        .print-report table.data-table th { background: #fdf1f6; color: #6d2649; font-weight: 700; }
        .layout-table { width: 100%; border-collapse: collapse; }
        .layout-table td { border: 0; padding: 0; vertical-align: top; }
        .status-pill { display: inline-block; padding: 3px 9px; border-radius: 999px; font-size: 11px; font-weight: 700; border: 1px solid #e2c5d4; background: #fff6fa; color: #7a214b; }
        .status-pill.success { background: #ecfdf5; border-color: #86efac; color: #166534; }
        .status-pill.warning { background: #fffbeb; border-color: #fcd34d; color: #92400e; }
        .status-pill.danger { background: #fff1f2; border-color: #fda4af; color: #be123c; }
        @media print {
            body { background: #fff !important; }
            .print-toolbar { display: none !important; }
            .print-page { width: 100%; padding: 0; }
            .print-report { page-break-after: always; }
            .print-report:last-child { page-break-after: auto; }
        }
    </style>
</head>
<body>
    <main class="print-page">
        @empty($download)
            <div class="print-toolbar no-print">
                <a class="btn btn-secondary" href="{{ $backRoute ?? route('admin.reports.index') }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
                <div class="print-toolbar-group">
                    @if (!empty($editScreeningRoute))
                        <a class="btn btn-secondary" href="{{ $editScreeningRoute }}"><i data-lucide="file-pen-line" aria-hidden="true"></i> Edit Screening</a>
                    @endif
                    @if (!empty($downloadRoute))
                        <a class="btn btn-secondary" href="{{ $downloadRoute }}"><i data-lucide="file-down" aria-hidden="true"></i> Download PDF</a>
                    @endif
                    <button class="btn btn-primary" type="button" onclick="window.print()"><i data-lucide="printer" aria-hidden="true"></i> Print {{ $single ? 'Report' : 'All Reports' }}</button>
                </div>
            </div>
        @endempty

        @foreach ($appointments as $appointment)
            @include('reports.clinical-report', ['appointment' => $appointment, 'viewerRole' => $viewerRole ?? 'admin'])
        @endforeach
    </main>
    <script src="{{ asset('vendor/lucide/lucide.min.js') }}"></script>
    <script>window.lucide && window.lucide.createIcons();</script>
</body>
</html>
