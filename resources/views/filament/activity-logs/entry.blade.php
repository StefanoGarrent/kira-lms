{{-- Satu catatan log: kalimat, tanda koreksi, dan isi sebelum/sesudah. --}}
@php $log = $getRecord(); @endphp
<div class="min-w-0 text-sm sm:px-3 sm:py-4 whitespace-normal text-[#0b3b38]">
    <p class="font-medium break-words">
        {{ $log->description }}
        @if ($log->isCorrection())
            <span class="ml-1 rounded-full bg-[#fff1e0] px-2.5 py-0.5 text-xs font-medium text-[#8f4c00]">Koreksi</span>
        @endif
    </p>
    @foreach ($log->details ?? [] as $change)
        <p class="mt-0.5 break-words text-[#0b3b38]/70">
            {{ $change['label'] }}:
            @if ($change['from'] !== null) {{ $change['from'] }} menjadi @endif
            {{ $change['to'] ?? 'kosong' }}
        </p>
    @endforeach
</div>
