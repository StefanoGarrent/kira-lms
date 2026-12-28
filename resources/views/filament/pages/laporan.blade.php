{{-- Laporan calon siswa per kanal (mockup disetujui Stefano, 28 Des 2026). --}}
@php $report = $this->report(); @endphp
<x-filament-panels::page>
    <nav aria-label="Periode" class="kira-pills">
        @foreach (\App\Filament\Pages\Laporan::PERIODS as $key => $label)
            <button type="button" wire:click="$set('period', '{{ $key }}')" @if ($period === $key) aria-current="page" @endif class="kira-pill">{{ $label }}</button>
        @endforeach
    </nav>

    @if ($period === 'tanggal')
        <div class="flex flex-wrap items-end gap-4 text-sm text-[#0b3b38]">
            @foreach (['from' => 'Dari tanggal', 'until' => 'Sampai tanggal'] as $field => $label)
                <label class="block font-medium">{{ $label }}
                    <input type="date" wire:model.live.debounce.500ms="{{ $field }}" class="mt-1 block rounded-xl border border-[#bcd8d4] bg-white px-3 py-2 font-normal">
                </label>
            @endforeach
        </div>
        @if ($this->isReversed())
            <p role="alert" class="rounded-2xl bg-[#fde8e8] px-4 py-3 text-sm text-[#9b1c1c]">Tanggal akhir lebih awal dari tanggal mulai.</p>
        @endif
    @endif

    <div class="kira-card rounded-[1.25rem] bg-white p-4 text-[#0b3b38] sm:p-5">
        <table class="kira-report">
            <thead>
                <tr><th scope="col">Kanal</th><th scope="col">Pendaftar</th><th scope="col">Disetujui</th><th scope="col">Ikut trial</th><th scope="col">Menjadi siswa</th><th scope="col">% menjadi siswa</th></tr>
            </thead>
            <tbody>
                @foreach ([...$report->rows, ['label' => 'Jumlah', ...$report->totals]] as $row)
                    <tr @class(['font-semibold' => $loop->last])>
                        <th scope="row">{{ $row['label'] }}</th>
                        @foreach (['total' => 'Pendaftar', 'approved' => 'Disetujui', 'trial' => 'Ikut trial', 'students' => 'Menjadi siswa'] as $key => $label)
                            <td data-label="{{ $label }}">{{ $row[$key] }}</td>
                        @endforeach
                        <td data-label="% menjadi siswa" class="font-semibold">{{ $row['rate'] === null ? '-' : $row['rate'].'%' }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    @if ($report->schools)
        <section class="kira-card rounded-[1.25rem] bg-white p-4 text-[#0b3b38] sm:p-5">
            <h2 class="text-base font-bold" style="font-family: Montserrat, sans-serif">Kerja sama sekolah</h2>
            <ul class="mt-2 divide-y divide-[#e6f1ef] text-sm">
                @foreach ($report->schools as $school)
                    <li class="flex justify-between gap-4 py-2.5"><span class="min-w-0 break-words">{{ $school['name'] }}</span><span class="shrink-0">{{ $school['total'] }} pendaftar &middot; {{ $school['students'] }} siswa</span></li>
                @endforeach
            </ul>
        </section>
    @endif

    <p class="text-sm text-[#0b3b38]/65">Trial tidak wajib, jadi jumlah siswa bisa lebih besar daripada yang ikut trial. Siswa yang sudah berhenti tetap dihitung.</p>
</x-filament-panels::page>
