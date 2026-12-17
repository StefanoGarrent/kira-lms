@extends('layouts.public', ['title' => 'Dashboard Orang Tua', 'width' => 'max-w-6xl'])

@section('content')
    <div class="grid gap-6 lg:grid-cols-5">
        <div class="rounded-3xl bg-white p-6 shadow-lg shadow-teal/10 sm:p-8 lg:col-span-3">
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

        <div class="lg:col-span-2">
            @include('portal._next-step', ['message' => 'Jadwal kelas anak akan muncul di sini setelah dibagi admin. Pengajuan kelas trial juga segera tersedia.'])
        </div>
    </div>

    @include('portal._summary', ['items' => [
        'Pertemuan berikutnya' => 'Belum dijadwalkan',
        'Kehadiran anak' => '–',
        'Rapor' => 'Akhir semester',
    ]])
@endsection
