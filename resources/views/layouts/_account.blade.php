{{-- Nama pengguna dan tombol Keluar di bawah sidebar. $compact: di tablet hanya avatar dan ikon. --}}
@php $hide = $compact ? 'md:max-lg:hidden' : ''; @endphp
<form method="POST" action="{{ route('logout') }}"
      class="mt-4 flex items-center gap-3 border-t border-teal/10 pt-4 {{ $compact ? 'md:max-lg:flex-col md:max-lg:gap-2' : '' }}">
    @csrf
    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-aqua font-heading text-sm font-bold text-teal" title="{{ $user->name }}">
        {{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}
    </span>
    <span class="min-w-0 flex-1 truncate text-sm font-medium {{ $hide }}">{{ $user->name }}</span>
    <button type="submit" title="Keluar" class="flex items-center gap-1.5 rounded-lg px-2 py-2 text-sm font-medium text-ink/70 hover:bg-aqua hover:text-ink">
        <x-heroicon-o-arrow-left-start-on-rectangle class="h-5 w-5" aria-hidden="true" />
        <span class="{{ $compact ? 'sr-only' : '' }}">Keluar</span>
    </button>
</form>
