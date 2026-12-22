{{-- Tombol panah tutup di pojok kiri atas sidebar, hanya di HP dan tablet (permintaan Stefano, 22 Des 2026). --}}
@php use Filament\Support\Icons\Heroicon; @endphp
<button type="button" data-sidebar-close aria-label="Tutup menu" aria-controls="fi-main-sidebar"
        x-data="{}" x-on:click="$store.sidebar.close()"
        class="-ms-2 me-3 flex h-10 w-10 shrink-0 items-center justify-center rounded-full border border-[#cfe4e1] bg-white text-[#24524e] transition hover:bg-[#eaf8f5] lg:hidden">
    <x-filament::icon :icon="Heroicon::OutlinedChevronLeft" class="h-5 w-5" />
</button>
