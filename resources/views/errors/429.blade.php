@extends('layouts.public', ['title' => 'Terlalu banyak percobaan'])

@section('hero')
    <x-page-hero title="Terlalu banyak percobaan">
        Mohon tunggu sekitar satu menit, lalu coba lagi.
    </x-page-hero>
@endsection

@section('content')
    <div class="rounded-3xl bg-white p-6 text-center shadow-lg shadow-teal/10 sm:p-10">
        <p class="text-ink/70">
            Formulir dikirim terlalu sering dalam waktu singkat. Bila pendaftaran sebelumnya sudah berhasil, admin
            kami akan menghubungi Anda lewat WhatsApp.
        </p>
        <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:justify-center">
            <a href="/daftar" class="rounded-full border-2 border-teal px-6 py-3 font-semibold text-teal hover:bg-aqua">
                Kembali ke formulir
            </a>
            <a href="https://wa.me/{{ config('kira.whatsapp_admin') }}" target="_blank" rel="noopener"
               class="rounded-full bg-gradient-to-br from-orange-soft to-orange px-6 py-3 font-semibold text-white hover:brightness-105">
                Chat Admin via WhatsApp
            </a>
        </div>
    </div>
@endsection
