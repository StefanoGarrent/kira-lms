@extends('layouts.public', ['title' => 'Halaman kedaluwarsa'])

@section('hero')
    <x-page-hero title="Halaman ini sudah kedaluwarsa">
        Halamannya terbuka terlalu lama atau Anda sudah keluar dari akun.
    </x-page-hero>
@endsection

@section('content')
    <div class="rounded-3xl bg-white p-6 text-center shadow-lg shadow-teal/10 sm:p-10">
        <p class="text-ink/70">Yang terakhir dikirim belum tersimpan. Buka lagi halamannya, lalu coba sekali lagi.</p>
        <div class="mt-8 flex flex-col gap-3 sm:flex-row sm:justify-center">
            <a href="{{ url()->previous(route('login')) }}" class="rounded-full border-2 border-teal px-6 py-3 font-semibold text-teal hover:bg-aqua">
                Kembali ke halaman tadi
            </a>
        </div>
    </div>
@endsection
