@php
use App\Enums\Student\FamilyRelation;

$activeRelation = $activeRelation ?? null;
$input = $input ?? null; // [relasi => [field => nilai]] bila validasi gagal
$deletedGuardianName = $deletedGuardianName ?? null; // terisi setelah wali berhasil dihapus

// Ringkasan per relasi: data tersimpan, status tab, dan ada/tidaknya error.
$state = [];
foreach (FamilyRelation::cases() as $rel) {
$state[$rel->value] = [
'guardian' => $guardians->get($rel->value),
'hasError' => collect($errors->keys())->contains(fn ($k) => str_starts_with($k, "guardians.{$rel->value}.")),
];
}

$initialTab = $activeRelation ?? FamilyRelation::cases()[0]->value;
@endphp

<div x-data="{ open: false }"
    x-init="setTimeout(() => open = true, 10)"
    @close-modal.window="open = false; setTimeout(() => $el.closest('#modal-container').innerHTML = '', 150)">

    <x-ui.modal show="open" maxWidth="2xl">
        {{-- ======================== HEADER ======================== --}}
        <div class="flex items-start sm:items-center justify-between gap-3 px-4 sm:px-6 py-4 border-b border-border bg-slate-50/50 shrink-0">
            <div class="flex items-center gap-3 sm:gap-4 min-w-0">
                <div class="size-10 sm:size-11 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center shrink-0 shadow-sm">
                    <i data-lucide="users-round" class="size-5"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="font-bold text-foreground text-base sm:text-lg leading-tight truncate">Data Orang Tua / Wali</h3>
                    <p class="text-xs sm:text-sm text-secondary mt-0.5 truncate">{{ $student->name }}</p>
                </div>
            </div>
            <button type="button" @click="open = false; setTimeout(() => $el.closest('#modal-container').innerHTML = '', 150)"
                class="size-8 sm:size-9 flex items-center justify-center rounded-lg border border-border bg-white text-secondary hover:bg-error/10 hover:text-error hover:border-error/30 transition-colors cursor-pointer shrink-0">
                <i data-lucide="x" class="size-4 pointer-events-none"></i>
            </button>
        </div>

        {{-- ======================== FORM (TAB + FOOTER) ======================== --}}
        {{-- Satu form untuk ketiga tab, satu tombol Simpan di footer.
             Saat validasi gagal atau wali dihapus, hanya #guardian-form yang diganti. --}}
        <form id="guardian-form"
            x-data="{ tab: @js($initialTab), saving: false, confirmDelete: false }"
            hx-post="{{ route('students.guardians.update', $student->id) }}"
            hx-target="#guardian-form"
            hx-select="#guardian-form"
            hx-swap="outerHTML"
            novalidate
            @htmx:before-request="saving = true"
            @htmx:after-request="saving = false">
            @csrf
            @method('PUT')

            {{-- ---------- TAB ---------- --}}
            <div class="px-4 sm:px-6 pt-2 border-b border-border flex gap-1 overflow-x-auto" role="tablist">
                @foreach (FamilyRelation::cases() as $rel)
                @php $st = $state[$rel->value]; @endphp
                <button type="button" role="tab"
                    @click="tab = '{{ $rel->value }}'"
                    :aria-selected="tab === '{{ $rel->value }}'"
                    :class="tab === '{{ $rel->value }}' ? 'border-primary text-primary' : 'border-transparent text-secondary hover:text-foreground'"
                    class="-mb-px inline-flex items-center gap-2 px-4 py-2.5 text-sm font-semibold border-b-2 transition-colors whitespace-nowrap cursor-pointer">
                    <span>{{ $rel->label() }}</span>
                    @if ($st['hasError'])
                    <span class="size-2 rounded-full bg-error" title="Ada isian yang perlu diperbaiki"></span>
                    @elseif ($st['guardian'])
                    <span class="size-2 rounded-full bg-emerald-500" title="Sudah tersimpan"></span>
                    @else
                    <span class="size-2 rounded-full bg-slate-300" title="Belum diisi"></span>
                    @endif
                </button>
                @endforeach
            </div>

            {{-- ---------- PANEL TAB ---------- --}}
            <div class="block p-4 sm:p-6 overflow-y-auto max-h-[calc(100vh-18rem)] sm:max-h-[60vh]">
                @foreach (FamilyRelation::cases() as $rel)
                @php
                $guardian = $state[$rel->value]['guardian'];
                $vault = $guardian?->vault;
                $isWali = $rel === FamilyRelation::WALI;

                $current = [
                'name' => $guardian?->name,
                'living_status' => $guardian?->living_status ?? 'alive',
                'birth_year' => $guardian?->birth_year,
                'occupation' => $guardian?->occupation,
                'education' => $guardian?->education,
                'income_range' => $guardian?->income_range,
                'nik' => $vault?->nik_encrypted,
                'phone_number' => $vault?->phone_number_encrypted,
                'address' => $vault?->address_encrypted,
                ];

                $r = $rel->value;
                $fname = fn (string $f) => "guardians[{$r}][{$f}]";
                $ekey = fn (string $f) => "guardians.{$r}.{$f}";
                $val = fn (string $f) => $input !== null ? ($input[$r][$f] ?? '') : ($current[$f] ?? '');
                $labelClass = 'block text-xs font-medium text-foreground mb-1.5';
                $errClass = 'text-xs text-error mt-1.5';
                $inputClass = fn (string $f) => 'w-full rounded-xl border '
                . ($errors->has($ekey($f)) ? 'border-error' : 'border-border')
                . ' px-3.5 py-2.5 text-sm focus:ring-2 focus:ring-primary/20 focus:border-primary bg-white';
                @endphp

                <div x-show="tab === '{{ $r }}'" x-cloak role="tabpanel" class="space-y-4">

                    {{-- Judul panel --}}
                    <div>
                        <h4 class="text-sm sm:text-base font-bold text-foreground">Data {{ $rel->label() }}</h4>
                    </div>

                    @if ($isWali)
                    {{-- Alert sukses setelah wali dihapus (bisa ditutup) --}}
                    @if (filled($deletedGuardianName) && ! $guardian)
                    <div x-data="{ show: true }" x-show="show" role="status"
                        class="rounded-xl border border-emerald-200 bg-emerald-50 p-3.5 flex items-start justify-between gap-3">
                        <div class="flex items-start gap-2.5 min-w-0">
                            <i data-lucide="circle-check" class="size-5 text-emerald-600 shrink-0 mt-0.5"></i>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-foreground">Data wali {{ $deletedGuardianName }} berhasil dihapus.</p>
                                <p class="text-xs text-secondary mt-0.5 leading-relaxed">Data ayah dan ibu tidak terpengaruh.</p>
                            </div>
                        </div>
                        <button type="button" @click="show = false" title="Tutup"
                            class="size-7 flex items-center justify-center rounded-lg text-secondary hover:bg-emerald-100 hover:text-emerald-700 transition-colors cursor-pointer shrink-0">
                            <i data-lucide="x" class="size-4 pointer-events-none"></i>
                        </button>
                    </div>
                    @endif

                    <div class="flex items-center justify-between gap-3">
                        <p class="text-xs text-secondary">
                            @if ($guardian)
                            Data wali tersimpan. Kosongkan lewat tombol Hapus bila tidak ada wali.
                            @else
                            Opsional. Biarkan kosong bila siswa tidak memiliki wali.
                            @endif
                        </p>

                        @if ($guardian)
                        <button type="button" x-show="!confirmDelete" @click="confirmDelete = true"
                            class="inline-flex items-center gap-1.5 h-8 px-2.5 rounded-lg border border-error/30 bg-white text-xs font-semibold text-error hover:bg-error/10 transition-colors cursor-pointer shrink-0">
                            <i data-lucide="trash-2" class="size-3.5 pointer-events-none"></i>
                            <span>Hapus Wali</span>
                        </button>
                        @endif
                    </div>

                    {{-- Alert konfirmasi hapus wali --}}
                    @if ($guardian)
                    <div x-show="confirmDelete" x-cloak role="alertdialog"
                        class="rounded-xl border border-error/30 bg-error/5 p-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-start gap-2.5 min-w-0">
                            <i data-lucide="triangle-alert" class="size-5 text-error shrink-0 mt-0.5"></i>
                            <div class="min-w-0">
                                <p class="text-sm font-semibold text-foreground">Hapus data wali {{ $guardian->name }}?</p>
                                <p class="text-xs text-secondary mt-0.5 leading-relaxed">
                                    NIK, telepon, dan alamat wali ikut dihapus. Data ayah dan ibu tidak terpengaruh.
                                    Tindakan ini tidak dapat dibatalkan, dan perubahan yang belum disimpan di tab lain akan hilang.
                                </p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0 self-end sm:self-auto">
                            <button type="button" @click="confirmDelete = false"
                                class="px-3 py-1.5 rounded-lg border border-border bg-white text-xs font-semibold text-secondary hover:bg-muted cursor-pointer">
                                Batal
                            </button>
                            <button type="button"
                                hx-delete="{{ route('students.guardians.destroy', [$student->id, $guardian->id]) }}"
                                hx-target="#guardian-form"
                                hx-select="#guardian-form"
                                hx-swap="outerHTML"
                                hx-params="none"
                                hx-headers='{"X-CSRF-TOKEN": "{{ csrf_token() }}"}'
                                class="px-3 py-1.5 rounded-lg bg-error text-white text-xs font-semibold hover:bg-error/90 cursor-pointer">
                                Ya, Hapus
                            </button>
                        </div>
                    </div>
                    @endif
                    @endif

                    {{-- Field: grid 2 kolom; Nama, Penghasilan, dan Alamat satu baris penuh --}}
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-4 gap-y-4">
                        <div class="min-w-0 sm:col-span-2">
                            <label class="{{ $labelClass }}">Nama Lengkap <span class="text-error">*</span></label>
                            <input type="text" name="{{ $fname('name') }}" maxlength="255" placeholder="Nama lengkap {{ strtolower($rel->label()) }}" value="{{ $val('name') }}" class="{{ $inputClass('name') }}">
                            @if ($errors->has($ekey('name')))<p class="{{ $errClass }}">{{ $errors->first($ekey('name')) }}</p>@endif
                        </div>
                        <div class="min-w-0">
                            <label class="{{ $labelClass }}">Status <span class="text-error">*</span></label>
                            <x-ui.select :name="$fname('living_status')" :options="$livingOptions" :value="(string) $val('living_status')" placeholder="-- Pilih Status --" />
                            @if ($errors->has($ekey('living_status')))<p class="{{ $errClass }}">{{ $errors->first($ekey('living_status')) }}</p>@endif
                        </div>
                        <div class="min-w-0">
                            <label class="{{ $labelClass }}">NIK</label>
                            <input type="text" name="{{ $fname('nik') }}" inputmode="numeric" maxlength="16" autocomplete="off" placeholder="16 digit angka" value="{{ $val('nik') }}" class="{{ $inputClass('nik') }}">
                            @if ($errors->has($ekey('nik')))<p class="{{ $errClass }}">{{ $errors->first($ekey('nik')) }}</p>@endif
                        </div>
                        <div class="min-w-0">
                            <label class="{{ $labelClass }}">Tahun Lahir</label>
                            <input type="text" name="{{ $fname('birth_year') }}" inputmode="numeric" maxlength="4" placeholder="1980" value="{{ $val('birth_year') }}" class="{{ $inputClass('birth_year') }}">
                            @if ($errors->has($ekey('birth_year')))<p class="{{ $errClass }}">{{ $errors->first($ekey('birth_year')) }}</p>@endif
                        </div>
                        <div class="min-w-0">
                            <label class="{{ $labelClass }}">Pendidikan Terakhir</label>
                            <x-ui.select :name="$fname('education')" :options="$educationOptions" :value="(string) $val('education')" placeholder="-- Pilih Pendidikan --" />
                            @if ($errors->has($ekey('education')))<p class="{{ $errClass }}">{{ $errors->first($ekey('education')) }}</p>@endif
                        </div>
                        <div class="min-w-0">
                            <label class="{{ $labelClass }}">Nomor Telepon</label>
                            <input type="text" name="{{ $fname('phone_number') }}" inputmode="tel" autocomplete="off" placeholder="08xxxxxxxxxx" value="{{ $val('phone_number') }}" class="{{ $inputClass('phone_number') }}">
                            @if ($errors->has($ekey('phone_number')))<p class="{{ $errClass }}">{{ $errors->first($ekey('phone_number')) }}</p>@endif
                        </div>
                        <div class="min-w-0">
                            <label class="{{ $labelClass }}">Pekerjaan</label>
                            <x-ui.select :name="$fname('occupation')" :options="$occupationOptions" :value="(string) $val('occupation')" placeholder="-- Pilih Pekerjaan --" />
                            @if ($errors->has($ekey('occupation')))<p class="{{ $errClass }}">{{ $errors->first($ekey('occupation')) }}</p>@endif
                        </div>
                        <div class="min-w-0 sm:col-span-2">
                            <label class="{{ $labelClass }}">Penghasilan</label>
                            <x-ui.select :name="$fname('income_range')" :options="$incomeOptions" :value="(string) $val('income_range')" placeholder="-- Pilih Penghasilan --" />
                            @if ($errors->has($ekey('income_range')))<p class="{{ $errClass }}">{{ $errors->first($ekey('income_range')) }}</p>@endif
                        </div>
                        <div class="min-w-0 sm:col-span-2">
                            <label class="{{ $labelClass }}">Alamat</label>
                            <textarea name="{{ $fname('address') }}" rows="2" placeholder="Alamat lengkap" class="{{ $inputClass('address') }} resize-none">{{ $val('address') }}</textarea>
                            @if ($errors->has($ekey('address')))<p class="{{ $errClass }}">{{ $errors->first($ekey('address')) }}</p>@endif
                        </div>
                    </div>
                </div>
                @endforeach
            </div>

            {{-- ======================== FOOTER: SATU TOMBOL SIMPAN ======================== --}}
            <div class="px-4 sm:px-6 py-3.5 border-t border-border bg-slate-50/50 flex flex-col-reverse sm:flex-row items-center justify-end gap-2.5 sm:gap-2">
                <button type="button" @click="$dispatch('close-modal')"
                    class="w-full sm:w-auto flex items-center justify-center gap-1.5 px-5 py-2.5 rounded-xl border border-border bg-white text-secondary text-sm font-semibold hover:bg-muted transition-all cursor-pointer">
                    <i data-lucide="undo-2" class="size-4"></i>
                    <span>Batal</span>
                </button>

                <button type="submit" :disabled="saving"
                    class="w-full sm:w-auto inline-flex items-center justify-center min-w-[150px] px-5 py-2.5 rounded-xl bg-primary text-white text-sm font-semibold hover:bg-primary/90 shadow-xs shadow-primary/25 transition-all cursor-pointer disabled:opacity-70 disabled:cursor-not-allowed">
                    <div x-show="!saving" class="flex items-center gap-1.5">
                        <i data-lucide="save" class="size-4"></i>
                        <span>Simpan</span>
                    </div>
                    <div x-show="saving" x-cloak class="flex items-center gap-1.5">
                        <i data-lucide="loader-2" stroke-width="3" class="size-4 animate-spin"></i>
                        <span>Menyimpan...</span>
                    </div>
                </button>
            </div>

            {{-- Ikon Lucide dibuat ulang setiap #guardian-form diganti oleh HTMX --}}
            <script>
                if (typeof lucide !== 'undefined') lucide.createIcons();
            </script>
        </form>
    </x-ui.modal>

    <script>
        if (typeof lucide !== 'undefined') lucide.createIcons();
    </script>
</div>