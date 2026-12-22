@extends('layouts.public', ['title' => 'Buat Akun'])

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
                <x-field name="password" label="Kata sandi" icon="lock-closed" type="password" autocomplete="new-password" hint="Minimal 8 karakter." />
                <x-field name="password_confirmation" label="Ulangi kata sandi" icon="shield-check" type="password" autocomplete="new-password" />
            </div>
            <button type="submit" class="flex w-full items-center justify-center gap-2 rounded-full bg-teal px-6 py-4 text-lg font-semibold text-white shadow-lg shadow-teal/30 transition hover:bg-teal-dark focus:outline-none focus:ring-4 focus:ring-teal/40">
                Buat Akun
                <x-heroicon-o-arrow-right class="h-5 w-5" aria-hidden="true" />
            </button>
        </form>
    </div>
@endsection
