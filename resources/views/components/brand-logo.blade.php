@props([
    'variant' => 'dark',
    'size' => 'md',
    'mark' => false,
    'href' => null,
])

@php
    // 'dark' = lockup berwarna untuk latar terang; 'light' = lockup putih untuk latar gelap.
    $source = $mark
        ? asset('images/brand/veloa-mark.png')
        : asset($variant === 'light' ? 'images/brand/veloa-lockup-light.png' : 'images/brand/veloa-lockup.png');

    $height = match ($size) {
        'sm' => 'h-6',
        'lg' => 'h-12',
        default => 'h-8',
    };

    $tag = $href ? 'a' : 'span';
@endphp

<{{ $tag }}
    @if ($href) href="{{ $href }}" @endif
    {{ $attributes->merge(['class' => 'inline-flex shrink-0 items-center']) }}
>
    <img
        src="{{ $source }}"
        alt="Veloa"
        class="{{ $height }} w-auto select-none"
        width="{{ $mark ? 185 : 576 }}"
        height="128"
        decoding="async"
        draggable="false"
    >
</{{ $tag }}>
