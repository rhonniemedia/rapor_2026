{{-- Donat terisi vs belum terisi. Parameter: $pct (int), $filled, $expected, $caption. SVG murni, tanpa library. --}}
@php
$pct = max(0, min(100, (int) ($pct ?? 0)));
$remaining = max(0, ($expected ?? 0) - ($filled ?? 0));
@endphp
<div class="flex flex-col items-center gap-5 sm:flex-row sm:items-center xl:flex-col xl:items-center">
    <div class="relative size-40 shrink-0">
        <svg viewBox="0 0 36 36" class="size-full -rotate-90" role="img" aria-label="{{ $pct }} persen {{ $caption ?? '' }} sudah terisi">
            <circle cx="18" cy="18" r="15.9155" fill="none" stroke-width="4" class="stroke-slate-200"></circle>
            @if ($pct > 0)
            <circle cx="18" cy="18" r="15.9155" fill="none" stroke-width="4" stroke-linecap="round"
                class="stroke-emerald-500"
                stroke-dasharray="{{ $pct }} {{ 100 - $pct }}"></circle>
            @endif
        </svg>
        <div class="absolute inset-0 flex flex-col items-center justify-center">
            <span class="text-3xl font-extrabold tabular-nums leading-none text-foreground">{{ $pct }}<span class="text-lg">%</span></span>
            <span class="mt-1 text-[11px] text-secondary">terisi</span>
        </div>
    </div>

    <ul class="w-full space-y-2.5 text-sm">
        <li class="flex items-center justify-between gap-3">
            <span class="flex items-center gap-2 text-foreground"><span class="size-2.5 rounded-full bg-emerald-500"></span>Terisi</span>
            <span class="font-bold tabular-nums text-foreground">{{ number_format($filled ?? 0, 0, ',', '.') }}</span>
        </li>
        <li class="flex items-center justify-between gap-3">
            <span class="flex items-center gap-2 text-foreground"><span class="size-2.5 rounded-full bg-slate-300"></span>Belum terisi</span>
            <span class="font-bold tabular-nums text-foreground">{{ number_format($remaining, 0, ',', '.') }}</span>
        </li>
        <li class="flex items-center justify-between gap-3 border-t border-border pt-2.5 text-secondary">
            <span>Seharusnya</span>
            <span class="font-semibold tabular-nums">{{ number_format($expected ?? 0, 0, ',', '.') }}</span>
        </li>
    </ul>
</div>
