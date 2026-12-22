{{-- Isi halaman: pita judul (jika ada), konten, dan footer. Dipakai layout sidebar dan layout header atas. --}}
@hasSection('hero')
    {{-- Banner teal bergrafis, sama gayanya dengan Dasbor dan halaman pengaturan (Panduan Gaya, 22 Des 2026). --}}
    <section data-page-banner class="relative isolate overflow-hidden bg-gradient-to-br from-teal via-teal to-turquoise text-white">
        <svg aria-hidden="true" class="absolute inset-0 -z-10 h-full w-full opacity-20" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <pattern id="page-banner-dots" width="22" height="22" patternUnits="userSpaceOnUse">
                    <circle cx="2" cy="2" r="1.6" fill="white" />
                </pattern>
            </defs>
            <rect width="100%" height="100%" fill="url(#page-banner-dots)" />
        </svg>
        <div aria-hidden="true" class="absolute -top-28 -right-24 -z-10 h-72 w-72 rounded-full border-[32px] border-white/10"></div>
        <div aria-hidden="true" class="absolute right-6 -bottom-16 -z-10 h-28 w-28 rounded-full bg-orange/90 xl:right-[7%] xl:-bottom-24 xl:h-44 xl:w-44"></div>
        @foreach ([['cpu-chip', 'top-6 right-[13%] -rotate-6'], ['code-bracket', 'top-20 right-[4%] rotate-6']] as [$icon, $pos])
            <span aria-hidden="true" class="absolute {{ $pos }} -z-10 hidden h-12 w-12 items-center justify-center rounded-2xl bg-white text-teal shadow-lg shadow-ink/20 xl:flex">
                <x-dynamic-component :component="'heroicon-o-' . $icon" class="h-6 w-6" />
            </span>
        @endforeach
        <div class="mx-auto {{ $width }} px-4 pt-8 pb-16 sm:px-6 sm:pt-10">
            @yield('hero')
        </div>
    </section>
@endif

{{-- overflow-x-clip: hiasan latar tidak menimpa sidebar siswa dan orang tua. --}}
<div data-page-ground class="relative isolate flex flex-1 flex-col overflow-x-clip">
    @if ($__env->hasSection('hero') || ($ground ?? false))
        <svg aria-hidden="true" class="absolute inset-0 -z-10 h-full w-full" xmlns="http://www.w3.org/2000/svg">
            <defs>
                <pattern id="page-ground-dots" width="24" height="24" patternUnits="userSpaceOnUse">
                    <circle cx="2" cy="2" r="1.6" fill="#009b91" fill-opacity="0.18" />
                </pattern>
            </defs>
            <rect width="100%" height="100%" fill="url(#page-ground-dots)" />
        </svg>
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 -z-10 hidden lg:block">
            <div class="absolute top-24 -left-20 h-52 w-52 rounded-full bg-turquoise/25 blur-2xl"></div>
            <div class="absolute top-20 -right-24 h-56 w-56 rounded-full border-[24px] border-orange/25"></div>
        </div>
    @endif

    <main class="mx-auto w-full {{ $width }} flex-1 px-4 py-8 sm:px-6">
        @yield('content')
    </main>

    <footer class="py-8 text-center text-sm text-ink/60">
        &copy; {{ date('Y') }} KIRA Academy &middot; PT Tirta Widya Pradipta
    </footer>
</div>
