<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title ?? 'KIRA Academy' }} · KIRA Academy</title>
    <link rel="icon" type="image/png" href="{{ asset('images/kira-symbol.png') }}">
    @vite(['resources/css/app.css'])
    <script>if (localStorage.getItem('kira-sidebar') === 'collapsed') document.documentElement.classList.add('sidebar-collapsed');</script>
</head>
@php
    // Susunan tampilan (keputusan Stefano, 17 Des 2026): siswa dan orang tua memakai menu di sidebar kiri.
    // Laptop: sidebar penuh, bisa dikecilkan jadi ikon. Tablet: sidebar ikon saja. HP: tombol menu membuka laci dari kiri.
    // Profil (nama, peran, Keluar) ada di pojok kanan atas.
    // Pengunjung (belum login) dan staf tetap memakai header atas.
    $width = $width ?? 'max-w-3xl';
    $user = auth()->user();
    $nav = match ($user?->role) {
        \App\Enums\UserRole::Student => [
            ['Beranda', 'student.dashboard', 'home'], ['Jadwal', 'schedule', 'calendar'], ['Materi', null, 'book-open'],
            ['Presensi', null, 'clipboard-document-check'], ['Tugas & Karya', null, 'paint-brush'], ['Rapor', null, 'document-text'],
        ],
        \App\Enums\UserRole::Parent => [
            ['Beranda', 'parent.dashboard', 'home'], ['Jadwal Anak', 'schedule', 'calendar'], ['Presensi', null, 'clipboard-document-check'],
            ['Rapor', null, 'document-text'], ['Portofolio', null, 'photo'],
        ],
        default => [],
    };
    $home = $user ? \App\Http\Controllers\LoginController::homeFor($user) : config('kira.landing_url');
@endphp
<body class="min-h-screen bg-aqua font-body text-ink antialiased">
@if ($nav)
    <div class="flex min-h-screen overflow-x-clip">
        <aside data-portal-sidebar class="sticky top-0 hidden h-screen shrink-0 flex-col border-r border-teal/10 bg-white p-3 transition-[width] md:flex md:w-20 lg:w-64 lg:p-4 rail:w-20 rail:p-3">
            <a href="{{ $home }}" class="mb-6 flex h-12 items-center justify-center lg:justify-start lg:px-2 rail:justify-center rail:px-0">
                <img src="{{ asset('images/kira-logo.png') }}" alt="KIRA Academy" class="hidden h-9 w-auto lg:block rail:hidden">
                <img src="{{ asset('images/kira-symbol.png') }}" alt="KIRA Academy" class="h-9 w-auto lg:hidden rail:block">
            </a>
            <nav aria-label="Menu utama" class="flex flex-1 flex-col gap-1 overflow-y-auto">
                @include('layouts._nav-items', ['mode' => 'sidebar'])
            </nav>
            {{-- Hanya di laptop: kecilkan sidebar jadi ikon saja. Pilihan disimpan di browser. --}}
            <button type="button" data-sidebar-toggle onclick="kiraToggleSidebar()"
                    class="mt-4 hidden items-center gap-3 rounded-xl border-t border-teal/10 px-3 pt-4 pb-2 text-sm font-medium text-ink/60 hover:text-ink lg:flex rail:justify-center rail:px-0">
                <x-heroicon-o-chevron-double-left class="h-5 w-5 shrink-0 rail:hidden" aria-hidden="true" />
                <x-heroicon-o-chevron-double-right class="hidden h-5 w-5 shrink-0 rail:block" aria-hidden="true" />
                <span class="rail:sr-only">Kecilkan menu</span>
            </button>
        </aside>

        <div class="flex min-w-0 flex-1 flex-col">
            <header class="sticky top-0 z-20 flex items-center gap-3 border-b border-teal/10 bg-white/95 px-4 py-3 backdrop-blur sm:px-6">
                <button type="button" popovertarget="portal-drawer" aria-label="Buka menu"
                        class="-ml-1 rounded-lg p-2 text-ink hover:bg-aqua md:hidden">
                    <x-heroicon-o-bars-3 class="h-6 w-6" aria-hidden="true" />
                </button>
                <a href="{{ $home }}" class="inline-flex md:hidden"><img src="{{ asset('images/kira-logo.png') }}" alt="KIRA Academy" class="h-8 w-auto"></a>
                <div class="flex-1"></div>
                @include('layouts._profile-menu')
            </header>

            @include('layouts._page')
        </div>
    </div>

    {{-- Laci menu untuk HP: memakai popover bawaan browser, tertutup saat menekan di luar laci atau tombol Esc. --}}
    <div id="portal-drawer" popover data-portal-drawer
         class="inset-y-0 right-auto left-0 m-0 h-dvh max-h-none w-72 max-w-[85vw] flex-col border-0 bg-white p-4 shadow-xl backdrop:bg-ink/40 open:flex md:hidden">
        <div class="mb-6 flex items-center justify-between">
            <img src="{{ asset('images/kira-logo.png') }}" alt="KIRA Academy" class="h-8 w-auto">
            <button type="button" popovertarget="portal-drawer" popovertargetaction="hide" aria-label="Tutup menu"
                    class="rounded-lg p-2 text-ink hover:bg-aqua">
                <x-heroicon-o-x-mark class="h-6 w-6" aria-hidden="true" />
            </button>
        </div>
        <nav aria-label="Menu utama" class="flex flex-1 flex-col gap-1 overflow-y-auto">
            @include('layouts._nav-items', ['mode' => 'drawer'])
        </nav>
    </div>

    <script>
        function kiraToggleSidebar() {
            const collapsed = document.documentElement.classList.toggle('sidebar-collapsed');
            localStorage.setItem('kira-sidebar', collapsed ? 'collapsed' : 'open');
            document.querySelector('[data-sidebar-toggle] span').textContent = collapsed ? 'Lebarkan menu' : 'Kecilkan menu';
        }
        if (document.documentElement.classList.contains('sidebar-collapsed')) {
            document.querySelector('[data-sidebar-toggle] span').textContent = 'Lebarkan menu';
        }
        // Tutup menu profil saat menekan di luar menu.
        document.addEventListener('click', (e) => {
            const menu = document.querySelector('[data-profile-menu]');
            if (menu?.open && !menu.contains(e.target)) menu.open = false;
        });
    </script>
@else
    {{-- overflow-x-clip: hiasan latar tidak boleh membuat halaman bisa digeser ke samping. --}}
    <div class="flex min-h-screen flex-col overflow-x-clip">
        <header class="sticky top-0 z-20 border-b border-teal/10 bg-white/95 backdrop-blur">
            {{-- Selebar layar: logo di pojok kiri, menu di pojok kanan. --}}
            <div class="flex items-center gap-4 px-4 py-3 sm:px-6 lg:px-10">
                <a href="{{ $home }}" class="inline-flex shrink-0">
                    <img src="{{ asset('images/kira-logo.png') }}" alt="KIRA Academy" class="h-9 w-auto">
                </a>
                <div class="flex-1"></div>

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
        </header>

        @include('layouts._page')
    </div>
@endif
</body>
</html>
