@extends('layouts.public', ['title' => 'Dashboard Siswa', 'width' => 'max-w-6xl'])

@section('content')
    <div class="grid gap-6 lg:grid-cols-5">
        <div class="rounded-3xl bg-white p-6 shadow-lg shadow-teal/10 sm:p-8 lg:col-span-3">
            <p class="text-sm font-semibold uppercase tracking-wide text-orange">Dashboard Siswa</p>
            <h1 class="mt-1 text-2xl font-bold text-teal-dark sm:text-3xl">Halo, {{ \Illuminate\Support\Str::before($user->name.' ', ' ') }}!</h1>
            @if ($lead)
                <p class="mt-3 text-ink/70">Kelas yang diminati</p>
                <p class="font-semibold">{{ $lead->entry_class->label() }}</p>
                <span class="mt-4 inline-block rounded-full bg-aqua px-3 py-1 text-sm font-medium text-teal-dark">
                    Pendaftaran {{ \Illuminate\Support\Str::lower($lead->status->label()) }}
                </span>
            @endif
        </div>

        <div class="lg:col-span-2">
            @include('portal._next-step', ['message' => 'Jadwal dan ruang kelasmu akan muncul di sini setelah dibagi admin. Pengajuan kelas trial juga segera tersedia.'])
        </div>
    </div>

    @include('portal._summary', ['items' => [
        'Pertemuan berikutnya' => 'Belum dijadwalkan',
        'Kehadiran' => '–',
        'Tugas aktif' => '–',
    ]])
@endsection
