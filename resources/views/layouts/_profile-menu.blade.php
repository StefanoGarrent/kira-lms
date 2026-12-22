{{-- Profil di pojok kanan atas: avatar dan nama; ditekan untuk melihat peran, Ganti kata sandi, dan Keluar. --}}
<details data-profile-menu class="relative">
    <summary class="flex cursor-pointer list-none items-center gap-2 rounded-full py-1 pr-2 pl-1 hover:bg-aqua [&::-webkit-details-marker]:hidden">
        {{-- Avatar sama dengan panel staf: inisial oranye. --}}
        <img src="{{ (new \App\Filament\Support\KiraAvatarProvider)->get($user) }}" alt="" class="h-9 w-9 shrink-0 rounded-full">
        <span class="hidden max-w-40 truncate text-sm font-medium sm:inline">{{ $user->name }}</span>
        <x-heroicon-o-chevron-down class="h-4 w-4 text-ink/50" aria-hidden="true" />
        <span class="sr-only">Buka menu profil</span>
    </summary>
    <div class="absolute right-0 mt-2 w-60 rounded-2xl border border-teal/10 bg-white p-2 shadow-lg">
        <div class="border-b border-teal/10 px-3 pt-2 pb-3">
            <p class="truncate text-sm font-semibold">{{ $user->name }}</p>
            <p class="text-xs text-ink/60">{{ $user->role->label() }}</p>
            <p class="text-xs [overflow-wrap:anywhere] text-ink/60">{{ $user->email }}</p>
        </div>
        <a href="{{ route('password.edit') }}" class="mt-1 flex items-center gap-2 rounded-xl px-3 py-2 text-sm font-medium text-ink/80 hover:bg-aqua hover:text-ink">
            <x-heroicon-o-key class="h-5 w-5" aria-hidden="true" />
            Ganti kata sandi
        </a>
        <form method="POST" action="{{ route('logout') }}" class="pt-1">
            @csrf
            <button type="submit" class="flex w-full items-center gap-2 rounded-xl px-3 py-2 text-left text-sm font-medium text-ink/80 hover:bg-aqua hover:text-ink">
                <x-heroicon-o-arrow-left-start-on-rectangle class="h-5 w-5" aria-hidden="true" />
                Keluar
            </button>
        </form>
    </div>
</details>
