@props(['id', 'title', 'icon', 'tone' => 'teal', 'subtitle' => null])

{{-- Kartu satu bagian formulir: ikon berwarna, judul, dan keterangan singkat. --}}
<section id="{{ $id }}" data-form-section aria-labelledby="{{ $id }}-judul"
         class="scroll-mt-36 rounded-3xl border border-teal/10 bg-white p-5 shadow-lg shadow-teal/10 sm:p-8">
    <div class="mb-6 flex items-center gap-3">
        <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl {{ $tone === 'orange' ? 'bg-[#fff1e0] text-[#a85a00]' : 'bg-[#dff4f1] text-teal-dark' }}" aria-hidden="true">
            <x-dynamic-component :component="'heroicon-o-' . $icon" class="h-6 w-6" />
        </span>
        <div>
            <h2 id="{{ $id }}-judul" class="text-lg font-bold sm:text-xl">{{ $title }}</h2>
            @if ($subtitle)
                <p class="text-sm text-ink/60">{{ $subtitle }}</p>
            @endif
        </div>
    </div>
    <div class="space-y-5">{{ $slot }}</div>
</section>
