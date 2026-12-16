@props(['href', 'label' => 'Kembali'])

<a href="{{ $href }}" data-back-link
   class="mb-4 inline-flex items-center gap-2 rounded-full px-3 py-2 text-sm font-semibold text-teal-dark hover:bg-white/70 focus:outline-none focus:ring-2 focus:ring-teal/30">
    <span aria-hidden="true">&larr;</span> {{ $label }}
</a>
