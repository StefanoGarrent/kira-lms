@php
    $module = $this->currentModule();
    $names = $this->planDays()->map(fn ($group) => \App\Models\ClassGroup::dayLabel($group->weekday));
    $rows = $this->planRows();
    $canEdit = $this->canEditPlan();
    $last = collect($rows)->pluck('week')->filter(fn ($w) => $w?->updated_by)->sortByDesc('updated_at')->first();
@endphp
<div class="flex flex-col gap-4">
    <nav aria-label="Pilih modul" class="kira-pills" x-data x-init="$el.querySelector('[aria-current]')?.scrollIntoView({ inline: 'center', block: 'nearest' })">
        @foreach ($this->modules as $item)
            <button type="button" wire:click="$set('modul', '{{ $item->code }}')" @if ($item->is($module)) aria-current="true" @endif class="kira-pill">{{ $item->name }}</button>
        @endforeach
    </nav>

    <p class="rounded-2xl bg-[#fff1e0] px-4 py-3 text-sm text-[#6d3b00]">
        @if ($names->isEmpty())
            <strong>Belum ada kelas untuk modul ini.</strong> Tanggalnya muncul setelah kelas dibuat.
        @else
            <strong>Berlaku untuk {{ $names->join(', ', $names->count() > 2 ? ', dan ' : ' dan ') }}.</strong>
            Urutan topiknya sama. Tanggalnya bisa berbeda karena hari liburnya berbeda.
        @endif
        @unless ($canEdit) Hanya pengajar modul ini, Super Admin, dan Manajer Akademik &amp; Operasional yang bisa mengubahnya. @endunless
    </p>

    <ol class="kira-card divide-y divide-[#e6f1ef] rounded-[1.25rem] bg-white px-4 sm:px-5">
        @foreach ($rows as $row)
            @php $week = $row['week']; @endphp
                <li wire:key="minggu-{{ $week->id }}" class="kira-week">
                    <span class="kira-week-number {{ $row['locked'] ? 'bg-[#edf2f1] text-[#48635f]' : 'bg-[#dff4f1] text-[#007a72]' }}"><span class="sr-only">Pertemuan </span>{{ $week->meeting }}</span>
                    <dl class="kira-week-date kira-week-dates">
                        @foreach ($row['dates'] as $name => $at)
                            <div class="flex gap-2"><dt class="min-w-16 font-semibold">{{ $name }}</dt><dd>{{ $at->translatedFormat('j M') }}</dd></div>
                        @endforeach
                    </dl>
                    <div class="kira-week-body">
                        <p class="font-semibold">{{ $week->heading() }}</p>
                        @if ($week->topics->isNotEmpty())
                            <p class="text-sm text-[#0b3b38]/65">{{ $week->topics->pluck('summary')->join('; ') }}</p>
                        @endif
                    </div>
                    <div class="kira-week-actions">
                        @if ($row['gap'] > 0)
                            <span class="rounded-full bg-[#edf2f1] px-3 py-1 text-xs font-medium text-[#48635f]">selisih {{ $row['gap'] }} minggu</span>
                        @endif
                        @if ($row['locked'])
                            <span class="rounded-full bg-[#edf2f1] px-3 py-1 text-xs font-medium text-[#48635f]">{{ $row['state'] }}, terkunci</span>
                        @elseif ($canEdit)
                            <x-filament::button size="sm" outlined wire:click="mountAction('ubahMinggu', { week: {{ $week->id }} })">Ubah</x-filament::button>
                            <x-filament::icon-button :icon="\Filament\Support\Icons\Heroicon::ArrowUp" label="Tukar dengan pertemuan sebelumnya" :disabled="! $row['up']" wire:click="geserMinggu({{ $week->id }}, -1)" />
                            <x-filament::icon-button :icon="\Filament\Support\Icons\Heroicon::ArrowDown" label="Tukar dengan pertemuan sesudahnya" :disabled="! $row['down']" wire:click="geserMinggu({{ $week->id }}, 1)" />
                        @endif
                    </div>
                </li>
        @endforeach
    </ol>

    @if ($last)
        <p class="text-sm text-[#0b3b38]/65">Terakhir diubah oleh {{ $last->editor?->name ?? 'pengguna yang sudah dihapus' }}, {{ $last->updated_at->locale('id')->translatedFormat('j F Y') }} pukul {{ $last->updated_at->format('H.i') }}</p>
    @endif
</div>
