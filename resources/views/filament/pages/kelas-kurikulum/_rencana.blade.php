@php
    $module = $this->currentModule();
    $classDays = $this->groups->where('module_id', $module->id)->sortBy('weekday')->map->dayName()->unique()->values();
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
        <strong>Berlaku untuk semua kelas {{ $module->name }}.</strong>
        @if ($classDays->isEmpty())
            Belum ada kelas untuk modul ini.
        @else
            Topik di sini dipakai kelas hari {{ $classDays->join(', ', $classDays->count() > 2 ? ', dan ' : ' dan ') }} sekaligus.
        @endif
        @unless ($canEdit) Hanya pengajar modul ini, Super Admin, dan Manajer Akademik &amp; Operasional yang bisa mengubahnya. @endunless
    </p>

    <ol class="kira-card divide-y divide-[#e6f1ef] rounded-[1.25rem] bg-white px-4 sm:px-5">
        @foreach ($rows as $row)
            @if (isset($row['holiday']))
                <li wire:key="libur-{{ $row['holiday']->id }}" class="kira-week -mx-4 bg-[#fff8ef] px-4 sm:-mx-5 sm:px-5">
                    <span aria-hidden="true" class="kira-week-number bg-[#fff1e0] text-[#8f4c00]">&ndash;</span>
                    <span class="kira-week-date">{{ static::weekLabel($row['monday']) }}</span>
                    <div class="kira-week-body">
                        <p class="font-semibold">Minggu libur</p>
                        <p class="text-sm text-[#0b3b38]/65">{{ $row['holiday']->note ?: 'Topik berikutnya bergeser satu minggu' }}</p>
                    </div>
                    <div class="kira-week-actions">
                        @if ($manage && ! $row['locked'])
                            <x-filament::button size="sm" outlined wire:click="mountAction('batalkanLibur', { week: '{{ $row['monday']->toDateString() }}' })">Batalkan libur</x-filament::button>
                        @endif
                    </div>
                </li>
            @else
                @php $week = $row['week']; @endphp
                <li wire:key="minggu-{{ $week->id }}" class="kira-week">
                    <span class="kira-week-number {{ $row['locked'] ? 'bg-[#edf2f1] text-[#48635f]' : 'bg-[#dff4f1] text-[#007a72]' }}"><span class="sr-only">Pertemuan </span>{{ $week->meeting }}</span>
                    <span class="kira-week-date">{{ static::weekLabel($row['monday']) }}</span>
                    <div class="kira-week-body">
                        <p class="font-semibold">{{ $week->heading() }}</p>
                        @if ($week->topics->isNotEmpty())
                            <p class="text-sm text-[#0b3b38]/65">{{ $week->topics->pluck('summary')->join('; ') }}</p>
                        @endif
                    </div>
                    <div class="kira-week-actions">
                        @if ($row['locked'])
                            <span class="rounded-full bg-[#edf2f1] px-3 py-1 text-xs font-medium text-[#48635f]">{{ $row['state'] }}, terkunci</span>
                        @elseif ($canEdit)
                            <x-filament::button size="sm" outlined wire:click="mountAction('ubahMinggu', { week: {{ $week->id }} })">Ubah</x-filament::button>
                            <x-filament::icon-button :icon="\Filament\Support\Icons\Heroicon::ArrowUp" label="Tukar dengan pertemuan sebelumnya" :disabled="! $row['up']" wire:click="geserMinggu({{ $week->id }}, -1)" />
                            <x-filament::icon-button :icon="\Filament\Support\Icons\Heroicon::ArrowDown" label="Tukar dengan pertemuan sesudahnya" :disabled="! $row['down']" wire:click="geserMinggu({{ $week->id }}, 1)" />
                        @endif
                    </div>
                </li>
            @endif
        @endforeach
    </ol>

    @if ($last)
        <p class="text-sm text-[#0b3b38]/65">Terakhir diubah oleh {{ $last->editor?->name ?? 'pengguna yang sudah dihapus' }}, {{ $last->updated_at->locale('id')->translatedFormat('j F Y') }} pukul {{ $last->updated_at->format('H.i') }}</p>
    @endif
</div>
