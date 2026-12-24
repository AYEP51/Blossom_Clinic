<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Blossom Clinic · Clinical Report &amp; Invoice</title>
    <link rel="stylesheet" href="{{ asset('css/blossom.css') }}">
    <style>
        body { background: #fdf6f9; color: #2b1824; font-family: system-ui, -apple-system, 'Segoe UI', Arial, sans-serif; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .print-page { width: 100%; max-width: 960px; margin: 0 auto; padding: 18px; }
        .print-toolbar { display: flex; justify-content: space-between; align-items: center; gap: 10px; margin-bottom: 12px; flex-wrap: wrap; }
        .print-toolbar-group { display: flex; align-items: center; gap: 8px; flex-wrap: wrap; }
        @media (max-width: 767px) {
            .print-page { padding: 10px; }
            .print-toolbar { gap: 6px; margin-bottom: 8px; }
            .print-toolbar-group { gap: 6px; }
            .print-toolbar .btn,
            summary.btn { padding: 6px 11px; font-size: 12px; gap: 5px; border-radius: 999px; min-height: 32px; }
            .print-toolbar .btn svg,
            summary.btn svg { width: 14px; height: 14px; }
        }
        @media print {
            body { background: #ffffff !important; }
            .print-toolbar, .no-print { display: none !important; }
            .print-page { max-width: 100%; padding: 0; }
        }
    </style>
    @include('reports.partials.report-styles', ['isPdf' => false])
</head>
<body>
    <main class="print-page">
        @empty($download)
            @if (session('status'))
                <div class="no-print" style="margin-bottom:12px;padding:10px 14px;border-radius:12px;border:1px solid #86efac;background:#ecfdf5;color:#166534;font-size:13px;font-weight:600;">
                    {{ session('status') }}
                </div>
            @endif
            @if ($errors->any())
                <div class="no-print" style="margin-bottom:12px;padding:10px 14px;border-radius:12px;border:1px solid #fda4af;background:#fff1f2;color:#be123c;font-size:13px;">
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif
            <div class="print-toolbar no-print">
                <a class="btn btn-secondary" href="{{ $backRoute ?? route('admin.reports.index') }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
                <div class="print-toolbar-group">
                    @if (!empty($editScreeningRoute))
                        <a class="btn btn-secondary" href="{{ $editScreeningRoute }}"><i data-lucide="file-pen-line" aria-hidden="true"></i> Edit Screening</a>
                    @endif
                    @if (!empty($downloadRoute))
                        <a class="btn btn-secondary" href="{{ $downloadRoute }}" download data-no-loader><i data-lucide="file-down" aria-hidden="true"></i> Download PDF</a>
                    @endif
                    <button class="btn btn-primary" type="button" onclick="window.print()"><i data-lucide="printer" aria-hidden="true"></i> Print {{ $single ? 'Report' : 'All Reports' }}</button>
                </div>
            </div>
        @endempty

        @foreach ($appointments as $appointment)
            @include('reports.clinical-report', [
                'appointment' => $appointment,
                'viewerRole' => $viewerRole ?? 'admin',
                'isMultiSheet' => $appointments->count() > 1,
            ])
        @endforeach

        @if (!empty($single) && empty($download) && !empty($screeningUpdateRoute) && $appointments->isNotEmpty())
            <section class="no-print" style="margin-top:16px;border:1px solid #ead4df;border-radius:14px;padding:14px 16px;background:#fff;">
                <details @if($errors->any()) open @endif>
                    <summary class="btn btn-secondary btn-small" style="display:inline-flex;cursor:pointer;list-style:none;">
                        <i data-lucide="file-pen-line" aria-hidden="true"></i> Edit Vital Signs &amp; Normal/Abnormal Status
                    </summary>
                    <div style="margin-top:12px;">
                        @include('partials.screening-edit-form', [
                            'appointment' => $appointments->first(),
                            'actionUrl' => $screeningUpdateRoute,
                        ])
                    </div>
                </details>
            </section>
        @endif
    </main>
    <script src="{{ asset('vendor/lucide/lucide.min.js') }}" defer></script>
    <script>document.addEventListener('DOMContentLoaded', () => window.lucide && window.lucide.createIcons());</script>
</body>
</html>
