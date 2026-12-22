@extends('layouts.public', ['title' => 'Daftar', 'width' => 'max-w-4xl'])

@section('hero')
    <x-page-hero eyebrow="Pendaftaran KIRA Academy" title="Apa yang ingin Anda lakukan?">
        Daftarkan anak lewat formulir, lalu cek hasilnya di sini dengan email yang Anda isi.
    </x-page-hero>
@endsection

@section('content')
    <div class="-mt-14 grid gap-4 sm:grid-cols-2 sm:gap-6">
        <a href="{{ route('registration.create') }}"
           class="group rounded-3xl bg-white p-6 shadow-lg shadow-teal/10 ring-2 ring-transparent transition hover:ring-teal sm:p-8">
            <span class="flex size-11 items-center justify-center rounded-full bg-aqua font-heading text-lg font-bold text-teal" aria-hidden="true">1</span>
            <span class="mt-4 block font-heading text-xl font-bold text-teal-dark">Isi Formulir</span>
            <span class="mt-1 block text-ink/70">Daftarkan anak untuk pertama kali, atau daftar ulang.</span>
            <span class="mt-4 inline-block font-semibold text-teal group-hover:underline">Mulai daftar &rarr;</span>
        </a>
        <a href="{{ route('status.show') }}"
           class="group rounded-3xl bg-white p-6 shadow-lg shadow-teal/10 ring-2 ring-transparent transition hover:ring-orange sm:p-8">
            <span class="flex size-11 items-center justify-center rounded-full bg-orange/10 font-heading text-lg font-bold text-orange" aria-hidden="true">2</span>
            <span class="mt-4 block font-heading text-xl font-bold text-teal-dark">Cek Status</span>
            <span class="mt-1 block text-ink/70">Sudah mendaftar? Lihat hasil pendaftaran dan buat akun.</span>
            <span class="mt-4 inline-block font-semibold text-orange group-hover:underline">Cek sekarang &rarr;</span>
        </a>
    </div>

    <p class="mt-8 text-center text-sm text-ink/70">
        Sudah punya akun?
        <a href="{{ route('login') }}" class="font-semibold text-teal underline">Masuk</a>
    </p>
@endsection
