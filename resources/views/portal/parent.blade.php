@extends('layouts.public', ['title' => 'Dashboard Orang Tua', 'width' => 'max-w-6xl', 'ground' => true])

@section('content')
    <x-portal-banner :title="'Halo, ' . $user->name" text="Pantau perkembangan belajar anak Anda di sini." />

    <div class="mt-6 grid gap-6 lg:grid-cols-5">
        <div class="space-y-4 lg:col-span-3">
            <h2 class="text-lg font-bold">Anak Anda</h2>
            @forelse ($children as $child)
                <article data-child-card class="rounded-3xl border border-teal/10 bg-white p-6 shadow-lg shadow-teal/10">
                    <div class="mb-5 flex items-center gap-3 border-b border-teal/10 pb-5">
                        <span aria-hidden="true" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-teal font-heading font-bold text-white">{{ mb_strtoupper(mb_substr($child->child_name, 0, 1)) }}</span>
                        <div class="min-w-0 flex-1">
                            <h3 class="font-bold">{{ $child->child_name }}</h3>
                            <p class="text-sm text-ink/60">{{ $child->entry_class->label() }}</p>
                        </div>
                        <span class="shrink-0 rounded-full px-3 py-1 text-sm font-medium {{ match ($child->status->color()) {
                            'warning' => 'bg-[#fff1e0] text-[#a85a00]',
                            'danger' => 'bg-[#fde8e8] text-[#9b1c1c]',
                            'gray' => 'bg-ink/5 text-ink/70',
                            default => 'bg-[#dff4f1] text-teal-dark',
                        } }}">{{ $child->status->label() }}</span>
                    </div>
                    @include('portal._journey', ['steps' => $child->journey()])
                </article>
            @empty
                <p class="rounded-3xl border border-teal/10 bg-white p-6 text-ink/70 shadow-lg shadow-teal/10">Belum ada data anak yang terhubung. Silakan hubungi admin.</p>
            @endforelse
        </div>

        <div class="lg:col-span-2 lg:mt-11">
            @include('portal._next-step', ['message' => 'Jadwal kelas anak akan muncul di sini setelah dibagi admin. Pengajuan kelas trial juga segera tersedia.'])
        </div>
    </div>

    @include('portal._summary', ['items' => [
        ['Pertemuan berikutnya', 'Belum dijadwalkan', 'calendar', 'bg-[#dff4f1] text-teal-dark'],
        ['Kehadiran anak', 'Belum ada', 'clipboard-document-check', 'bg-[#e6f0ff] text-[#1f5fbf]'],
        ['Rapor', 'Akhir semester', 'document-text', 'bg-[#fff1e0] text-[#a85a00]'],
    ]])
@endsection
