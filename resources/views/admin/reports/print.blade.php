<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Blossom Clinic Report</title>
    <link rel="stylesheet" href="{{ asset('css/blossom.css') }}">
    <style>
        body { background: #fff; }
        .print-page { width: min(100%, 920px); margin: 0 auto; padding: 24px; }
        .print-toolbar { display: flex; justify-content: space-between; gap: 12px; margin-bottom: 18px; }
        .print-report { break-inside: avoid; page-break-inside: avoid; margin-bottom: 18px; }
        @media print {
            .print-toolbar { display: none; }
            .print-page { width: 100%; padding: 0; }
            .print-report { page-break-after: always; }
            .print-report:last-child { page-break-after: auto; }
        }
    </style>
</head>
<body>
    <main class="print-page">
        @empty($download)
            <div class="print-toolbar">
                <a class="btn btn-secondary" href="{{ $backRoute ?? route('admin.reports.index') }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
                <button class="btn btn-primary" onclick="window.print()">Print {{ $single ? 'Report' : 'All Reports' }}</button>
            </div>
        @endempty

        @foreach ($appointments as $appointment)
            @include('reports.clinical-report', ['appointment' => $appointment, 'viewerRole' => $viewerRole ?? 'admin'])
        @endforeach
    </main>
</body>
</html>
