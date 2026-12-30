@extends('layouts.public', ['title' => 'Kelas Trial', 'width' => 'max-w-6xl', 'ground' => true])

{{-- Kelas trial untuk satu anak (mockup disetujui Stefano, 28 Des 2026, Cara A). --}}
@php
    use App\Enums\TrialStatus;
    $status = $trial?->status;
    $slot = $trial?->slot;
    $canRequest = $lead->canRequestTrial();
    $primary = 'inline-flex w-full items-center justify-center gap-2 rounded-full bg-teal px-6 py-3 font-semibold text-white shadow-lg shadow-teal/30 transition hover:bg-teal-dark sm:w-auto';
    $secondary = 'inline-flex w-full items-center justify-center gap-2 rounded-full border border-teal/40 bg-white px-6 py-3 font-semibold text-teal-dark transition hover:bg-aqua sm:w-auto';
    $card = 'rounded-3xl border border-teal/10 bg-white p-5 shadow-lg shadow-teal/10 sm:p-6';
    $days = old('preferred_days', $trial?->preferred_days ?? []);
    $days = is_array($days) ? $days : [];
    $hasFree = $slots->contains(fn ($s) => $s->seatsLeft() > 0 || $s->id === $trial?->trial_slot_id);
@endphp

@section('content')
    <x-portal-banner :title="'Kelas trial untuk ' . $lead->childFirstName()"
                     text="Anak mencoba belajar, lalu instruktur menyarankan kelas yang cocok. Trial tidak wajib." />

    <div class="mt-6 space-y-5">
        @if (session('status'))
            <p role="status" class="rounded-2xl bg-[#dff4f1] px-4 py-3 text-sm text-[#00665f]">{{ session('status') }}</p>
        @endif
        @if ($errors->any())
            <p role="alert" class="rounded-2xl bg-[#fde8e8] px-4 py-3 text-sm text-[#9b1c1c]">{{ $errors->first() }}</p>
        @endif

        @if ($status === TrialStatus::Requested)
            <div class="{{ $card }}">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-lg font-bold">{{ $slot ? $slot->scheduleLabel() : 'Bisa ' . $trial->preferredDaysLabel() }}</h2>
                    <span class="rounded-full bg-[#fff1e0] px-3 py-1 text-sm font-medium text-[#8f4c00]">{{ $status->label() }}</span>
                </div>
                <p class="mt-2 text-ink/70">{{ $slot ? 'Tempat sudah dipesan. Selama belum disetujui, jadwalnya masih bisa diganti di bawah.' : 'Admin sedang mencarikan jadwal. Tanggalnya akan muncul di sini.' }}</p>
                <form method="post" action="{{ route('trial.cancel', $lead) }}" class="mt-4">
                    @csrf
                    <button class="{{ $secondary }}">Batalkan pengajuan</button>
                </form>
            </div>
        @elseif ($status === TrialStatus::Scheduled)
            <div class="{{ $card }}">
                <h2 class="text-lg font-bold">Trial sudah dijadwalkan</h2>
                <p class="mt-3 font-heading text-xl font-bold text-teal-dark">{{ $slot->scheduleLabel() }}</p>
                <p class="mt-1 text-ink/70">{{ $slot->room->name }} &middot; {{ $slot->instructorLabel() }}</p>
                <p class="mt-4 text-sm text-ink/70">Bila berhalangan hadir, kabari admin supaya bisa dijadwalkan ulang.</p>
            </div>
        @elseif ($status === TrialStatus::Assessed)
            <div class="{{ $card }}">
                <h2 class="text-lg font-bold">Hasil trial sedang disiapkan</h2>
                <p class="mt-2 text-ink/70">Instruktur sudah menilai. Rapor trial dan kelas yang disarankan akan muncul di sini.</p>
            </div>
        @elseif ($status === TrialStatus::Done)
            <div class="{{ $card }}">
                <h2 class="text-lg font-bold">Trial selesai</h2>
                <p class="mt-2 text-ink/70">Kelas yang cocok untuk {{ $lead->childFirstName() }}:</p>
                <p class="mt-1 font-heading text-xl font-bold text-teal-dark">{{ $trial->placedModule->name }} ({{ $trial->placedModule->level }})</p>
                <div class="mt-5 flex flex-wrap gap-3">
                    <a href="{{ route('class-choice.show', $lead) }}" class="{{ $primary }}">{{ $lead->classStepLabel() }}</a>
                    <a href="{{ route('trial-report.show', $trial) }}" target="_blank" class="{{ $secondary }}">Unduh rapor trial</a>
                </div>
            </div>
        @elseif ($status === TrialStatus::Rejected)
            <div class="{{ $card }}">
                <h2 class="text-lg font-bold">Pengajuan trial tidak disetujui</h2>
                <p class="mt-2 text-ink/70">{{ $trial->reason }}</p>
                <p class="mt-2 text-ink/70">Anda tetap bisa langsung memilih jadwal kelas semester.</p>
                <a href="{{ route('class-choice.show', $lead) }}" class="{{ $primary }} mt-5">{{ $lead->classStepLabel() }}</a>
            </div>
        @elseif ($status === TrialStatus::Absent)
            <p class="rounded-2xl bg-[#fff1e0] px-4 py-3 text-sm text-[#6d3b00]">{{ $lead->childFirstName() }} tercatat tidak hadir pada trial sebelumnya. Silakan pilih jadwal baru, atau lanjut tanpa trial.</p>
        @endif

        @if ($canRequest)
            <div class="{{ $card }}">
                <h2 class="text-lg font-bold">{{ $status === TrialStatus::Requested ? 'Ganti jadwal trial' : 'Pilih jadwal trial' }}</h2>
                @if ($slots->isEmpty())
                    <p class="mt-2 text-ink/70">Belum ada jadwal trial yang dibuka. Sebutkan hari yang bisa di bawah, dan admin akan mencarikan jadwal.</p>
                @else
                    <form method="post" action="{{ route('trial.store', $lead) }}" class="mt-4">
                        @csrf
                        <fieldset>
                            <legend class="sr-only">Pilih satu jadwal trial</legend>
                            <div class="grid gap-4 lg:grid-cols-2">
                                @foreach ($slots->groupBy(fn ($option) => $option->date->toDateString()) as $day)
                                    <div class="rounded-2xl border border-teal/15 p-4">
                                        <h3 class="font-heading text-lg font-bold">{{ $day->first()->dateLabel('l, j F') }}</h3>
                                        <div class="mt-3 grid grid-cols-2 gap-2 sm:grid-cols-4 lg:grid-cols-3 xl:grid-cols-4">
                                            @foreach ($day as $option)
                                                @php
                                                    $mine = $status === TrialStatus::Requested && $trial->trial_slot_id === $option->id;
                                                    $full = ! $mine && $option->seatsLeft() === 0;
                                                @endphp
                                                <label class="relative block rounded-xl border-2 px-1 py-3 text-center transition has-checked:border-teal has-checked:bg-[#dff4f1] has-focus-visible:ring-4 has-focus-visible:ring-teal/30 {{ $full ? 'cursor-not-allowed border-teal/10 bg-ink/5 text-ink/60' : 'cursor-pointer border-teal/15 hover:border-teal/50' }}">
                                                    <input type="radio" name="trial_slot_id" value="{{ $option->id }}" required @checked($mine) @disabled($full) class="sr-only">
                                                    <span class="block font-semibold whitespace-nowrap lg:text-sm">{{ $option->timeSlot->label() }}</span>
                                                    @if ($option->instructor)
                                                        <span class="block text-xs break-words text-ink/70">{{ $option->instructor->name }}</span>
                                                    @endif
                                                    <span class="mt-1 block text-xs {{ $full ? '' : 'text-[#00665f]' }}">{{ $mine ? 'Pilihan saat ini' : ($full ? 'Penuh' : 'Sisa ' . $option->seatsLeft() . ' tempat') }}</span>
                                                </label>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </fieldset>
                        @if ($hasFree)
                            <div class="mt-5 sm:text-right"><button class="{{ $primary }}">{{ $status === TrialStatus::Requested ? 'Ganti jadwal' : 'Ajukan trial' }}</button></div>
                        @endif
                    </form>
                @endif

                <details class="mt-5 border-t border-teal/10 pt-5" @if ($slots->isEmpty() || $errors->has('preferred_days') || $errors->has('note')) open @endif>
                    <summary class="cursor-pointer font-semibold text-teal-dark">Tidak ada yang cocok? Sebutkan hari yang bisa</summary>
                    <form method="post" action="{{ route('trial.other-days', $lead) }}" class="mt-4">
                        @csrf
                        <fieldset>
                            <legend class="font-medium">Hari yang bisa</legend>
                            <div class="mt-2 flex flex-wrap gap-2">
                                @foreach (\App\Models\TrialSlot::DAYS as $number => $day)
                                    <label class="cursor-pointer rounded-full border border-teal/30 bg-white px-4 py-2 has-checked:border-teal-dark has-checked:bg-teal-dark has-checked:text-white has-focus-visible:ring-4 has-focus-visible:ring-teal/30">
                                        <input type="checkbox" name="preferred_days[]" value="{{ $number }}" @checked(in_array($number, $days)) class="sr-only">{{ $day }}
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                        <label class="mt-4 block font-medium">Catatan (opsional)
                            <textarea name="note" rows="2" maxlength="300" placeholder="Misalnya anak pulang sekolah pukul 14.00" class="mt-1 block w-full rounded-xl border border-teal/25 px-4 py-3 font-normal focus:border-teal focus:ring-4 focus:ring-teal/20 focus:outline-none">{{ is_string(old('note')) ? old('note') : $trial?->note }}</textarea>
                        </label>
                        <div class="mt-4 sm:text-right"><button class="{{ $secondary }}">Kirim pengajuan</button></div>
                    </form>
                </details>
            </div>

            @unless ($lead->trial_skipped_at)
                <form method="post" action="{{ route('class-choice.skip-trial', $lead) }}">
                    @csrf
                    <button class="{{ $secondary }}">Lanjut tanpa trial</button>
                </form>
            @endunless
        @endif
    </div>

    <a href="{{ route($back) }}" class="mt-5 inline-flex items-center gap-2 font-medium text-teal-dark hover:underline">
        <x-heroicon-o-arrow-left class="h-4 w-4" aria-hidden="true" /> Kembali ke Beranda
    </a>
@endsection
