@props([
    'for',
    'value' => null,
    'required' => false,
])

<label for="{{ $for }}" {{ $attributes->merge(['class' => 'block text-sm font-medium text-ink']) }}>
    {{ $value ?? $slot }}
    @if ($required)
        <span class="text-danger" aria-hidden="true">*</span>
    @endif
</label>
