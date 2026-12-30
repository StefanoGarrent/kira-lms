{{-- Pendaftar terbaru: lima calon siswa terakhir. --}}
@php
    $badge = fn ($status) => match ($status) {
        \App\Enums\LeadStatus::New => 'bg-[#fff1e0] text-[#a85a00]',
        \App\Enums\LeadStatus::Rejected => 'bg-[#fde8e8] text-[#9b1c1c]',
        default => 'bg-[#dff4f1] text-[#007a72]',
    };
    $avatar = ['bg-[#009b91]', 'bg-[#00bdaa]', 'bg-[#ff8a00]', 'bg-[#0b3b38]', 'bg-[#4fb3a9]'];
@endphp
<x-filament-widgets::widget>
    <div class="kira-card h-full rounded-[1.25rem] bg-white p-5">
        <div class="flex items-center">
            <h3 class="text-base font-bold text-[#0b3b38]" style="font-family: Montserrat, sans-serif">Pendaftar terbaru</h3>
            <a href="{{ $allUrl }}" class="ml-auto text-sm font-medium text-[#009b91] hover:underline">Lihat semua</a>
        </div>
        @forelse ($leads as $i => $lead)
            <a href="{{ \App\Filament\Resources\Leads\LeadResource::getUrl('view', ['record' => $lead]) }}"
               class="mt-3 flex items-center gap-3 rounded-xl border-t border-[#e6f1ef] pt-3 first-of-type:border-0 hover:bg-[#f4fbfa]">
                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full text-sm font-semibold text-white {{ $avatar[$i % 5] }}">
                    {{ mb_strtoupper(mb_substr($lead->child_name, 0, 1)) }}
                </span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate font-medium text-[#0b3b38]">{{ $lead->child_name }}</span>
                    <span class="block truncate text-xs text-[#0b3b38]/60">{{ $lead->entry_class?->label() }} &middot; {{ $lead->created_at->locale('id')->translatedFormat('j M Y') }}</span>
                    @if ($lead->referral_code)
                        <span class="block truncate text-xs font-medium text-[#a85a00]">Referral {{ $lead->referral_code }}</span>
                    @endif
                </span>
                <span class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $badge($lead->status) }}">{{ $lead->status->label() }}</span>
            </a>
        @empty
            <p class="mt-4 text-sm text-[#0b3b38]/60">Belum ada pendaftar.</p>
        @endforelse
    </div>
</x-filament-widgets::widget>
