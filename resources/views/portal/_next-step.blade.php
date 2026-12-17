{{-- Kotak "Langkah berikutnya". Sementara berisi tanggal kelas pertama; pengajuan trial menyusul (PB-34, Sprint 3). --}}
@php
    $firstClass = \Illuminate\Support\Carbon::parse(config('kira.first_class_date'))->locale('id')->translatedFormat('l, j F Y');
@endphp
<div class="flex h-full flex-col rounded-3xl border-2 border-orange bg-white p-6">
    <p class="text-xs font-semibold uppercase tracking-wide text-orange">Langkah berikutnya</p>
    <p class="mt-2 font-heading text-lg font-bold text-teal-dark">Kelas pertama dimulai {{ $firstClass }}</p>
    <p class="mt-1 text-sm text-ink/70">{{ $message }}</p>
    <div class="mt-auto pt-5">
        <a href="https://wa.me/{{ config('kira.whatsapp_admin') }}" target="_blank" rel="noopener"
           class="inline-flex w-full justify-center rounded-full bg-gradient-to-br from-orange-soft to-orange px-5 py-3 text-sm font-semibold text-white shadow-lg shadow-orange/30 hover:brightness-105 sm:w-auto">
            Tanya Admin
        </a>
    </div>
</div>
