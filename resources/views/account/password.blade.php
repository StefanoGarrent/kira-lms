@extends('layouts.public', ['title' => 'Ganti kata sandi', 'width' => 'max-w-6xl'])

{{-- Ganti kata sandi (22 Des 2026): bergaya sama dengan halaman Masuk, panel grafis teal + formulir. --}}
@php
    $user = auth()->user();
    $input = 'block w-full rounded-xl border border-ink/15 bg-white py-3 pr-4 pl-11 text-base text-ink shadow-sm transition focus:border-teal focus:outline-none focus:ring-4 focus:ring-teal/15';
    $label = 'mb-1.5 block text-sm font-medium text-ink';
    $chips = [
        ['key', 'top-[8%] left-[44%] -rotate-6'],
        ['shield-check', 'top-[14%] right-[10%] rotate-6'],
        ['lock-closed', 'bottom-[30%] right-[7%] -rotate-3'],
        ['finger-print', 'bottom-[8%] left-[46%] rotate-12'],
    ];
    $tips = ['Minimal 8 karakter', 'Gabungkan huruf dan angka', 'Jangan bagikan ke siapa pun'];
@endphp

@section('content')
    <div class="relative py-2">
        <div aria-hidden="true" class="pointer-events-none absolute -top-10 -left-16 h-56 w-56 rounded-full bg-turquoise/25 blur-3xl"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -right-10 -bottom-12 h-64 w-64 rounded-full bg-orange/20 blur-3xl"></div>

        <div class="relative grid overflow-hidden rounded-[2rem] bg-white shadow-xl shadow-teal/10 lg:grid-cols-2">
            {{-- Panel grafis: di HP jadi pita pendek di atas formulir. --}}
            <div data-password-art class="relative isolate overflow-hidden bg-gradient-to-br from-teal via-teal to-turquoise px-6 py-10 text-white sm:px-10 lg:py-14">
                <svg aria-hidden="true" class="absolute inset-0 -z-10 h-full w-full opacity-20" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <pattern id="password-dots" width="22" height="22" patternUnits="userSpaceOnUse">
                            <circle cx="2" cy="2" r="1.6" fill="white" />
                        </pattern>
                    </defs>
                    <rect width="100%" height="100%" fill="url(#password-dots)" />
                </svg>
                <div aria-hidden="true" class="absolute -top-24 -right-24 -z-10 h-72 w-72 rounded-full border-[28px] border-white/10"></div>
                <div aria-hidden="true" class="absolute -right-10 -bottom-14 -z-10 h-28 w-28 rounded-full bg-orange/90 lg:right-auto lg:-bottom-16 lg:-left-10 lg:h-48 lg:w-48"></div>
                <div aria-hidden="true" class="absolute bottom-20 left-28 -z-10 hidden h-6 w-6 rounded-full bg-white/80 lg:block"></div>
                <svg aria-hidden="true" class="absolute right-8 bottom-10 -z-10 hidden h-16 w-40 text-white/40 lg:block" viewBox="0 0 160 60" fill="none">
                    <path d="M2 40 C 22 5, 42 5, 58 30 S 96 58, 112 28 S 146 4, 158 22" stroke="currentColor" stroke-width="5" stroke-linecap="round" />
                </svg>

                @foreach ($chips as [$icon, $pos])
                    <span aria-hidden="true" class="absolute {{ $pos }} hidden h-12 w-12 items-center justify-center rounded-2xl bg-white text-teal shadow-lg shadow-ink/20 lg:flex">
                        <x-dynamic-component :component="'heroicon-o-' . $icon" class="h-6 w-6" />
                    </span>
                @endforeach

                <div class="relative flex h-full flex-col justify-center lg:px-6">
                    <span class="flex h-14 w-14 items-center justify-center rounded-2xl bg-white/15 ring-1 ring-white/30" aria-hidden="true">
                        <x-heroicon-o-key class="h-7 w-7" />
                    </span>
                    <p class="mt-6 text-xs font-semibold tracking-[0.2em] text-white/80 uppercase lg:mt-8">Keamanan akun</p>
                    <h1 class="mt-2 font-heading text-2xl leading-tight font-bold sm:text-3xl lg:text-4xl">
                        Jaga akun tetap aman<span class="text-orange-soft">!</span>
                    </h1>
                    <ul class="mt-5 hidden space-y-2 text-sm text-white/90 lg:block">
                        @foreach ($tips as $tip)
                            <li class="flex items-center gap-2">
                                <x-heroicon-o-check-circle class="h-5 w-5 shrink-0 text-orange-soft" aria-hidden="true" />
                                {{ $tip }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>

            {{-- Formulir ganti kata sandi. --}}
            <div class="px-6 py-10 sm:px-10 lg:px-14 lg:py-14">
                <a href="{{ \App\Http\Controllers\LoginController::homeFor($user) }}" class="inline-flex items-center gap-1 text-sm font-medium text-teal hover:text-teal-dark">
                    <x-heroicon-o-arrow-left class="h-4 w-4" aria-hidden="true" />
                    Kembali ke dashboard
                </a>
                <h2 class="mt-4 font-heading text-2xl font-bold text-ink">Ganti kata sandi</h2>
                <p class="mt-1 text-sm text-ink/60">{{ $user->name }} &middot; {{ $user->role->label() }}</p>

                @if (session('status'))
                    <div role="status" class="mt-6 flex items-center gap-3 rounded-2xl bg-teal/10 px-4 py-3 font-medium text-teal-dark">
                        <x-heroicon-o-check-circle class="h-6 w-6 shrink-0" aria-hidden="true" />
                        {{ session('status') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('password.update') }}" class="mt-8 space-y-5">
                    @csrf
                    @method('PUT')
                    <div>
                        <label for="current_password" class="{{ $label }}">Kata sandi sekarang</label>
                        <div class="relative">
                            <x-heroicon-o-lock-closed class="pointer-events-none absolute top-1/2 left-4 h-5 w-5 -translate-y-1/2 text-ink/40" aria-hidden="true" />
                            <input id="current_password" name="current_password" type="password" class="{{ $input }}" autocomplete="current-password" required>
                        </div>
                        @error('current_password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="password" class="{{ $label }}">Kata sandi baru <span class="text-ink/50">(minimal 8 karakter)</span></label>
                        <div class="relative">
                            <x-heroicon-o-key class="pointer-events-none absolute top-1/2 left-4 h-5 w-5 -translate-y-1/2 text-ink/40" aria-hidden="true" />
                            <input id="password" name="password" type="password" class="{{ $input }}" autocomplete="new-password" required>
                        </div>
                        @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="password_confirmation" class="{{ $label }}">Ulangi kata sandi baru</label>
                        <div class="relative">
                            <x-heroicon-o-shield-check class="pointer-events-none absolute top-1/2 left-4 h-5 w-5 -translate-y-1/2 text-ink/40" aria-hidden="true" />
                            <input id="password_confirmation" name="password_confirmation" type="password" class="{{ $input }}" autocomplete="new-password" required>
                        </div>
                    </div>
                    <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-full bg-teal px-6 py-3.5 text-base font-semibold text-white shadow-lg shadow-teal/30 transition hover:brightness-105">
                        Simpan kata sandi baru
                        <x-heroicon-o-arrow-right class="h-5 w-5" aria-hidden="true" />
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
