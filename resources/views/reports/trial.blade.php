{{-- Rapor trial (PDF, dompdf). Tata letak memakai tabel karena dompdf tidak mendukung grid. --}}
@php
    use App\Enums\TrialAspect;
    $lead = $trial->lead;
    $placed = \App\Enums\EntryClass::from($trial->placedModule->code)->label();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rapor Trial {{ $lead->child_name }}</title>
    <style>
        @page { margin: 34px 44px; }
        body { font-family: Helvetica, sans-serif; font-size: 11px; line-height: 1.4; color: #0b3b38; margin: 0; }
        h1 { font-size: 20px; margin: 14px 0 2px; }
        h2 { font-size: 12.5px; color: #007a72; margin: 15px 0 4px; }
        p { margin: 0; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; vertical-align: top; padding: 5px 6px; border-bottom: 1px solid #dcebe8; }
        th { font-weight: normal; color: #54736f; }
        .plain td { border: 0; padding: 0; }
        .bar { height: 7px; background: #009b91; margin-bottom: 14px; }
        .muted { color: #54736f; }
        .small { font-size: 9.5px; }
        .mark { border: 2px solid #ff8a00; color: #8f4c00; border-radius: 6px; padding: 4px 14px; font-size: 14px; font-weight: bold; letter-spacing: 1px; }
        .note { white-space: pre-line; }
        .placed { background: #eaf8f5; border-left: 4px solid #009b91; padding: 8px 12px; font-size: 13px; font-weight: bold; }
        .sign td { width: 50%; text-align: center; padding-top: 58px; }
        .line { border-top: 1px solid #0b3b38; margin: 0 26px; padding-top: 5px; }
    </style>
</head>
<body>
    <div class="bar"></div>
    <table class="plain"><tr>
        <td>
            @if ($logo)
                <img src="{{ $logo }}" alt="KIRA Academy" style="height: 34px">
            @endif
            <p><strong>KIRA Academy</strong> <span class="muted">&middot; PT Tirta Widya Pradipta</span></p>
        </td>
        <td style="text-align: right; padding-top: 6px"><span class="mark">TRIAL</span></td>
    </tr></table>

    <h1>Rapor Trial</h1>
    <p class="muted">Hasil kelas trial dan penempatan kelas</p>

    <h2>Identitas siswa</h2>
    <table>
        <tr><th style="width: 32%">Nama siswa</th><td>{{ $lead->child_name }}</td></tr>
        <tr><th>Sekolah</th><td>{{ $lead->child_school }}</td></tr>
        <tr><th>Kelas di sekolah</th><td>{{ $lead->child_grade }}</td></tr>
        <tr><th>Tanggal trial</th><td>{{ $trial->slot->scheduleLabel() }}</td></tr>
        <tr><th>Instruktur</th><td>{{ $trial->slot->instructor->name }}</td></tr>
    </table>

    <h2>Hasil penilaian</h2>
    <table>
        <tr><th style="width: 58%">Aspek yang dinilai</th><th>Skor</th><th>Predikat</th></tr>
        @foreach ($trial->results() as $result)
            <tr><td>{{ $result['label'] }}</td><td>{{ $result['score'] }}</td><td>{{ $result['grade'] }}</td></tr>
        @endforeach
    </table>
    <p class="muted small" style="margin-top: 4px">Skala: @foreach (TrialAspect::GRADES as $score => $grade){{ $score }} {{ $grade }}{{ $loop->last ? '.' : ', ' }}@endforeach</p>

    <h2>Catatan instruktur</h2>
    <table>
        <tr><th style="width: 32%">Perkembangan yang terlihat</th><td class="note">{{ $trial->progress_note ?: '-' }}</td></tr>
        <tr><th>Hal yang perlu dilatih</th><td class="note">{{ $trial->practice_note ?: '-' }}</td></tr>
    </table>

    <h2>Penempatan kelas</h2>
    <p class="placed">{{ $placed }}</p>

    <table class="plain sign" style="page-break-inside: avoid"><tr>
        <td><div class="line">{{ $trial->slot->instructor->name }}<br><span class="muted small">Instruktur</span></div></td>
        <td><div class="line">&nbsp;<br><span class="muted small">Pengelola KIRA Academy</span></div></td>
    </tr></table>

    <p class="muted small" style="margin-top: 20px">Nomor rapor: {{ $trial->report_number }} &middot; Terbit {{ $trial->placed_at->locale('id')->translatedFormat('j F Y') }}</p>
</body>
</html>
