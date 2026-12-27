@props([
    'variant' => 'primary',
    'href' => null,
    'type' => 'submit',
    'size' => 'md',
])

@php
    $base = 'inline-flex items-center justify-center gap-2 rounded-[12px] font-semibold transition duration-150 '
        .'focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 '
        .'disabled:pointer-events-none disabled:opacity-60';

    $sizes = [
        'sm' => 'min-h-10 px-4 py-2 text-sm',
        'md' => 'min-h-11 px-6 py-3 text-sm',
        'lg' => 'min-h-12 px-7 py-3.5 text-base',
    ];

    $variants = [
        'primary' => 'bg-primary text-white shadow-card hover:bg-primary-deep active:bg-primary-deep',
        'lime' => 'bg-lime text-on-lime-strong hover:bg-lime-dark active:bg-lime-dark',
        'secondary' => 'border border-line bg-white text-ink hover:border-primary-200 hover:bg-tint',
        'glass' => 'border border-white/30 bg-white/10 text-white backdrop-blur hover:bg-white/20',
        'ghost' => 'text-primary hover:bg-tint',
        'danger' => 'border border-danger text-danger hover:bg-danger/5',
        'text' => 'text-primary hover:text-primary-deep',
    ];

    $classes = $variants[$variant] ?? $variants['primary'];

    if ($variant !== 'text') {
        $classes .= ' '.($sizes[$size] ?? $sizes['md']);
    }
@endphp

@if ($href)
    <a href="{{ $href }}" {{ $attributes->merge(['class' => trim($base.' '.$classes)]) }}>
        {{ $slot }}
    </a>
@else
    <button type="{{ $type }}" {{ $attributes->merge(['class' => trim($base.' '.$classes)]) }}>
        {{ $slot }}
    </button>
@endif
