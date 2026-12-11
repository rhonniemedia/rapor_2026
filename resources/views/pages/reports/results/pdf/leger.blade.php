@php
use App\Services\Rapor\LegerService as L;

// Hitung jumlah pelajar
$jumlahPelajar = count($students ?? []);

// Tentukan line-height berdasarkan jumlah pelajar
if ($jumlahPelajar > 36) {
$lineHeight = '0.85';
} else {
$lineHeight = '0.9';
}

$jumlahMapel = count($subjects ?? []);
$compactClass = $jumlahMapel > 12 ? 'compact' : '';
$totalCols = 6 + $jumlahMapel + ($full ? 7 : 0); // 6 = NO, NIS, NAMA, NISN, JK, AGM

@endphp
<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Leger Kelas {{ $meta['kelas'] ?? 'N/A' }}</title>
    <style>
        @page {
            margin: 0;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 10px;
            margin: 10mm;
            padding-top: 0;
        }

        .leger-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 5px;

            line-height: {
                    {
                    $lineHeight
                }
            }

            rem;
        }

        .leger-title {
            text-align: center;
            font-weight: bold;
            padding: 0px 0;
            font-size: 12pt;
        }

        .leger-subtitle {
            font-size: 11pt;
            font-weight: normal;
            margin-top: 5px;
        }

        table.info-row {
            width: 100%;
            line-height: 0.7rem;
        }

        .info-row td {
            padding: 3px 0px;
            font-size: 9pt;
        }

        .info-row:first-of-type td {
            border-top: none;
        }

        .info-row:last-of-type td {
            border-bottom: none;
        }

        .header-content th {
            text-align: center;
            vertical-align: middle;
            padding: 4px 2px;
            border: 1px solid #000;
            font-weight: bold;
            background-color: #e0e0e0;
            font-size: 9pt;
        }

        .mapel-header {
            text-orientation: mixed;
            white-space: nowrap;
            padding: 3px 1px !important;
            font-size: 9pt;
        }

        .mapel-header-wrapper {
            height: 40px;
            position: relative;
            padding: 0;
            overflow: hidden;
        }

        .mapel-text-rotated {
            transform: rotate(-90deg);
        }

        .data-row td {
            border: 1px solid #666;
            padding: 2px 3px;
            text-align: center;
            vertical-align: middle;
            font-size: 9pt;
        }

        .data-row td.text-left {
            text-align: left;
            padding-left: 5px;
        }

        /* Baris selang-seling */
        .data-row.row-odd td {
            background-color: #ffffff;
        }

        .data-row.row-even td {
            background-color: #f0f0f0;
        }

        .nilai-cell {
            min-width: 20px;
            max-width: 25px;
        }

        .signature-table {
            width: 100%;
            font-size: 10pt;
            margin-top: 5px;
            border-collapse: collapse;
        }

        .signature-cell {
            vertical-align: top;
            width: 50%;
            padding-top: 5px;
        }

        .signature-left {
            text-align: left;
            padding-left: 10rem;
        }

        .signature-right {
            text-align: left;
            padding-left: 15rem;
        }

        .signature-space {
            height: 60px;
        }

        .signature-name {
            font-weight: bold;
            margin-top: 0.5rem;
        }

        /* Untuk tabel dengan banyak kolom */
        .compact .header-content th {
            font-size: 9pt;
            padding: 2px 1px;
        }

        .compact .data-row td {
            font-size: 9pt;
            padding: 1px 2px;
        }

        .compact .mapel-header {
            font-size: 9pt;
            min-width: 15px;
            max-width: 15px;
        }
    </style>
</head>

<body>
    <table class="leger-table {{ $compactClass }}">
        <thead>
            {{-- JUDUL --}}
            <tr>
                <th colspan="{{ $totalCols }}" class="leger-title">
                    LEGER NILAI HASIL BELAJAR PESERTA DIDIK
                    <div class="leger-subtitle">
                        {{ strtoupper($meta['sekolah'] ?? 'N/A') }}
                    </div>
                </th>
            </tr>

            {{-- INFO SEKOLAH & KELAS --}}
            <tr>
                <td colspan="{{ $totalCols }}">
                    <table class="info-row">
                        <tr class="info-row">
                            <td style="width: 20%;">TAHUN AJARAN / SEMESTER</td>
                            <td style="width: 80%;">: {{ $meta['tahun_ajaran'] ?? 'N/A' }} ~ {{ strtoupper($meta['semester'] ?? 'N/A') }}</td>
                        </tr>
                        <tr class="info-row">
                            <td>KELAS</td>
                            <td>: {{ $meta['kelas'] ?? 'N/A' }}</td>
                        </tr>
                    </table>
                </td>
            </tr>

            {{-- HEADER KOLOM --}}
            <tr class="header-content">
                <th rowspan="2" style="width: 2%;">NO</th>
                <th rowspan="2" style="width: 5%;">NIS</th>
                <th rowspan="2" style="width: 18%;">NAMA SISWA</th>
                <th rowspan="2" style="width: 7%;">NISN</th>
                <th rowspan="2" style="width: 3%;">JK</th>
                <th rowspan="2" style="width: 3%;">AGM</th>

                <th colspan="{{ $jumlahMapel }}" style="border-bottom: 1px solid #000; width: 40%;">
                    MATA PELAJARAN
                </th>

                @if ($full)
                <th rowspan="2" style="width: 3%;">KK</th>
                <th rowspan="2" style="width: 3%;">JML</th>
                <th rowspan="2" style="width: 3%;">RATA</th>
                <th rowspan="2" style="width: 3%;">PRKT</th>
                <th colspan="3" style="width: 9%;">KEHADIRAN</th>
                @endif
            </tr>

            <tr class="header-content">
                @foreach($subjects as $s)
                <th class="mapel-header-wrapper" title="{{ $s['nama'] }}">
                    <div class="mapel-text-rotated">
                        {{ $s['kode'] ?? substr($s['nama'], 0, 4) }}
                    </div>
                </th>
                @endforeach

                @if ($full)
                <th style="width: 3%;">S</th>
                <th style="width: 3%;">I</th>
                <th style="width: 3%;">A</th>
                @endif
            </tr>
        </thead>

        <tbody>
            @foreach($students as $row)
            <tr class="data-row {{ $loop->even ? 'row-even' : 'row-odd' }}">
                <td>{{ $row['no'] }}</td>
                <td>{{ $row['nis'] }}</td>
                <td class="text-left">{{ $row['nama'] }}</td>
                <td>{{ $row['nisn'] }}</td>
                <td>{{ $row['jenis_kelamin'] }}</td>
                <td>{{ L::religionInitial($row['agama'] ?? null) }}</td>

                @foreach($subjects as $s)
                <td class="nilai-cell">
                    @if(isset($row['nilai'][$s['id']]) && $row['nilai'][$s['id']] > 0)
                    {{ L::fmt($row['nilai'][$s['id']]) }}
                    @else
                    -
                    @endif
                </td>
                @endforeach

                @if ($full)
                <td>{{ $row['kokurikuler'] }}</td>
                <td>{{ L::fmt($row['jumlah']) }}</td>
                <td>{{ $row['rata_rata'] === null ? '-' : number_format($row['rata_rata'], 1, ',', '.') }}</td>
                <td><strong>{{ $row['peringkat'] ?? '-' }}</strong></td>
                <td>{{ $row['sakit'] }}</td>
                <td>{{ $row['izin'] }}</td>
                <td>{{ $row['tanpa_keterangan'] }}</td>
                @endif
            </tr>
            @endforeach
        </tbody>
    </table>

    {{-- TANDA TANGAN --}}
    <table class="signature-table">
        <tr>
            <!-- Kepala Sekolah -->
            <td class="signature-cell signature-left">
                <div>Mengetahui</div>
                <div>Kepala Sekolah,</div>

                <div class="signature-space"></div>

                <div class="signature-name">{{ $meta['kepala_sekolah']['nama'] ?? 'N/A' }}</div>
                <div>NIP {{ $meta['kepala_sekolah']['nip'] ?? '-' }}</div>
            </td>

            <!-- Wali Kelas -->
            <td class="signature-cell signature-right">
                <div>{{ $meta['kota'] ?? 'Kota' }}, {{ $meta['tanggal_rapor'] }}</div>
                <div>Wali Kelas,</div>

                <div class="signature-space"></div>

                <div class="signature-name">{{ $meta['wali_kelas']['nama'] ?? 'N/A' }}</div>
                <div>NIP {{ $meta['wali_kelas']['nip'] ?? '-' }}</div>
            </td>
        </tr>
    </table>

    {{-- Keterangan di footer --}}
    <div style="margin-top: 15px; padding: 0 20px; font-size: 8pt; border-top: 1px solid #ccc; padding-top: 5px;">
        <strong>Keterangan:</strong>
        AGM = Agama (I = Islam, KR = Kristen, KT = Katolik, H = Hindu, B = Buddha, KH = Konghucu) |
        KK = Kokurikuler |
        JML = Jumlah Total Nilai |
        RATA = Rata-rata Nilai |
        PRKT = Peringkat |
        S = Sakit, I = Izin, A = Tanpa Keterangan
    </div>
</body>

</html>