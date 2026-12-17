<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title ?? 'KIRA Academy' }} · KIRA Academy</title>
    <link rel="icon" type="image/png" href="{{ asset('images/kira-symbol.png') }}">
    @vite(['resources/css/app.css'])
</head>
@php
    // Susunan B (keputusan Stefano, 17 Des 2026): menu di atas, sama di HP, tablet, dan laptop.
    // Lebar isi: halaman formulir sempit agar mudah dibaca, dashboard lebar.
    $width = $width ?? 'max-w-3xl';
    $user = auth()->user();
    $nav = match ($user?->role) {
        \App\Enums\UserRole::Student => [
            ['Beranda', 'student.dashboard'], ['Jadwal', null], ['Materi', null],
            ['Presensi', null], ['Tugas & Karya', null], ['Rapor', null],
        ],
        \App\Enums\UserRole::Parent => [
            ['Beranda', 'parent.dashboard'], ['Jadwal Anak', null], ['Presensi', null],
            ['Rapor', null], ['Portofolio', null],
        ],
        default => [],
    };
    $tab = 'whitespace-nowrap rounded-full px-4 py-2 text-sm font-medium transition';
@endphp
<body class="flex min-h-screen flex-col bg-aqua font-body text-ink antialiased">
    <header class="sticky top-0 z-20 border-b border-teal/10 bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-6xl items-center gap-4 px-4 py-3 sm:px-6">
            <a href="{{ $user ? \App\Http\Controllers\LoginController::homeFor($user) : config('kira.landing_url') }}" class="inline-flex shrink-0">
                <img src="{{ asset('images/kira-logo.png') }}" alt="KIRA Academy" class="h-9 w-auto">
            </a>

            @if ($nav)
                <nav data-portal-nav aria-label="Menu utama" class="relative hidden flex-1 items-center gap-1 lg:flex">
                    @include('layouts._nav-items')
                </nav>
            @else
                <div class="flex-1"></div>
            @endif

            @auth
                <form method="POST" action="{{ route('logout') }}" class="flex items-center gap-3 text-sm">
                    @csrf
                    @if ($user->role->isStaff())
                        <a href="/panel" class="font-medium text-teal hover:underline">Panel Admin</a>
                    @endif
                    <span class="hidden max-w-40 truncate text-ink/70 sm:inline">{{ $user->name }}</span>
                    <button type="submit" class="rounded-full border border-ink/20 px-4 py-1.5 font-medium hover:bg-aqua">Keluar</button>
                </form>
            @else
                <nav data-public-nav aria-label="Menu pendaftaran" class="flex items-center gap-1 text-sm sm:gap-2">
                    <a href="{{ route('registration.start') }}" class="hidden rounded-full px-3 py-2 font-medium hover:bg-aqua sm:inline-block">Daftar</a>
                    <a href="{{ route('status.show') }}" class="rounded-full px-3 py-2 font-medium hover:bg-aqua">Cek Status</a>
                    <a href="{{ route('login') }}" class="rounded-full bg-teal px-4 py-2 font-semibold text-white hover:bg-teal-dark">Masuk</a>
                </nav>
            @endauth
        </div>

        @if ($nav)
            {{-- Di layar kecil dan tablet menu pindah ke baris sendiri yang bisa digeser. --}}
            <nav aria-label="Menu utama" class="relative flex gap-2 overflow-x-auto [scrollbar-width:none] border-t border-teal/10 px-4 py-2 sm:px-6 lg:hidden">
                @include('layouts._nav-items')
            </nav>
        @endif
    </header>

    @hasSection('hero')
        <section class="bg-gradient-to-br from-teal to-turquoise text-white">
            <div class="mx-auto {{ $width }} px-4 py-8 sm:px-6 sm:py-10">
                @yield('hero')
            </div>
        </section>
    @endif

    <main class="mx-auto w-full {{ $width }} flex-1 px-4 py-8 sm:px-6">
        @yield('content')
    </main>

    <footer class="py-8 text-center text-sm text-ink/60">
        &copy; {{ date('Y') }} KIRA Academy &middot; PT Tirta Widya Pradipta
    </footer>
</body>
</html>
