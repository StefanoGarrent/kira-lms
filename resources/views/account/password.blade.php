@extends('layouts.settings', ['title' => 'Ganti kata sandi'])

{{-- Ganti kata sandi untuk semua pengguna (22 Des 2026). --}}
@php
    $user = auth()->user();
    $input = 'block w-full rounded-xl border border-ink/15 bg-white py-3 pr-4 pl-11 text-base text-ink shadow-sm transition focus:border-teal focus:outline-none focus:ring-4 focus:ring-teal/15';
    $label = 'mb-1.5 block text-sm font-medium text-ink';
    $fields = [
        ['current_password', 'Kata sandi sekarang', 'lock-closed', 'current-password', null],
        ['password', 'Kata sandi baru', 'key', 'new-password', '(minimal 8 karakter)'],
        ['password_confirmation', 'Ulangi kata sandi baru', 'shield-check', 'new-password', null],
    ];
@endphp

@section('heading', 'Ganti kata sandi')

@section('content')
    <div class="rounded-3xl bg-white p-6 shadow-xl shadow-teal/10 ring-1 ring-teal/10 sm:p-8">
        <p class="text-sm text-ink/60">{{ $user->name }} &middot; {{ $user->role->label() }}</p>

        @if (session('status'))
            <div role="status" class="mt-5 flex items-center gap-3 rounded-2xl bg-teal/10 px-4 py-3 font-medium text-teal-dark">
                <x-heroicon-o-check-circle class="h-6 w-6 shrink-0" aria-hidden="true" />
                {{ session('status') }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}" class="mt-6 space-y-5">
            @csrf
            @method('PUT')
            @foreach ($fields as [$name, $text, $icon, $autocomplete, $hint])
                <div>
                    <label for="{{ $name }}" class="{{ $label }}">{{ $text }} @if ($hint)<span class="text-ink/50">{{ $hint }}</span>@endif</label>
                    <div class="relative">
                        <x-dynamic-component :component="'heroicon-o-' . $icon" class="pointer-events-none absolute top-1/2 left-4 h-5 w-5 -translate-y-1/2 text-ink/40" aria-hidden="true" />
                        <input id="{{ $name }}" name="{{ $name }}" type="password" class="{{ $input }}" autocomplete="{{ $autocomplete }}" required>
                    </div>
                    @error($name) <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            @endforeach
            <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-full bg-teal px-6 py-3.5 text-base font-semibold text-white shadow-lg shadow-teal/30 transition hover:brightness-105">
                Simpan kata sandi baru
                <x-heroicon-o-arrow-right class="h-5 w-5" aria-hidden="true" />
            </button>
        </form>
    </div>
@endsection
