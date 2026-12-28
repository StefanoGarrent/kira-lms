{{--
    Item menu portal. Menu tanpa route belum dibuat: tampil redup dengan label "segera".
    $mode: 'sidebar' (laptop penuh atau ikon bila dikecilkan, tablet ikon saja) atau 'drawer' (laci menu di HP, selalu dengan nama).
--}}
@php
    $compact = $mode === 'sidebar';
    $item = 'group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition'
        . ($compact ? ' rail:justify-center rail:px-0' : '');
    $text = $compact ? 'rail:sr-only' : '';
    $badge = 'ml-auto rounded-full bg-ink/5 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide' . ($compact ? ' rail:hidden' : '');
@endphp
@foreach ($nav as [$label, $route, $icon])
    @if ($route)
        @php $active = request()->routeIs($route) || ($route === 'schedule' && request()->routeIs('child.show')); @endphp
        <a href="{{ route($route) }}" title="{{ $label }}" @if ($active) aria-current="page" @endif
           class="{{ $item }} {{ $active ? 'bg-teal text-white shadow-sm' : 'text-ink hover:bg-aqua' }}">
            <x-dynamic-component :component="'heroicon-o-' . $icon" class="h-5 w-5 shrink-0" aria-hidden="true" />
            <span class="{{ $text }}">{{ $label }}</span>
        </a>
    @else
        <span aria-disabled="true" title="{{ $label }} (segera hadir)" class="{{ $item }} cursor-default text-ink/45">
            <x-dynamic-component :component="'heroicon-o-' . $icon" class="h-5 w-5 shrink-0" aria-hidden="true" />
            <span class="{{ $text }}">{{ $label }}</span>
            <span class="{{ $badge }}" aria-hidden="true">segera</span><span class="sr-only"> (Segera hadir)</span>
        </span>
    @endif
@endforeach
