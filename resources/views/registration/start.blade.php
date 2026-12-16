@extends('layouts.public', ['title' => 'Daftar'])

@section('content')
    <div class="rounded-3xl bg-white p-6 shadow-lg shadow-teal/10 sm:p-10">
        <p class="text-sm font-semibold uppercase tracking-wide text-orange">Pendaftaran KIRA Academy</p>
        <h1 class="mt-1 text-2xl font-bold text-teal-dark sm:text-3xl">Apa yang ingin Anda lakukan?</h1>

        <div class="mt-8 grid gap-4 sm:grid-cols-2">
            <a href="{{ route('registration.create') }}"
               class="rounded-2xl border-2 border-teal p-6 transition hover:bg-aqua">
                <span class="text-lg font-bold text-teal-dark">Isi Formulir</span>
                <span class="mt-1 block text-sm text-ink/70">Daftarkan anak untuk pertama kali, atau daftar ulang.</span>
            </a>
            <a href="{{ route('status.show') }}"
               class="rounded-2xl border-2 border-orange p-6 transition hover:bg-orange/5">
                <span class="text-lg font-bold text-teal-dark">Cek Status</span>
                <span class="mt-1 block text-sm text-ink/70">Sudah mendaftar? Lihat hasil pendaftaran dan buat akun.</span>
            </a>
        </div>

        <p class="mt-8 text-center text-sm text-ink/70">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="font-semibold text-teal underline">Masuk</a>
        </p>
    </div>
@endsection
