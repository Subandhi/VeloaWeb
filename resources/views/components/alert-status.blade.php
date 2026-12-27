@props(['status' => null])

@if ($status)
    <div class="flex items-start gap-3 rounded-[12px] border border-lime-deep/25 bg-lime/15 px-4 py-3 text-sm text-on-lime" role="status">
        <svg class="mt-0.5 size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="m5 13 4 4L19 7" />
        </svg>
        <p class="font-medium">{{ $status }}</p>
    </div>
@endif
