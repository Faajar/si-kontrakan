<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Keuangan - SI Kontrakan</title>
    <style>
        body {
            font-family: DejaVu Sans, sans-serif;
            font-size: 10px;
            color: #1e293b;
            line-height: 1.4;
        }
        .header-table, .meta-table, .summary-table, .data-table, .sign-table {
            width: 100%;
            border-collapse: collapse;
        }
        .header-table {
            border-bottom: 2px solid #0f172a;
            margin-bottom: 12px;
        }
        .header-table td {
            padding-bottom: 8px;
            vertical-align: top;
        }
        .brand {
            font-size: 16px;
            font-weight: bold;
            color: #047857;
        }
        .subtitle {
            font-size: 10px;
            color: #64748b;
        }
        .doc-title {
            font-size: 14px;
            font-weight: bold;
            text-align: right;
        }
        .meta-table {
            background: #f8fafc;
            border: 1px solid #cbd5e1;
            margin-bottom: 14px;
        }
        .meta-table td {
            padding: 5px 8px;
            width: 50%;
        }
        .summary-table {
            margin-bottom: 16px;
        }
        .summary-table td {
            border: 1px solid #cbd5e1;
            padding: 8px;
            text-align: center;
            width: 25%;
        }
        .summary-label {
            font-size: 9px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: bold;
        }
        .summary-val {
            font-size: 12px;
            font-weight: bold;
            margin-top: 4px;
        }
        .text-green { color: #047857; }
        .text-red { color: #be123c; }
        .text-amber { color: #b45309; }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .section-heading {
            font-size: 11px;
            font-weight: bold;
            text-transform: uppercase;
            border-bottom: 1px solid #94a3b8;
            padding-bottom: 3px;
            margin-top: 14px;
            margin-bottom: 6px;
        }
        .data-table th, .data-table td {
            border: 1px solid #cbd5e1;
            padding: 5px 6px;
        }
        .data-table th {
            background: #f1f5f9;
            text-align: left;
            font-weight: bold;
        }
        .sign-table {
            margin-top: 28px;
        }
        .sign-table td {
            width: 50%;
            text-align: center;
            vertical-align: top;
        }
        .sign-space {
            height: 50px;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td>
                <div class="brand">SI KONTRAKAN</div>
                <div class="subtitle">Sistem Informasi Pengelolaan Rumah Kontrakan</div>
            </td>
            <td class="doc-title">
                LAPORAN KEUANGAN &amp; REKAPITULASI
                <div class="subtitle">Periode: {{ $labelPeriode }}</div>
            </td>
        </tr>
    </table>

    <table class="meta-table">
        <tr>
            <td><strong>Filter Lokasi:</strong> {{ $selectedLokasi ? $selectedLokasi->nama : 'Semua Lokasi' }}</td>
            <td><strong>Filter Unit:</strong> {{ $selectedUnit ? $selectedUnit->nomor_unit : 'Semua Unit' }}</td>
        </tr>
        <tr>
            <td><strong>Rentang Tanggal:</strong> {{ $startDate->translatedFormat('d F Y') }} s/d {{ $endDate->translatedFormat('d F Y') }}</td>
            <td><strong>Dicetak Pada:</strong> {{ now()->translatedFormat('d F Y H:i') }}</td>
        </tr>
    </table>

    <table class="summary-table">
        <tr>
            <td>
                <div class="summary-label">Arus Kas Masuk (Sewa)</div>
                <div class="summary-val text-green">{{ rupiah($totalPemasukan) }}</div>
            </td>
            <td>
                <div class="summary-label">Arus Kas Keluar</div>
                <div class="summary-val text-red">{{ rupiah($totalPengeluaran) }}</div>
            </td>
            <td>
                <div class="summary-label">Laba Bersih ({{ $profitMargin }}%)</div>
                <div class="summary-val {{ $labaBersih >= 0 ? 'text-green' : 'text-red' }}">{{ rupiah($labaBersih) }}</div>
            </td>
            <td>
                <div class="summary-label">Tunggakan Aktif</div>
                <div class="summary-val text-amber">{{ rupiah($totalTunggakanAktif ?? 0) }}</div>
            </td>
        </tr>
    </table>

    <div class="section-heading">1. Rincian Arus Kas Masuk (Pembayaran Sewa Lunas)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 24px;" class="text-center">No</th>
                <th>Tgl Bayar</th>
                <th>Jatuh Tempo</th>
                <th>Unit / Lokasi</th>
                <th>Penyewa</th>
                <th>Metode</th>
                <th class="text-right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pembayaran as $i => $p)
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td>{{ $p->tanggal_bayar ? $p->tanggal_bayar->format('d/m/Y') : '-' }}</td>
                    <td>{{ $p->jatuh_tempo->format('d/m/Y') }}</td>
                    <td>{{ $p->kontrak->unit->nomor_unit }} ({{ $p->kontrak->unit->lokasi->nama }})</td>
                    <td>{{ $p->kontrak->penyewa->nama }}</td>
                    <td>{{ $p->metode?->label() ?? '-' }}</td>
                    <td class="text-right">{{ rupiah($p->nominal) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center">Tidak ada pemasukan lunas pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-heading">2. Rincian Arus Kas Keluar (Perbaikan, Upgrade &amp; Operasional)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 24px;" class="text-center">No</th>
                <th>Tanggal</th>
                <th>Kategori</th>
                <th>Unit</th>
                <th>Sumber &amp; Keterangan</th>
                <th class="text-right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($pengeluaran as $i => $k)
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td>{{ $k->tanggal->format('d/m/Y') }}</td>
                    <td>{{ $k->kategori->label() }}</td>
                    <td>{{ $k->unit ? $k->unit->nomor_unit : 'Umum' }}</td>
                    <td>{{ $k->keterangan }} ({{ $k->perbaikan ? $k->perbaikan->jenis->label().': '.$k->perbaikan->judul : 'Operasional' }})</td>
                    <td class="text-right">{{ rupiah($k->nominal) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center">Tidak ada pengeluaran pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="section-heading">3. Daftar Akumulasi Tunggakan Sewa Aktif</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 24px;" class="text-center">No</th>
                <th>Jatuh Tempo</th>
                <th>Unit / Lokasi</th>
                <th>Penyewa</th>
                <th>No. WhatsApp</th>
                <th class="text-right">Nominal</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($tunggakanAktif ?? [] as $i => $t)
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td>{{ $t->jatuh_tempo->format('d/m/Y') }}</td>
                    <td>{{ $t->kontrak->unit->nomor_unit }} ({{ $t->kontrak->unit->lokasi->nama }})</td>
                    <td>{{ $t->kontrak->penyewa->nama }}</td>
                    <td>{{ $t->kontrak->penyewa->no_whatsapp }}</td>
                    <td class="text-right">{{ rupiah($t->nominal) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center">Tidak ada tunggakan sewa aktif.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="sign-table">
        <tr>
            <td>
                Mengetahui,<br>Pengelola Operasional
                <div class="sign-space"></div>
                <strong>( ______________________ )</strong>
            </td>
            <td>
                Karawang, {{ now()->translatedFormat('d F Y') }}<br>Pemilik Kontrakan
                <div class="sign-space"></div>
                <strong>( ______________________ )</strong>
            </td>
        </tr>
    </table>
</body>
</html>
