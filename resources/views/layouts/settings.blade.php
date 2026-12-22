<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title ?? 'Pengaturan akun' }} · KIRA Academy</title>
    <link rel="icon" type="image/png" href="{{ asset('images/kira-symbol.png') }}">
    @vite(['resources/css/app.css'])
</head>
{{--
    Halaman pengaturan akun (mockup A disetujui Stefano, 22 Des 2026): berdiri sendiri tanpa sidebar,
    tombol Kembali di bilah atas, banner teal bergrafis, kartu formulir menumpang di atas latar berpola.
    Dipakai siswa, orang tua, dan staf.
--}}
@php
    $user = auth()->user();
    $home = \App\Http\Controllers\LoginController::homeFor($user);
    $bannerChips = [
        ['key', 'top-5 left-[16%] -rotate-6'],
        ['shield-check', 'top-7 right-[20%] rotate-6'],
        ['lock-closed', 'right-[8%] bottom-12 -rotate-3'],
    ];
@endphp
<body class="min-h-screen bg-aqua font-body text-ink antialiased">
<div class="flex min-h-screen flex-col overflow-x-clip">
    <header class="sticky top-0 z-30 border-b border-teal/10 bg-white/95 backdrop-blur">
        <div class="flex items-center gap-3 px-4 py-3 sm:px-6 lg:px-10">
            <a href="{{ $home }}" data-settings-back class="inline-flex items-center gap-1.5 rounded-full border border-teal/30 px-3 py-1.5 text-sm font-medium text-teal-dark hover:bg-aqua">
                <x-heroicon-o-arrow-left class="h-4 w-4" aria-hidden="true" />
                Kembali
            </a>
            <img src="{{ asset('images/kira-logo.png') }}" alt="KIRA Academy" class="h-8 w-auto sm:h-9">
            <div class="ml-auto">@include('layouts._profile-menu')</div>
        </div>
    </header>

    <section data-settings-banner class="relative isolate overflow-hidden bg-gradient-to-br from-teal via-teal to-turquoise text-white">
        <svg aria-hidden="true" class="absolute inset-0 -z-10 h-full w-full opacity-20" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <pattern id="settings-banner-dots" width="22" height="22" patternUnits="userSpaceOnUse">
                    <circle cx="2" cy="2" r="1.6" fill="white" />
                </pattern>
            </defs>
            <rect width="100%" height="100%" fill="url(#settings-banner-dots)" />
        </svg>
        <div aria-hidden="true" class="absolute -top-28 -right-24 -z-10 h-72 w-72 rounded-full border-[32px] border-white/10"></div>
        <div aria-hidden="true" class="absolute -bottom-20 -left-12 -z-10 h-40 w-40 rounded-full bg-orange/90 sm:h-48 sm:w-48"></div>
        @foreach ($bannerChips as [$icon, $pos])
            <span aria-hidden="true" class="absolute {{ $pos }} hidden h-12 w-12 items-center justify-center rounded-2xl bg-white text-teal shadow-lg shadow-ink/20 md:flex">
                <x-dynamic-component :component="'heroicon-o-' . $icon" class="h-6 w-6" />
            </span>
        @endforeach
        <div class="mx-auto max-w-xl px-4 pt-10 pb-24 text-center sm:pt-12 sm:pb-28">
            <p class="text-xs font-semibold tracking-[0.2em] text-white/85 uppercase">Pengaturan akun</p>
            <h1 class="mt-2 font-heading text-3xl font-bold sm:text-4xl">@yield('heading')</h1>
        </div>
    </section>

    <main class="relative isolate flex-1">
        {{-- Latar bawah: pola titik dan bentuk-bentuk aksen. --}}
        <svg aria-hidden="true" class="absolute inset-0 -z-10 h-full w-full" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <pattern id="settings-ground-dots" width="24" height="24" patternUnits="userSpaceOnUse">
                    <circle cx="2" cy="2" r="1.6" fill="#009b91" fill-opacity="0.18" />
                </pattern>
            </defs>
            <rect width="100%" height="100%" fill="url(#settings-ground-dots)" />
        </svg>
        {{-- Tanpa overflow-hidden agar bentuk di tepi bawah tidak terpotong lurus; tepi kiri/kanan dipotong pembungkus halaman. --}}
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10">
            <div class="absolute top-32 -left-16 h-52 w-52 rounded-full bg-turquoise/25 blur-2xl"></div>
            <div class="absolute top-16 -right-20 h-56 w-56 rounded-full border-[24px] border-orange/30"></div>
            <div class="absolute -right-10 bottom-0 h-20 w-20 rounded-full bg-orange/85 sm:-bottom-20 sm:h-36 sm:w-36"></div>
            <div class="absolute top-16 left-[12%] h-4 w-4 rounded-full bg-orange"></div>
            <div class="absolute top-10 right-[28%] hidden h-3.5 w-3.5 rotate-12 rounded bg-teal md:block"></div>
            <svg class="absolute bottom-10 left-8 hidden h-14 w-44 text-teal/35 md:block" viewBox="0 0 160 60" fill="none">
                <path d="M2 40 C 22 5, 42 5, 58 30 S 96 58, 112 28 S 146 4, 158 22" stroke="currentColor" stroke-width="6" stroke-linecap="round" />
            </svg>
            <span class="absolute top-40 left-[9%] hidden h-12 w-12 -rotate-12 items-center justify-center rounded-2xl border border-teal/10 bg-white text-teal shadow-md lg:flex">
                <x-heroicon-o-finger-print class="h-6 w-6" />
            </span>
            <span class="absolute top-72 right-[9%] hidden h-12 w-12 rotate-6 items-center justify-center rounded-2xl border border-teal/10 bg-white text-teal shadow-md lg:flex">
                <x-heroicon-o-computer-desktop class="h-6 w-6" />
            </span>
        </div>

        <div class="mx-auto -mt-16 w-full max-w-lg px-4 pb-16 sm:-mt-20">
            @yield('content')
        </div>
    </main>

    <footer class="py-6 text-center text-sm text-ink/60">
        &copy; {{ date('Y') }} KIRA Academy &middot; PT Tirta Widya Pradipta
    </footer>
</div>
<script>
    // Tutup menu profil saat mengetuk di luar menu.
    document.addEventListener('click', (e) => {
        document.querySelectorAll('[data-profile-menu][open]').forEach((d) => { if (!d.contains(e.target)) d.removeAttribute('open'); });
    });
</script>
</body>
</html>
