{{-- Kartu ringkasan. $items: [judul => isi]. Isinya terisi saat fitur jadwal, presensi, dan tugas dibuat. --}}
<div class="mt-6 grid gap-4 sm:grid-cols-3">
    @foreach ($items as $title => $value)
        <div class="rounded-2xl bg-white p-5">
            <p class="text-sm text-ink/60">{{ $title }}</p>
            <p class="mt-1 font-heading text-lg font-bold text-teal-dark">{{ $value }}</p>
        </div>
    @endforeach
</div>
