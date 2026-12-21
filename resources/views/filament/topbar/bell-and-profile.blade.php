{{-- Bilah atas panel (mockup Dasbor, 22 Des 2026): lonceng calon siswa menunggu persetujuan, nama dan peran. --}}
@php
    use App\Enums\LeadStatus;
    use App\Filament\Resources\Leads\LeadResource;
    use App\Models\Lead;
    use Filament\Support\Icons\Heroicon;

    $user = filament()->auth()->user();
    $waitingCount = Lead::query()->where('status', LeadStatus::New)->count();
    $waiting = Lead::query()->where('status', LeadStatus::New)->latest()->limit(6)->get();
@endphp
<div class="flex items-center gap-3">
    <x-filament::dropdown placement="bottom-end" width="xs">
        <x-slot name="trigger">
            <button type="button" data-waiting-bell aria-label="Calon siswa menunggu persetujuan: {{ $waitingCount }}"
                    class="relative flex h-10 w-10 items-center justify-center rounded-full border border-[#cfe4e1] bg-white text-[#24524e] transition hover:bg-[#eaf8f5]">
                <x-filament::icon :icon="Heroicon::OutlinedBell" class="h-5 w-5" />
                @if ($waitingCount > 0)
                    <span class="absolute -top-1 -right-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-[#ff8a00] px-1 text-[11px] font-semibold text-white ring-2 ring-white">{{ $waitingCount }}</span>
                @endif
            </button>
        </x-slot>

        <div class="px-4 pt-3 pb-2">
            <p class="text-sm font-semibold text-[#0b3b38]">Menunggu persetujuan</p>
        </div>
        @forelse ($waiting as $lead)
            <a href="{{ LeadResource::getUrl('view', ['record' => $lead]) }}" class="flex items-center gap-3 px-4 py-2 hover:bg-[#eaf8f5]">
                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#fff1e0] text-xs font-semibold text-[#a85a00]">{{ mb_strtoupper(mb_substr($lead->child_name, 0, 1)) }}</span>
                <span class="min-w-0 flex-1">
                    <span class="block truncate text-sm font-medium text-[#0b3b38]">{{ $lead->child_name }}</span>
                    <span class="block truncate text-xs text-[#0b3b38]/60">{{ $lead->entry_class?->label() }} &middot; {{ $lead->created_at->locale('id')->diffForHumans() }}</span>
                </span>
            </a>
        @empty
            <p class="px-4 pb-4 text-sm text-[#0b3b38]/60">Tidak ada yang menunggu persetujuan.</p>
        @endforelse
        @if ($waitingCount > 0)
            <a href="{{ LeadResource::getUrl('index', ['activeTab' => 'menunggu']) }}" class="block border-t border-[#e6f1ef] px-4 py-2.5 text-center text-sm font-medium text-[#009b91] hover:bg-[#eaf8f5]">
                Lihat semua ({{ $waitingCount }})
            </a>
        @endif
    </x-filament::dropdown>

    <div data-topbar-profile class="hidden text-right leading-tight sm:block">
        <p class="max-w-40 truncate text-sm font-semibold text-[#0b3b38]">{{ $user->name }}</p>
        <p class="text-xs text-[#0b3b38]/60">{{ $user->role->label() }}</p>
    </div>
</div>
