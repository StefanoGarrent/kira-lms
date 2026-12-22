{{-- Kotak "Langkah berikutnya". Sementara berisi tanggal kelas pertama; pengajuan trial menyusul (PB-34, Sprint 3). --}}
<div class="flex h-full flex-col rounded-3xl border border-teal/10 bg-white p-6 shadow-lg shadow-teal/10">
    <div class="flex items-center gap-3">
        <span aria-hidden="true" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-[#fff1e0] text-[#a85a00]">
            <x-heroicon-o-calendar-days class="h-6 w-6" />
        </span>
        <div>
            <p class="text-sm text-ink/60">Langkah berikutnya</p>
            <h2 class="font-bold">Kelas pertama dimulai</h2>
        </div>
    </div>
    <p class="mt-4 font-heading text-xl font-bold text-teal-dark">{{ \App\Models\Lead::firstClassDate()->translatedFormat('l, j F Y') }}</p>
    <p class="mt-1 text-sm text-ink/70">{{ $message }}</p>
    <div class="mt-auto pt-5">
        <a href="https://wa.me/{{ config('kira.whatsapp_admin') }}" target="_blank" rel="noopener"
           class="inline-flex w-full items-center justify-center gap-2 rounded-full bg-teal px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-teal/30 transition hover:bg-teal-dark sm:w-auto">
            <x-heroicon-o-chat-bubble-left-right class="h-5 w-5" aria-hidden="true" />
            Tanya Admin
        </a>
    </div>
</div>
