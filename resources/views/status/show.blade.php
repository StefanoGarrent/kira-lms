@extends('layouts.public', ['title' => 'Cek Status Pendaftaran'])

@php
    $input = 'mt-1 block w-full rounded-xl border border-ink/15 bg-white px-4 py-3 text-base text-ink shadow-sm focus:border-teal focus:outline-none focus:ring-2 focus:ring-teal/30';
    $primary = 'rounded-full bg-teal px-6 py-3 text-center font-semibold text-white shadow-lg shadow-teal/30 hover:brightness-105';
    $secondary = 'rounded-full border-2 border-teal px-6 py-3 text-center font-semibold text-teal hover:bg-aqua';
@endphp

@section('content')
    <x-back-link :href="route('registration.start')" />

    <div class="rounded-3xl bg-white p-6 shadow-lg shadow-teal/10 sm:p-8">
        <p class="text-sm font-semibold uppercase tracking-wide text-orange">Pendaftaran KIRA Academy</p>
        <h1 class="mt-1 text-2xl font-bold text-teal-dark sm:text-3xl">Cek Status Pendaftaran</h1>
        <p class="mt-2 text-ink/70">Masukkan email anak atau email orang tua yang diisi di formulir pendaftaran.</p>

        @if (session('notice'))
            <div class="mt-6 rounded-xl border border-orange/30 bg-orange/5 p-4 text-sm" role="status">{{ session('notice') }}</div>
        @endif

        <form method="POST" action="{{ route('status.check') }}" class="mt-6 flex flex-col gap-3 sm:flex-row sm:items-end">
            @csrf
            <div class="flex-1">
                <label for="email" class="block text-sm font-medium text-ink">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email', $lookup?->email) }}" class="{{ $input }}" autocomplete="email" required>
                @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <button type="submit" class="{{ $primary }}">Cek</button>
        </form>

        @if ($lookup)
            <div class="mt-8 space-y-4" aria-live="polite">
                @if (! $lookup->found())
                    <div class="rounded-2xl bg-aqua p-5">
                        <p class="font-semibold text-teal-dark">Email tidak ditemukan.</p>
                        <p class="mt-1 text-sm text-ink/70">Pastikan email sama persis dengan yang diisi di formulir, atau daftar terlebih dulu.</p>
                        <div class="mt-4 flex flex-col gap-3 sm:flex-row">
                            <a href="{{ route('registration.create') }}" class="{{ $secondary }}">Isi Formulir</a>
                            <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="{{ $secondary }}">Tanya Admin</a>
                        </div>
                    </div>
                @else
                    @foreach ($lookup->leads as $lead)
                        @php $status = $lead->status; @endphp
                        <div class="rounded-2xl border border-ink/10 p-5">
                            <p class="text-sm text-ink/60">Pendaftaran {{ $lead->childFirstName() }}</p>
                            @if ($status === \App\Enums\LeadStatus::New)
                                <p class="mt-1 text-lg font-semibold text-orange">Pendaftaran {{ $lead->childFirstName() }} sedang diperiksa admin.</p>
                                <p class="mt-1 text-sm text-ink/70">Silakan cek lagi nanti. Admin juga akan menghubungi lewat WhatsApp.</p>
                            @elseif ($status === \App\Enums\LeadStatus::Rejected)
                                <p class="mt-1 text-lg font-semibold text-red-700">Pendaftaran {{ $lead->childFirstName() }} ditolak.</p>
                                <p class="mt-2 rounded-xl bg-red-50 p-3 text-sm text-red-800"><span class="font-semibold">Alasan:</span> {{ $lead->rejection_reason }}</p>
                                <div class="mt-4 flex flex-col gap-3 sm:flex-row">
                                    <a href="{{ route('registration.create') }}" class="{{ $secondary }}">Daftar Ulang</a>
                                </div>
                            @elseif ($status === \App\Enums\LeadStatus::Dropped)
                                <p class="mt-1 text-lg font-semibold text-ink/80">Pendaftaran {{ $lead->childFirstName() }} tidak dilanjutkan.</p>
                                <div class="mt-4 flex flex-col gap-3 sm:flex-row">
                                    <a href="{{ route('registration.create') }}" class="{{ $secondary }}">Daftar Ulang</a>
                                </div>
                            @else
                                <p class="mt-1 text-lg font-semibold text-teal-dark">Pendaftaran {{ $lead->childFirstName() }} disetujui.</p>
                            @endif
                        </div>
                    @endforeach

                    <div class="flex flex-col gap-3 sm:flex-row">
                        @if ($lookup->hasAccount())
                            <a href="{{ route('login') }}" class="{{ $primary }}">Masuk</a>
                        @elseif ($lookup->canCreateAccount())
                            <a href="{{ route('account.create') }}" class="{{ $primary }}">Buat Akun</a>
                        @endif
                        <a href="{{ $whatsappUrl }}" target="_blank" rel="noopener" class="{{ $secondary }}">Tanya Admin</a>
                    </div>
                @endif
            </div>
        @endif
    </div>
@endsection
