<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Biodata Siswa</title>
    <style>
        /* 1. Atur margin halaman bawaan dompdf ke 0 */
        @page {
            margin: 0;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 14px;
            /* Margin Body Global */
            margin: 15mm;
            padding-top: 0;
            height: 100%;
        }

        /* --- CSS WATERMARK --- */
        header.watermark {
            position: fixed;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            z-index: -1000;
            /* Layer paling bawah */
            opacity: 0.25;
            /* Transparansi */
            width: 50%;
            /* Lebar gambar */
            text-align: center;
        }

        header.watermark img {
            width: 100%;
            height: auto;
        }

        /* --- CSS COVER (FIXED) --- */
        .cover {
            position: absolute;
            /* Trik Margin Negatif: "Menarik" box keluar dari batas margin body */
            margin-top: -16mm;
            /* Sedikit lebih dari 15mm untuk keamanan */
            margin-left: -16mm;
            margin-right: -16mm;

            width: 100%;
            height: 100%;

            /* Background Putih Solid (Cat Penutup) */
            background-color: #ffffff;

            /* Layering: Pastikan di atas watermark */
            z-index: 5000;

            /* Formatting Konten Cover */
            text-align: center;
            /* Padding disesuaikan agar konten tetap di tengah visual */
            padding-top: 25vh;
            padding-bottom: 25vh;
            box-sizing: border-box;
        }

        .cover-content {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
            width: 100%;
        }

        /* Bagian judul label */
        .cover .name-section p,
        .cover .nis-section p {
            font-weight: bold;
            margin-bottom: 4px;
            font-size: 14px;
        }

        /* Kotak umum */
        .cover .nama-murid,
        .cover .nis-murid {
            width: 380px;
            height: 40px;
            border: 2px solid #333;
            border-radius: 4px;
            display: flex;
            justify-content: center;
            align-items: center;
            margin: 0 auto;
            font-size: 17px;
            font-weight: bold;
            background-color: #fdfdfd;
            color: #000;
            line-height: 32px;
        }

        /* Supaya jarak antarbagian seragam */
        .cover .name-section,
        .cover .nis-section {
            margin-bottom: 12px;
        }

        .cover .name-section p,
        .cover .nis-section p {
            font-size: 16px;
        }

        .cover .header-section {
            font-size: 24px;
        }

        .cover .footer-section {
            margin-top: 50px;
            font-size: 18px;
        }

        .cover .header-section p,
        .cover .footer-section p {
            margin: 0;
            line-height: 1.3;
            font-weight: bold;
        }

        .cover .logo-pemda img {
            width: 120px;
            margin-bottom: 50px;
        }

        .cover .logo-sekolah img {
            width: 140px;
            margin: 50px 0;
        }

        .cover .logo-pemda img,
        .cover .logo-sekolah img {
            height: auto;
            object-fit: contain;
        }

        .cover .logo-pemda,
        .cover .logo-sekolah {
            display: flex;
            justify-content: center;
            align-items: center;
        }

        /* --- CSS BODY LAINNYA --- */
        .sekolah {
            text-align: center;
            padding: 10px;
            position: relative;
            z-index: 1;
            /* Pastikan konten di atas watermark */
        }

        .sekolah .header-section {
            margin-bottom: 50px;
        }

        .sekolah .header-section p {
            margin: 0;
            line-height: 1.5;
            font-size: 18px;
            font-weight: bold;
        }

        .sekolah .body-section {
            margin: 0;
            line-height: 1.5;
            font-size: 16px;
        }

        .identitas {
            text-align: center;
            position: relative;
            z-index: 1;
        }

        .identitas .header-section {
            margin-bottom: 20px;
        }

        .identitas .header-section p {
            margin: 0;
            line-height: 1.5;
            font-size: 18px;
            font-weight: bold;
        }

        .identitas .body-section {
            margin: 0;
            line-height: 1.2;
            font-size: 15px;
        }

        .identitas .photo {
            height: 113px;
            border: 1px solid;
            text-align: center;
            vertical-align: middle;
            font-size: 12px;
        }

        .identitas .signature {
            margin: 20px 0px;
            line-height: 1.2rem;
        }

        .masuk,
        .keluar {
            text-align: center;
            padding: 10px;
            position: relative;
            z-index: 1;
        }

        .masuk .header-section,
        .keluar .header-section {
            margin-bottom: 20px;
        }

        .masuk .header-section p,
        .keluar .header-section p {
            margin: 0;
            line-height: 1.5;
            font-size: 18px;
            font-weight: bold;
        }

        table {
            border-collapse: collapse;
            margin-bottom: 10px;
            width: 100%;
        }

        td {
            padding: 4px;
            vertical-align: top;
        }

        th {
            padding: 4px;
            vertical-align: middle;
            text-align: center;
            background-color: #e9e7e7ff;
        }

        .bordered,
        .bordered td,
        .bordered th {
            border: 1px solid black;
        }

        .bordered tr:not(:first-child):not(:last-child) td:not(.keep-border) {
            border-bottom: none !important;
        }

        .bordered td.keep-border {
            border: 1px solid black !important;
        }

        .no-border td,
        .no-border th {
            border: none;
        }

        .center {
            text-align: center;
        }

        .page-break {
            page-break-after: always;
        }
    </style>
</head>

<body>

    {{-- ==============================
          WATERMARK (AKAN TAMPIL DI SEMUA HALAMAN)
    =============================== --}}
    <header class="watermark">
        @if(!empty($logo_sekolah))<img src="{{ $logo_sekolah }}" alt="Watermark">@endif
    </header>

    {{-- ==============================
          1. TABEL COVER 
          (Margin Negatif & Background Putih Menutupi Watermark)
    =============================== --}}
    <div class="cover">
        <div class="cover-content">

            <div class="logo-pemda">
                @if(!empty($logo_pemda))<img src="{{ $logo_pemda }}" alt="Logo Pemda Bengkulu">@endif
            </div>

            <div class="header-section">
                <p>SEKOLAH MENENGAH KEJURUAN</p>
                <p>(SMK)</p>
            </div>

            <div class="logo-sekolah">
                @if(!empty($logo_sekolah))<img src="{{ $logo_sekolah }}" alt="Logo Sekolah">@endif
            </div>

            <div class="name-section">
                <p>Nama Peserta Didik</p>
                <div class="nama-murid">{{ strtoupper($nama ?? 'N/A') }}</div>
            </div>

            <div class="nis-section">
                <p>NIS / NISN</p>
                <div class="nis-murid">{{ $nis ?? 'N/A' }} / {{ $nisn ?? 'N/A' }}</div>
            </div>

            <div class="footer-section">
                <p>KEMENTERIAN PENDIDIKAN DAN KEBUDAYAAN</p>
                <p>REPUBLIK INDONESIA</p>
            </div>
        </div>
    </div>

    <div class="page-break"></div>

    {{-- ==============================
          2. TABEL IDENTITAS SEKOLAH
          (Background Transparan = Watermark Terlihat)
    =============================== --}}
    <div class="sekolah">
        <div class="header-section">
            <p>RAPOR</p>
            <p>SEKOLAH MENENGAH KEJURUAN (SMK)</p>
        </div>

        <div>
            <table class="body-section" style="padding: 2rem;">
                <tr>
                    <td>Nama Sekolah</td>
                    <td>:</td>
                    <td><strong>{{ strtoupper($sekolah['nama_sekolah'] ?? '-') }}</strong></td>
                </tr>
                <tr>
                    <td>NPSN</td>
                    <td>:</td>
                    <td>{{ $sekolah['npsn'] ?? '-' }}</td>
                </tr>
                <tr>
                    <td>NSS</td>
                    <td>:</td>
                    <td>{{ $sekolah['nss'] ?? '-' }}</td>
                </tr>
                <tr>
                    <td>Alamat Sekolah</td>
                    <td>:</td>
                    <td>{{ $sekolah['alamat'] ?? '-' }}</td>
                </tr>
                <tr>
                    <td>Kode Pos</td>
                    <td>:</td>
                    <td>{{ $sekolah['kode_pos'] ?? '-' }}</td>
                </tr>
                <tr>
                    <td>Telepon</td>
                    <td>:</td>
                    <td>{{ $sekolah['telepon'] ?? '-' }}</td>
                </tr>
                <tr>
                    <td>Kelurahan / Desa</td>
                    <td>:</td>
                    <td>{{ $sekolah['kelurahan'] ?? '-' }}</td>
                </tr>
                <tr>
                    <td>Kecamatan</td>
                    <td>:</td>
                    <td>{{ $sekolah['kecamatan'] ?? '-' }}</td>
                </tr>
                <tr>
                    <td>Kota/Kabupaten</td>
                    <td>:</td>
                    <td>{{ $sekolah['kota_kabupaten'] ?? '-' }}</td>
                </tr>
                <tr>
                    <td>Provinsi</td>
                    <td>:</td>
                    <td>{{ $sekolah['provinsi'] ?? '-' }}</td>
                </tr>
                <tr>
                    <td>Website</td>
                    <td>:</td>
                    <td>{{ $sekolah['website'] ?? '-' }}</td>
                </tr>
                <tr>
                    <td>E-mail</td>
                    <td>:</td>
                    <td>{{ $sekolah['email'] ?? '-' }}</td>
                </tr>
            </table>
        </div>
    </div>

    <div class="page-break"></div>

    {{-- ==============================
          3. TABEL IDENTITAS PELAJAR
    =============================== --}}
    <div class="identitas">
        <div class="header-section">
            <p>IDENTITAS PESERTA DIDIK</p>
        </div>

        <div class="body-section">
            @php
            // ---------- Helper tampilan biodata ----------
            $isiAda = fn($v) => filled($v) && trim((string) $v) !== '' && trim((string) $v) !== '-';

            // Kapital semua (untuk nama orang tua / wali)
            $kapital = fn($v) => $isiAda($v) ? mb_strtoupper(trim((string) $v), 'UTF-8') : '-';

            // Rapikan nilai enum / string (mis. "pegawai_negeri" -> "Pegawai Negeri")
            $rapikan = function ($v) use ($isiAda) {
            if ($v instanceof \UnitEnum) {
            if (method_exists($v, 'label')) {
            return $v->label();
            }
            $v = $v instanceof \BackedEnum ? $v->value : $v->name;
            }
            if (! $isiAda($v)) {
            return '-';
            }
            $v = trim((string) $v);
            $v = str_replace(['_', '-'], ' ', $v);
            // Hanya ubah jika semuanya huruf kecil (singkatan seperti PNS/TNI dibiarkan)
            if ($v === mb_strtolower($v, 'UTF-8')) {
            $v = mb_convert_case($v, MB_CASE_TITLE, 'UTF-8');
            }
            return $v;
            };

            // Anak ke -> Pertama, Kedua, ...
            $urutan = [
            1 => 'Pertama', 2 => 'Kedua', 3 => 'Ketiga', 4 => 'Keempat', 5 => 'Kelima',
            6 => 'Keenam', 7 => 'Ketujuh', 8 => 'Kedelapan', 9 => 'Kesembilan', 10 => 'Kesepuluh',
            11 => 'Kesebelas', 12 => 'Kedua Belas', 13 => 'Ketiga Belas', 14 => 'Keempat Belas', 15 => 'Kelima Belas',
            ];
            $anakKeNo = (int) preg_replace('/\D/', '', (string) ($anak_ke ?? ''));
            $anakKeLabel = $anakKeNo > 0 ? $anakKeNo . ' (' . ($urutan[$anakKeNo] ?? 'Ke-' . $anakKeNo) . ')' : '-';

            // Alamat peserta didik: desa/kelurahan, kecamatan, kabupaten
            $desaKel = $kelurahan ?? $desa_kelurahan ?? $desa ?? null;
            $kec = $kecamatan ?? null;
            $kab = $kabupaten ?? $kota_kabupaten ?? $kota ?? null;
            $alamatSiswa = collect([
            $isiAda($desaKel) ? trim((string) $desaKel) : null,
            $isiAda($kec) ? trim((string) $kec) : null,
            $isiAda($kab) ? trim((string) $kab) : null,
            ])->filter()->implode(', ');
            if ($alamatSiswa === '') {
            $alamatSiswa = '-';
            }

            // Diterima di kelas: X (Sepuluh), XI (Sebelas), XII (Dua Belas)
            $kelasRaw = strtoupper(trim((string) ($diterima_di_kelas ?? '')));
            $kelasMap = [
            '10' => 'X (Sepuluh)', 'X' => 'X (Sepuluh)',
            '11' => 'XI (Sebelas)', 'XI' => 'XI (Sebelas)',
            '12' => 'XII (Dua Belas)', 'XII' => 'XII (Dua Belas)',
            '13' => 'XIII (Tiga Belas)', 'XIII' => 'XIII (Tiga Belas)',
            ];
            $kelasToken = preg_match('/^(XIII|XII|XI|X|13|12|11|10)\b/', $kelasRaw, $m) ? $m[1] : $kelasRaw;
            $kelasLabel = $kelasMap[$kelasToken] ?? ($kelasRaw !== '' ? $kelasRaw : '-');

            // Wali: jika tidak ada, semua diisi "-"
            $adaWali = $isiAda($wali['nama'] ?? null);
            @endphp
            <table class="section-identitas">
                <tr>
                    <td style="width: 3%;">1.</td>
                    <td colspan="2">Nama Lengkap Peserta Didik</td>
                    <td style="width: 3%;">:</td>
                    <td><strong>{{ strtoupper($nama ?? 'N/A') }}</strong></td>
                </tr>
                <tr>
                    <td>2.</td>
                    <td colspan="2">NIS/NISN</td>
                    <td>:</td>
                    <td>{{ $nis ?? 'N/A' }} / {{ $nisn ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <td>3.</td>
                    <td colspan="2">Tempat, Tanggal Lahir</td>
                    <td>:</td>
                    <td>{{ $tempat_lahir ?? 'N/A' }}, {{ $tanggal_lahir_label ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <td>4.</td>
                    <td colspan="2">Jenis Kelamin</td>
                    <td>:</td>
                    <td>{{ ($jenis_kelamin ?? 'L') == 'L' ? 'Laki-laki' : 'Perempuan' }}</td>
                </tr>
                <tr>
                    <td>5.</td>
                    <td colspan="2">Agama</td>
                    <td>:</td>
                    <td>{{ ucfirst($agama ?? 'N/A') }}</td>
                </tr>
                <tr>
                    <td>6.</td>
                    <td colspan="2">Status dalam Keluarga</td>
                    <td>:</td>
                    <td>Anak Kandung</td>
                </tr>
                <tr>
                    <td>7.</td>
                    <td colspan="2">Anak ke</td>
                    <td>:</td>
                    <td>{{ $anakKeLabel }}</td>
                </tr>
                <tr>
                    <td>8.</td>
                    <td colspan="2">Alamat Peserta Didik</td>
                    <td>:</td>
                    <td>{{ $alamatSiswa }}</td>
                </tr>
                <tr>
                    <td>9.</td>
                    <td colspan="2">Nomor Telepon Rumah</td>
                    <td>:</td>
                    <td>{{ $telepon ?? '-' }}</td>
                </tr>
                <tr>
                    <td>10.</td>
                    <td colspan="2">Sekolah Asal</td>
                    <td>:</td>
                    <td>{{ $sekolah_asal ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <td rowspan="3">11.</td>
                    <td colspan="2">Diterima di Sekolah ini</td>
                    <td>:</td>
                    <td></td>
                </tr>
                <tr>
                    <td colspan="2">Di kelas</td>
                    <td>:</td>
                    <td>{{ $kelasLabel }}</td>
                </tr>
                <tr>
                    <td colspan="2">Pada tanggal</td>
                    <td>:</td>
                    <td>{{ $pada_tanggal_label ?? 'N/A' }}</td>
                </tr>
                <tr>
                    <td rowspan="3">12.</td>
                    <td colspan="4">Nama Orang Tua</td>
                </tr>
                <tr>
                    <td style="width: 3%;">a.</td>
                    <td style="width: 30%;">Ayah</td>
                    <td>:</td>
                    <td style="width: 64%;">{{ $kapital($ayah['nama'] ?? null) }}</td>
                </tr>
                <tr>
                    <td>b.</td>
                    <td>Ibu</td>
                    <td>:</td>
                    <td>{{ $kapital($ibu['nama'] ?? null) }}</td>
                </tr>
                <tr>
                    <td rowspan="2">13.</td>
                    <td colspan="2">Alamat Orang Tua</td>
                    <td>:</td>
                    <td>{{ $ayah['alamat'] ?? ($ibu['alamat'] ?? $alamat ?? 'N/A') }}</td>
                </tr>
                <tr>
                    <td colspan="2">Nomor Telepon</td>
                    <td>:</td>
                    <td>{{ $ayah['telepon'] ?? ($ibu['telepon'] ?? '-') }}</td>
                </tr>
                <tr>
                    <td rowspan="3">14.</td>
                    <td colspan="4">Pekerjaan Orang Tua</td>
                </tr>
                <tr>
                    <td>a.</td>
                    <td>Ayah</td>
                    <td>:</td>
                    <td>{{ $rapikan($ayah['pekerjaan'] ?? null) }}</td>
                </tr>
                <tr>
                    <td>b.</td>
                    <td>Ibu</td>
                    <td>:</td>
                    <td>{{ $rapikan($ibu['pekerjaan'] ?? null) }}</td>
                </tr>
                <tr>
                    <td rowspan="5">15.</td>
                    <td colspan="4">Wali Peserta Didik</td>
                </tr>
                <tr>
                    <td>a.</td>
                    <td>Nama Wali</td>
                    <td>:</td>
                    <td>{{ $adaWali ? $kapital($wali['nama']) : '-' }}</td>
                </tr>
                <tr>
                    <td>b.</td>
                    <td>Nomor Telepon</td>
                    <td>:</td>
                    <td>{{ $adaWali && $isiAda($wali['telepon'] ?? null) ? $wali['telepon'] : '-' }}</td>
                </tr>
                <tr>
                    <td>c.</td>
                    <td>Alamat</td>
                    <td>:</td>
                    <td>{{ $adaWali && $isiAda($wali['alamat'] ?? null) ? $wali['alamat'] : '-' }}</td>
                </tr>
                <tr>
                    <td>d.</td>
                    <td>Pekerjaan</td>
                    <td>:</td>
                    <td>{{ $adaWali ? $rapikan($wali['pekerjaan'] ?? null) : '-' }}</td>
                </tr>
            </table>

            <table>
                <tr style="height: 100%;">
                    <td style="width: 55%; vertical-align: middle; text-align: center;">
                        <table style="margin: 0 auto; margin-right: 2cm; border-collapse: collapse; width: 103px;">
                            <tr>
                                <td class="photo">
                                    Pas Foto<br>
                                    3 x 4
                                </td>
                            </tr>
                        </table>
                    </td>
                    <td style="width: 45%;">
                        <div class="signature">
                            <div>{{ $sekolah['kota'] ?? '-' }}, {{ $pada_tanggal_label ?? 'N/A' }}</div>
                            <div>Kepala Sekolah,</div>
                            <br><br><br><br>
                            <div><strong>{{ $kepala_sekolah['nama'] ?? 'N/A' }}</strong></div>
                            <div>NIP {{ $kepala_sekolah['nip'] ?? 'N/A' }}</div>
                        </div>
                    </td>
                </tr>
            </table>
        </div>

    </div>

    <div class="page-break"></div>

    {{-- ==============================
          4. TABEL PELAJAR KELUAR
    =============================== --}}

    <div class="keluar">

        <div class="header-section">
            <p>KETERANGAN PINDAH SEKOLAH</p>
        </div>

        <div class="body-section">
            <table>
                <tr>
                    <td>Nama Peserta Didik</td>
                    <td>:</td>
                    <td>{{ strtoupper($nama ?? 'N/A') }}</td>
                </tr>
                <tr>
                    <td>Nomor Induk</td>
                    <td>:</td>
                    <td>{{ $nis ?? 'N/A' }} / {{ $nisn ?? 'N/A' }}</td>

                </tr>
            </table>
        </div>

        <table class="bordered">
            <tr>
                <th colspan="4">
                    KELUAR
                </th>
            </tr>
            <tr>
                <th style="width: 10%;">Tanggal</th>
                <th style="width: 15%;">Kelas yang ditinggalkan</th>
                <th style="width: 35%;">Sebab-sebab Keluar atau Atas Permintaan (Tertulis)</th>
                <th style="width: 40%;">Tanda Tangan Kepala Sekolah, Stempel Sekolah, dan Tanda Tangan Orang Tua/Wali</th>
            </tr>
            <tr>
                <td></td>
                <td></td>
                <td></td>
                <td>
                    <div style="margin-top: 10px; margin-bottom: 10px;">
                        .............................,...............
                        <br>
                        Kepala Sekolah,
                        <br><br><br><br>
                        <span class="underline">.............................................</span>
                        <br>
                        NIP.
                        <br><br>
                        Orang Tua/Wali,
                        <br><br><br><br>
                        <span class="underline">.............................................</span>
                    </div>
                </td>
            </tr>
            <tr>
                <td></td>
                <td></td>
                <td></td>
                <td>
                    <div style="margin-top: 10px; margin-bottom: 10px;">
                        .............................,...............
                        <br>
                        Kepala Sekolah,
                        <br><br><br><br>
                        <span class="underline">.............................................</span>
                        <br>
                        NIP.
                        <br><br>
                        Orang Tua/Wali,
                        <br><br><br><br>
                        <span class="underline">.............................................</span>
                    </div>
                </td>
            </tr>
            <tr>
                <td></td>
                <td></td>
                <td></td>
                <td>
                    <div style="margin-top: 10px; margin-bottom: 10px;">
                        .............................,...............
                        <br>
                        Kepala Sekolah,
                        <br><br><br><br>
                        <span class="underline">.............................................</span>
                        <br>
                        NIP.
                        <br><br>
                        Orang Tua/Wali,
                        <br><br><br><br>
                        <span class="underline">.............................................</span>
                    </div>
                </td>
            </tr>

        </table>

    </div>

    <div class="page-break"></div>

    {{-- ==============================
          4. TABEL PELAJAR MASUK
    =============================== --}}

    <div class="masuk">

        <div class="header-section">
            <p>KETERANGAN PINDAH SEKOLAH</p>
        </div>

        <div class="body-section">
            <table>
                <tr>
                    <td>Nama Peserta Didik</td>
                    <td>:</td>
                    <td>{{ strtoupper($nama ?? 'N/A') }}</td>
                </tr>
                <tr>
                    <td>Nomor Induk</td>
                    <td>:</td>
                    <td>{{ $nis ?? 'N/A' }} / {{ $nisn ?? 'N/A' }}</td>

                </tr>
            </table>
        </div>

        <table class="bordered">
            <tr>
                <th>NO</th>
                <th colspan="3">MASUK</th>
            </tr>
            <tr>
                <td style="width: 5%; padding: 0;">
                    <table style="border: none; width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px; text-align: center;">1.</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px; text-align: center;">2.</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px; text-align: center;">3.</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px; text-align: center;">4.</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">&nbsp;</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">&nbsp;</td>
                        </tr>
                        <tr>
                            <td style="border: none; padding: 6px; text-align: center;">5.</td>
                        </tr>
                    </table>
                </td>
                <td style="width: 25%; padding: 0; border-left: 1px solid black;">
                    <table style="border: none; width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">Nama Siswa</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">Nomor Induk</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">Nama Sekolah</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">Masuk di Sekolah ini:</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">a. Tanggal</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">b. Di kelas</td>
                        </tr>
                        <tr>
                            <td style="border: none; padding: 6px;">Tahun Ajaran</td>
                        </tr>
                    </table>
                </td>
                <td style="width: 35%; padding: 0; border-left: 1px solid black;">
                    <table style="border: none; width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">_______________________________</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">_______________________________</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">_______________________________</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">&nbsp;</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">_______________________________</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">_______________________________</td>
                        </tr>
                        <tr>
                            <td style="border: none; padding: 6px;">_______________________________</td>
                        </tr>
                    </table>
                </td>
                <td style="width: 35%; padding: 10px; vertical-align: top; border-left: 1px solid black;">
                    .............................................
                    <br><br>
                    Kepala Sekolah,
                    <br><br><br><br><br>
                    .............................................
                    <br>
                    NIP.
                </td>
            </tr>
            <tr>
                <td style="width: 5%; padding: 0;">
                    <table style="border: none; width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px; text-align: center;">1.</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px; text-align: center;">2.</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px; text-align: center;">3.</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px; text-align: center;">4.</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">&nbsp;</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">&nbsp;</td>
                        </tr>
                        <tr>
                            <td style="border: none; padding: 6px; text-align: center;">5.</td>
                        </tr>
                    </table>
                </td>
                <td style="width: 25%; padding: 0; border-left: 1px solid black;">
                    <table style="border: none; width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">Nama Siswa</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">Nomor Induk</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">Nama Sekolah</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">Masuk di Sekolah ini:</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">a. Tanggal</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">b. Di kelas</td>
                        </tr>
                        <tr>
                            <td style="border: none; padding: 6px;">Tahun Ajaran</td>
                        </tr>
                    </table>
                </td>
                <td style="width: 35%; padding: 0; border-left: 1px solid black;">
                    <table style="border: none; width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">_______________________________</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">_______________________________</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">_______________________________</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">&nbsp;</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">_______________________________</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">_______________________________</td>
                        </tr>
                        <tr>
                            <td style="border: none; padding: 6px;">_______________________________</td>
                        </tr>
                    </table>
                </td>
                <td style="width: 35%; padding: 10px; vertical-align: top; border-left: 1px solid black;">
                    .............................................
                    <br><br>
                    Kepala Sekolah,
                    <br><br><br><br><br>
                    .............................................
                    <br>
                    NIP.
                </td>
            </tr>
            <tr>
                <td style="width: 5%; padding: 0;">
                    <table style="border: none; width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px; text-align: center;">1.</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px; text-align: center;">2.</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px; text-align: center;">3.</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px; text-align: center;">4.</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">&nbsp;</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">&nbsp;</td>
                        </tr>
                        <tr>
                            <td style="border: none; padding: 6px; text-align: center;">5.</td>
                        </tr>
                    </table>
                </td>
                <td style="width: 25%; padding: 0; border-left: 1px solid black;">
                    <table style="border: none; width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">Nama Siswa</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">Nomor Induk</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">Nama Sekolah</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">Masuk di Sekolah ini:</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">a. Tanggal</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">b. Di kelas</td>
                        </tr>
                        <tr>
                            <td style="border: none; padding: 6px;">Tahun Ajaran</td>
                        </tr>
                    </table>
                </td>
                <td style="width: 35%; padding: 0; border-left: 1px solid black;">
                    <table style="border: none; width: 100%; border-collapse: collapse;">
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">_______________________________</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">_______________________________</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">_______________________________</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">&nbsp;</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">_______________________________</td>
                        </tr>
                        <tr>
                            <td style="border: none; border-bottom: 0px solid black; padding: 6px;">_______________________________</td>
                        </tr>
                        <tr>
                            <td style="border: none; padding: 6px;">_______________________________</td>
                        </tr>
                    </table>
                </td>
                <td style="width: 35%; padding: 10px; vertical-align: top; border-left: 1px solid black;">
                    .............................................
                    <br><br>
                    Kepala Sekolah,
                    <br><br><br><br><br>
                    .............................................
                    <br>
                    NIP.
                </td>
            </tr>
        </table>

    </div>
</body>

</html>