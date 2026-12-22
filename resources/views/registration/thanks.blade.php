@extends('layouts.public', ['title' => 'Pendaftaran Terkirim'])

@section('hero')
    <x-page-hero eyebrow="Pendaftaran KIRA Academy" title="Terima kasih, pendaftaran terkirim!">
        Admin KIRA Academy akan memeriksa pendaftaran Anda.
    </x-page-hero>
@endsection

@section('content')
    <div class="rounded-3xl bg-white p-6 text-center shadow-lg shadow-teal/10 sm:p-10">
        <div class="mx-auto flex size-16 items-center justify-center rounded-full bg-aqua text-3xl text-teal" aria-hidden="true">✓</div>
        <p class="mt-4 text-ink/70">
            Cek hasilnya di halaman Cek Status dengan email anak atau email orang tua yang Anda isi. Bila ingin
            bertanya, silakan chat admin kami.
        </p>

        <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:flex-wrap sm:justify-center">
            <a href="{{ route('status.show') }}"
               class="whitespace-nowrap rounded-full bg-teal px-6 py-3 font-semibold text-white shadow-lg shadow-teal/30 hover:brightness-105">
                Cek Status
            </a>
            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener"
               class="rounded-full bg-gradient-to-br from-orange-soft to-orange px-6 py-3 font-semibold text-white shadow-lg shadow-orange/30 hover:brightness-105">
                Chat Admin via WhatsApp
            </a>
            <a href="{{ $landingUrl }}"
               class="rounded-full border-2 border-teal px-6 py-3 font-semibold text-teal hover:bg-aqua">
                Kembali ke academykira.com
            </a>
        </div>
    </div>
@endsection
