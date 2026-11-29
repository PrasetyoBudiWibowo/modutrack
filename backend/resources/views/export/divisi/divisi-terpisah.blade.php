<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>{{ $data['judul'] }}</title>
    <style>
    body {
        font-family: DejaVu Sans, sans-serif;
        font-size: 10px;
        color: #1f2937;
    }

    h1 {
        font-size: 16px;
        margin: 0 0 4px 0;
        text-align: center;
    }

    .subjudul {
        color: #6b7280;
        text-align: center;
        margin: 0 0 2px 0;
    }

    .judul-perusahaan {
        margin: 14px 0 4px 0;
        font-size: 11px;
        font-weight: bold;
    }

    table {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 6px;
    }

    th {
        background: #dbeafe;
        padding: 4px 6px;
        border: 1px solid #cbd5e1;
        text-align: center;
    }

    td {
        padding: 4px 6px;
        border: 1px solid #e2e8f0;
        vertical-align: top;
    }

    .redup td {
        color: #9ca3af;
    }

    .tengah {
        text-align: center;
    }

    .kanan {
        text-align: right;
    }

    .footer-tabel {
        width: 100%;
    }

    .footer-tabel td {
        border: none;
        font-weight: bold;
        padding: 2px 6px;
    }

    .kosong {
        color: #6b7280;
        padding: 20px 0;
        text-align: center;
    }

    .ttd {
        width: 100%;
        margin-top: 30px;
        page-break-inside: avoid;
    }

    .ttd td {
        border: none;
        text-align: center;
        padding: 0 10px;
    }

    .ttd .ruang {
        height: 60px;
    }

    .catatan {
        margin-top: 16px;
        color: #6b7280;
        font-size: 9px;
    }
    </style>
</head>

<body>
    <h1>{{ $data['judul'] }}</h1>
    <div class="subjudul">{{ $data['label_filter'] }}</div>
    <div class="subjudul">{{ $data['dicetak'] }}</div>

    @forelse ($data['grup'] as $grup)
    <div class="judul-perusahaan">{{ $grup['nama_perusahaan'] }} [{{ $grup['kode_cabang'] }}]</div>

    <table>
        <thead>
            <tr>
                <th style="width: 5%;">NO</th>
                <th style="width: 12%;">KODE</th>
                <th>NAMA DIVISI</th>
                <th style="width: 22%;">INDUK</th>
                <th style="width: 22%;">KETERANGAN</th>
                <th style="width: 10%;">STATUS</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($grup['baris'] as $divisi)
            @php($jarakKiri = 6 + $divisi['level'] * 14)
            <tr class="{{ $divisi['aktif'] ? '' : 'redup' }}">
                <td class="tengah">{{ $divisi['no'] }}</td>
                <td>{{ $divisi['kode'] }}</td>
                <td @style(['padding-left: ' . $jarakKiri  . ' px'])>{{ $divisi['nama_divisi'] }}</td>
                <td>{{ $divisi['nama_induk'] }}</td>
                <td>{{ $divisi['keterangan'] }}</td>
                <td class="tengah">{{ $divisi['status'] }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <table class="footer-tabel">
        <tr>
            <td class="kanan">Jumlah divisi</td>
            <td class="tengah" style="width: 10%;">{{ $grup['jumlah'] }}</td>
        </tr>
        <tr>
            <td class="kanan">Aktif</td>
            <td class="tengah">{{ $grup['aktif'] }}</td>
        </tr>
        <tr>
            <td class="kanan">Nonaktif</td>
            <td class="tengah">{{ $grup['nonaktif'] }}</td>
        </tr>
    </table>
    @empty
    <div class="kosong">Tidak ada data divisi.</div>
    @endforelse

    <table class="footer-tabel">
        <tr>
            <td class="kanan">TOTAL SEMUA DIVISI</td>
            <td class="tengah" style="width: 10%;">{{ $data['total_divisi'] }}</td>
        </tr>
    </table>

    @if (count($data['tanda_tangan']) > 0)
    <table class="ttd">
        <tr>@foreach ($data['tanda_tangan'] as $ttd)<td>{{ $ttd['peran'] }}</td>@endforeach</tr>
        <tr>@foreach ($data['tanda_tangan'] as $ttd)<td class="ruang"></td>@endforeach</tr>
        <tr>@foreach ($data['tanda_tangan'] as $ttd)<td>( {{ $ttd['nama'] }} )</td>@endforeach</tr>
    </table>
    @endif

    <div class="catatan">Modutrack</div>
</body>

</html>