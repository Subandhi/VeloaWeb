@props(['sesi'])

@php
    $badgeStatus = [
        'terencana' => 'bg-tint text-primary-deep',
        'selesai' => 'bg-lime/25 text-on-lime-strong',
        'terlewat' => 'bg-danger/10 text-danger',
        'diubah' => 'bg-primary-100 text-primary-deep',
    ];
@endphp

<div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
    <div class="rounded-[12px] border border-line bg-surface p-3.5" data-field="waktu">
        <p class="text-xs font-semibold uppercase tracking-wide text-muted">Waktu</p>
        <p class="numeric mt-1 text-sm font-semibold text-ink">
            {{ filled($sesi->waktu_sesi) ? substr((string) $sesi->waktu_sesi, 0, 5) : 'Waktu belum ditentukan' }}
        </p>
    </div>
    <div class="rounded-[12px] border border-line bg-surface p-3.5" data-field="durasi">
        <p class="text-xs font-semibold uppercase tracking-wide text-muted">Durasi</p>
        <p class="numeric mt-1 text-sm font-semibold text-ink">{{ $sesi->durasi_menit }} menit</p>
    </div>
    <div class="rounded-[12px] border border-line bg-surface p-3.5" data-field="intensitas">
        <p class="text-xs font-semibold uppercase tracking-wide text-muted">Panduan Intensitas</p>
        <p class="mt-1 text-sm font-semibold text-ink">{{ $sesi->intensitas }}</p>
    </div>
    <div class="rounded-[12px] border border-line bg-surface p-3.5" data-field="status">
        <p class="text-xs font-semibold uppercase tracking-wide text-muted">Status</p>
        <p class="mt-1">
            <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $badgeStatus[$sesi->status_sesi] ?? 'bg-tint text-ink' }}">
                {{ ucfirst($sesi->status_sesi) }}
            </span>
        </p>
    </div>
</div>

<div class="mt-4 space-y-3 border-t border-line pt-4">
    @if (filled($sesi->instruksi_pemanasan))
        <div data-instruction="pemanasan">
            <h4 class="text-xs font-semibold uppercase tracking-wide text-primary">Pemanasan</h4>
            <p class="mt-1 text-sm leading-relaxed text-body">{{ $sesi->instruksi_pemanasan }}</p>
        </div>
    @endif

    <div data-instruction="inti">
        <h4 class="text-xs font-semibold uppercase tracking-wide text-primary">Latihan Inti</h4>
        <p class="mt-1 text-sm leading-relaxed text-body">{{ $sesi->instruksi_latihan_inti }}</p>
    </div>

    @if (filled($sesi->instruksi_pendinginan))
        <div data-instruction="pendinginan">
            <h4 class="text-xs font-semibold uppercase tracking-wide text-primary">Pendinginan</h4>
            <p class="mt-1 text-sm leading-relaxed text-body">{{ $sesi->instruksi_pendinginan }}</p>
        </div>
    @endif

    @if (filled($sesi->tips_latihan))
        <div data-instruction="tips">
            <h4 class="text-xs font-semibold uppercase tracking-wide text-primary">Tips Latihan</h4>
            <p class="mt-1 text-sm leading-relaxed text-body">{{ $sesi->tips_latihan }}</p>
        </div>
    @endif
</div>
