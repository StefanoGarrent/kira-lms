{{-- Isi halaman: pita judul (jika ada), konten, dan footer. Dipakai layout sidebar dan layout header atas. --}}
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
