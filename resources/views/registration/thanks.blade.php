@extends('layouts.public', ['title' => 'Pendaftaran Terkirim'])

@section('content')
    <div class="rounded-3xl bg-white p-6 text-center shadow-lg shadow-teal/10 sm:p-10">
        <div class="mx-auto flex size-16 items-center justify-center rounded-full bg-aqua text-3xl text-teal" aria-hidden="true">✓</div>
        <h1 class="mt-4 text-2xl font-bold text-teal-dark sm:text-3xl">Terima kasih, pendaftaran terkirim!</h1>
        <p class="mt-3 text-ink/70">
            Admin KIRA Academy akan menghubungi Anda lewat WhatsApp untuk menjadwalkan trial class.
            Bila ingin bertanya lebih dulu, silakan chat admin kami.
        </p>

        <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:justify-center">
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
