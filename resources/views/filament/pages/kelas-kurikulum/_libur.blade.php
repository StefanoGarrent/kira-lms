<ul class="mt-2 divide-y divide-[#e6f1ef]">
    @forelse ($days as $holiday)
        @php $moved = ($plain ?? false) ? '' : $this->movedBy($holiday); @endphp
        <li wire:key="libur-{{ $holiday->id }}" class="flex flex-wrap items-center gap-x-4 gap-y-1 py-2.5">
            <div class="min-w-0 flex-1 sm:flex sm:items-center sm:gap-4">
                <p class="font-semibold sm:w-48 sm:shrink-0">{{ $holiday->date->locale('id')->translatedFormat('l, j F') }}</p>
                <p class="min-w-0 flex-1 break-words">{{ $holiday->name }}</p>
                @if ($moved !== '')
                    <span class="inline-block rounded-full bg-[#fff1e0] px-3 py-1 text-xs font-medium text-[#8f4c00]">{{ $moved }} mundur</span>
                @elseif (! ($plain ?? false))
                    <span class="text-sm text-[#0b3b38]/65">Tidak ada kelas</span>
                @endif
            </div>
            @if ($manage && $holiday->date->gt(today()))
                <x-filament::button size="sm" outlined wire:click="mountAction('batalkanLibur', { holiday: {{ $holiday->id }} })">Batalkan<span class="sr-only"> libur {{ $holiday->date->format('j/n') }}</span></x-filament::button>
            @endif
        </li>
    @empty
        <li class="py-6 text-center text-[#0b3b38]/70">Belum ada hari libur.</li>
    @endforelse
</ul>
