{{-- Pratinjau libur: kelas mana yang mundur sebelum disimpan. --}}
@if ($effect !== null)
    <div role="status" class="rounded-2xl bg-[#fff1e0] px-4 py-3 text-sm text-[#6d3b00]">
        @forelse ($effect as $line)
            <p>{{ $line }}</p>
        @empty
            <p>Tidak ada kelas pada tanggal ini, jadi jadwal kelas tidak berubah.</p>
        @endforelse
    </div>
@endif
