{{-- Kotak "Langkah berikutnya". $step: calon siswa yang bisa membuka halaman jadwal, atau null. --}}
@php
    $class = $step?->confirmedClass();
    $trialSlot = $step?->activeTrial()?->status === \App\Enums\TrialStatus::Scheduled ? $step->trial->slot : null;
    $closed = $step?->closedModule();
    $first = $step?->nextMeeting() ?? \App\Models\Lead::firstClassDate();
@endphp
<div class="flex h-full flex-col rounded-3xl border border-teal/10 bg-white p-6 shadow-lg shadow-teal/10">
    <div class="flex items-center gap-3">
        <span aria-hidden="true" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-[#fff1e0] text-[#a85a00]">
            <x-heroicon-o-calendar-days class="h-6 w-6" />
        </span>
        <div>
            <p class="text-sm text-ink/60">Langkah berikutnya</p>
            <h2 class="font-bold">{{ $closed && ! $trialSlot ? 'Kelas ' . $closed->level . ' belum dibuka' : ($class ? 'Datang ke kelas' : ($trialSlot ? 'Datang ke kelas trial' : ($step && ! $step->classChoice?->class_group_id ? 'Pilih jadwal kelas' : 'Kelas pertama dimulai'))) }}</h2>
        </div>
    </div>
    @unless ($closed && ! $trialSlot)
        <p class="mt-4 font-heading text-xl font-bold text-teal-dark">{{ $first->translatedFormat('l, j F Y') }}</p>
    @endunless
    <p class="mt-1 text-sm text-ink/70">
        @if ($class)
            {{ $class->name() }} &middot; {{ $class->room->name }} &middot; {{ $class->timeSlot->label() }} &middot; {{ $class->instructorLabel() }}
        @elseif ($trialSlot)
            {{ $trialSlot->timeSlot->label() }} &middot; {{ $trialSlot->room->name }} &middot; {{ $trialSlot->instructorLabel() }}
        @elseif ($closed)
            {{ $step->classChoice?->status === \App\Enums\ChoiceStatus::Waitlisted ? 'Sudah di daftar tunggu. Admin akan menghubungi saat kelasnya dibuka.' : 'Masuk daftar tunggu supaya admin bisa menghubungi saat kelasnya dibuka.' }}
        @elseif ($step)
            Hari pertama semester. Tentukan jadwalmu sebelum tanggal ini.
        @else
            {{ $message }}
        @endif
    </p>
    <div class="mt-auto flex flex-wrap gap-3 pt-5">
        @if ($step)
            <a href="{{ $step->homeStep()['url'] }}"
               class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-teal px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-teal/30 transition hover:bg-teal-dark sm:w-auto">
                <x-heroicon-o-calendar-days class="h-5 w-5" aria-hidden="true" />
                {{ $step->homeStep()['label'] }}
            </a>
        @endif
        @if ($report = $step?->trialReportUrl())
            <a href="{{ $report }}" target="_blank" class="inline-flex w-full items-center justify-center gap-2 rounded-full border border-teal/40 bg-white px-5 py-3 text-sm font-semibold text-teal-dark transition hover:bg-aqua sm:w-auto">
                <x-heroicon-o-document-text class="h-5 w-5" aria-hidden="true" />
                Rapor trial
            </a>
        @endif
        <a href="https://wa.me/{{ config('kira.whatsapp_admin') }}" target="_blank" rel="noopener"
           class="inline-flex w-full items-center justify-center gap-2 rounded-full px-5 py-3 text-sm font-semibold transition sm:w-auto {{ $step ? 'border border-teal/40 bg-white text-teal-dark hover:bg-aqua' : 'bg-teal text-white shadow-lg shadow-teal/30 hover:bg-teal-dark' }}">
            <x-heroicon-o-chat-bubble-left-right class="h-5 w-5" aria-hidden="true" />
            Tanya Admin
        </a>
    </div>
</div>
