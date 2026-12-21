{{-- Ganti kata sandi staf (22 Des 2026): bergaya sama dengan halaman Masuk, panel grafis teal + formulir. --}}
@php
    use Filament\Support\Icons\Heroicon;

    $chips = [
        [Heroicon::OutlinedKey, 'top-[8%] left-[44%] -rotate-6'],
        [Heroicon::OutlinedShieldCheck, 'top-[14%] right-[10%] rotate-6'],
        [Heroicon::OutlinedLockClosed, 'bottom-[30%] right-[7%] -rotate-3'],
        [Heroicon::OutlinedFingerPrint, 'bottom-[8%] left-[46%] rotate-12'],
    ];
    $tips = ['Minimal 8 karakter', 'Gabungkan huruf dan angka', 'Jangan bagikan ke siapa pun'];
    $user = filament()->auth()->user();
@endphp

<x-filament-panels::page>
    <div class="relative">
        <div aria-hidden="true" class="pointer-events-none absolute -top-10 -left-16 h-56 w-56 rounded-full bg-[#00bdaa]/25 blur-3xl"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -right-10 -bottom-12 h-64 w-64 rounded-full bg-[#ff8a00]/20 blur-3xl"></div>

        <div class="relative grid overflow-hidden rounded-[2rem] bg-white shadow-xl shadow-[#009b91]/10 lg:grid-cols-2">
            <div data-password-art class="relative isolate overflow-hidden bg-gradient-to-br from-[#009b91] via-[#009b91] to-[#00bdaa] px-6 py-10 text-white sm:px-10 lg:py-14">
                <svg aria-hidden="true" class="absolute inset-0 -z-10 h-full w-full opacity-20" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <pattern id="panel-password-dots" width="22" height="22" patternUnits="userSpaceOnUse">
                            <circle cx="2" cy="2" r="1.6" fill="white" />
                        </pattern>
                    </defs>
                    <rect width="100%" height="100%" fill="url(#panel-password-dots)" />
                </svg>
                <div aria-hidden="true" class="absolute -top-24 -right-24 -z-10 h-72 w-72 rounded-full border-[28px] border-white/10"></div>
                <div aria-hidden="true" class="absolute -right-10 -bottom-14 -z-10 h-28 w-28 rounded-full bg-[#ff8a00]/90 lg:right-auto lg:-bottom-16 lg:-left-10 lg:h-48 lg:w-48"></div>
                <div aria-hidden="true" class="absolute bottom-20 left-28 -z-10 hidden h-6 w-6 rounded-full bg-white/80 lg:block"></div>
                <svg aria-hidden="true" class="absolute right-8 bottom-10 -z-10 hidden h-16 w-40 text-white/40 lg:block" viewBox="0 0 160 60" fill="none">
                    <path d="M2 40 C 22 5, 42 5, 58 30 S 96 58, 112 28 S 146 4, 158 22" stroke="currentColor" stroke-width="5" stroke-linecap="round" />
                </svg>

                @foreach ($chips as [$icon, $pos])
                    <span aria-hidden="true" class="absolute {{ $pos }} hidden h-12 w-12 items-center justify-center rounded-2xl bg-white text-[#009b91] shadow-lg shadow-black/20 lg:flex">
                        <x-filament::icon :icon="$icon" class="h-6 w-6" />
                    </span>
                @endforeach

                <div class="relative flex h-full flex-col justify-center lg:px-6">
                    <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-white/15 ring-1 ring-white/30" aria-hidden="true">
                        <x-filament::icon :icon="Heroicon::OutlinedKey" class="h-7 w-7" />
                    </span>
                    <p class="mt-6 text-xs font-semibold tracking-[0.2em] text-white/80 uppercase lg:mt-8">Keamanan akun</p>
                    <p class="mt-2 text-2xl leading-tight font-bold sm:text-3xl lg:text-4xl" style="font-family: Montserrat, sans-serif">
                        Jaga akun tetap aman<span class="text-[#ffb347]">!</span>
                    </p>
                    <ul class="mt-5 hidden space-y-2 text-sm text-white/90 lg:block">
                        @foreach ($tips as $tip)
                            <li class="flex items-center gap-2">
                                <x-filament::icon :icon="Heroicon::OutlinedCheckCircle" class="h-5 w-5 shrink-0 text-[#ffb347]" />
                                {{ $tip }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            <div class="px-6 py-10 sm:px-10 lg:px-14 lg:py-14">
                <p class="text-sm text-[#0b3b38]/60">{{ $user->name }} &middot; {{ $user->role->label() }}</p>
                <div class="mt-6">
                    {{ $this->content }}
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
