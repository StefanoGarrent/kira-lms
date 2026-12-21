@extends('layouts.public', ['title' => 'Ganti kata sandi'])

@php
    $input = 'mt-1 block w-full rounded-xl border border-ink/15 bg-white px-4 py-3 text-base text-ink shadow-sm focus:border-teal focus:outline-none focus:ring-2 focus:ring-teal/30';
    $label = 'block text-sm font-medium text-ink';
@endphp

@section('hero')
    <x-page-hero :back="\App\Http\Controllers\LoginController::homeFor(auth()->user())" back-label="Kembali ke dashboard" eyebrow="Akun saya" title="Ganti kata sandi">
        Masukkan kata sandi yang sekarang, lalu buat kata sandi baru.
    </x-page-hero>
@endsection

@section('content')
    <div class="rounded-3xl bg-white p-6 shadow-lg shadow-teal/10 sm:p-8">
        @if (session('status'))
            <div role="status" class="mb-6 flex items-center gap-3 rounded-2xl bg-teal/10 px-4 py-3 font-medium text-teal-dark">
                <x-heroicon-o-check-circle class="h-6 w-6 shrink-0" aria-hidden="true" />
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
            @csrf
            @method('PUT')
            <div>
                <label for="current_password" class="{{ $label }}">Kata sandi sekarang</label>
                <input id="current_password" name="current_password" type="password" class="{{ $input }}" autocomplete="current-password" required>
                @error('current_password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="password" class="{{ $label }}">Kata sandi baru <span class="text-ink/50">(minimal 8 karakter)</span></label>
                    <input id="password" name="password" type="password" class="{{ $input }}" autocomplete="new-password" required>
                    @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password_confirmation" class="{{ $label }}">Ulangi kata sandi baru</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" class="{{ $input }}" autocomplete="new-password" required>
                </div>
            </div>
            <button type="submit" class="w-full rounded-full bg-teal px-6 py-4 text-lg font-semibold text-white shadow-lg shadow-teal/30 hover:brightness-105 sm:w-auto sm:px-10">
                Simpan kata sandi baru
            </button>
        </form>
    </div>
@endsection
