@php $initials = collect(explode(' ', \Illuminate\Support\Str::squish($lead->child_name)))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->join(''); @endphp
<span aria-hidden="true" class="flex h-10 w-10 items-center justify-center rounded-full bg-[#ff8a00] text-sm font-semibold text-white">{{ $initials }}</span>
<div class="min-w-0">
    <a href="{{ \App\Filament\Resources\Leads\LeadResource::getUrl('view', ['record' => $lead]) }}" class="font-semibold break-words hover:underline">{{ $lead->child_name }}</a>
    <p class="text-sm text-[#0b3b38]/65">{{ $detail }}</p>
</div>
