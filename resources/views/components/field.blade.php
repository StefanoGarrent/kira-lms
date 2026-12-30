@props(['name', 'label', 'icon', 'type' => 'text', 'hint' => null, 'options' => null, 'placeholder' => null, 'value' => null, 'required' => true])

{{-- Kolom isian berikon bergaya KIRA. Isi "options" untuk pilihan (select). --}}
@php
    $invalid = $errors->has($name);
    $describedBy = trim(($hint ? "$name-hint " : '').($invalid ? "$name-error" : ''));
    $control = 'block w-full rounded-2xl border bg-white py-3 pl-12 text-base text-ink placeholder:text-ink/40 transition focus:border-teal focus:outline-none focus:ring-2 focus:ring-teal/30 '
        .($invalid ? 'border-red-400' : 'border-teal/25');
@endphp
<div data-field="{{ $name }}">
    <label for="{{ $name }}" class="block text-sm font-medium text-ink">{{ $label }}</label>
    <div class="relative mt-1.5">
        <x-dynamic-component :component="'heroicon-o-' . $icon" class="pointer-events-none absolute top-1/2 left-4 h-5 w-5 -translate-y-1/2 text-teal" aria-hidden="true" />
        @if ($options !== null)
            <select id="{{ $name }}" name="{{ $name }}" @required($required)
                    @if ($invalid) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
                    {{ $attributes->class([$control, 'appearance-none pr-11']) }}>
                <option value="">{{ $placeholder }}</option>
                @foreach ($options as $option)
                    <option value="{{ $option }}" @selected(old($name) === $option)>{{ $option }}</option>
                @endforeach
            </select>
            <x-heroicon-o-chevron-down class="pointer-events-none absolute top-1/2 right-4 h-4 w-4 -translate-y-1/2 text-ink/60" aria-hidden="true" />
        @else
            <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $type === 'password' ? '' : (is_string(old($name)) ? old($name) : $value) }}" @required($required)
                   @if ($placeholder) placeholder="{{ $placeholder }}" @endif
                   @if ($invalid) aria-invalid="true" @endif @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
                   {{ $attributes->class([$control, 'pr-4']) }}>
        @endif
    </div>
    @if ($hint)
        <p id="{{ $name }}-hint" class="mt-1.5 text-sm text-ink/60">{{ $hint }}</p>
    @endif
    @error($name) <p id="{{ $name }}-error" class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
</div>
