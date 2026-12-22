@extends('layouts.public', ['title' => 'Cek Status Pendaftaran'])

@php
    $primary = 'rounded-full bg-teal px-6 py-3 text-center font-semibold text-white shadow-lg shadow-teal/30 hover:brightness-105';
    $secondary = 'rounded-full border-2 border-teal px-6 py-3 text-center font-semibold text-teal hover:bg-aqua';
@endphp

@section('hero')
    <x-page-hero :back="route('registration.start')" eyebrow="Pendaftaran KIRA Academy" title="Cek Status Pendaftaran">
        Masukkan email anak atau email orang tua yang diisi di formulir pendaftaran.
    </x-page-hero>
@endsection

@section('content')
    <div class="rounded-3xl bg-white p-6 shadow-lg shadow-teal/10 sm:p-8">
        @if (session('notice'))
            <div class="mb-6 rounded-xl border border-orange/30 bg-orange/5 p-4 text-sm" role="status">{{ session('notice') }}</div>
        @endif

        <form method="POST" action="{{ route('status.check') }}" class="flex flex-col gap-3 sm:flex-row sm:items-start">
            @csrf
            <div class="flex-1">
                <x-field name="email" label="Email" icon="envelope" type="email" placeholder="nama@email.com" autocomplete="email" :value="$lookup?->email" />
            </div>
            <button type="submit" class="{{ $primary }} sm:mt-[1.6875rem]">Cek</button>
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
                        @php
                            $status = $lead->status;
                            [$icon, $tone] = match ($status) {
                                \App\Enums\LeadStatus::New => ['clock', 'bg-[#fff1e0] text-[#a85a00]'],
                                \App\Enums\LeadStatus::Rejected => ['x-circle', 'bg-[#fde8e8] text-[#9b1c1c]'],
                                \App\Enums\LeadStatus::Dropped => ['minus-circle', 'bg-ink/5 text-ink/70'],
                                default => ['check-circle', 'bg-[#dff4f1] text-teal-dark'],
                            };
                        @endphp
                        <div class="flex items-start gap-4 rounded-2xl border border-teal/15 p-5">
                            <span data-status-icon aria-hidden="true" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl {{ $tone }}">
                                <x-dynamic-component :component="'heroicon-o-' . $icon" class="h-6 w-6" />
                            </span>
                            <div class="min-w-0 flex-1">
                            <p class="text-sm text-ink/60">Pendaftaran {{ $lead->childFirstName() }}</p>
                            @if ($status === \App\Enums\LeadStatus::New)
                                <p class="mt-1 text-lg font-semibold text-[#a85a00]">Pendaftaran {{ $lead->childFirstName() }} sedang diperiksa admin.</p>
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
