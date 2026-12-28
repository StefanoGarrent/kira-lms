{{-- Kelas per ruang (mockup disetujui Stefano, 28 Des 2026). --}}
<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    @foreach ($this->rooms() as $room)
        @php
            $classes = $this->groups->where('room_id', $room->id);
            $oneDay = $classes->pluck('weekday')->unique()->count() === 1;
        @endphp
        <section wire:key="ruang-{{ $room->id }}" class="kira-card rounded-[1.25rem] bg-white p-5">
            <h2 class="text-base font-bold" style="font-family: Montserrat, sans-serif">{{ $room->name }}</h2>
            <p class="text-sm text-[#0b3b38]/65">
                @if ($classes->isEmpty())
                    Belum ada kelas
                @else
                    {{ $classes->map->dayName()->unique()->join(', ', ' dan ') }}
                    @if ($oneDay)
                        <span class="block">{{ $classes->first()->periodLabel() }}</span>
                    @endif
                @endif
            </p>
            @foreach ($classes as $group)
                @php
                    $taken = $group->seatsTaken();
                    $full = $group->seatsLeft() === 0;
                    $tag = $manage ? 'button' : 'div';
                @endphp
                <{{ $tag }} @if ($manage) type="button" wire:click="mountAction('ubahKelas', { group: {{ $group->id }} })" @endif
                    wire:key="kelas-{{ $group->id }}"
                    class="mt-3 block w-full rounded-xl px-3.5 py-3 text-left text-[0.8125rem] leading-relaxed text-[#0b3b38] {{ $tones[$group->module->code] ?? '' }} {{ $manage ? 'transition hover:brightness-95 focus-visible:outline-2 focus-visible:outline-[#ff8a00]' : '' }}">
                    <span class="block text-base font-bold" style="font-family: Montserrat, sans-serif">{{ $group->name() }}</span>
                    <span class="block">{{ $oneDay ? $group->timeSlot->label() : $group->scheduleLabel() }}</span>
                    <span class="block">{{ $group->module->name }} &middot; {{ $group->module->level }}</span>
                    <span class="block break-words">{{ $group->instructor->name }}</span>
                    <span class="block">{{ $full ? 'Penuh, ' : '' }}{{ $taken }} dari {{ $group->capacity }} kursi</span>
                    <span aria-hidden="true" class="mt-1.5 block h-1.5 overflow-hidden rounded-full bg-white/80">
                        <span class="block h-full rounded-full {{ $full ? 'bg-[#ff8a00]' : 'bg-[#009b91]' }}" style="width: {{ min(100, round($taken / $group->capacity * 100)) }}%"></span>
                    </span>
                    @unless ($group->is_open)
                        <span class="mt-1.5 inline-block rounded-full bg-white px-2 py-0.5 font-medium text-[#0b3b38]/75">Ditutup</span>
                    @endunless
                </{{ $tag }}>
            @endforeach
        </section>
    @endforeach
</div>
@if ($this->groups->isEmpty())
    <p class="mt-4 text-center text-sm text-[#0b3b38]/70">{{ $manage ? 'Mulai dengan tombol Tambah kelas di atas.' : 'Jadwal muncul di sini setelah disiapkan.' }}</p>
@endif
