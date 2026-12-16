@extends('layouts.public', ['title' => 'Dashboard Orang Tua'])

@section('content')
    <div class="rounded-3xl bg-white p-6 shadow-lg shadow-teal/10 sm:p-8">
        <p class="text-sm font-semibold uppercase tracking-wide text-orange">Dashboard Orang Tua</p>
        <h1 class="mt-1 text-2xl font-bold text-teal-dark sm:text-3xl">Halo, {{ $user->name }}</h1>

        <h2 class="mt-6 font-semibold text-teal-dark">Anak Anda</h2>
        <ul class="mt-3 divide-y divide-ink/10 rounded-2xl border border-ink/10">
            @forelse ($children as $child)
                <li class="flex flex-col gap-1 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <span class="font-medium">{{ $child->child_name }}</span>
                    <span class="text-sm text-ink/70">{{ $child->entry_class->label() }} · {{ $child->status->label() }}</span>
                </li>
            @empty
                <li class="p-4 text-sm text-ink/70">Belum ada data anak yang terhubung. Silakan hubungi admin.</li>
            @endforelse
        </ul>
    </div>

    @include('portal._menu', ['items' => [
        'Ajukan Trial Class' => 'Ajukan trial sebelum masuk kelas reguler.',
        'Jadwal Anak' => 'Jadwal kelas anak setiap minggu.',
        'Presensi' => 'Rekap kehadiran anak.',
        'Rapor' => 'Rapor semester anak.',
        'Portofolio Karya' => 'Karya dan proyek anak.',
    ]])
@endsection
