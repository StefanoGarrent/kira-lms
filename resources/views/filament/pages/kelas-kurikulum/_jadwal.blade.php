{{-- Peta hari dan sesi; di HP dan tablet menjadi daftar per hari dan sesi. --}}
@php $days = \App\Models\ClassGroup::DAYS; @endphp
<div class="kira-card rounded-[1.25rem] bg-white p-4 sm:p-5">
    <div class="mb-4 flex flex-wrap gap-2">
        @foreach ($this->modules as $module)
            <span class="rounded-full px-3 py-1 text-xs font-medium text-[#0b3b38] {{ $tones[$module->code] ?? '' }}">{{ $module->name }} &middot; {{ $module->level }}</span>
        @endforeach
    </div>

    @if ($this->groups->isEmpty())
        <p class="rounded-2xl bg-[#f4fbfa] px-4 py-8 text-center text-[#0b3b38]/70">
            Belum ada kelas. {{ $manage ? 'Mulai dengan tombol Tambah kelas di atas.' : 'Jadwal muncul di sini setelah disiapkan.' }}
        </p>
    @else
        <div class="kira-schedule">
            <span class="kira-schedule-head" aria-hidden="true"></span>
            @foreach ($days as $day)
                <span class="kira-schedule-head">{{ $day }}</span>
            @endforeach
            @foreach ($this->timeSlots as $slot)
                <div class="kira-schedule-time">
                    <span class="block text-sm font-semibold text-[#0b3b38]">Sesi {{ $slot->number }}</span>
                    <span class="text-xs text-[#0b3b38]/65">{{ $slot->label() }}</span>
                </div>
                @foreach ($days as $weekday => $day)
                    @php $cell = $this->groups->where('weekday', $weekday)->where('time_slot_id', $slot->id); @endphp
                    <div @class(['kira-schedule-cell', 'kira-schedule-cell-empty' => $cell->isEmpty()])>
                        <span class="kira-schedule-label">{{ $day }}, {{ $slot->label() }}</span>
                        @foreach ($cell as $group)
                            @php
                                $taken = $group->seatsTaken();
                                $full = $group->seatsLeft() === 0;
                                $tag = $manage ? 'button' : 'div';
                            @endphp
                            <{{ $tag }} @if ($manage) type="button" wire:click="mountAction('ubahKelas', { group: {{ $group->id }} })" @endif
                                wire:key="kelas-{{ $group->id }}"
                                class="block w-full rounded-xl p-2.5 text-left text-xs leading-relaxed text-[#0b3b38] {{ $tones[$group->module->code] ?? '' }} {{ $manage ? 'transition hover:brightness-95 focus-visible:outline-2 focus-visible:outline-[#ff8a00]' : '' }}">
                                <span class="block text-[0.8125rem] font-semibold">{{ $group->module->name }}</span>
                                <span class="block">{{ $group->room->name }}</span>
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
                    </div>
                @endforeach
            @endforeach
        </div>
    @endif
</div>
