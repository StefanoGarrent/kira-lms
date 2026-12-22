@extends('layouts.public', ['title' => 'Buat Akun'])

@php
    $input = 'mt-1 block w-full rounded-xl border border-ink/15 bg-white px-4 py-3 text-base text-ink shadow-sm focus:border-teal focus:outline-none focus:ring-2 focus:ring-teal/30';
    $label = 'block text-sm font-medium text-ink';
@endphp

@section('hero')
    <x-page-hero :back="route('status.show')" back-label="Kembali ke Cek Status" eyebrow="Akun LMS KIRA Academy" title="Buat Akun">
        Buat kata sandi untuk masuk ke LMS dengan email di bawah ini.
    </x-page-hero>
@endsection

@section('content')
    <div class="rounded-3xl bg-white p-6 shadow-lg shadow-teal/10 sm:p-8">
        <dl class="grid gap-4 rounded-2xl bg-aqua p-5 sm:grid-cols-2">
            <div>
                <dt class="text-sm text-ink/60">Email</dt>
                <dd class="break-all font-semibold">{{ $lookup->email }}</dd>
            </div>
            <div>
                <dt class="text-sm text-ink/60">Akun untuk</dt>
                <dd class="font-semibold">{{ $lookup->role->label() }}</dd>
            </div>
        </dl>

        <form method="POST" action="{{ route('account.store') }}" class="mt-6 space-y-5">
            @csrf
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="password" class="{{ $label }}">Kata sandi <span class="text-ink/50">(minimal 8 karakter)</span></label>
                    <input id="password" name="password" type="password" class="{{ $input }}" autocomplete="new-password" required>
                    @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password_confirmation" class="{{ $label }}">Ulangi kata sandi</label>
                    <input id="password_confirmation" name="password_confirmation" type="password" class="{{ $input }}" autocomplete="new-password" required>
                </div>
            </div>
            <button type="submit" class="w-full rounded-full bg-gradient-to-br from-orange-soft to-orange px-6 py-4 text-lg font-semibold text-white shadow-lg shadow-orange/30 hover:brightness-105">
                Buat Akun
            </button>
        </form>
    </div>
@endsection
