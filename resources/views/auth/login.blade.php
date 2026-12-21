@extends('layouts.public', ['title' => 'Masuk', 'width' => 'max-w-6xl'])

@php
    $input = 'block w-full rounded-xl border border-ink/15 bg-white py-3 pr-4 pl-11 text-base text-ink shadow-sm transition focus:border-teal focus:outline-none focus:ring-4 focus:ring-teal/15';
    $label = 'mb-1.5 block text-sm font-medium text-ink';
    // Ikon kecil yang "melayang" di panel grafis: tema kelas KIRA (AI, coding, robotik, sains).
    $chips = [
        ['cpu-chip', 'top-[7%] left-[42%] -rotate-6'],
        ['code-bracket', 'top-[12%] right-[12%] rotate-6'],
        ['light-bulb', 'bottom-[30%] right-[6%] -rotate-3'],
        ['puzzle-piece', 'bottom-[14%] left-[14%] rotate-12'],
    ];
@endphp

@section('content')
    {{-- Cahaya latar boleh melewati tepi konten; pembungkus halaman di layout yang memotongnya di tepi layar (overflow-x-clip). --}}
    <div class="relative py-2">
        {{-- Aksen latar di belakang kartu. --}}
        <div aria-hidden="true" class="pointer-events-none absolute -top-10 -left-16 h-56 w-56 rounded-full bg-turquoise/25 blur-3xl"></div>
        <div aria-hidden="true" class="pointer-events-none absolute -right-10 -bottom-12 h-64 w-64 rounded-full bg-orange/20 blur-3xl"></div>

        <div class="relative grid overflow-hidden rounded-[2rem] bg-white shadow-xl shadow-teal/10 lg:grid-cols-2">
            {{-- Panel grafis: di HP jadi pita pendek di atas formulir. --}}
            <div data-login-art class="relative isolate overflow-hidden bg-gradient-to-br from-teal via-teal to-turquoise px-6 py-10 text-white sm:px-10 lg:py-14">
                <svg aria-hidden="true" class="absolute inset-0 -z-10 h-full w-full opacity-20" xmlns="http://www.w3.org/2000/svg">
                    <defs>
                        <pattern id="login-dots" width="22" height="22" patternUnits="userSpaceOnUse">
                            <circle cx="2" cy="2" r="1.6" fill="white" />
                        </pattern>
                    </defs>
                    <rect width="100%" height="100%" fill="url(#login-dots)" />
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
                    <img src="{{ asset('images/kira-logo-negative.png') }}" alt="KIRA Academy" class="h-10 w-auto self-start lg:h-12">
                    <p class="mt-6 text-xs font-semibold tracking-[0.2em] text-white/80 uppercase lg:mt-10">LMS KIRA Academy</p>
                    <h1 class="mt-2 font-heading text-2xl leading-tight font-bold sm:text-3xl lg:text-4xl">
                        Selamat datang<span class="text-orange-soft">!</span>
                    </h1>
                    <p class="mt-3 max-w-sm text-sm text-white/85 sm:text-base">
                        Pantau jadwal, materi, presensi, dan rapor di satu tempat.
                    </p>
                    <ul class="mt-6 hidden gap-2 text-sm lg:flex lg:flex-wrap">
                        @foreach (['Siswa', 'Orang tua', 'Staf'] as $who)
                            <li class="rounded-full bg-white/15 px-3 py-1 font-medium ring-1 ring-white/25">{{ $who }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>

            {{-- Formulir masuk. --}}
            <div class="px-6 py-10 sm:px-10 lg:px-14 lg:py-16">
                <h2 class="font-heading text-2xl font-bold text-ink">Masuk ke akun Anda</h2>
                <p class="mt-1 text-sm text-ink/60">Gunakan email yang didaftarkan ke KIRA Academy.</p>

                <form method="POST" action="{{ route('login.store') }}" class="mt-8 space-y-5">
                    @csrf
                    <div>
                        <label for="email" class="{{ $label }}">Email</label>
                        <div class="relative">
                            <x-heroicon-o-envelope class="pointer-events-none absolute top-1/2 left-4 h-5 w-5 -translate-y-1/2 text-ink/40" aria-hidden="true" />
                            <input id="email" name="email" type="email" value="{{ old('email') }}" class="{{ $input }}" autocomplete="username" placeholder="nama@email.com" required autofocus>
                        </div>
                        @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="password" class="{{ $label }}">Kata sandi</label>
                        <div class="relative">
                            <x-heroicon-o-lock-closed class="pointer-events-none absolute top-1/2 left-4 h-5 w-5 -translate-y-1/2 text-ink/40" aria-hidden="true" />
                            <input id="password" name="password" type="password" class="{{ $input }}" autocomplete="current-password" required>
                        </div>
                        @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <label class="flex items-center gap-2 text-sm text-ink/80">
                        <input type="checkbox" name="remember" value="1" class="h-4 w-4 accent-teal"> Ingat saya
                    </label>
                    <button type="submit" class="group flex w-full items-center justify-center gap-2 rounded-full bg-teal px-6 py-3.5 font-semibold text-white shadow-lg shadow-teal/30 transition hover:bg-teal-dark">
                        Masuk
                        <x-heroicon-o-arrow-right class="h-5 w-5 transition group-hover:translate-x-0.5" aria-hidden="true" />
                    </button>
                </form>

                <div class="mt-8 flex items-center gap-3 text-xs text-ink/40">
                    <span class="h-px flex-1 bg-ink/10"></span> belum punya akun? <span class="h-px flex-1 bg-ink/10"></span>
                </div>
                <a href="{{ route('status.show') }}" class="mt-4 flex w-full items-center justify-center rounded-full border border-teal/30 px-6 py-3 text-sm font-semibold text-teal transition hover:bg-aqua">
                    Cek status pendaftaran
                </a>
            </div>
        </div>
    </div>
@endsection
