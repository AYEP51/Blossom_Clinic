<style>
    @page { size: A4 portrait; margin: 8mm; }

    .report-sheet.print-report * {
        box-sizing: border-box;
    }

    .report-sheet.print-report:last-child {
        margin-bottom: 0;
        page-break-after: auto;
        break-after: auto;
    }

    .report-sheet.print-report.is-multi-sheet {
        page-break-after: always;
        break-after: page;
    }

    .report-sheet.print-report .report-header-wrap {
        border-bottom: 1.5px solid #f2cde0;
        break-inside: avoid;
        page-break-inside: avoid;
    }

    .report-sheet.print-report table.layout-table {
        width: 100%;
        border-collapse: collapse;
        border: 0;
        margin: 0;
    }

    .report-sheet.print-report table.layout-table td {
        border: 0 !important;
        padding: 0 !important;
        background: transparent !important;
        vertical-align: middle;
    }

    .report-sheet.print-report table.data-table {
        width: 100%;
        border-collapse: collapse;
        table-layout: auto;
        margin: 0;
    }

    .report-sheet.print-report table.data-table tr {
        break-inside: avoid;
        page-break-inside: avoid;
    }

    .report-sheet.print-report .status-pill {
        display: inline-block;
        border-radius: 999px;
        font-weight: 700;
        line-height: 1.2;
        border: 1px solid #e2c5d4;
        background: #fff6fa;
        color: #7a214b;
        white-space: nowrap;
        margin: 1px 0;
    }

    .report-sheet.print-report .status-pill.success {
        background: #ecfdf5;
        border-color: #86efac;
        color: #166534;
    }

    .report-sheet.print-report .status-pill.warning {
        background: #fffbeb;
        border-color: #fcd34d;
        color: #92400e;
    }

    .report-sheet.print-report .status-pill.danger {
        background: #fff1f2;
        border-color: #fda4af;
        color: #be123c;
    }

    .report-sheet.print-report .report-badge-stack {
        display: block;
        line-height: 1.25;
    }

    .report-sheet.print-report .report-sign-wrap {
        border-top: 1px dashed #dfbfd0;
        break-inside: avoid;
        page-break-inside: avoid;
    }

    .report-sheet.print-report .muted {
        color: #6c5361;
    }

    @if ($isPdf ?? false)
        .report-sheet.print-report {
            width: 100%;
            background: #ffffff;
            color: #2b1824;
            border: 1px solid #e4cad7;
            border-radius: 10px;
            padding: 12px 14px;
            font-family: Helvetica, Arial, sans-serif;
            font-size: 9.5px;
            line-height: 1.32;
            margin: 0 0 12px;
        }
        .report-sheet.print-report .report-header-wrap { padding-bottom: 6px; margin-bottom: 7px; }
        .report-sheet.print-report .report-logo-img { width: 48px; height: 48px; display: block; object-fit: contain; }
        .report-sheet.print-report .report-title { margin: 0; color: #7a214b; font-size: 13px; line-height: 1.2; font-weight: 700; }
        .report-sheet.print-report .report-subtitle { margin: 2px 0 0; font-size: 8.6px; line-height: 1.25; color: #6c5361; }
        .report-sheet.print-report .report-meta { font-size: 8.8px; line-height: 1.35; text-align: right; }
        .report-sheet.print-report .report-table-box { width: 100%; margin-bottom: 6px; overflow: visible; }
        .report-sheet.print-report table.data-table th,
        .report-sheet.print-report table.data-table td {
            border: 1px solid #e4cad7;
            padding: 3.5px 6px;
            font-size: 9px;
            line-height: 1.28;
            text-align: left;
            vertical-align: middle;
            word-wrap: break-word;
            white-space: normal;
        }
        .report-sheet.print-report table.data-table th {
            background: #fdf1f6;
            color: #6d2649;
            font-weight: 700;
            font-size: 8.6px;
        }
        .report-sheet.print-report .status-pill { padding: 1.5px 6px; font-size: 8px; }
        .report-sheet.print-report .report-sign-wrap { padding-top: 6px; margin-top: 6px; }
        .report-sheet.print-report .report-sign-meta { font-size: 8.4px; color: #6c5361; line-height: 1.3; }
        .report-sheet.print-report .report-seal-img { width: 40px; height: 40px; display: block; }
        .report-sheet.print-report .report-seal-copy { font-size: 8.2px; line-height: 1.28; text-align: left; }
    @else
        /* Comfortable, crystal-clear Screen View sizing */
        .report-view-frame {
            width: 100%;
            max-width: 960px;
            margin: 0 auto;
        }
        .report-sheet.print-report {
            width: 100%;
            background: #ffffff;
            color: #2b1824;
            border: 1px solid #e4cad7;
            border-radius: 14px;
            padding: 18px 20px;
            font-family: system-ui, -apple-system, 'Segoe UI', Arial, sans-serif;
            font-size: 13px;
            line-height: 1.45;
            margin: 0 0 16px;
        }
        .report-sheet.print-report .report-header-wrap { padding-bottom: 10px; margin-bottom: 12px; }
        .report-sheet.print-report .report-logo-cell { width: 64px; padding-right: 10px !important; }
        .report-sheet.print-report .report-logo-img { width: 54px; height: 54px; display: block; object-fit: contain; }
        .report-sheet.print-report .report-title { margin: 0; color: #7a214b; font-size: 18px; line-height: 1.25; font-weight: 700; }
        .report-sheet.print-report .report-subtitle { margin: 3px 0 0; font-size: 12.5px; line-height: 1.35; color: #6c5361; }
        .report-sheet.print-report .report-meta { font-size: 12.5px; line-height: 1.45; text-align: right; }
        .report-sheet.print-report .report-table-box { width: 100%; margin-bottom: 11px; overflow: visible; }
        .report-sheet.print-report table.data-table th,
        .report-sheet.print-report table.data-table td {
            border: 1px solid #e4cad7 !important;
            padding: 7px 10px !important;
            font-size: 12.8px !important;
            line-height: 1.4 !important;
            text-align: left;
            vertical-align: middle;
            word-wrap: break-word;
            overflow-wrap: break-word;
            white-space: normal !important;
        }
        .report-sheet.print-report table.data-table th {
            background: #fdf1f6 !important;
            color: #6d2649 !important;
            font-weight: 700 !important;
            font-size: 12.2px !important;
        }
        .report-sheet.print-report .status-pill { padding: 3px 9px; font-size: 11px; }
        .report-sheet.print-report .report-sign-wrap { padding-top: 10px; margin-top: 10px; }
        .report-sheet.print-report .report-sign-meta { font-size: 12px; color: #6c5361; line-height: 1.4; }
        .report-sheet.print-report .report-seal-cell { width: 56px; padding-right: 10px !important; }
        .report-sheet.print-report .report-seal-img { width: 48px; height: 48px; display: block; }
        .report-sheet.print-report .report-seal-copy { font-size: 11.8px; line-height: 1.38; text-align: left; }

        /* Compact portrait view on phones — full report visible without rotating */
        @media screen and (max-width: 767px) {
            .print-page, .report-view-frame { padding: 4px !important; max-width: 100% !important; width: 100% !important; overflow: hidden !important; }
            .report-sheet.print-report {
                width: 100% !important;
                max-width: 100% !important;
                overflow: hidden !important;
                padding: 7px 7px !important;
                border-radius: 10px !important;
                font-size: 8.2px !important;
                line-height: 1.24 !important;
            }
            .report-sheet.print-report .report-header-wrap { padding-bottom: 5px !important; margin-bottom: 5px !important; }
            .report-sheet.print-report .report-logo-cell { width: 40px !important; padding-right: 5px !important; }
            .report-sheet.print-report .report-logo-img { width: 34px !important; height: 34px !important; object-fit: contain !important; }
            .report-sheet.print-report .report-title { font-size: 10.5px !important; line-height: 1.18 !important; }
            .report-sheet.print-report .report-subtitle { font-size: 7.4px !important; line-height: 1.2 !important; }
            .report-sheet.print-report .report-meta { font-size: 7.2px !important; line-height: 1.24 !important; }
            .report-sheet.print-report .report-table-box { margin-bottom: 5px !important; overflow: hidden !important; width: 100% !important; }
            .report-sheet.print-report table.data-table { width: 100% !important; min-width: 0 !important; max-width: 100% !important; table-layout: fixed !important; }
            .report-sheet.print-report table.data-table th,
            .report-sheet.print-report table.data-table td {
                padding: 2.5px 3px !important;
                font-size: 7.4px !important;
                line-height: 1.2 !important;
                word-break: break-word !important;
                overflow-wrap: anywhere !important;
                white-space: normal !important;
            }
            .report-sheet.print-report table.data-table th { font-size: 7px !important; }
            .report-sheet.print-report .status-pill { padding: 1px 4px !important; font-size: 6.6px !important; white-space: normal !important; line-height: 1.15 !important; }
            .report-sheet.print-report .report-seal-cell { width: 32px !important; padding-right: 5px !important; }
            .report-sheet.print-report .report-seal-img { width: 28px !important; height: 28px !important; }
            .report-sheet.print-report .report-seal-copy,
            .report-sheet.print-report .report-sign-meta { font-size: 7.1px !important; line-height: 1.22 !important; }
        }

        /* Compact 1-page A4 rules applied ONLY when printing */
        @media print {
            body {
                background: #ffffff !important;
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
            }
            .report-view-frame,
            .print-page {
                max-width: 100% !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .report-sheet.print-report {
                width: 100% !important;
                border: 1px solid #e4cad7 !important;
                border-radius: 10px !important;
                padding: 12px 14px !important;
                font-size: 9.5px !important;
                line-height: 1.32 !important;
                box-shadow: none !important;
                margin: 0 !important;
            }
            .report-sheet.print-report .report-header-wrap { padding-bottom: 6px !important; margin-bottom: 7px !important; }
            .report-sheet.print-report .report-logo-cell { width: 58px !important; padding-right: 10px !important; }
            .report-sheet.print-report .report-logo-img { width: 48px !important; height: 48px !important; object-fit: contain !important; }
            .report-sheet.print-report .report-title { font-size: 13px !important; line-height: 1.2 !important; }
            .report-sheet.print-report .report-subtitle { font-size: 8.6px !important; margin-top: 2px !important; }
            .report-sheet.print-report .report-meta { font-size: 8.8px !important; line-height: 1.35 !important; }
            .report-sheet.print-report .report-table-box { margin-bottom: 6px !important; }
            .report-sheet.print-report.is-multi-sheet {
                page-break-after: always !important;
                break-after: page !important;
            }
            .report-sheet.print-report:last-child {
                page-break-after: auto !important;
                break-after: auto !important;
            }
            .report-sheet.print-report table.layout-table td {
                border: 0 !important;
                padding: 0 !important;
                background: transparent !important;
            }
            .report-sheet.print-report table.data-table th,
            .report-sheet.print-report table.data-table td {
                border: 1px solid #e4cad7 !important;
                padding: 3.5px 6px !important;
                font-size: 9px !important;
                line-height: 1.28 !important;
            }
            .report-sheet.print-report table.data-table th {
                background: #fdf1f6 !important;
                color: #6d2649 !important;
                font-size: 8.6px !important;
            }
            .report-sheet.print-report .status-pill { padding: 1.5px 6px !important; font-size: 8px !important; }
            .report-sheet.print-report .report-sign-wrap { padding-top: 6px !important; margin-top: 6px !important; }
            .report-sheet.print-report .report-sign-meta { font-size: 8.4px !important; }
            .report-sheet.print-report .report-seal-cell { width: 48px !important; padding-right: 8px !important; }
            .report-sheet.print-report .report-seal-img { width: 40px !important; height: 40px !important; }
            .report-sheet.print-report .report-seal-copy { font-size: 8.2px !important; line-height: 1.28 !important; }
        }
    @endif
</style>
