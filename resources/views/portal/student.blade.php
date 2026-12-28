@extends('layouts.public', ['title' => 'Dashboard Siswa', 'width' => 'max-w-6xl', 'ground' => true])

@section('content')
    <x-portal-banner :title="'Halo, ' . \Illuminate\Support\Str::before($user->name . ' ', ' ') . '!'"
                     :text="$lead ? ($lead->placement_class ? 'Kelasmu: ' . $lead->placement_class->label() : 'Kelas yang kamu minati: ' . $lead->entry_class->label()) : 'Selamat datang di LMS KIRA Academy.'">
        @if ($lead)
            <span class="mt-4 inline-flex items-center gap-2 rounded-full bg-white px-4 py-1.5 text-sm font-semibold text-teal-dark">
                <x-heroicon-o-identification class="h-4 w-4" aria-hidden="true" />
                {{ $lead->status->label() }}
            </span>
        @endif
    </x-portal-banner>

    @include('portal._summary', ['items' => [
        ['Pertemuan berikutnya', $lead?->nextMeeting()?->translatedFormat('l, j M, H.i') ?? 'Belum dijadwalkan', 'calendar', 'bg-[#dff4f1] text-teal-dark'],
        ['Kehadiran', 'Belum ada', 'clipboard-document-check', 'bg-[#e6f0ff] text-[#1f5fbf]'],
        ['Tugas aktif', 'Belum ada', 'paint-brush', 'bg-[#fff1e0] text-[#a85a00]'],
    ]])

    <div class="mt-6 grid gap-6 lg:grid-cols-5">
        @if ($lead)
            <div class="rounded-3xl border border-teal/10 bg-white p-6 shadow-lg shadow-teal/10 lg:col-span-3">
                <h2 class="mb-4 text-lg font-bold">Perjalananmu di KIRA</h2>
                @include('portal._journey', ['steps' => $lead->journey()])
            </div>
        @endif
        <div class="{{ $lead ? 'lg:col-span-2' : 'lg:col-span-5' }}">
            @include('portal._next-step', ['step' => $lead?->homeStep() ? $lead : null, 'message' => 'Jadwal kelasmu bisa dipilih setelah pendaftaran disetujui.'])
        </div>
    </div>
@endsection
