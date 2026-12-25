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
        #screening-edit-drawer { margin-bottom: 10px; border: 1px solid #ead4df; border-radius: 12px; padding: 10px 12px; background: #fff; }
        #screening-edit-drawer .drawer-head { display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 8px; }
        #screening-edit-drawer .drawer-head strong { font-size: 12px; color: #6d2649; }
        #screening-edit-drawer .form-stack { gap: 8px; }
        #screening-edit-drawer .form-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 7px 9px; }
        #screening-edit-drawer .field { display: flex; flex-direction: column; gap: 2px; min-width: 0; }
        #screening-edit-drawer .field label { font-size: 10.5px; font-weight: 700; color: #5b2e46; margin: 0; line-height: 1.2; }
        #screening-edit-drawer :is(input, select) { height: 30px; min-height: 30px; max-height: 30px; padding: 3px 8px; font-size: 11.5px; line-height: 1.2; border: 1px solid #e0bfd0; border-radius: 8px; background: #fff; color: #2b1824; width: 100%; box-sizing: border-box; }
        #screening-edit-drawer .action-bar { margin-top: 6px; gap: 6px; }
        #screening-edit-drawer .btn-compact { height: 30px; min-height: 30px; padding: 0 11px; font-size: 11.5px; border-radius: 999px; display: inline-flex; align-items: center; gap: 4px; }
        #screening-edit-drawer .btn-compact svg { width: 13px; height: 13px; }
        @media (max-width: 767px) {
            .print-page { padding: 8px; }
            .print-toolbar { gap: 6px; margin-bottom: 8px; }
            .print-toolbar-group { gap: 5px; }
            .print-toolbar .btn-compact { padding: 0 10px; font-size: 11.5px; height: 30px; min-height: 30px; }
            .print-toolbar .btn-icon-only { width: 30px; height: 30px; min-width: 30px; min-height: 30px; }
            .print-toolbar .btn svg,
            summary.btn svg { width: 14px; height: 14px; }
            #screening-edit-drawer { padding: 8px 9px !important; }
            #screening-edit-drawer .form-grid { grid-template-columns: repeat(2, minmax(0, 1fr)) !important; gap: 5px 6px !important; }
            #screening-edit-drawer .field label { font-size: 9.8px !important; }
            #screening-edit-drawer :is(input, select) { height: 29px !important; min-height: 29px !important; max-height: 29px !important; font-size: 11px !important; padding: 2px 6px !important; }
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
                        <button class="btn btn-secondary btn-icon-only" type="button" data-toggle-screening-edit aria-expanded="{{ $errors->any() ? 'true' : 'false' }}" title="Edit" aria-label="Edit"><i data-lucide="pencil" aria-hidden="true"></i></button>
                    @elseif (!empty($editScreeningRoute))
                        <a class="btn btn-secondary btn-icon-only" href="{{ $editScreeningRoute }}" title="Edit" aria-label="Edit"><i data-lucide="pencil" aria-hidden="true"></i></a>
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
                <section id="screening-edit-drawer" class="no-print" @if(!$errors->any()) hidden @endif>
                    <div class="drawer-head">
                        <strong>Edit Vital Signs &amp; Normal/Abnormal Status</strong>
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
