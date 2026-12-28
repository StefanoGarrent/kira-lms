@extends('layouts.public', ['title' => 'Dashboard Orang Tua', 'width' => 'max-w-6xl', 'ground' => true])

@section('content')
    <x-portal-banner :title="'Halo, ' . $user->name" text="Pantau perkembangan belajar anak Anda di sini." />

    <div class="mt-6 grid gap-6 lg:grid-cols-5">
        <div class="space-y-4 lg:col-span-3">
            <h2 class="text-lg font-bold">Anak Anda</h2>
            @forelse ($children as $child)
                <article data-child-card class="rounded-3xl border border-teal/10 bg-white p-6 shadow-lg shadow-teal/10">
                    <div class="mb-5 flex items-center gap-3 border-b border-teal/10 pb-5">
                        <span aria-hidden="true" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-teal font-heading font-bold text-white">{{ mb_strtoupper(mb_substr($child->child_name, 0, 1)) }}</span>
                        <div class="min-w-0 flex-1">
                            <h3 class="font-bold">{{ $child->child_name }}</h3>
                            <p class="text-sm text-ink/60">{{ ($child->placement_class ?? $child->entry_class)->label() }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-3 py-1 text-sm font-medium {{ match ($child->status->color()) {
                            'warning' => 'bg-[#fff1e0] text-[#a85a00]',
                            'danger' => 'bg-[#fde8e8] text-[#9b1c1c]',
                            'gray' => 'bg-ink/5 text-ink/70',
                            default => 'bg-[#dff4f1] text-teal-dark',
                        } }}">{{ $child->status->label() }}</span>
                    </div>
                    @include('portal._journey', ['steps' => $child->journey()])
                    <div class="mt-5 flex flex-wrap gap-3 border-t border-teal/10 pt-5">
                        @if ($step = $child->homeStep())
                            <a href="{{ $step['url'] }}"
                               class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-teal px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-teal/30 transition hover:bg-teal-dark sm:w-auto">
                                <x-heroicon-o-calendar-days class="h-5 w-5" aria-hidden="true" />
                                {{ $step['label'] }}<span class="sr-only"> {{ $child->child_name }}</span>
                            </a>
                        @endif
                        @unless ($child->confirmedClass())
                            <a href="{{ route('child.show', $child) }}" class="inline-flex w-full items-center justify-center gap-2 rounded-full border border-teal/40 bg-white px-5 py-3 text-sm font-semibold text-teal-dark transition hover:bg-aqua sm:w-auto">
                                <x-heroicon-o-user class="h-5 w-5" aria-hidden="true" />
                                Profil anak<span class="sr-only"> {{ $child->child_name }}</span>
                            </a>
                        @endunless
                        @if ($report = $child->trialReportUrl())
                            <a href="{{ $report }}" target="_blank" class="inline-flex w-full items-center justify-center gap-2 rounded-full border border-teal/40 bg-white px-5 py-3 text-sm font-semibold text-teal-dark transition hover:bg-aqua sm:w-auto">
                                <x-heroicon-o-document-text class="h-5 w-5" aria-hidden="true" />
                                Rapor trial<span class="sr-only"> {{ $child->child_name }}</span>
                            </a>
                        @endif
                    </div>
                </article>
            @empty
                <p class="rounded-3xl border border-teal/10 bg-white p-6 text-ink/70 shadow-lg shadow-teal/10">Belum ada data anak yang terhubung. Silakan hubungi admin.</p>
            @endforelse
        </div>

        <div class="lg:col-span-2 lg:mt-11 {{ $children->count() > 1 ? 'lg:self-start' : '' }}">
            @include('portal._next-step', ['step' => null, 'message' => 'Pilih jadwal kelas dari kartu anak setelah pendaftarannya disetujui.'])
        </div>
    </div>

    @include('portal._summary', ['items' => [
        ['Pertemuan berikutnya', $children->map->nextMeeting()->filter()->sort()->first()?->translatedFormat('l, j M, H.i') ?? 'Belum dijadwalkan', 'calendar', 'bg-[#dff4f1] text-teal-dark'],
        ['Kehadiran anak', 'Belum ada', 'clipboard-document-check', 'bg-[#e6f0ff] text-[#1f5fbf]'],
        ['Rapor', 'Akhir semester', 'document-text', 'bg-[#fff1e0] text-[#a85a00]'],
    ]])
@endsection
