@extends('layouts.public', ['title' => 'Dashboard Siswa'])

@section('content')
    <div class="rounded-3xl bg-white p-6 shadow-lg shadow-teal/10 sm:p-8">
        <p class="text-sm font-semibold uppercase tracking-wide text-orange">Dashboard Siswa</p>
        <h1 class="mt-1 text-2xl font-bold text-teal-dark sm:text-3xl">Halo, {{ \Illuminate\Support\Str::before($user->name, ' ') }}!</h1>
        @if ($lead)
            <p class="mt-2 text-ink/70">
                Kelas yang diminati: <span class="font-semibold">{{ $lead->entry_class->label() }}</span>
                · Status: <span class="font-semibold">{{ $lead->status->label() }}</span>
            </p>
        @endif
    </div>

    @include('portal._menu', ['items' => [
        'Jadwal Kelas' => 'Jadwal pertemuan kelasmu setiap minggu.',
        'Materi' => 'Materi setiap pertemuan, bisa dibuka dari HP.',
        'Presensi' => 'Rekap kehadiranmu di kelas.',
        'Tugas & Karya' => 'Proyek dan karya yang kamu buat.',
        'Rapor' => 'Hasil belajar di akhir semester.',
    ]])
@endsection
