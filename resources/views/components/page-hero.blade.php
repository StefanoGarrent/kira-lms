@props(['eyebrow' => null, 'title', 'back' => null, 'backLabel' => 'Kembali'])

{{-- Pita judul teal di atas halaman publik. --}}
@if ($back)
    <x-back-link :href="$back" :label="$backLabel" tone="light" />
@endif
@if ($eyebrow)
    <p class="text-sm font-semibold uppercase tracking-wide text-white/80">{{ $eyebrow }}</p>
@endif
<h1 class="mt-1 text-2xl font-bold sm:text-3xl lg:text-4xl">{{ $title }}</h1>
@if ($slot->isNotEmpty())
    <div class="mt-3 max-w-2xl text-white/90">{{ $slot }}</div>
@endif
