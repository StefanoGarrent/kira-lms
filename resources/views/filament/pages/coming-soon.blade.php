{{-- Halaman menu yang fiturnya belum dibuat (mockup disetujui Stefano, 22 Des 2026). --}}
<x-filament-panels::page>
    <div data-coming-soon class="kira-card relative isolate overflow-hidden rounded-[1.25rem] bg-white px-6 py-12 text-center">
        <div aria-hidden="true" class="absolute -top-16 -left-16 -z-10 h-48 w-48 rounded-full border-[24px] border-[#dff4f1]"></div>
        <div aria-hidden="true" class="absolute -right-12 -bottom-14 -z-10 h-32 w-32 rounded-full bg-[#ff8a00] sm:h-40 sm:w-40"></div>

        <span aria-hidden="true" class="mx-auto flex h-20 w-20 -rotate-6 items-center justify-center rounded-3xl bg-[#dff4f1] text-[#007a72]">
            <x-filament::icon :icon="static::getNavigationIcon()" class="h-10 w-10" />
        </span>
        <p class="mt-6 text-sm text-[#0b3b38]/60">Segera hadir</p>
        <h2 class="text-xl font-bold" style="font-family: Montserrat, sans-serif">Sedang disiapkan</h2>
        <p class="mt-2 text-[#0b3b38]/70">Yang akan tersedia di sini:</p>
        <ul class="mx-auto mt-3 inline-block space-y-2 text-left">
            @foreach ($this->features() as $feature)
                <li class="flex items-start gap-2">
                    <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::Check" class="mt-0.5 h-5 w-5 shrink-0 text-[#009b91]" />
                    <span>{{ $feature }}</span>
                </li>
            @endforeach
        </ul>
        <p class="mt-6">
            <span class="inline-flex items-center gap-2 rounded-full bg-[#fff1e0] px-4 py-1.5 text-sm font-medium text-[#a85a00]">
                <x-filament::icon :icon="\Filament\Support\Icons\Heroicon::OutlinedFlag" class="h-4 w-4" />
                Rencana: {{ $this->sprint() }}
            </span>
        </p>
    </div>
</x-filament-panels::page>
