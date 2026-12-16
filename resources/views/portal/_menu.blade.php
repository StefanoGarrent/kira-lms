{{-- Kartu menu portal. $items: [judul => keterangan]. Semua bertanda "Segera hadir" sampai fiturnya dibuat. --}}
<div class="mt-6 grid gap-4 sm:grid-cols-2">
    @foreach ($items as $title => $description)
        <div class="rounded-2xl border border-ink/10 bg-white p-5">
            <div class="flex items-center justify-between gap-3">
                <span class="font-semibold text-teal-dark">{{ $title }}</span>
                <span class="rounded-full bg-orange/10 px-3 py-1 text-xs font-semibold text-orange">Segera hadir</span>
            </div>
            <p class="mt-1 text-sm text-ink/70">{{ $description }}</p>
        </div>
    @endforeach
</div>
