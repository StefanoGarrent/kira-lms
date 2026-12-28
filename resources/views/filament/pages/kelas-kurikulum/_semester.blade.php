@php $semester = $this->semester; @endphp
<div class="grid gap-5 lg:grid-cols-3">
    <section class="kira-card rounded-[1.25rem] bg-white p-5">
        <h2 class="text-base font-bold" style="font-family: Montserrat, sans-serif">Semester</h2>
        @if ($semester)
            <dl class="mt-3 space-y-2 text-sm">
                <div><dt class="text-[#0b3b38]/65">Nama</dt><dd class="font-medium">{{ $semester->name }}</dd></div>
                <div><dt class="text-[#0b3b38]/65">Minggu pertama</dt><dd class="font-medium">{{ $semester->starts_on->locale('id')->translatedFormat('l, j F Y') }}</dd></div>
                <div><dt class="text-[#0b3b38]/65">Pertemuan</dt><dd class="font-medium">{{ $semester->meetings }} per kelas</dd></div>
                @foreach ($this->groups->unique('weekday') as $group)
                    <div><dt class="text-[#0b3b38]/65">Kelas {{ $group->dayName() }}</dt><dd class="font-medium">{{ $group->periodLabel() }}</dd></div>
                @endforeach
            </dl>
            <div class="mt-4">{{ $this->ubahSemesterAction }}</div>
        @endif
    </section>

    <section class="kira-card rounded-[1.25rem] bg-white p-5">
        <h2 class="text-base font-bold" style="font-family: Montserrat, sans-serif">Sesi</h2>
        <ul class="mt-2 divide-y divide-[#e6f1ef]">
            @foreach ($this->timeSlots as $slot)
                <li class="flex items-center justify-between gap-3 py-2.5">
                    <span><span class="block font-medium">{{ $slot->name() }}</span><span class="text-sm text-[#0b3b38]/65">{{ $slot->label() }}</span></span>
                    <x-filament::button size="sm" outlined wire:click="mountAction('ubahSesi', { slot: {{ $slot->id }} })">Ubah<span class="sr-only"> {{ lcfirst($slot->name()) }}</span></x-filament::button>
                </li>
            @endforeach
        </ul>
    </section>

    <section class="kira-card rounded-[1.25rem] bg-white p-5">
        <h2 class="text-base font-bold" style="font-family: Montserrat, sans-serif">Ruang</h2>
        <ul class="mt-2 divide-y divide-[#e6f1ef]">
            @foreach ($this->rooms() as $room)
                <li class="flex items-center justify-between gap-3 py-2.5">
                    <span class="font-medium">{{ $room->name }}</span>
                    <x-filament::button size="sm" outlined wire:click="mountAction('ubahRuang', { room: {{ $room->id }} })">Ubah<span class="sr-only"> {{ $room->name }}</span></x-filament::button>
                </li>
            @endforeach
        </ul>
        <div class="mt-3"><x-filament::button size="sm" wire:click="mountAction('ubahRuang')">Tambah ruang</x-filament::button></div>
    </section>
</div>

@if ($semester)
    @php [$inside, $outside] = $this->holidays(); @endphp
    <section class="kira-card mt-5 rounded-[1.25rem] bg-white p-5">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-base font-bold" style="font-family: Montserrat, sans-serif">Hari libur semester ini</h2>
            <span class="text-sm text-[#0b3b38]/65">Tanggal keagamaan dan cuti bersama masih bisa berubah</span>
        </div>
        @include('filament.pages.kelas-kurikulum._libur', ['days' => $inside])
        @if ($outside->isNotEmpty())
            <details class="mt-3 border-t border-[#e6f1ef] pt-3">
                <summary class="cursor-pointer font-medium text-[#007a72]">Libur di luar semester ini ({{ $outside->count() }})</summary>
                @include('filament.pages.kelas-kurikulum._libur', ['days' => $outside, 'plain' => true])
            </details>
        @endif
    </section>
@endif
