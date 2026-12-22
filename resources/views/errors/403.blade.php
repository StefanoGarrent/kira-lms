@extends('layouts.public', ['title' => 'Tidak punya akses'])

@php
    $user = auth()->user();
    $inPanel = request()->is('panel', 'panel/*');
    $staffOnly = $inPanel && ! $user?->role?->isStaff();
    $otherRoleMenu = $inPanel && ! $staffOnly;
@endphp

@section('hero')
    <x-page-hero eyebrow="Akses ditolak" title="{{ $staffOnly ? 'Halaman ini khusus staf' : ($otherRoleMenu ? 'Menu ini bukan untuk peran Anda' : 'Anda tidak punya akses ke halaman ini') }}">
        @if ($staffOnly)
            Panel Admin hanya untuk staf KIRA Academy. Siswa dan orang tua memakai dashboard masing-masing.
        @else
            Halaman ini untuk peran akun yang lain.
        @endif
    </x-page-hero>
@endsection

@section('content')
    <div class="rounded-3xl bg-white p-6 text-center shadow-lg shadow-teal/10 sm:p-10">
        @if ($user)
            <a href="{{ \App\Http\Controllers\LoginController::homeFor($user) }}"
               class="inline-block rounded-full bg-teal px-6 py-3 font-semibold text-white shadow-lg shadow-teal/30 hover:brightness-105">
                Kembali ke dashboard saya
            </a>
            <p class="mt-4 text-sm text-ink/70">Ingin masuk dengan akun lain? Pilih <span class="font-semibold">Keluar</span> di menu, lalu masuk lagi.</p>
        @else
            <a href="{{ route('login') }}" class="inline-block rounded-full bg-teal px-6 py-3 font-semibold text-white hover:brightness-105">Masuk</a>
        @endif
    </div>
@endsection
