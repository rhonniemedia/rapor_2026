@php
use App\Enums\Student\Education;
use App\Enums\Student\FamilyRelation;
use App\Enums\Student\Income;
use App\Enums\Student\Profession;
use App\Enums\Student\Religion;

$vault = $student->vault;
$dash = fn ($v) => filled($v) ? $v : '-';
$mask = fn ($v) => filled($v) ? str_repeat('•', max(0, mb_strlen((string) $v) - 4)) . mb_substr((string) $v, -4) : '-';
$enumLabel = fn (string $enum, $v) => filled($v) ? ($enum::tryFrom((string) $v)?->label() ?? (string) $v) : '-';

$religion = filled($vault?->religion_encrypted)
? (Religion::tryFrom(mb_strtolower(trim((string) $vault->religion_encrypted)))?->label() ?? $vault->religion_encrypted)
: '-';
$dob = filled($vault?->dob_encrypted) ? \Carbon\Carbon::parse($vault->dob_encrypted)->translatedFormat('d F Y') : '-';
$rtrw = (filled($vault?->rt_encrypted) || filled($vault?->rw_encrypted))
? 'RT ' . ($vault->rt_encrypted ?: '-') . ' / RW ' . ($vault->rw_encrypted ?: '-')
: null;
$address = collect([$vault?->address_encrypted, $rtrw, $vault?->village_encrypted, $vault?->district_encrypted, $vault?->regency_encrypted, $vault?->province_encrypted, $vault?->postal_code_encrypted])
->filter()->implode(', ');

$personal = [
['Nama Lengkap', $student->name],
['Jenis Kelamin', $student->gender === 'L' ? 'Laki-laki' : ($student->gender === 'P' ? 'Perempuan' : '-')],
['NIS / NISN', $dash($student->nis) . ' / ' . $dash($vault?->nisn_encrypted)],
['Tempat, Tanggal Lahir', $dash($vault?->pob_encrypted) . ', ' . $dob],
['Agama', $religion],
['Anak ke', $dash($student->child_order)],
['Status dalam Keluarga', 'Anak Kandung'],
['Nomor Telepon', $dash($vault?->phone_number_encrypted)],
['Alamat', $dash($address)],
];
@endphp

<div x-data="{ open: false }"
    x-init="setTimeout(() => open = true, 10)"
    @close-modal.window="open = false; setTimeout(() => $el.closest('#modal-container').innerHTML = '', 150)">

    <x-ui.modal show="open" maxWidth="2xl">
        <div class="flex items-start sm:items-center justify-between gap-3 px-4 sm:px-6 py-4 border-b border-border bg-slate-50/50 shrink-0">
            <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                <div class="size-10 sm:size-11 rounded-full bg-primary/10 text-primary flex items-center justify-center shrink-0 shadow-sm">
                    <i data-lucide="user-round" class="size-5"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="font-bold text-foreground text-base sm:text-lg leading-tight truncate">Detail Peserta Didik</h3>
                    <p class="text-xs sm:text-sm text-secondary mt-0.5 truncate">{{ $student->name }}</p>
                </div>
            </div>
            <button type="button" @click="open = false; setTimeout(() => $el.closest('#modal-container').innerHTML = '', 150)"
                class="size-8 sm:size-9 flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-error/10 hover:text-error hover:border-error/30 transition-colors cursor-pointer shrink-0">
                <i data-lucide="x" class="size-4 pointer-events-none"></i>
            </button>
        </div>

        <div class="block p-4 sm:p-6 overflow-y-auto max-h-[calc(100vh-10rem)] sm:max-h-[70vh] space-y-6">
            <section>
                <h4 class="text-sm font-bold text-foreground mb-2">Data Pribadi</h4>
                <dl class="divide-y divide-border rounded-xl border border-border text-sm">
                    @foreach ($personal as [$label, $value])
                    <div class="grid grid-cols-3 gap-3 px-3.5 py-2.5">
                        <dt class="text-secondary">{{ $label }}</dt>
                        <dd class="col-span-2 font-medium text-foreground break-words">{{ $value }}</dd>
                    </div>
                    @endforeach
                </dl>
            </section>

            @foreach (FamilyRelation::cases() as $rel)
            @php $g = $guardians->get($rel->value); $gv = $g?->vault; @endphp
            <section>
                <h4 class="text-sm font-bold text-foreground mb-2">Data {{ $rel->label() }}</h4>
                @if ($g)
                <dl class="divide-y divide-border rounded-xl border border-border text-sm">
                    @foreach ([
                    ['Nama', $g->name],
                    ['Status', $g->living_status === 'deceased' ? 'Sudah Meninggal' : 'Masih Hidup'],
                    ['Tahun Lahir', $dash($g->birth_year)],
                    ['Pekerjaan', $enumLabel(Profession::class, $g->occupation)],
                    ['Pendidikan', $enumLabel(Education::class, $g->education)],
                    ['Penghasilan', $enumLabel(Income::class, $g->income_range)],
                    ['NIK', $mask($gv?->nik_encrypted)],
                    ['Nomor Telepon', $dash($gv?->phone_number_encrypted)],
                    ['Alamat', $dash($gv?->address_encrypted)],
                    ] as [$label, $value])
                    <div class="grid grid-cols-3 gap-3 px-3.5 py-2.5">
                        <dt class="text-secondary">{{ $label }}</dt>
                        <dd class="col-span-2 font-medium text-foreground break-words">{{ $value }}</dd>
                    </div>
                    @endforeach
                </dl>
                @else
                <p class="rounded-xl border border-dashed border-border px-3.5 py-3 text-xs text-secondary">Data {{ strtolower($rel->label()) }} belum diisi.</p>
                @endif
            </section>
            @endforeach
        </div>

        <div class="px-4 sm:px-6 py-4 border-t border-border bg-slate-50/50 flex items-center justify-end shrink-0">
            <button type="button" @click="open = false; setTimeout(() => $el.closest('#modal-container').innerHTML = '', 150)"
                class="w-full sm:w-auto flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-xl border border-border bg-white text-secondary text-sm font-semibold hover:bg-muted transition-all cursor-pointer">
                <i data-lucide="undo-2" class="size-4"></i>
                <span>Tutup</span>
            </button>
        </div>
    </x-ui.modal>

    <script>
        if (typeof lucide !== 'undefined') lucide.createIcons();
    </script>
</div>