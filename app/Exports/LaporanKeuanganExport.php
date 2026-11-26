<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LaporanKeuanganExport implements Export, WithMultipleSheets
{
    /** @param array<string, mixed> $data */
    public function __construct(private readonly array $data) {}

    public function sheets(): array
    {
        return [
            new class($this->data) implements FromArray, ShouldAutoSize, WithStyles, WithTitle
            {
                /** @param array<string, mixed> $data */
                public function __construct(private readonly array $data) {}

                public function title(): string
                {
                    return 'Ringkasan';
                }

                public function array(): array
                {
                    $rows = [
                        ['LAPORAN KEUANGAN & REKAPITULASI - SI KONTRAKAN'],
                        ['Periode', $this->data['labelPeriode']],
                        ['Filter Lokasi', $this->data['selectedLokasi'] ? $this->data['selectedLokasi']->nama : 'Semua Lokasi'],
                        ['Filter Unit', $this->data['selectedUnit'] ? $this->data['selectedUnit']->nomor_unit : 'Semua Unit'],
                        ['Tanggal Cetak', now()->translatedFormat('d F Y H:i')],
                        [''],
                        ['INDIKATOR UTAMA', 'NOMINAL (Rp)'],
                        ['Total Arus Kas Masuk (Sewa Lunas)', $this->data['totalPemasukan']],
                        ['Total Arus Kas Keluar (Perbaikan, Upgrade & Operasional)', $this->data['totalPengeluaran']],
                        ['  - Biaya Perbaikan Kerusakan', $this->data['pengeluaranPerbaikan'] ?? 0],
                        ['  - Biaya Upgrade / Renovasi Properti', $this->data['pengeluaranUpgrade'] ?? 0],
                        ['  - Biaya Operasional Umum', $this->data['pengeluaranOperasionalUmum'] ?? 0],
                        ['Laba Bersih', $this->data['labaBersih']],
                        ['Margin Keuntungan (%)', $this->data['profitMargin'].'%'],
                        ['Akumulasi Tunggakan Sewa Aktif', $this->data['totalTunggakanAktif'] ?? 0],
                        [''],
                        ['RINCIAN PENGELUARAN PER KATEGORI', 'NOMINAL (Rp)'],
                    ];

                    foreach ($this->data['pengeluaranPerKategori'] as $kategori => $nominal) {
                        $rows[] = [$kategori, $nominal];
                    }

                    return $rows;
                }

                public function styles(Worksheet $sheet): array
                {
                    return [
                        1 => ['font' => ['bold' => true, 'size' => 13]],
                        7 => ['font' => ['bold' => true]],
                        17 => ['font' => ['bold' => true]],
                    ];
                }
            },

            new class($this->data) implements FromArray, ShouldAutoSize, WithStyles, WithTitle
            {
                /** @param array<string, mixed> $data */
                public function __construct(private readonly array $data) {}

                public function title(): string
                {
                    return 'Pemasukan Sewa';
                }

                public function array(): array
                {
                    $rows = [
                        ['No', 'Tanggal Bayar', 'Jatuh Tempo', 'Unit', 'Lokasi', 'Penyewa', 'Metode Bayar', 'Nominal (Rp)', 'Catatan'],
                    ];

                    foreach ($this->data['pembayaran'] as $i => $p) {
                        $rows[] = [
                            $i + 1,
                            $p->tanggal_bayar ? $p->tanggal_bayar->format('Y-m-d') : '-',
                            $p->jatuh_tempo->format('Y-m-d'),
                            $p->kontrak->unit->nomor_unit ?? '-',
                            $p->kontrak->unit->lokasi->nama ?? '-',
                            $p->kontrak->penyewa->nama ?? '-',
                            $p->metode?->label() ?? '-',
                            (int) $p->nominal,
                            $p->catatan ?? '-',
                        ];
                    }

                    $rows[] = ['', '', '', '', '', '', 'TOTAL PEMASUKAN', (int) $this->data['totalPemasukan'], ''];

                    return $rows;
                }

                public function styles(Worksheet $sheet): array
                {
                    return [1 => ['font' => ['bold' => true]]];
                }
            },

            new class($this->data) implements FromArray, ShouldAutoSize, WithStyles, WithTitle
            {
                /** @param array<string, mixed> $data */
                public function __construct(private readonly array $data) {}

                public function title(): string
                {
                    return 'Pengeluaran';
                }

                public function array(): array
                {
                    $rows = [
                        ['No', 'Tanggal', 'Kategori', 'Jenis Sumber', 'Unit', 'Lokasi', 'Keterangan', 'Nominal (Rp)'],
                    ];

                    foreach ($this->data['pengeluaran'] as $i => $k) {
                        $sumber = $k->perbaikan
                            ? ($k->perbaikan->jenis->label().': '.$k->perbaikan->judul)
                            : 'Operasional Umum';

                        $rows[] = [
                            $i + 1,
                            $k->tanggal->format('Y-m-d'),
                            $k->kategori->label(),
                            $sumber,
                            $k->unit->nomor_unit ?? 'Umum',
                            $k->unit->lokasi->nama ?? '-',
                            $k->keterangan,
                            (int) $k->nominal,
                        ];
                    }

                    $rows[] = ['', '', '', '', '', '', 'TOTAL PENGELUARAN', (int) $this->data['totalPengeluaran']];

                    return $rows;
                }

                public function styles(Worksheet $sheet): array
                {
                    return [1 => ['font' => ['bold' => true]]];
                }
            },

            new class($this->data) implements FromArray, ShouldAutoSize, WithStyles, WithTitle
            {
                /** @param array<string, mixed> $data */
                public function __construct(private readonly array $data) {}

                public function title(): string
                {
                    return 'Tunggakan Aktif';
                }

                public function array(): array
                {
                    $rows = [
                        ['No', 'Jatuh Tempo', 'Unit', 'Lokasi', 'Penyewa', 'No WhatsApp', 'Status Bukti', 'Nominal (Rp)'],
                    ];

                    foreach ($this->data['tunggakanAktif'] ?? [] as $i => $t) {
                        $rows[] = [
                            $i + 1,
                            $t->jatuh_tempo->format('Y-m-d'),
                            $t->kontrak->unit->nomor_unit ?? '-',
                            $t->kontrak->unit->lokasi->nama ?? '-',
                            $t->kontrak->penyewa->nama ?? '-',
                            $t->kontrak->penyewa->no_whatsapp ?? '-',
                            $t->menungguVerifikasi() ? 'Menunggu Verifikasi' : 'Belum Unggah Bukti',
                            (int) $t->nominal,
                        ];
                    }

                    $rows[] = ['', '', '', '', '', '', 'TOTAL TUNGGAKAN AKTIF', (int) ($this->data['totalTunggakanAktif'] ?? 0)];

                    return $rows;
                }

                public function styles(Worksheet $sheet): array
                {
                    return [1 => ['font' => ['bold' => true]]];
                }
            },
        ];
    }
}
