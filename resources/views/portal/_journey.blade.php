{{-- Tahap pendaftaran sampai kelas pertama. $steps dari Lead::journey(). --}}
<ol class="space-y-3">
    @foreach ($steps as $step)
        <li class="flex items-start gap-3">
            <span aria-hidden="true" class="mt-0.5 flex h-7 w-7 shrink-0 items-center justify-center rounded-full {{ $step['done'] ? 'bg-teal text-white' : 'bg-[#e3f2ef] text-ink/60' }}">
                @if ($step['done'])
                    <x-heroicon-o-check class="h-4 w-4" />
                @else
                    <x-heroicon-o-clock class="h-4 w-4" />
                @endif
            </span>
            <span>
                <span class="block font-medium">{{ $step['label'] }}</span>
                <span class="block text-sm text-ink/60">{{ $step['note'] }}</span>
            </span>
        </li>
    @endforeach
</ol>
