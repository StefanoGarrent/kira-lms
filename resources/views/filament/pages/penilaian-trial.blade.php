{{-- Penilaian Trial untuk instruktur (mockup disetujui Stefano, 28 Des 2026). --}}
<x-filament-panels::page>
    <div class="space-y-5 text-[#0b3b38]">
        @forelse ($this->groups() as $trials)
            @php
                $slot = $trials->first()->slot;
                $started = ! $slot->startsAt()->isFuture();
            @endphp
            <section wire:key="nilai-{{ $slot->id }}" class="kira-card rounded-[1.25rem] bg-white px-4 sm:px-5">
                <div class="border-b border-[#e6f1ef] py-4">
                    <h2 class="text-base font-bold" style="font-family: Montserrat, sans-serif">{{ $slot->dateLabel() }}</h2>
                    <p class="text-sm text-[#0b3b38]/65">{{ $slot->timeSlot->label() }} &middot; {{ $slot->room->name }} &middot; {{ $slot->instructorLabel() }}</p>
                </div>
                <ul class="divide-y divide-[#e6f1ef]">
                    @foreach ($trials as $trial)
                        @php $draft = collect($trial->results())->whereNotNull('score')->count(); @endphp
                        <li wire:key="anak-{{ $trial->id }}" class="kira-choice">
                            <span aria-hidden="true" class="flex h-10 w-10 items-center justify-center rounded-full bg-[#ff8a00] text-sm font-semibold text-white">{{ mb_strtoupper(mb_substr($trial->lead->child_name, 0, 1)) }}</span>
                            <div class="min-w-0">
                                <p class="font-semibold break-words">{{ $trial->lead->child_name }}</p>
                                <p class="text-sm text-[#0b3b38]/65">{{ $trial->lead->child_grade }} &middot; {{ $trial->lead->placement()?->label() ?? 'Minat: belum tahu' }}</p>
                            </div>
                            <p class="kira-choice-detail text-sm">{{ ! $started ? 'Dibuka saat trial dimulai' : ($draft ? "Draf: $draft dari 5 aspek" : 'Belum dinilai') }}</p>
                            <div class="kira-choice-actions">
                                @if ($started)
                                    <x-filament::button size="sm" wire:click="mountAction('nilai', { trial: {{ $trial->id }} })">{{ $draft ? 'Lanjutkan' : 'Nilai' }}</x-filament::button>
                                    <x-filament::button size="sm" outlined wire:click="mountAction('tidakHadir', { trial: {{ $trial->id }} })">Tidak hadir</x-filament::button>
                                @endif
                            </div>
                        </li>
                    @endforeach
                </ul>
            </section>
        @empty
            <p class="kira-card rounded-[1.25rem] bg-white px-4 py-8 text-center text-[#0b3b38]/70">Belum ada anak yang perlu dinilai.</p>
        @endforelse
    </div>
</x-filament-panels::page>
