@props([
    'type' => 'text',
    'name',
    'id' => null,
    'invalid' => false,
])

@php
    $fieldId = $id ?? $name;
    $describedBy = $attributes->get('aria-describedby');
    $border = $invalid
        ? 'border-danger focus-visible:ring-danger/40'
        : 'border-line focus-visible:border-primary focus-visible:ring-primary/25';
@endphp

<input
    type="{{ $type }}"
    name="{{ $name }}"
    id="{{ $fieldId }}"
    {{ $attributes->except(['aria-describedby'])->merge([
        'class' => 'block w-full rounded-[12px] border bg-white px-4 py-3 text-base text-ink shadow-xs transition '
            .'placeholder:text-muted/70 focus-visible:outline-none focus-visible:ring-4 sm:py-2.5 sm:text-sm '.$border,
        'aria-describedby' => $describedBy,
        'aria-invalid' => $invalid ? 'true' : 'false',
    ]) }}
>
