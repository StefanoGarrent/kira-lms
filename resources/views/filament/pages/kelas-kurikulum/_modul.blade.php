<div class="grid gap-5 lg:grid-cols-2">
    @foreach ($this->modules as $module)
        <section class="kira-card rounded-[1.25rem] bg-white p-5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-base font-bold" style="font-family: Montserrat, sans-serif">{{ $module->name }}</h2>
                <span class="rounded-full px-3 py-1 text-xs font-medium text-[#0b3b38] {{ $tones[$module->code] ?? '' }}">{{ $module->level }} &middot; {{ $module->topics->count() }} topik</span>
            </div>
            <ol class="mt-3 divide-y divide-[#e6f1ef]">
                @foreach ($module->topics as $topic)
                    <li class="flex gap-3 py-2.5">
                        <span class="w-6 shrink-0 text-right text-sm font-semibold text-[#007a72]">{{ $topic->position }}</span>
                        <div class="min-w-0">
                            <p class="font-medium">{{ $topic->title }}</p>
                            <p class="text-sm text-[#0b3b38]/65">{{ $topic->summary }}</p>
                        </div>
                    </li>
                @endforeach
            </ol>
        </section>
    @endforeach
</div>
