<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Blossom Clinic · Clinical Report &amp; Invoice</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; padding: 0; background: #ffffff; color: #2b1824; font-family: Helvetica, Arial, sans-serif; }
    </style>
    @include('reports.partials.report-styles', ['isPdf' => true])
</head>
<body>
    @foreach ($appointments as $appointment)
        @include('reports.clinical-report', [
            'appointment' => $appointment,
            'viewerRole' => $viewerRole ?? 'admin',
            'isPdf' => true,
            'logoDataUri' => $logoDataUri ?? null,
            'sealDataUri' => $sealDataUri ?? null,
            'isMultiSheet' => $appointments->count() > 1,
        ])
    @endforeach
</body>
</html>
