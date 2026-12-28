{{-- Riwayat siswa, terbaru di atas. --}}
<ul class="divide-y divide-[#e6f1ef] text-sm text-[#0b3b38]">
    @foreach ($getRecord()->history() as [$label, $time])
        <li class="flex justify-between gap-4 py-2.5 first:pt-0 last:pb-0">
            <span class="min-w-0 break-words">{{ $label }}</span>
            <span class="shrink-0 text-[#0b3b38]/65">{{ $time->locale('id')->translatedFormat('j M Y') }}</span>
        </li>
    @endforeach
</ul>
