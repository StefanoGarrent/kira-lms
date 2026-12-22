{{-- Asal pendaftar per kanal (dari isian formulir). --}}
@php $colors = ['bg-[#009b91]', 'bg-[#00bdaa]', 'bg-[#ff8a00]', 'bg-[#7fc8c0]', 'bg-[#0b3b38]/40']; @endphp
<x-filament-widgets::widget>
    <div class="kira-card h-full rounded-[1.25rem] bg-white p-5">
        <h3 class="text-base font-bold text-[#0b3b38]" style="font-family: Montserrat, sans-serif">Asal pendaftar</h3>
        <ul class="mt-4 space-y-3">
            @foreach ($rows as $i => $row)
                <li>
                    <div class="flex items-baseline justify-between gap-2 text-sm text-[#0b3b38]">
                        <span class="truncate">{{ $row['label'] }}</span>
                        <span class="font-semibold">{{ $row['total'] }}</span>
                    </div>
                    <div class="mt-1 h-2 overflow-hidden rounded-full bg-[#e3f2ef]">
                        <div class="h-full rounded-full {{ $colors[$i % 5] }}" style="width: {{ round($row['total'] / $max * 100) }}%"></div>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
</x-filament-widgets::widget>
