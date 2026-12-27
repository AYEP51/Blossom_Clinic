<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;

class ClinicalReportPdfService
{
    public const FLOWER_SEAL_SVG = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 80 80" width="80" height="80"><g transform="translate(40 40)"><g fill="#f48fb1" fill-opacity="0.88" stroke="#c2185b" stroke-width="1.2"><ellipse cx="0" cy="-18" rx="9" ry="15" transform="rotate(0)"/><ellipse cx="0" cy="-18" rx="9" ry="15" transform="rotate(72)"/><ellipse cx="0" cy="-18" rx="9" ry="15" transform="rotate(144)"/><ellipse cx="0" cy="-18" rx="9" ry="15" transform="rotate(216)"/><ellipse cx="0" cy="-18" rx="9" ry="15" transform="rotate(288)"/></g><circle cx="0" cy="0" r="7.5" fill="#fde047" stroke="#b45309" stroke-width="1.2"/></g></svg>';

    private static ?string $cachedLogoUri = null;
    private static ?string $cachedSealUri = null;

    private function logoDataUri(): ?string
    {
        if (self::$cachedLogoUri !== null) {
            return self::$cachedLogoUri;
        }

        $logoPath = public_path('images/blossom-logo-pdf.png');
        if (! is_file($logoPath)) {
            $logoPath = public_path('images/blossom-logo-mark.png');
        }
        if (! is_file($logoPath)) {
            return null;
        }

        self::$cachedLogoUri = 'data:image/png;base64,' . base64_encode((string) file_get_contents($logoPath));

        return self::$cachedLogoUri;
    }

    private function sealDataUri(): string
    {
        if (self::$cachedSealUri === null) {
            $sealPath = public_path('images/blossom-logo-pdf.png');
            if (is_file($sealPath)) {
                self::$cachedSealUri = 'data:image/png;base64,' . base64_encode((string) file_get_contents($sealPath));
            } else {
                self::$cachedSealUri = 'data:image/svg+xml;base64,' . base64_encode(self::FLOWER_SEAL_SVG);
            }
        }

        return self::$cachedSealUri;
    }

    public function renderDompdf(Collection $appointments, string $viewerRole): Dompdf
    {
        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('isPhpEnabled', false);
        $options->set('isJavascriptEnabled', false);
        $options->set('isFontSubsettingEnabled', false);
        $options->set('defaultFont', 'Helvetica');
        $options->set('fontCache', storage_path('framework/cache'));

        $html = view('reports.clinical-report-pdf', [
            'appointments' => $appointments,
            'viewerRole' => $viewerRole,
            'isPdf' => true,
            'logoDataUri' => $this->logoDataUri(),
            'sealDataUri' => $this->sealDataUri(),
        ])->render();

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return $dompdf;
    }

    public function download(Collection $appointments, string $viewerRole, string $filename): Response
    {
        $dompdf = $this->renderDompdf($appointments, $viewerRole);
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
