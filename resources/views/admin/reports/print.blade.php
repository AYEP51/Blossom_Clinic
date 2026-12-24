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
        .print-toolbar { display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 10px; flex-wrap: nowrap; }
        .print-toolbar-group { display: inline-flex; align-items: center; gap: 6px; flex-wrap: nowrap; }
        .print-toolbar .btn-compact { height: 32px; min-height: 32px; padding: 0 12px; font-size: 12.5px; gap: 5px; border-radius: 999px; display: inline-flex; align-items: center; white-space: nowrap; }
        .print-toolbar .btn-icon-only { width: 32px; height: 32px; min-width: 32px; min-height: 32px; padding: 0; border-radius: 999px; display: inline-flex; align-items: center; justify-content: center; gap: 0; }
        .print-toolbar .btn-icon-only svg { width: 15px; height: 15px; }
        @media (max-width: 767px) {
            .print-page { padding: 10px; }
            .print-toolbar { gap: 6px; margin-bottom: 8px; }
            .print-toolbar-group { gap: 5px; }
            .print-toolbar .btn-compact { padding: 0 10px; font-size: 12px; height: 30px; min-height: 30px; }
            .print-toolbar .btn-icon-only { width: 30px; height: 30px; min-width: 30px; min-height: 30px; }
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
                <div class="print-toolbar-group">
                    <a class="btn btn-secondary btn-compact" href="{{ $backRoute ?? route('admin.reports.index') }}"><i data-lucide="arrow-left" aria-hidden="true"></i> Back</a>
                    @if (!empty($single) && empty($download) && !empty($screeningUpdateRoute) && $appointments->isNotEmpty())
                        <button class="btn btn-secondary btn-compact" type="button" data-toggle-screening-edit aria-expanded="{{ $errors->any() ? 'true' : 'false' }}"><i data-lucide="pencil" aria-hidden="true"></i> Edit</button>
                    @elseif (!empty($editScreeningRoute))
                        <a class="btn btn-secondary btn-compact" href="{{ $editScreeningRoute }}"><i data-lucide="pencil" aria-hidden="true"></i> Edit</a>
                    @endif
                </div>
                <div class="print-toolbar-group">
                    @if (!empty($downloadRoute))
                        <a class="btn btn-secondary btn-icon-only" href="{{ $downloadRoute }}" download data-no-loader title="Download PDF" aria-label="Download PDF"><i data-lucide="download" aria-hidden="true"></i></a>
                    @endif
                    <button class="btn btn-primary btn-icon-only" type="button" onclick="window.print()" title="Print Report" aria-label="Print Report"><i data-lucide="printer" aria-hidden="true"></i></button>
                </div>
            </div>

            @if (!empty($single) && empty($download) && !empty($screeningUpdateRoute) && $appointments->isNotEmpty())
                <section id="screening-edit-drawer" class="no-print" style="margin-bottom:12px;border:1px solid #ead4df;border-radius:14px;padding:12px 14px;background:#fff;" @if(!$errors->any()) hidden @endif>
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:10px;">
                        <strong style="font-size:13px;color:#6d2649;">Edit Vital Signs &amp; Normal/Abnormal Status</strong>
                        <button class="btn btn-secondary btn-compact" type="button" data-cancel-screening-edit><i data-lucide="x" aria-hidden="true"></i> Cancel</button>
                    </div>
                    @include('partials.screening-edit-form', [
                        'appointment' => $appointments->first(),
                        'actionUrl' => $screeningUpdateRoute,
                    ])
                </section>
            @endif
        @endempty

        @foreach ($appointments as $appointment)
            @include('reports.clinical-report', [
                'appointment' => $appointment,
                'viewerRole' => $viewerRole ?? 'admin',
                'isMultiSheet' => $appointments->count() > 1,
            ])
        @endforeach
    </main>
    <script src="{{ asset('vendor/lucide/lucide.min.js') }}" defer></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            window.lucide && window.lucide.createIcons();
            const drawer = document.getElementById('screening-edit-drawer');
            const toggle = document.querySelector('[data-toggle-screening-edit]');
            if (drawer && toggle) {
                toggle.addEventListener('click', () => {
                    const willOpen = drawer.hidden;
                    drawer.hidden = !willOpen;
                    toggle.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
                });
                drawer.querySelectorAll('[data-cancel-screening-edit]').forEach((btn) => {
                    btn.addEventListener('click', () => {
                        drawer.hidden = true;
                        toggle.setAttribute('aria-expanded', 'false');
                    });
                });
            }
        });
    </script>
</body>
</html>
