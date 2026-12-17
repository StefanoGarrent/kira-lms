{{-- Item menu portal. Menu tanpa route belum dibuat: tampil redup dengan label "segera". --}}
@foreach ($nav as [$label, $route])
    @if ($route)
        <a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif
           class="{{ $tab }} {{ request()->routeIs($route) ? 'bg-teal text-white' : 'text-ink hover:bg-aqua' }}">{{ $label }}</a>
    @else
        <span aria-disabled="true" title="Segera hadir" class="{{ $tab }} cursor-default text-ink/45">
            {{ $label }} <span class="ml-1 rounded-full bg-ink/5 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide">segera</span><span class="sr-only"> (Segera hadir)</span>
        </span>
    @endif
@endforeach
