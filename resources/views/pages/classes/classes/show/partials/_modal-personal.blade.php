@php
use App\Enums\Student\Religion;

$vault = $student->vault;
$input = $input ?? null;

$current = [
'religion' => Religion::tryFrom(mb_strtolower(trim((string) $vault?->religion_encrypted)))?->value ?? '',
'child_order' => $student->child_order,
'phone_number' => $vault?->phone_number_encrypted,
'address' => $vault?->address_encrypted,
'rt' => $vault?->rt_encrypted,
'rw' => $vault?->rw_encrypted,
'village' => $vault?->village_encrypted,
'district' => $vault?->district_encrypted,
'regency' => $vault?->regency_encrypted,
'province' => $vault?->province_encrypted,
'postal_code' => $vault?->postal_code_encrypted,
];

// Setelah gagal validasi tampilkan isian user, bukan nilai tersimpan.
$val = fn (string $key) => $input !== null ? ($input[$key] ?? '') : ($current[$key] ?? '');

$labelClass = 'block text-xs font-medium text-foreground mb-1.5';
$errClass = 'text-xs text-error mt-1.5';
$inputClass = fn (string $key) => 'w-full rounded-xl border '
. ($errors->has($key) ? 'border-error' : 'border-border')
. ' px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary bg-white';

// Isian teks bagian alamat & kontak, berpasangan 2 kolom: [name, label, atribut tambahan]
$addressFields = [
['rt', 'RT', 'inputmode="numeric" maxlength="3"'],
['rw', 'RW', 'inputmode="numeric" maxlength="3"'],
['village', 'Kelurahan/Desa', 'maxlength="100"'],
['district', 'Kecamatan', 'maxlength="100"'],
['regency', 'Kabupaten/Kota', 'maxlength="100"'],
['province', 'Provinsi', 'maxlength="100"'],
['postal_code', 'Kode Pos', 'inputmode="numeric" maxlength="5" placeholder="5 digit angka"'],
['phone_number', 'Nomor Telepon', 'inputmode="tel" autocomplete="off" placeholder="08xxxxxxxxxx"'],
];
@endphp

<div x-data="{ open: false }"
    x-init="setTimeout(() => open = true, 10)"
    @close-modal.window="open = false; setTimeout(() => $el.closest('#modal-container').innerHTML = '', 150)">

    <x-ui.modal show="open" maxWidth="2xl">
        {{-- ======================== HEADER ======================== --}}
        <div class="flex items-start sm:items-center justify-between gap-3 px-4 sm:px-6 py-4 border-b border-border bg-slate-50/50 shrink-0">
            <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                <div class="size-10 sm:size-11 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center shrink-0 shadow-sm">
                    <i data-lucide="user-round-pen" class="size-5"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="font-bold text-foreground text-base sm:text-lg leading-tight truncate">Edit Data Pribadi</h3>
                    <p class="text-xs sm:text-sm text-secondary mt-0.5 truncate">{{ $student->name }}</p>
                </div>
            </div>
            <button type="button" @click="open = false; setTimeout(() => $el.closest('#modal-container').innerHTML = '', 150)"
                class="size-8 sm:size-9 flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-error/10 hover:text-error hover:border-error/30 transition-colors cursor-pointer shrink-0">
                <i data-lucide="x" class="size-4 pointer-events-none"></i>
            </button>
        </div>

        {{-- ======================== FORM ======================== --}}
        <form id="student-personal-form"
            hx-post="{{ route('students.personal.update', $student->id) }}"
            hx-target="#modal-container"
            hx-select="unset"
            hx-swap="innerHTML"
            novalidate
            x-data="{ saving: false }"
            @htmx:before-request="saving = true"
            @htmx:after-request="saving = false"
            class="flex flex-col flex-1 min-h-0">
            @csrf
            @method('PUT')

            <div class="block p-4 sm:p-6 overflow-y-auto max-h-[calc(100vh-10rem)] sm:max-h-[70vh] space-y-6">

                {{-- Informasi tetap (tidak dapat diubah) --}}
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-0 sm:divide-x divide-border rounded-xl border border-border bg-slate-50 py-3 text-xs">
                    <div class="px-4">
                        <div class="text-secondary">NIS</div>
                        <div class="font-semibold text-foreground mt-0.5 truncate">{{ $student->nis ?: '-' }}</div>
                    </div>
                    <div class="px-4">
                        <div class="text-secondary">NISN</div>
                        <div class="font-semibold text-foreground mt-0.5 truncate">{{ $vault?->nisn_encrypted ?: '-' }}</div>
                    </div>
                    <div class="px-4">
                        <div class="text-secondary">Status dalam Keluarga</div>
                        <div class="font-semibold text-foreground mt-0.5 truncate">Anak Kandung</div>
                    </div>
                </div>

                {{-- Data pribadi --}}
                <section class="space-y-3.5">
                    <h4 class="text-[11px] font-bold tracking-wider text-secondary uppercase">Data Pribadi</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-4">
                        <div class="min-w-0">
                            <label class="{{ $labelClass }}">Agama</label>
                            <x-ui.select name="religion" :options="$religionOptions" :value="(string) $val('religion')" placeholder="-- Pilih Agama --" />
                            @error('religion')<p class="{{ $errClass }}">{{ $message }}</p>@enderror
                        </div>
                        <div class="min-w-0">
                            <label class="{{ $labelClass }}">Anak ke</label>
                            <input type="number" name="child_order" min="1" max="30" placeholder="1" value="{{ $val('child_order') }}" class="{{ $inputClass('child_order') }}">
                            @error('child_order')<p class="{{ $errClass }}">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </section>

                {{-- Alamat & kontak --}}
                <section class="space-y-3.5">
                    <h4 class="text-[11px] font-bold tracking-wider text-secondary uppercase">Alamat &amp; Kontak</h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-4">
                        <div class="min-w-0 sm:col-span-2">
                            <label class="{{ $labelClass }}">Alamat</label>
                            <textarea name="address" rows="2" maxlength="500" placeholder="Nama jalan, nomor rumah, dusun" class="{{ $inputClass('address') }} resize-none">{{ $val('address') }}</textarea>
                            @error('address')<p class="{{ $errClass }}">{{ $message }}</p>@enderror
                        </div>

                        @foreach ($addressFields as [$field, $label, $attrs])
                        <div class="min-w-0">
                            <label class="{{ $labelClass }}">{{ $label }}</label>
                            <input type="text" name="{{ $field }}" {!! $attrs !!} value="{{ $val($field) }}" class="{{ $inputClass($field) }}">
                            @error($field)<p class="{{ $errClass }}">{{ $message }}</p>@enderror
                        </div>
                        @endforeach
                    </div>
                </section>
            </div>

            {{-- ======================== FOOTER ======================== --}}
            <div class="px-4 sm:px-6 py-3.5 border-t border-border bg-slate-50/50 flex flex-col-reverse sm:flex-row items-center justify-end gap-2.5 sm:gap-2 shrink-0">
                <button type="button" @click="open = false; setTimeout(() => $el.closest('#modal-container').innerHTML = '', 150)"
                    class="w-full sm:w-auto flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-xl border border-border bg-white text-secondary text-sm font-semibold hover:bg-muted transition-all cursor-pointer">
                    <i data-lucide="undo-2" class="size-4"></i>
                    <span>Batal</span>
                </button>
                <button type="submit" :disabled="saving"
                    class="w-full sm:w-auto flex items-center justify-center min-w-[140px] px-5 py-2.5 rounded-xl bg-primary text-white text-sm font-semibold hover:bg-primary/90 shadow-xs shadow-primary/25 transition-all cursor-pointer disabled:opacity-70 disabled:cursor-not-allowed">
                    <div x-show="!saving" class="flex items-center gap-1.5">
                        <i data-lucide="save" class="size-4"></i>
                        <span>Simpan Data</span>
                    </div>
                    <div x-show="saving" x-cloak class="flex items-center gap-1.5">
                        <i data-lucide="loader-2" stroke-width="3" class="size-4 animate-spin"></i>
                        <span>Memproses...</span>
                    </div>
                </button>
            </div>
        </form>
    </x-ui.modal>

    <script>
        if (typeof lucide !== 'undefined') lucide.createIcons();
    </script>
</div>