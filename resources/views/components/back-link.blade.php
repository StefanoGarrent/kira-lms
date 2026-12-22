@props(['href', 'label' => 'Kembali', 'tone' => 'dark'])

<a href="{{ $href }}" data-back-link
   class="-ml-3 mb-3 inline-flex items-center gap-2 rounded-full px-3 py-2 text-sm font-semibold focus:outline-none focus:ring-2 {{ $tone === 'light' ? 'text-white hover:bg-white/15 focus:ring-white/40' : 'text-teal-dark hover:bg-white/70 focus:ring-teal/30' }}">
    <span aria-hidden="true">&larr;</span> {{ $label }}
</a>
