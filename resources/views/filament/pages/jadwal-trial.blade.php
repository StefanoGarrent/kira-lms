{{-- Jadwal Trial untuk staf pendaftaran (mockup disetujui Stefano, 28 Des 2026). --}}
<x-filament-panels::page>
    <nav aria-label="Bagian halaman" class="kira-pills" x-data x-init="$el.querySelector('[aria-current]')?.scrollIntoView({ inline: 'center', block: 'nearest' })">
        @foreach ($this->tabs() as $key => [$label, $count])
            <button type="button" wire:click="$set('tab', '{{ $key }}')" @if ($tab === $key) aria-current="page" @endif class="kira-pill">{{ $label }} ({{ $count }})</button>
        @endforeach
    </nav>

    @if ($tab === 'jadwal')
        @include('filament.pages.jadwal-trial._slots')
    @else
        <ul class="kira-card divide-y divide-[#e6f1ef] rounded-[1.25rem] bg-white px-4 text-[#0b3b38] sm:px-5">
            @forelse ($this->trials() as $trial)
                <li wire:key="trial-{{ $trial->id }}" class="kira-choice">
                    @include('filament.pages.pilihan-jadwal._child', ['lead' => $trial->lead, 'detail' => $trial->lead->placement()?->label() ?? 'Minat: belum tahu'])
                    <div class="kira-choice-detail">
                        @if ($tab === 'pengajuan')
                            @if ($trial->slot)
                                <p>{{ $trial->slot->scheduleLabel() }}</p>
                                <p class="text-sm text-[#0b3b38]/65">{{ $trial->slot->room->name }} &middot; {{ $trial->slot->instructorLabel() }} &middot; Sisa {{ $trial->slot->seatsLeft() }} tempat</p>
                            @else
                                <p>Bisa {{ $trial->preferredDaysLabel() }}</p>
                                <p class="text-sm break-words text-[#0b3b38]/65">{{ $trial->note ?: 'Tidak ada jadwal yang cocok' }}</p>
                            @endif
                        @elseif ($tab === 'keputusan')
                            <p>Saran instruktur: <strong>{{ $trial->recommendedModule->name }}</strong></p>
                            <ul class="mt-2 space-y-1 text-sm">
                                @foreach ($trial->results() as $result)
                                    <li class="flex justify-between gap-3"><span>{{ $result['label'] }}</span><span class="shrink-0 font-medium">{{ $result['score'] }} &middot; {{ $result['grade'] }}</span></li>
                                @endforeach
                            </ul>
                            @foreach (['Perkembangan' => $trial->progress_note, 'Perlu dilatih' => $trial->practice_note] as $label => $note)
                                @if ($note) <p class="mt-1 text-sm break-words text-[#0b3b38]/70">{{ $label }}: {{ $note }}</p> @endif
                            @endforeach
                            <p class="mt-1 text-sm text-[#0b3b38]/65">Dinilai oleh {{ $trial->assessor?->name ?? '-' }}</p>
                        @else
                            <p>Ditetapkan: {{ $trial->placedModule->name }}</p>
                            <p class="text-sm text-[#0b3b38]/65">{{ $trial->report_number }} &middot; {{ $trial->placed_at->locale('id')->translatedFormat('j F Y') }}</p>
                        @endif
                    </div>
                    <div class="kira-choice-actions">
                        @if ($tab === 'pengajuan')
                            @if ($trial->slot)
                                <x-filament::button size="sm" wire:click="mountAction('setujui', { trial: {{ $trial->id }} })">Setujui</x-filament::button>
                                <x-filament::button size="sm" outlined wire:click="mountAction('jadwalkan', { trial: {{ $trial->id }} })">Jadwal lain</x-filament::button>
                            @else
                                <x-filament::button size="sm" wire:click="mountAction('jadwalkan', { trial: {{ $trial->id }} })">Pilihkan jadwal</x-filament::button>
                            @endif
                            <x-filament::button size="sm" outlined color="danger" wire:click="mountAction('tolak', { trial: {{ $trial->id }} })">Tolak</x-filament::button>
                        @elseif ($tab === 'keputusan')
                            <x-filament::button size="sm" wire:click="mountAction('tetapkan', { trial: {{ $trial->id }} })">Tetapkan modul</x-filament::button>
                        @else
                            <x-filament::button size="sm" outlined tag="a" href="{{ route('trial-report.show', $trial) }}" target="_blank">Lihat rapor</x-filament::button>
                        @endif
                    </div>
                </li>
            @empty
                <li class="py-8 text-center text-[#0b3b38]/70">{{ ['pengajuan' => 'Tidak ada pengajuan yang menunggu.', 'keputusan' => 'Tidak ada hasil trial yang menunggu keputusan.', 'selesai' => 'Belum ada trial yang selesai.'][$tab] ?? '' }}</li>
            @endforelse
        </ul>
    @endif
</x-filament-panels::page>
