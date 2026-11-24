<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan Keuangan & Laba Bersih - SI Kontrakan</title>
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #1e293b;
        }
        body {
            background-color: #f8fafc;
            padding: 24px;
        }
        .container {
            max-width: 900px;
            margin: 0 auto;
            background: #ffffff;
            padding: 32px;
            border-radius: 8px;
            border: 1px solid #e2e8f0;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 16px;
            margin-bottom: 24px;
        }
        .brand-title {
            font-size: 24px;
            font-weight: bold;
            color: #047857;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .brand-sub {
            font-size: 13px;
            color: #64748b;
            margin-top: 2px;
        }
        .doc-title {
            text-align: right;
        }
        .doc-title h1 {
            font-size: 18px;
            font-weight: 700;
            color: #0f172a;
        }
        .doc-title p {
            font-size: 12px;
            color: #64748b;
            margin-top: 3px;
        }
        .meta-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 12px;
            background-color: #f8fafc;
            padding: 12px 16px;
            border-radius: 6px;
            border: 1px solid #e2e8f0;
            margin-bottom: 24px;
            font-size: 12px;
        }
        .meta-item strong {
            color: #334155;
        }
        .summary-cards {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            margin-bottom: 24px;
        }
        .card {
            border: 1px solid #cbd5e1;
            padding: 14px;
            border-radius: 6px;
            text-align: center;
        }
        .card.income {
            background-color: #f0fdf4;
            border-color: #bbf7d0;
        }
        .card.expense {
            background-color: #fff1f2;
            border-color: #fecdd3;
        }
        .card.net {
            background-color: #f8fafc;
            border-color: #cbd5e1;
        }
        .card-label {
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #64748b;
        }
        .card-value {
            font-size: 20px;
            font-weight: bold;
            margin-top: 6px;
        }
        .val-income { color: #047857; }
        .val-expense { color: #e11d48; }
        .val-net { color: #0f172a; }

        .section-title {
            font-size: 14px;
            font-weight: 700;
            text-transform: uppercase;
            color: #0f172a;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 6px;
            margin-top: 24px;
            margin-bottom: 12px;
            display: flex;
            justify-content: space-between;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11px;
            margin-bottom: 16px;
        }
        th, td {
            padding: 8px 10px;
            border: 1px solid #e2e8f0;
            text-align: left;
        }
        th {
            background-color: #f1f5f9;
            font-weight: 600;
            color: #334155;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .footer-sign {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 24px;
            margin-top: 48px;
            page-break-inside: avoid;
        }
        .sign-box {
            text-align: center;
            font-size: 12px;
        }
        .sign-line {
            margin-top: 60px;
            border-bottom: 1px solid #0f172a;
            width: 60%;
            margin-left: auto;
            margin-right: auto;
        }
        .no-print {
            margin-bottom: 20px;
            text-align: center;
        }
        .btn {
            background-color: #047857;
            color: white;
            border: none;
            padding: 10px 20px;
            font-size: 13px;
            font-weight: 600;
            border-radius: 6px;
            cursor: pointer;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .btn:hover {
            background-color: #065f46;
        }
        @media print {
            body {
                background: none;
                padding: 0;
            }
            .container {
                border: none;
                padding: 0;
                max-width: 100%;
            }
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>

    <div class="no-print">
        <button onclick="window.print()" class="btn">🖨️ Cetak / Simpan sebagai PDF</button>
    </div>

    <div class="container">
        <div class="header">
            <div>
                <div class="brand-title">SI KONTRAKAN</div>
                <div class="brand-sub">Sistem Manajemen Properti & Sewa Kontrakan</div>
            </div>
            <div class="doc-title">
                <h1>LAPORAN KEUANGAN</h1>
                <p>Periode: {{ $labelPeriode }}</p>
            </div>
        </div>

        <div class="meta-grid">
            <div class="meta-item">
                <strong>Filter Lokasi:</strong> {{ $selectedLokasi ? $selectedLokasi->nama : 'Semua Lokasi' }}
            </div>
            <div class="meta-item">
                <strong>Filter Unit:</strong> {{ $selectedUnit ? $selectedUnit->nomor_unit.' ('.$selectedUnit->lokasi->nama.')' : 'Semua Unit' }}
            </div>
            <div class="meta-item">
                <strong>Rentang Waktu:</strong> {{ $startDate->translatedFormat('d F Y') }} s/d {{ $endDate->translatedFormat('d F Y') }}
            </div>
            <div class="meta-item">
                <strong>Dicetak Pada:</strong> {{ now()->translatedFormat('d F Y H:i') }}
            </div>
        </div>

        <div class="summary-cards">
            <div class="card income">
                <div class="card-label">Total Pemasukan</div>
                <div class="card-value val-income">{{ rupiah($totalPemasukan) }}</div>
            </div>
            <div class="card expense">
                <div class="card-label">Total Pengeluaran</div>
                <div class="card-value val-expense">{{ rupiah($totalPengeluaran) }}</div>
            </div>
            <div class="card net">
                <div class="card-label">Laba Bersih ({{ $profitMargin }}%)</div>
                <div class="card-value val-net {{ $labaBersih >= 0 ? 'val-income' : 'val-expense' }}">
                    {{ rupiah($labaBersih) }}
                </div>
            </div>
        </div>

        {{-- Tabel Pemasukan --}}
        <div class="section-title">
            <span>Rincian Pemasukan (Pembayaran Lunas)</span>
            <span>Total: {{ rupiah($totalPemasukan) }}</span>
        </div>
        <table>
            <thead>
                <tr>
                    <th class="text-center" style="width: 30px;">No</th>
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
                        <td class="text-right font-bold">{{ rupiah($p->nominal) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center" style="color: #64748b; padding: 14px;">Tidak ada transaksi pemasukan pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
            @if ($pembayaran->isNotEmpty())
                <tfoot>
                    <tr style="background-color: #f8fafc; font-weight: bold;">
                        <td colspan="6" class="text-right">TOTAL PEMASUKAN:</td>
                        <td class="text-right val-income">{{ rupiah($totalPemasukan) }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>

        {{-- Tabel Pengeluaran --}}
        <div class="section-title">
            <span>Rincian Pengeluaran (Operasional & Perbaikan)</span>
            <span>Total: {{ rupiah($totalPengeluaran) }}</span>
        </div>
        <table>
            <thead>
                <tr>
                    <th class="text-center" style="width: 30px;">No</th>
                    <th>Tanggal</th>
                    <th>Kategori</th>
                    <th>Unit / Lokasi</th>
                    <th>Sumber & Keterangan</th>
                    <th class="text-right">Nominal</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pengeluaran as $i => $k)
                    <tr>
                        <td class="text-center">{{ $i + 1 }}</td>
                        <td>{{ $k->tanggal->format('d/m/Y') }}</td>
                        <td>{{ $k->kategori->label() }}</td>
                        <td>{{ $k->unit ? $k->unit->nomor_unit.' ('.$k->unit->lokasi->nama.')' : 'Umum' }}</td>
                        <td>
                            <strong>{{ $k->keterangan }}</strong>
                            <div style="font-size: 10px; color: #64748b;">
                                {{ $k->perbaikan ? 'Perbaikan: '.$k->perbaikan->judul : 'Operasional Umum' }}
                            </div>
                        </td>
                        <td class="text-right font-bold">{{ rupiah($k->nominal) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center" style="color: #64748b; padding: 14px;">Tidak ada transaksi pengeluaran pada periode ini.</td>
                    </tr>
                @endforelse
            </tbody>
            @if ($pengeluaran->isNotEmpty())
                <tfoot>
                    <tr style="background-color: #f8fafc; font-weight: bold;">
                        <td colspan="5" class="text-right">TOTAL PENGELUARAN:</td>
                        <td class="text-right val-expense">{{ rupiah($totalPengeluaran) }}</td>
                    </tr>
                </tfoot>
            @endif
        </table>

        {{-- Tanda Tangan --}}
        <div class="footer-sign">
            <div class="sign-box">
                <p>Mengetahui,</p>
                <div class="sign-line"></div>
                <p style="margin-top: 6px; font-weight: 600;">Bagian Operasional</p>
            </div>
            <div class="sign-box">
                <p>Karawang, {{ now()->translatedFormat('d F Y') }}</p>
                <div class="sign-line"></div>
                <p style="margin-top: 6px; font-weight: 600;">Pemilik Kontrakan</p>
            </div>
        </div>
    </div>

</body>
</html>

