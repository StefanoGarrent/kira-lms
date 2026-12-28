{{-- Kelas & Kurikulum (mockup disetujui Stefano, 28 Des 2026). --}}
<x-filament-panels::page>
    <nav aria-label="Bagian halaman" class="kira-pills" x-data x-init="$el.querySelector('[aria-current]')?.scrollIntoView({ inline: 'center', block: 'nearest' })">
        @foreach ($this->tabs() as $key => $label)
            <button type="button" wire:click="$set('tab', '{{ $key }}')" @if ($tab === $key) aria-current="page" @endif class="kira-pill">{{ $label }}</button>
        @endforeach
    </nav>

    @include('filament.pages.kelas-kurikulum._' . (array_key_exists($tab, $this->tabs()) ? $tab : 'jadwal'), [
        'tones' => ['ai_fantasy_zoo' => 'bg-[#fff1e0]', 'ai_smart_life' => 'bg-[#dff4f1]', 'ai_magic_world' => 'bg-[#e6f0ff]', 'ai_super_builder' => 'bg-[#efe9fd]'],
        'manage' => $this->canManage(),
    ])
</x-filament-panels::page>
