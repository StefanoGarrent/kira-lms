<div class="grid gap-5 text-[#0b3b38] lg:grid-cols-2">
    @forelse ($this->slots() as $slot)
        <section wire:key="jadwal-{{ $slot->id }}" class="kira-card rounded-[1.25rem] bg-white p-5">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <h2 class="text-base font-bold" style="font-family: Montserrat, sans-serif">{{ $slot->dateLabel() }}</h2>
                    <p class="text-sm break-words text-[#0b3b38]/65">{{ $slot->timeSlot->label() }} &middot; {{ $slot->room->name }} &middot; {{ $slot->instructorLabel() }}</p>
                </div>
                <span class="shrink-0 rounded-full px-3 py-1 text-xs font-medium {{ $slot->seatsLeft() === 0 ? 'bg-[#fff1e0] text-[#8f4c00]' : 'bg-[#dff4f1] text-[#00665f]' }}">{{ $slot->seatsTaken() }} dari {{ $slot->capacity }}</span>
            </div>
            @if ($slot->trials->isEmpty())
                <p class="mt-3 border-t border-[#e6f1ef] pt-3 text-sm text-[#0b3b38]/65">Belum ada anak.</p>
            @else
                <ul class="mt-3 divide-y divide-[#e6f1ef] border-t border-[#e6f1ef]">
                    @foreach ($slot->trials as $trial)
                        <li class="flex items-center justify-between gap-3 py-2">
                            <span class="min-w-0 break-words">{{ $trial->lead->child_name }}</span>
                            <span class="shrink-0 rounded-full px-3 py-0.5 text-xs font-medium {{ $trial->status === \App\Enums\TrialStatus::Requested ? 'bg-[#fff1e0] text-[#8f4c00]' : 'bg-[#dff4f1] text-[#00665f]' }}">{{ $trial->status->label() }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
            <div class="mt-4 flex flex-wrap items-center gap-2">
                <x-filament::button size="sm" outlined wire:click="mountAction('ubahJadwal', { slot: {{ $slot->id }} })">Ubah</x-filament::button>
                @if ($slot->trials->isEmpty())
                    <x-filament::button size="sm" outlined color="danger" wire:click="mountAction('hapusJadwal', { slot: {{ $slot->id }} })">Hapus</x-filament::button>
                @endif
                @unless ($slot->is_open) <span class="rounded-full bg-[#edf2f1] px-3 py-1 text-xs font-medium text-[#48635f]">Ditutup</span> @endunless
            </div>
        </section>
    @empty
        <p class="kira-card rounded-[1.25rem] bg-white px-4 py-8 text-center text-[#0b3b38]/70 lg:col-span-2">Belum ada jadwal trial. Mulai dengan tombol Buat jadwal trial di atas.</p>
    @endforelse
</div>
