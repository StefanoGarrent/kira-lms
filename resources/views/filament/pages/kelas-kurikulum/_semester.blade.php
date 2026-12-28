@php $semester = $this->semester; @endphp
<div class="grid gap-5 lg:grid-cols-3">
    <section class="kira-card rounded-[1.25rem] bg-white p-5">
        <h2 class="text-base font-bold" style="font-family: Montserrat, sans-serif">Semester</h2>
        @if ($semester)
            <dl class="mt-3 space-y-2 text-sm">
                <div><dt class="text-[#0b3b38]/65">Nama</dt><dd class="font-medium">{{ $semester->name }}</dd></div>
                <div><dt class="text-[#0b3b38]/65">Mulai</dt><dd class="font-medium">{{ $semester->starts_on->locale('id')->translatedFormat('l, j F Y') }}</dd></div>
                <div><dt class="text-[#0b3b38]/65">Pertemuan terakhir</dt><dd class="font-medium">Minggu {{ static::weekLabel($semester->weekStart($semester->meetings)) }} ({{ $semester->meetings }} pertemuan)</dd></div>
            </dl>
            <div class="mt-4">{{ $this->ubahSemesterAction }}</div>
        @endif
    </section>

    <section class="kira-card rounded-[1.25rem] bg-white p-5">
        <h2 class="text-base font-bold" style="font-family: Montserrat, sans-serif">Sesi</h2>
        <ul class="mt-2 divide-y divide-[#e6f1ef]">
            @foreach ($this->timeSlots as $slot)
                <li class="flex items-center justify-between gap-3 py-2.5">
                    <span><span class="block font-medium">Sesi {{ $slot->number }}</span><span class="text-sm text-[#0b3b38]/65">{{ $slot->label() }}</span></span>
                    <x-filament::button size="sm" outlined wire:click="mountAction('ubahSesi', { slot: {{ $slot->id }} })">Ubah<span class="sr-only"> sesi {{ $slot->number }}</span></x-filament::button>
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
