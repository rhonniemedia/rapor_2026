@php
use App\Services\Rapor\LegerService as L;

// Lebar kolom (mm) dihitung agar semua mapel muat di A4 landscape (area cetak ± 281 mm).
$n = max(1, count($subjects));
$fixed = 7 + 14 + 40 + 19 + 6;      // NO, NIS, NAMA, NISN, JK
$tail = $full ? (16 + 10 + 10 + 8 + 18) : 0; // KK, JML, RATA, PRKT, S/I/A
$mapelW = max(5.5, round((281 - $fixed - $tail) / $n, 1));
$totalCols = 5 + $n + ($full ? 7 : 0);
@endphp
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>Leger Kelas {{ $meta['kelas'] }}</title>
    <style>
        @page {
            margin: 8mm 8mm 8mm 8mm;
            size: A4 landscape;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8pt;
            color: #000;
            margin: 0;
        }

        .title {
            text-align: center;
            margin-bottom: 6px;
        }

        .title .main {
            font-size: 13pt;
            font-weight: bold;
        }

        .title .sub {
            font-size: 11pt;
            font-weight: bold;
            margin-top: 2px;
        }

        .info {
            width: 100%;
            margin-bottom: 6px;
            font-size: 8.5pt;
        }

        .info td {
            padding: 1px 0;
        }

        table.leger {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        table.leger th {
            border: 1px solid #000;
            background: #e0e0e0;
            text-align: center;
            vertical-align: middle;
            font-size: 7pt;
            padding: 3px 1px;
        }

        table.leger td {
            border: 1px solid #444;
            text-align: center;
            vertical-align: middle;
            font-size: 7.5pt;
            padding: 2px 1px;
            overflow: hidden;
        }

        table.leger td.left {
            text-align: left;
            padding-left: 3px;
        }

        .kk {
            font-size: 6pt;
        }

        .sign {
            width: 100%;
            margin-top: 14px;
            page-break-inside: avoid;
            font-size: 9pt;
        }

        .sign td {
            vertical-align: top;
            width: 33%;
            text-align: center;
        }

        .sign .name {
            margin-top: 52px;
            font-weight: bold;
            text-decoration: underline;
        }

        .legend {
            margin-top: 10px;
            font-size: 7pt;
            border-top: 1px solid #aaa;
            padding-top: 3px;
            line-height: 1.4;
        }
    </style>
</head>

<body>
    <div class="title">
        <div class="main">LEGER NILAI HASIL BELAJAR PESERTA DIDIK</div>
        <div class="sub">{{ strtoupper($meta['sekolah']) }}</div>
    </div>

    <table class="info">
        <tr>
            <td style="width: 16%;">Tahun Ajaran</td>
            <td style="width: 34%;">: {{ $meta['tahun_ajaran'] }}</td>
            <td style="width: 12%;">Kelas</td>
            <td style="width: 38%;">: {{ $meta['kelas'] }}</td>
        </tr>
        <tr>
            <td>Semester</td>
            <td>: {{ strtoupper($meta['semester']) }}</td>
            <td>Wali Kelas</td>
            <td>: {{ $meta['wali_kelas']['nama'] }}</td>
        </tr>
    </table>

    <table class="leger">
        <thead>
            <tr>
                <th rowspan="2" style="width: 7mm;">NO</th>
                <th rowspan="2" style="width: 14mm;">NIS</th>
                <th rowspan="2" style="width: 40mm;">NAMA SISWA</th>
                <th rowspan="2" style="width: 19mm;">NISN</th>
                <th rowspan="2" style="width: 6mm;">JK</th>
                <th colspan="{{ $n }}">MATA PELAJARAN</th>
                @if ($full)
                <th rowspan="2" style="width: 16mm;">KK</th>
                <th rowspan="2" style="width: 10mm;">JML</th>
                <th rowspan="2" style="width: 10mm;">RATA</th>
                <th rowspan="2" style="width: 8mm;">PRKT</th>
                <th colspan="3">KEHADIRAN</th>
                @endif
            </tr>
            <tr>
                @foreach ($subjects as $s)
                <th style="width: {{ $mapelW }}mm;">{{ $s['kode'] }}</th>
                @endforeach
                @if ($full)
                <th style="width: 6mm;">S</th>
                <th style="width: 6mm;">I</th>
                <th style="width: 6mm;">A</th>
                @endif
            </tr>
        </thead>
        <tbody>
            @foreach ($students as $row)
            <tr>
                <td>{{ $row['no'] }}</td>
                <td>{{ $row['nis'] }}</td>
                <td class="left">{{ $row['nama'] }}</td>
                <td>{{ $row['nisn'] }}</td>
                <td>{{ $row['jenis_kelamin'] }}</td>
                @foreach ($subjects as $s)
                <td>{{ L::fmt($row['nilai'][$s['id']] ?? null) }}</td>
                @endforeach
                @if ($full)
                <td class="kk">{{ $row['kokurikuler'] }}</td>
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

    <table class="sign">
        <tr>
            <td>
                Mengetahui,<br>
                Kepala Sekolah
                <div class="name">{{ $meta['kepala_sekolah']['nama'] }}</div>
                NIP. {{ $meta['kepala_sekolah']['nip'] }}
            </td>
            <td></td>
            <td>
                {{ $meta['kota'] }}, {{ $meta['tanggal_rapor'] }}<br>
                Wali Kelas
                <div class="name">{{ $meta['wali_kelas']['nama'] }}</div>
                NIP. {{ $meta['wali_kelas']['nip'] }}
            </td>
        </tr>
    </table>

    <div class="legend">
        <strong>Keterangan:</strong>
        KK = Kokurikuler | JML = Jumlah nilai | RATA = Rata-rata nilai terisi | PRKT = Peringkat | S = Sakit, I = Izin, A = Tanpa keterangan<br>
        <strong>Kode mapel:</strong>
        @foreach ($subjects as $s){{ $s['kode'] }} = {{ $s['nama'] }}{{ ! $loop->last ? ' | ' : '' }}@endforeach
    </div>
</body>

</html>
