{{-- Deret ikon menu di tablet (768 sampai 1023 px) saat sidebar ditutup (permintaan Stefano, 22 Des 2026).
     Di HP tidak tampil; di laptop Filament sendiri yang mengecilkan sidebar menjadi ikon. --}}
@php
    $groups = filament()->getNavigation();
@endphp
<nav data-tablet-rail aria-label="Menu ringkas"
     x-data="{}" x-show="! $store.sidebar.isOpen" x-cloak
     class="kira-tablet-rail">
    @foreach ($groups as $group)
        @php $items = collect($group->getItems())->filter(fn ($item) => filled($item->getIcon())); @endphp
        @continue($items->isEmpty())
        @if (! $loop->first)
            <span class="kira-tablet-rail-divider" aria-hidden="true"></span>
        @endif
        @foreach ($items as $item)
            @php $active = $item->isActive(); @endphp
            <a data-tablet-rail-item href="{{ $item->getUrl() }}" aria-label="{{ $item->getLabel() }}" title="{{ $item->getLabel() }}"
               @if ($active) aria-current="page" @endif
               @class(['kira-tablet-rail-item', 'kira-tablet-rail-item-active' => $active])>
                <x-filament::icon :icon="($active ? $item->getActiveIcon() : null) ?? $item->getIcon()" class="h-5 w-5" />
                @if (filled($badge = $item->getBadge()))
                    <span class="kira-tablet-rail-badge">{{ $badge }}</span>
                @endif
            </a>
        @endforeach
    @endforeach
</nav>
