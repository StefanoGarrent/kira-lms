{{-- Pilihan Jadwal untuk staf pendaftaran (mockup disetujui Stefano, 28 Des 2026). --}}
<x-filament-panels::page>
    <nav aria-label="Bagian halaman" class="kira-pills" x-data x-init="$el.querySelector('[aria-current]')?.scrollIntoView({ inline: 'center', block: 'nearest' })">
        @foreach ($this->tabs() as $key => [$label, $count])
            <button type="button" wire:click="$set('tab', '{{ $key }}')" @if ($tab === $key) aria-current="page" @endif class="kira-pill">{{ $label }} ({{ $count }})</button>
        @endforeach
    </nav>

    <ul class="kira-card divide-y divide-[#e6f1ef] rounded-[1.25rem] bg-white px-4 text-[#0b3b38] sm:px-5">
        @if ($tab === 'belum')
            @forelse ($this->undecided() as $lead)
                <li wire:key="anak-{{ $lead->id }}" class="kira-choice">
                    @include('filament.pages.pilihan-jadwal._child', ['lead' => $lead, 'detail' => $lead->placement()?->label() ?? 'Minat: belum tahu'])
                    <p class="kira-choice-detail text-sm">{{ $this->missingStep($lead) }}</p>
                    <div class="kira-choice-actions">
                        <x-filament::button size="sm" outlined wire:click="mountAction('tetapkanModul', { lead: {{ $lead->id }} })">{{ $lead->placement() ? 'Ganti modul' : 'Tetapkan modul' }}</x-filament::button>
                    </div>
                </li>
            @empty
                <li class="py-8 text-center text-[#0b3b38]/70">Semua anak yang disetujui sudah memilih jadwal.</li>
            @endforelse
        @else
            @forelse ($this->choices() as $choice)
                @php $group = $choice->classGroup; @endphp
                <li wire:key="pilihan-{{ $choice->id }}" class="kira-choice">
                    @include('filament.pages.pilihan-jadwal._child', ['lead' => $choice->lead, 'detail' => $choice->module->name])
                    <div class="kira-choice-detail">
                        @if ($group)
                            <p><strong>{{ $group->name() }}</strong>, {{ $group->scheduleLabel() }}</p>
                            <p class="text-sm text-[#0b3b38]/65">{{ $group->instructorLabel() }} &middot; Sisa {{ $group->seatsLeft() }} kursi</p>
                        @else
                            <p>Menunggu kursi</p>
                            <p class="text-sm text-[#0b3b38]/65">Sejak {{ $choice->updated_at->locale('id')->translatedFormat('j F Y') }}</p>
                        @endif
                    </div>
                    <div class="kira-choice-actions">
                        @if ($tab === 'menunggu')
                            <x-filament::button size="sm" wire:click="mountAction('konfirmasi', { choice: {{ $choice->id }} })">Konfirmasi</x-filament::button>
                            <x-filament::button size="sm" outlined wire:click="mountAction('pindahkan', { choice: {{ $choice->id }} })">Pindahkan</x-filament::button>
                            <x-filament::button size="sm" outlined color="danger" wire:click="mountAction('tolak', { choice: {{ $choice->id }} })">Tolak</x-filament::button>
                        @elseif ($tab === 'tunggu')
                            <x-filament::button size="sm" wire:click="mountAction('pindahkan', { choice: {{ $choice->id }} })">Tempatkan</x-filament::button>
                        @elseif (! $choice->semester->hasStarted())
                            <x-filament::button size="sm" outlined wire:click="mountAction('pindahkan', { choice: {{ $choice->id }} })">Pindahkan</x-filament::button>
                        @else
                            <span class="rounded-full bg-[#dff4f1] px-3 py-1 text-xs font-medium text-[#00665f]">Jadwal tetap</span>
                        @endif
                    </div>
                </li>
            @empty
                <li class="py-8 text-center text-[#0b3b38]/70">{{ ['menunggu' => 'Tidak ada pilihan yang menunggu.', 'dikonfirmasi' => 'Belum ada jadwal yang dikonfirmasi.', 'tunggu' => 'Daftar tunggu kosong.'][$tab] ?? '' }}</li>
            @endforelse
        @endif
    </ul>
</x-filament-panels::page>
