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
        #screening-edit-drawer { margin-bottom: 12px; border: 1px solid #e4cad7; border-radius: 12px; padding: 12px 14px; background: #fff; }
        #screening-edit-drawer .drawer-head { display: flex; justify-content: space-between; align-items: center; gap: 8px; margin-bottom: 8px; padding-bottom: 6px; border-bottom: 1px solid #f2dce7; }
        #screening-edit-drawer .drawer-head strong { font-size: 13px; color: #7a214b; }
        #screening-edit-drawer .kv-table-wrap { width: 100%; overflow: hidden; border: 1px solid #e4cad7; border-radius: 10px; background: #fff; }
        #screening-edit-drawer .kv-table { width: 100%; border-collapse: collapse; table-layout: fixed; margin: 0; }
        #screening-edit-drawer .kv-table tr:last-child th,
        #screening-edit-drawer .kv-table tr:last-child td { border-bottom: 0; }
        #screening-edit-drawer .kv-table th { width: 18%; background: #fff6fa; color: #7a3556; font-size: 10.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .035em; text-align: left; padding: 5px 9px; border-bottom: 1px solid #ecd4e0; border-right: 1px solid #f1dce6; vertical-align: middle; line-height: 1.25; }
        #screening-edit-drawer .kv-table td { width: 32%; background: #fff; color: #2b1824; font-size: 12px; font-weight: 600; padding: 4px 8px; border-bottom: 1px solid #ecd4e0; border-right: 1px solid #f3e2eb; vertical-align: middle; }
        #screening-edit-drawer .kv-table td:last-child { border-right: 0; }
        #screening-edit-drawer .kv-table tr.kv-section-row th { width: auto; background: #fdf1f6; color: #6d2649; font-size: 10.8px; font-weight: 800; letter-spacing: .04em; padding: 6px 10px; border-right: 0; border-top: 1px solid #e4cad7; border-bottom: 1px solid #e4cad7; }
        #screening-edit-drawer .kv-table tr.kv-section-row:first-child th { border-top: 0; }
        #screening-edit-drawer .kv-table :is(input, select) { width: 100%; height: 30px; min-height: 30px; max-height: 30px; padding: 3px 8px; font-size: 12px; font-weight: 600; color: #2b1824; border: 1px solid #e0bfd0; border-radius: 7px; background: #fffdfe; box-sizing: border-box; line-height: 1.2; }
        #screening-edit-drawer .kv-table textarea { width: 100%; min-height: 46px; padding: 4px 8px; font-size: 12px; font-weight: 500; color: #2b1824; border: 1px solid #e0bfd0; border-radius: 7px; background: #fffdfe; box-sizing: border-box; line-height: 1.32; resize: vertical; }
        #screening-edit-drawer .kv-table :is(input, select, textarea):focus { outline: none; border-color: #d81b70; box-shadow: 0 0 0 2px rgba(216,27,112,.14); background: #fff; }
        #screening-edit-drawer .kv-table th label { margin: 0; padding: 0; font-size: inherit; font-weight: inherit; color: inherit; cursor: pointer; }
        #screening-edit-drawer .kv-action-bar { display: flex; align-items: center; gap: 7px; flex-wrap: wrap; margin-top: 9px; }
        #screening-edit-drawer .btn-compact { height: 31px; min-height: 31px; padding: 0 13px; font-size: 12px; border-radius: 999px; display: inline-flex; align-items: center; gap: 5px; }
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
            #screening-edit-drawer .kv-table,
            #screening-edit-drawer .kv-table tbody { display: block; width: 100%; }
            #screening-edit-drawer .kv-table tr { display: grid; grid-template-columns: minmax(98px, 38%) minmax(0, 1fr); width: 100%; }
            #screening-edit-drawer .kv-table tr.kv-section-row { grid-template-columns: 1fr; }
            #screening-edit-drawer .kv-table th,
            #screening-edit-drawer .kv-table td { display: flex; align-items: center; width: auto; padding: 4px 7px; font-size: 11px; border-right: 0; border-bottom: 1px solid #ecd4e0; }
            #screening-edit-drawer .kv-table th { border-right: 1px solid #f1dce6; font-size: 9.8px; }
            #screening-edit-drawer .kv-table tr.kv-section-row th { border-right: 0; font-size: 10px; }
            #screening-edit-drawer .kv-table td[colspan="3"] { grid-column: 2; }
            #screening-edit-drawer .kv-table :is(input, select) { height: 29px !important; min-height: 29px !important; max-height: 29px !important; font-size: 11px !important; padding: 2px 6px !important; }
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
                    @if (!empty($single) && empty($download) && (!empty($reportUpdateRoute) || !empty($screeningUpdateRoute)) && $appointments->isNotEmpty())
                        <button class="btn btn-secondary btn-icon-only" type="button" data-toggle-screening-edit aria-expanded="{{ $errors->any() ? 'true' : 'false' }}" title="Edit" aria-label="Edit"><i data-lucide="pencil" aria-hidden="true"></i></button>
                    @elseif (!empty($editScreeningRoute))
                        <a class="btn btn-secondary btn-icon-only" href="{{ $editScreeningRoute }}" title="Edit" aria-label="Edit"><i data-lucide="pencil" aria-hidden="true"></i></a>
                    @endif
                </div>
                <div class="print-toolbar-group" data-report-export-actions>
                    @if (!empty($downloadRoute))
                        <a class="btn btn-secondary btn-icon-only" href="{{ $downloadRoute }}" download data-no-loader title="Download PDF" aria-label="Download PDF"><i data-lucide="download" aria-hidden="true"></i></a>
                    @endif
                    <button class="btn btn-primary btn-icon-only" type="button" onclick="window.print()" title="Print Report" aria-label="Print Report"><i data-lucide="printer" aria-hidden="true"></i></button>
                </div>
            </div>

            @if (!empty($single) && empty($download) && (!empty($reportUpdateRoute) || !empty($screeningUpdateRoute)) && $appointments->isNotEmpty())
                <section id="screening-edit-drawer" class="no-print" @if(!$errors->any()) hidden @endif>
                    <div class="drawer-head">
                        <strong>{{ !empty($reportUpdateRoute) ? 'Edit Complete Clinical Report & Invoice' : 'Edit Vital Signs & Normal/Abnormal Status' }}</strong>
                    </div>
                    @if (!empty($reportUpdateRoute))
                        @include('admin.reports.partials.report-edit-form', [
                            'appointment' => $appointments->first(),
                            'actionUrl' => $reportUpdateRoute,
                            'doctors' => $doctors ?? collect(),
                            'slotWindows' => $slotWindows ?? \App\Support\ClinicHours::SLOT_WINDOWS,
                        ])
                    @else
                        @include('partials.screening-edit-form', [
                            'appointment' => $appointments->first(),
                            'actionUrl' => $screeningUpdateRoute,
                        ])
                    @endif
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
            @if (!empty($single) && empty($download) && (!empty($reportUpdateRoute) || !empty($screeningUpdateRoute)) && $appointments->isNotEmpty())
                const drawer = document.getElementById('screening-edit-drawer');
                const toggle = document.querySelector('[data-toggle-screening-edit]');
                const exportGroup = document.querySelector('[data-report-export-actions]');
                const reportSheets = Array.from(document.querySelectorAll('.report-sheet.print-report'));
                if (drawer && toggle) {
                    const setEditMode = (isOpen) => {
                        drawer.hidden = !isOpen;
                        toggle.hidden = isOpen;
                        toggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                        if (exportGroup) exportGroup.hidden = isOpen;
                        reportSheets.forEach((sheet) => { sheet.hidden = isOpen; });
                    };
                    setEditMode(!drawer.hidden);
                    toggle.addEventListener('click', () => setEditMode(true));
                    drawer.querySelectorAll('[data-cancel-screening-edit]').forEach((btn) => {
                        btn.addEventListener('click', () => setEditMode(false));
                    });
                }
            @endif
        });
    </script>
</body>
</html>
