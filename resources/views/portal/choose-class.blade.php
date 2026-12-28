@extends('layouts.public', ['title' => 'Jadwal Kelas', 'width' => 'max-w-6xl', 'ground' => true])

{{-- Pilih jadwal kelas (mockup disetujui Stefano, 28 Des 2026). Satu pilihan untuk akun orang tua dan siswa. --}}
@php
    use App\Enums\ChoiceStatus;
    $status = $choice?->status;
    $confirmed = $lead->confirmedClass();
    $needsTrialDecision = ! $confirmed && $lead->status === \App\Enums\LeadStatus::Approved && ! $lead->trial_skipped_at;
    $allFull = $groups->isNotEmpty() && $groups->every(fn ($g) => $g->seatsLeft() === 0);
    $primary = 'inline-flex w-full items-center justify-center gap-2 rounded-full bg-teal px-6 py-3 font-semibold text-white shadow-lg shadow-teal/30 transition hover:bg-teal-dark sm:w-auto';
    $secondary = 'inline-flex w-full items-center justify-center gap-2 rounded-full border border-teal/40 bg-white px-6 py-3 font-semibold text-teal-dark transition hover:bg-aqua sm:w-auto';
    $wa = 'https://wa.me/' . config('kira.whatsapp_admin') . '?text=' . urlencode("Halo Admin KIRA, saya ingin {$lead->childFirstName()} ikut kelas trial dulu.");
@endphp

@section('content')
    <x-portal-banner :title="($confirmed ? 'Jadwal kelas ' : 'Pilih jadwal kelas ') . $lead->childFirstName()"
                     :text="$module ? $module->name . ' · ' . $module->level . ' · seminggu sekali' : 'Modul belum ditetapkan'" />

    <div class="mt-6 rounded-3xl border border-teal/10 bg-white p-5 shadow-lg shadow-teal/10 sm:p-6">
        @if (session('status'))
            <p role="status" class="mb-5 rounded-2xl bg-[#dff4f1] px-4 py-3 text-sm text-[#00665f]">{{ session('status') }}</p>
        @endif
        @error('class_group_id')
            <p role="alert" class="mb-5 rounded-2xl bg-[#fde8e8] px-4 py-3 text-sm text-[#9b1c1c]">{{ $message }}</p>
        @enderror

        @if ($confirmed)
            <h2 class="text-lg font-bold">Jadwal sudah dikonfirmasi</h2>
            <p class="mt-3 font-heading text-xl font-bold text-teal-dark">{{ $confirmed->scheduleLabel() }}</p>
            <p class="mt-1 text-ink/70">{{ $confirmed->room->name }} &middot; {{ $confirmed->instructor->name }}</p>
            @if ($next = $lead->nextMeeting())
                <p class="mt-4 text-sm text-ink/70">Pertemuan berikutnya: {{ $next->translatedFormat('l, j F Y') }}</p>
            @endif
            <p class="mt-1 text-sm text-ink/70">Jadwal ini berlaku satu semester.</p>
        @elseif ($needsTrialDecision)
            <h2 class="text-lg font-bold">Ikut kelas trial dulu?</h2>
            <p class="mt-2 text-ink/70">Trial tidak wajib. Anda bisa langsung memilih jadwal semester, atau mencoba satu kelas dulu.</p>
            <div class="mt-5 flex flex-wrap gap-3">
                <form method="post" action="{{ route('class-choice.skip-trial', $lead) }}" class="w-full sm:w-auto">
                    @csrf
                    <button class="{{ $primary }}">Lanjut tanpa trial</button>
                </form>
                <a href="{{ $wa }}" target="_blank" rel="noopener" class="{{ $secondary }}">Ikut trial dulu<span class="sr-only"> (membuka WhatsApp admin)</span></a>
            </div>
            <p class="mt-3 text-sm text-ink/60">Untuk trial, admin mengatur jadwalnya lewat WhatsApp.</p>
        @elseif (! $module)
            <h2 class="text-lg font-bold">Menunggu modul</h2>
            <p class="mt-2 text-ink/70">Admin akan menetapkan modul yang sesuai untuk {{ $lead->childFirstName() }}. Setelah itu jadwalnya bisa dipilih di sini.</p>
        @else
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-bold">{{ $groups->isEmpty() ? 'Jadwal sedang disiapkan' : 'Jadwal yang tersedia' }}</h2>
                <span class="rounded-full px-3 py-1 text-sm font-medium {{ match ($status) {
                    ChoiceStatus::Pending, ChoiceStatus::Waitlisted => 'bg-[#fff1e0] text-[#8f4c00]',
                    ChoiceStatus::Rejected => 'bg-[#fde8e8] text-[#9b1c1c]',
                    default => 'bg-ink/5 text-ink/70',
                } }}">{{ $status?->label() ?? 'Belum memilih' }}</span>
            </div>

            @if ($status === ChoiceStatus::Pending)
                <p class="mt-3 rounded-2xl bg-[#fff1e0] px-4 py-3 text-sm text-[#6d3b00]">
                    Kursi <strong>{{ $choice->classGroup->scheduleLabel() }}</strong> sudah dipesan untuk {{ $lead->childFirstName() }}. Selama belum dikonfirmasi, pilihan masih bisa diganti.
                </p>
            @elseif ($status === ChoiceStatus::Rejected)
                <p class="mt-3 rounded-2xl bg-[#fde8e8] px-4 py-3 text-sm text-[#9b1c1c]">Pilihan sebelumnya ditolak: {{ $choice->reason }}. Silakan pilih jadwal lain.</p>
            @endif

            @if ($groups->isEmpty())
                <p class="mt-2 text-ink/70">Belum ada jadwal {{ $module->name }} yang dibuka. Silakan cek lagi nanti atau tanya admin.</p>
            @else
                <p class="mt-2 text-ink/70">Jadwal berlaku satu semester dan tidak bisa diganti setelah dikonfirmasi admin.</p>
                <form method="post" action="{{ route('class-choice.store', $lead) }}" class="mt-5">
                    @csrf
                    <fieldset>
                        <legend class="sr-only">Pilih satu jadwal</legend>
                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            @foreach ($groups as $group)
                                @php
                                    $mine = $choice?->class_group_id === $group->id;
                                    $closed = ! $mine && $group->seatsLeft() === 0;
                                @endphp
                                <label class="relative block rounded-2xl border-2 p-4 transition has-checked:border-teal has-checked:bg-[#f0fbf9] has-focus-visible:ring-4 has-focus-visible:ring-teal/30 {{ $closed ? 'cursor-not-allowed border-teal/10 bg-ink/5 text-ink/60' : 'cursor-pointer border-teal/15 hover:border-teal/50' }}">
                                    <input type="radio" name="class_group_id" value="{{ $group->id }}" required @checked($mine) @disabled($closed)
                                           class="absolute top-4 right-4 h-5 w-5 accent-teal">
                                    <span class="block pr-8 font-heading text-lg font-bold">{{ $group->dayName() }}</span>
                                    <span class="block">{{ $group->timeSlot->label() }}</span>
                                    <span class="block text-sm break-words">{{ $group->instructor->name }}</span>
                                    <span class="mt-2 inline-block rounded-full px-3 py-0.5 text-sm font-medium {{ $closed ? 'bg-ink/10' : 'bg-[#dff4f1] text-[#00665f]' }}">{{ $mine ? 'Pilihan saat ini' : ($closed ? 'Penuh' : 'Sisa ' . $group->seatsLeft() . ' kursi') }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                    @unless ($allFull)
                        <div class="mt-5 sm:text-right"><button class="{{ $primary }}">{{ $status === ChoiceStatus::Pending ? 'Ganti pilihan' : 'Simpan pilihan' }}</button></div>
                    @endunless
                </form>
                @if ($allFull && ! in_array($status, [ChoiceStatus::Pending, ChoiceStatus::Waitlisted], true))
                    <form method="post" action="{{ route('class-choice.waitlist', $lead) }}" class="mt-5">
                        @csrf
                        <p class="mb-3 text-ink/70">Semua jadwal penuh. Masuk daftar tunggu supaya admin bisa menghubungi Anda bila ada kursi.</p>
                        <button class="{{ $primary }}">Masuk daftar tunggu</button>
                    </form>
                @endif
            @endif
        @endif
    </div>

    <a href="{{ route($back) }}" class="mt-5 inline-flex items-center gap-2 font-medium text-teal-dark hover:underline">
        <x-heroicon-o-arrow-left class="h-4 w-4" aria-hidden="true" /> Kembali ke Beranda
    </a>
@endsection
