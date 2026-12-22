{{-- Kartu ringkasan berikon. $items: [judul, isi, ikon, warna kotak ikon]. Isinya terisi saat fitur jadwal, presensi, dan tugas dibuat. --}}
<div class="mt-6 grid grid-cols-2 gap-4 sm:grid-cols-3">
    @foreach ($items as [$title, $value, $icon, $tone])
        <div class="rounded-3xl border border-teal/10 bg-white p-4 shadow-lg shadow-teal/5 max-sm:last:col-span-2 sm:p-5">
            <span aria-hidden="true" class="flex h-10 w-10 items-center justify-center rounded-xl {{ $tone }}">
                <x-dynamic-component :component="'heroicon-o-' . $icon" class="h-5 w-5" />
            </span>
            <p class="mt-3 text-sm text-ink/60">{{ $title }}</p>
            <p class="font-heading text-base font-bold text-ink sm:text-lg">{{ $value }}</p>
        </div>
    @endforeach
</div>
