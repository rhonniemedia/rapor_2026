{{--
  Batang progres. Parameter: $pct (int|null), $filled, $expected, $compact (opsional).
  Warna: 100% hijau, 50-99% kuning, di bawah 50% merah, tanpa data abu-abu.
--}}
@php
$pct = $pct ?? null;
$tone = $pct === null ? 'bg-slate-300' : ($pct >= 100 ? 'bg-emerald-500' : ($pct >= 50 ? 'bg-amber-400' : 'bg-rose-500'));
$compact = $compact ?? false;
@endphp
<div class="flex items-center gap-3" @if (isset($label)) title="{{ $label }}" @endif>
    <div class="{{ $compact ? 'h-1.5' : 'h-2' }} flex-1 overflow-hidden rounded-full bg-slate-100"
        role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $pct ?? 0 }}"
        aria-label="{{ $label ?? 'Progres pengisian' }}">
        <div class="h-full rounded-full {{ $tone }}" style="width: {{ $pct ?? 0 }}%"></div>
    </div>
    <div class="{{ $compact ? 'w-10' : 'w-28' }} shrink-0 text-right tabular-nums">
        <span class="text-xs font-bold {{ $pct === null ? 'text-secondary/60' : 'text-foreground' }}">{{ $pct === null ? '-' : $pct . '%' }}</span>
        @unless ($compact)
        <span class="ml-1 text-[11px] text-secondary">{{ $filled ?? 0 }}/{{ $expected ?? 0 }}</span>
        @endunless
    </div>
</div>
