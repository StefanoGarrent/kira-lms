@extends('layouts.public', ['title' => $lead->child_name, 'width' => 'max-w-6xl', 'ground' => true])

{{-- Halaman satu anak (mockup disetujui Stefano, 28 Des 2026). --}}
@php
    $student = $lead->student;
    $module = $lead->placement()?->label();
    $next = $lead->nextMeeting();
    $card = 'rounded-3xl border border-teal/10 bg-white p-5 shadow-lg shadow-teal/10 sm:p-6';
    $button = 'inline-flex w-full items-center justify-center gap-2 rounded-full border border-teal/40 bg-white px-5 py-3 text-sm font-semibold text-teal-dark transition hover:bg-aqua sm:w-auto';
@endphp

@section('content')
    <x-portal-banner :title="$lead->child_name"
                     :text="$next ? ($class ? 'Kelas' : 'Trial') . ' berikutnya: ' . $next->translatedFormat('l, j F Y, H.i') : ($module ?? 'Modul belum ditetapkan')">
        <div class="mt-4 flex flex-wrap gap-2 text-sm font-semibold text-teal-dark">
            @if ($student)
                <span class="rounded-full bg-white px-4 py-1.5">Nomor induk {{ $student->number }}</span>
            @endif
            <span class="rounded-full bg-white px-4 py-1.5">{{ $student?->status->label() ?? $lead->status->label() }}</span>
        </div>
    </x-portal-banner>

    @if ($siblings->count() > 1)
        <nav aria-label="Pilih anak" class="mt-5 flex flex-wrap gap-2">
            @foreach ($siblings as $child)
                <a href="{{ route('child.show', $child) }}" @if ($child->is($lead)) aria-current="page" @endif
                   class="rounded-full px-4 py-2 text-sm font-medium transition {{ $child->is($lead) ? 'bg-teal-dark text-white' : 'bg-white text-ink shadow-sm hover:bg-aqua' }}">{{ $child->child_name }}</a>
            @endforeach
        </nav>
    @endif

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <section class="{{ $card }}">
            <h2 class="text-lg font-bold">Kelas</h2>
            @if ($class)
                <dl class="mt-4 space-y-2.5">
                    @foreach (['Modul' => $module, 'Jadwal' => $class->scheduleLabel(), 'Ruang' => $class->room->name, 'Instruktur' => $class->instructor->name] as $label => $value)
                        <div class="flex justify-between gap-4"><dt class="text-ink/65">{{ $label }}</dt><dd class="min-w-0 text-right font-medium break-words">{{ $value }}</dd></div>
                    @endforeach
                </dl>
                <p class="mt-4 text-sm text-ink/65">Jadwal ini berlaku satu semester.</p>
            @else
                <p class="mt-3 text-ink/70">Belum ada kelas untuk semester ini.</p>
                @if ($step = $lead->homeStep())
                    <a href="{{ $step['url'] }}" class="mt-5 inline-flex w-full items-center justify-center gap-2 rounded-full bg-teal px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-teal/30 transition hover:bg-teal-dark sm:w-auto">{{ $step['label'] }}</a>
                @endif
            @endif
        </section>

        <section class="{{ $card }}">
            <h2 class="text-lg font-bold">Profil</h2>
            <dl class="mt-4 space-y-2.5">
                @foreach (['Tanggal lahir' => $lead->child_birth_date->locale('id')->translatedFormat('j F Y'), 'Sekolah' => $lead->child_school ?: 'Belum diisi', 'Kelas di sekolah' => $lead->child_grade] as $label => $value)
                    <div class="flex justify-between gap-4"><dt class="text-ink/65">{{ $label }}</dt><dd class="min-w-0 text-right font-medium break-words">{{ $value }}</dd></div>
                @endforeach
            </dl>
            <div class="mt-5 flex flex-wrap gap-3">
                @if ($report = $lead->trialReportUrl())
                    <a href="{{ $report }}" target="_blank" class="{{ $button }}"><x-heroicon-o-document-text class="h-5 w-5" aria-hidden="true" /> Rapor trial</a>
                @endif
                <a href="https://wa.me/{{ config('kira.whatsapp_admin') }}" target="_blank" rel="noopener" class="{{ $button }}"><x-heroicon-o-chat-bubble-left-right class="h-5 w-5" aria-hidden="true" /> Data salah? Tanya Admin</a>
            </div>
        </section>
    </div>

    @if ($class)
        <section class="{{ $card }} mt-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-bold">Jadwal semester</h2>
                <span class="text-sm text-ink/65">{{ $class->semester->meetings }} pertemuan</span>
            </div>
            <ol class="mt-3 divide-y divide-teal/10">
                @foreach ($rows as $row)
                    @if (isset($row['holiday']))
                        <li class="-mx-3 grid grid-cols-[2.5rem_minmax(0,1fr)] gap-x-4 rounded-xl bg-[#fff8ef] px-3 py-3 sm:grid-cols-[2.5rem_11rem_minmax(0,1fr)_auto] sm:items-center">
                            <span></span>
                            <p class="font-semibold">{{ $row['at']->translatedFormat($row['at']->month === $row['at']->addDays(5)->month ? 'j' : 'j M') }}–{{ $row['at']->addDays(5)->translatedFormat('j M') }}</p>
                            <p class="max-sm:col-start-2">{{ $row['holiday'] }}</p>
                            <span class="justify-self-start rounded-full bg-[#fff1e0] px-3 py-1 text-xs font-medium text-[#8f4c00] max-sm:col-start-2 max-sm:mt-1">Libur</span>
                        </li>
                    @else
                        <li data-meeting="{{ $row['meeting'] }}" @if ($row['state'] === 'Berikutnya') aria-current="true" @endif
                            class="-mx-3 grid grid-cols-[2.5rem_minmax(0,1fr)] gap-x-4 rounded-xl px-3 py-3 sm:grid-cols-[2.5rem_11rem_minmax(0,1fr)_auto] sm:items-center {{ in_array($row['state'], ['Berikutnya', 'Berlangsung'], true) ? 'bg-[#f0fbf9]' : '' }}">
                            <span class="flex h-10 w-10 items-center justify-center rounded-xl font-heading font-bold max-sm:row-span-2 {{ $row['state'] === 'Selesai' ? 'bg-ink/5 text-ink/60' : 'bg-[#dff4f1] text-teal-dark' }}"><span class="sr-only">Pertemuan </span>{{ $row['meeting'] }}</span>
                            <div>
                                <p class="font-semibold">{{ $row['at']->translatedFormat('l, j F') }}</p>
                                <p class="text-sm text-ink/65">{{ $class->timeSlot->label() }}</p>
                            </div>
                            <div class="min-w-0 max-sm:col-start-2 max-sm:mt-1">
                                <p class="font-semibold break-words">{{ $row['title'] }}</p>
                                @if ($row['detail'])
                                    <p class="text-sm break-words text-ink/65">{{ $row['detail'] }}</p>
                                @endif
                            </div>
                            @if ($row['state'])
                                <span class="justify-self-start rounded-full px-3 py-1 text-xs font-medium max-sm:col-start-2 max-sm:mt-2 {{ $row['state'] === 'Selesai' ? 'bg-ink/5 text-ink/70' : 'bg-[#dff4f1] text-[#00665f]' }}">{{ $row['state'] }}</span>
                            @endif
                        </li>
                    @endif
                @endforeach
            </ol>
        </section>
    @endif

    <a href="{{ route($back) }}" class="mt-5 inline-flex items-center gap-2 font-medium text-teal-dark hover:underline">
        <x-heroicon-o-arrow-left class="h-4 w-4" aria-hidden="true" /> Kembali ke Beranda
    </a>
@endsection
