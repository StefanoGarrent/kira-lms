@props(['title', 'text'])

{{-- Banner sapaan Beranda siswa dan orang tua, sama gayanya dengan Dasbor staf (22 Des 2026). --}}
<div data-portal-banner class="relative isolate overflow-hidden rounded-3xl bg-gradient-to-br from-teal via-teal to-turquoise px-6 py-6 text-white shadow-lg shadow-teal/20 sm:px-8 sm:py-7">
    <svg aria-hidden="true" class="absolute inset-0 -z-10 h-full w-full opacity-20" xmlns="http://www.w3.org/2000/svg">
        <defs>
            <pattern id="portal-banner-dots" width="20" height="20" patternUnits="userSpaceOnUse">
                <circle cx="2" cy="2" r="1.5" fill="white" />
            </pattern>
        </defs>
        <rect width="100%" height="100%" fill="url(#portal-banner-dots)" />
    </svg>
    <div aria-hidden="true" class="absolute -top-20 -right-16 -z-10 h-56 w-56 rounded-full border-[26px] border-white/15"></div>
    <div aria-hidden="true" class="absolute right-40 -bottom-14 -z-10 hidden h-28 w-28 rounded-full bg-orange sm:block"></div>

    <p class="text-sm text-white/85">{{ now()->locale('id')->translatedFormat('l, j F Y') }}</p>
    <h1 class="mt-1 text-2xl font-bold sm:text-3xl">{{ $title }}</h1>
    <p class="mt-1 text-white/90">{{ $text }}</p>
    {{ $slot }}
</div>
