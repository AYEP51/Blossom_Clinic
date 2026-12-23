<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

class ClinicalReportPdfService
{
    public function download(Collection $appointments, string $viewerRole, string $filename): Response
    {
        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $logoDataUri = null;
        $logoPath = public_path('images/blossom-logo.svg');
        if (is_file($logoPath)) {
            $logoDataUri = 'data:image/svg+xml;base64,' . base64_encode((string) file_get_contents($logoPath));
        }

        $html = view('reports.clinical-report-pdf', [
            'appointments' => $appointments,
            'viewerRole' => $viewerRole,
            'isPdf' => true,
            'logoDataUri' => $logoDataUri,
        ])->render();

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $pdfBinary = $dompdf->output();
        if (! str_ends_with(strtolower($filename), '.pdf')) {
            $filename .= '.pdf';
        }

        return response($pdfBinary, 200)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->header('Cache-Control', 'private, no-store')
            ->header('X-Content-Type-Options', 'nosniff');
    }
}
