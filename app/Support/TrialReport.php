<?php

namespace App\Support;

use App\Models\Trial;
use Dompdf\Dompdf;
use Dompdf\Options;

/** Rapor trial, susunannya sama dengan rapor semester dan ditandai TRIAL (PB-11). */
class TrialReport
{
    public function html(Trial $trial): string
    {
        $trial->loadMissing(['lead', 'slot.timeSlot', 'slot.instructor', 'placedModule', 'assessor']);

        return view('reports.trial', [
            'trial' => $trial,
            // Trial tanpa instruktur terjadwal: nama staf yang menilai.
            'teacher' => $trial->slot->instructor?->name ?? $trial->assessor?->name ?? '-',
            // PNG transparan butuh ekstensi GD; tanpa GD kepala rapor memakai teks saja.
            'logo' => extension_loaded('gd')
                ? 'data:image/png;base64,'.base64_encode((string) file_get_contents(public_path('images/kira-logo.png')))
                : null,
        ])->render();
    }

    /** Dibuat di server sendiri; tidak ada berkas atau gambar yang diambil dari luar. */
    public function pdf(Trial $trial): string
    {
        $options = new Options;
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setDefaultFont('Helvetica');

        $dompdf = new Dompdf($options);
        $dompdf->setPaper('A4');
        $dompdf->loadHtml($this->html($trial), 'UTF-8');
        $dompdf->render();

        return (string) $dompdf->output();
    }
}
