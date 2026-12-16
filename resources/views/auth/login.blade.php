@extends('layouts.public', ['title' => 'Masuk'])

@php
    $input = 'mt-1 block w-full rounded-xl border border-ink/15 bg-white px-4 py-3 text-base text-ink shadow-sm focus:border-teal focus:outline-none focus:ring-2 focus:ring-teal/30';
    $label = 'block text-sm font-medium text-ink';
@endphp

@section('content')
    <div class="mx-auto max-w-md rounded-3xl bg-white p-6 shadow-lg shadow-teal/10 sm:p-8">
        <h1 class="text-2xl font-bold text-teal-dark">Masuk ke LMS KIRA Academy</h1>
        <p class="mt-2 text-ink/70">Untuk siswa, orang tua, dan staf.</p>

        <form method="POST" action="{{ route('login.store') }}" class="mt-6 space-y-5">
            @csrf
            <div>
                <label for="email" class="{{ $label }}">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" class="{{ $input }}" autocomplete="username" required autofocus>
                @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="password" class="{{ $label }}">Kata sandi</label>
                <input id="password" name="password" type="password" class="{{ $input }}" autocomplete="current-password" required>
                @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="remember" value="1" class="accent-teal"> Ingat saya
            </label>
            <button type="submit" class="w-full rounded-full bg-teal px-6 py-3 font-semibold text-white shadow-lg shadow-teal/30 hover:brightness-105">Masuk</button>
        </form>

        <p class="mt-6 text-center text-sm text-ink/70">
            Belum punya akun? <a href="{{ route('status.show') }}" class="font-semibold text-teal underline">Cek status pendaftaran</a>
        </p>
    </div>
@endsection
