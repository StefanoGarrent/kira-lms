{{-- Banner sapaan Dasbor (mockup disetujui Stefano, 22 Des 2026). --}}
<x-filament-widgets::widget>
    <div data-dashboard-greeting class="relative isolate overflow-hidden rounded-[1.5rem] bg-gradient-to-br from-[#009b91] via-[#009b91] to-[#00bdaa] px-6 py-6 text-white shadow-lg shadow-[#009b91]/20 sm:px-8 sm:py-7">
        <svg aria-hidden="true" class="absolute inset-0 -z-10 h-full w-full opacity-20" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <pattern id="greeting-dots" width="20" height="20" patternUnits="userSpaceOnUse">
                    <circle cx="2" cy="2" r="1.5" fill="white" />
                </pattern>
            </defs>
            <rect width="100%" height="100%" fill="url(#greeting-dots)" />
        </svg>
        <div aria-hidden="true" class="absolute -top-20 -right-16 -z-10 h-56 w-56 rounded-full border-[26px] border-white/15"></div>
        <div aria-hidden="true" class="absolute right-40 -bottom-14 -z-10 hidden h-28 w-28 rounded-full bg-[#ff8a00] sm:block"></div>
        <div aria-hidden="true" class="absolute top-6 right-[30%] -z-10 hidden h-3 w-3 rounded-full bg-white/80 md:block"></div>

        <p class="text-sm text-white/85">{{ $date }}</p>
        <h2 class="mt-1 text-2xl font-bold sm:text-3xl" style="font-family: Montserrat, sans-serif">{{ $greeting }}, {{ $name }}</h2>
        <p class="mt-1 text-white/90">
            @if ($classes !== null)
                {{ $classes > 0 ? "Anda mengajar $classes kelas semester ini." : 'Belum ada kelas untuk Anda semester ini.' }}
            @elseif ($waiting > 0)
                {{ $waiting }} calon siswa menunggu persetujuan.
            @else
                Tidak ada calon siswa yang menunggu persetujuan.
            @endif
        </p>
        @if ($waiting > 0)
            <a href="{{ $reviewUrl }}" class="mt-4 inline-flex items-center gap-2 rounded-full bg-white px-5 py-2 text-sm font-semibold text-[#007a72] shadow-md transition hover:bg-[#eaf8f5]">
                Tinjau sekarang
                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::ArrowRight" class="h-4 w-4" />
            </a>
        @endif
    </div>
</x-filament-widgets::widget>
