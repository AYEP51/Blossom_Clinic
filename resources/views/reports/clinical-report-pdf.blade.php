<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Blossom Clinic · Clinical Report &amp; Invoice</title>
    <style>
        @page { size: A4 portrait; margin: 10mm; }
        * { box-sizing: border-box; }
        body { margin: 0; padding: 0; background: #ffffff; color: #2b1824; font-family: DejaVu Sans, sans-serif; font-size: 10.5px; line-height: 1.4; }
        .print-report { page-break-inside: avoid; border: 1px solid #ead4df; border-radius: 10px; padding: 12px; background: #ffffff; margin-bottom: 12px; }
        .print-report:last-child { page-break-after: auto; }
        .report-table-box { width: 100%; margin-bottom: 8px; }
        table.data-table { width: 100%; border-collapse: collapse; table-layout: auto; }
        table.data-table th,
        table.data-table td { border: 1px solid #e4cad7; padding: 5px 7px; font-size: 9.8px; text-align: left; vertical-align: top; word-wrap: break-word; }
        table.data-table th { background: #fdf1f6; color: #6d2649; font-weight: bold; }
        .layout-table { width: 100%; border-collapse: collapse; }
        .layout-table td { border: 0; padding: 0; vertical-align: top; }
        .report-header-wrap { border-bottom: 2px solid #f4d7e5; padding-bottom: 8px; margin-bottom: 8px; }
        .report-sign-wrap { border-top: 1px dashed #dfbfd0; padding-top: 8px; margin-top: 6px; }
        .status-pill { display: inline-block; padding: 2px 7px; border-radius: 999px; font-size: 8.6px; font-weight: bold; border: 1px solid #e2c5d4; background: #fff6fa; color: #7a214b; }
        .status-pill.success { background: #ecfdf5; border-color: #86efac; color: #166534; }
        .status-pill.warning { background: #fffbeb; border-color: #fcd34d; color: #92400e; }
        .status-pill.danger { background: #fff1f2; border-color: #fda4af; color: #be123c; }
        .muted { color: #6c5361; }
    </style>
</head>
<body>
    @foreach ($appointments as $appointment)
        @include('reports.clinical-report', [
            'appointment' => $appointment,
            'viewerRole' => $viewerRole ?? 'admin',
            'isPdf' => true,
            'logoDataUri' => $logoDataUri ?? null,
        ])
    @endforeach
</body>
</html>
