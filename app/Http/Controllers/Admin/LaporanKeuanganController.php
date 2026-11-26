<?php

namespace App\Http\Controllers\Admin;

use App\Enums\JenisPerbaikan;
use App\Enums\KategoriPengeluaran;
use App\Enums\StatusPembayaran;
use App\Exports\LaporanKeuanganExport;
use App\Http\Controllers\Controller;
use App\Models\Lokasi;
use App\Models\Pembayaran;
use App\Models\Pengeluaran;
use App\Models\Unit;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanKeuanganController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $data = $this->prepareReportData($request);

        return view('admin.laporan.keuangan', $data);
    }

    public function pdf(Request $request): View|Response
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $data = $this->prepareReportData($request);

        if ($request->boolean('download')) {
            return $this->renderDompdf($data);
        }

        return view('admin.laporan.pdf', $data);
    }

    public function downloadPdf(Request $request): Response
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $data = $this->prepareReportData($request);

        return $this->renderDompdf($data);
    }

    public function exportExcel(Request $request): BinaryFileResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $data = $this->prepareReportData($request);
        $filename = 'laporan-keuangan-'.$this->periodeSlug($data).'.xlsx';

        return Excel::download(new LaporanKeuanganExport($data), $filename);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        abort_unless($request->user()?->isAdmin(), 403);

        $data = $this->prepareReportData($request);
        $filename = 'laporan-keuangan-'.$this->periodeSlug($data).'.csv';

        return response()->streamDownload(function () use ($data) {
            $handle = fopen('php://output', 'w');

            // UTF-8 BOM agar terbaca langsung dengan benar di Microsoft Excel
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            // Header informasi
            fputcsv($handle, ['LAPORAN KEUANGAN & LABA BERSIH - SI KONTRAKAN']);
            fputcsv($handle, ['Periode', $data['labelPeriode']]);
            fputcsv($handle, ['Lokasi', $data['selectedLokasi'] ? $data['selectedLokasi']->nama : 'Semua Lokasi']);
            fputcsv($handle, ['Unit', $data['selectedUnit'] ? $data['selectedUnit']->nomor_unit : 'Semua Unit']);
            fputcsv($handle, ['Tanggal Unduh', now()->translatedFormat('d F Y H:i')]);
            fputcsv($handle, []);

            // Ringkasan Utama
            fputcsv($handle, ['RINGKASAN KEUANGAN']);
            fputcsv($handle, ['Total Pemasukan (Lunas)', $data['totalPemasukan']]);
            fputcsv($handle, ['Total Pengeluaran', $data['totalPengeluaran']]);
            fputcsv($handle, ['Laba Bersih', $data['labaBersih']]);
            fputcsv($handle, ['Margin Keuntungan', $data['profitMargin'].'%']);
            fputcsv($handle, ['Total Akumulasi Tunggakan Aktif', $data['totalTunggakanAktif']]);
            fputcsv($handle, []);

            // Kategori Pengeluaran
            fputcsv($handle, ['RINCIAN PENGELUARAN PER KATEGORI']);
            foreach ($data['pengeluaranPerKategori'] as $kategori => $nominal) {
                fputcsv($handle, [$kategori, $nominal]);
            }
            fputcsv($handle, []);

            // Bagian Pemasukan
            fputcsv($handle, ['RINCIAN PEMASUKAN (PEMBAYARAN LUNAS)']);
            fputcsv($handle, ['No', 'Tanggal Bayar', 'Jatuh Tempo', 'Unit', 'Lokasi', 'Penyewa', 'Metode Bayar', 'Nominal (Rp)', 'Catatan']);
            $noMasuk = 1;
            foreach ($data['pembayaran'] as $p) {
                fputcsv($handle, [
                    $noMasuk++,
                    $p->tanggal_bayar ? $p->tanggal_bayar->format('Y-m-d') : '-',
                    $p->jatuh_tempo->format('Y-m-d'),
                    $p->kontrak->unit->nomor_unit ?? '-',
                    $p->kontrak->unit->lokasi->nama ?? '-',
                    $p->kontrak->penyewa->nama ?? '-',
                    $p->metode?->label() ?? '-',
                    $p->nominal,
                    $p->catatan ?? '-',
                ]);
            }
            fputcsv($handle, ['', '', '', '', '', '', 'TOTAL PEMASUKAN', $data['totalPemasukan'], '']);
            fputcsv($handle, []);

            // Bagian Pengeluaran
            fputcsv($handle, ['RINCIAN PENGELUARAN (OPERASIONAL & PERBAIKAN)']);
            fputcsv($handle, ['No', 'Tanggal', 'Kategori', 'Unit', 'Lokasi', 'Sumber', 'Keterangan', 'Nominal (Rp)']);
            $noKeluar = 1;
            foreach ($data['pengeluaran'] as $k) {
                fputcsv($handle, [
                    $noKeluar++,
                    $k->tanggal->format('Y-m-d'),
                    $k->kategori->label(),
                    $k->unit->nomor_unit ?? 'Umum',
                    $k->unit->lokasi->nama ?? '-',
                    $k->perbaikan ? $k->perbaikan->jenis->label().': '.$k->perbaikan->judul : 'Operasional Umum',
                    $k->keterangan,
                    $k->nominal,
                ]);
            }
            fputcsv($handle, ['', '', '', '', '', '', 'TOTAL PENGELUARAN', $data['totalPengeluaran']]);
            fputcsv($handle, []);

            // Bagian Tunggakan Aktif
            fputcsv($handle, ['DAFTAR AKUMULASI TUNGGAKAN SEWA AKTIF']);
            fputcsv($handle, ['No', 'Jatuh Tempo', 'Unit', 'Lokasi', 'Penyewa', 'No WhatsApp', 'Nominal (Rp)']);
            $noTunggak = 1;
            foreach ($data['tunggakanAktif'] as $t) {
                fputcsv($handle, [
                    $noTunggak++,
                    $t->jatuh_tempo->format('Y-m-d'),
                    $t->kontrak->unit->nomor_unit ?? '-',
                    $t->kontrak->unit->lokasi->nama ?? '-',
                    $t->kontrak->penyewa->nama ?? '-',
                    $t->kontrak->penyewa->no_whatsapp ?? '-',
                    $t->nominal,
                ]);
            }
            fputcsv($handle, ['', '', '', '', '', 'TOTAL TUNGGAKAN AKTIF', $data['totalTunggakanAktif']]);

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    /** @param array<string, mixed> $data */
    private function renderDompdf(array $data): Response
    {
        $filename = 'laporan-keuangan-'.$this->periodeSlug($data).'.pdf';

        return Pdf::loadView('admin.laporan.pdf-dompdf', $data)
            ->setPaper('a4', 'portrait')
            ->download($filename);
    }

    /** @param array<string, mixed> $data */
    private function periodeSlug(array $data): string
    {
        $periodeStr = $data['filter']['periode_type'] === 'rentang'
            ? ($data['filter']['dari_tanggal'] ?? '').'_sd_'.($data['filter']['sampai_tanggal'] ?? '')
            : ($data['filter']['bulan'] ?? now()->format('Y-m'));

        return str_replace([' ', '/', '\\'], '-', $periodeStr);
    }

    /**
     * @return array<string, mixed>
     */
    private function prepareReportData(Request $request): array
    {
        $filter = $request->validate([
            'periode_type' => ['nullable', 'in:bulan,rentang'],
            'bulan' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
            'dari_tanggal' => ['nullable', 'date'],
            'sampai_tanggal' => ['nullable', 'date', 'after_or_equal:dari_tanggal'],
            'lokasi_id' => ['nullable', 'integer'],
            'unit_id' => ['nullable', 'integer'],
        ]);

        // Jika pengguna mengirim dari_tanggal & sampai_tanggal langsung, otomatis aktifkan mode rentang.
        $periodeType = $filter['periode_type']
            ?? ((! empty($filter['dari_tanggal']) && ! empty($filter['sampai_tanggal'])) ? 'rentang' : 'bulan');

        if ($periodeType === 'rentang' && ! empty($filter['dari_tanggal']) && ! empty($filter['sampai_tanggal'])) {
            $startDate = Carbon::parse($filter['dari_tanggal'])->startOfDay();
            $endDate = Carbon::parse($filter['sampai_tanggal'])->endOfDay();
            $labelPeriode = $startDate->translatedFormat('d F Y').' s/d '.$endDate->translatedFormat('d F Y');
        } else {
            $periodeType = 'bulan';
            $bulanStr = $filter['bulan'] ?? now()->format('Y-m');
            $c = Carbon::parse($bulanStr.'-01');
            $startDate = $c->copy()->startOfMonth()->startOfDay();
            $endDate = $c->copy()->endOfMonth()->endOfDay();
            $labelPeriode = $c->translatedFormat('F Y');
            $filter['bulan'] = $bulanStr;
        }

        $filter['periode_type'] = $periodeType;

        $selectedLokasi = ! empty($filter['lokasi_id']) ? Lokasi::find($filter['lokasi_id']) : null;
        $selectedUnit = ! empty($filter['unit_id']) ? Unit::with('lokasi')->find($filter['unit_id']) : null;

        // Query Pemasukan (Pembayaran Lunas)
        $pembayaran = Pembayaran::with(['kontrak.unit.lokasi', 'kontrak.penyewa'])
            ->where('status', StatusPembayaran::Lunas)
            ->where(function ($q) use ($startDate, $endDate) {
                $q->whereBetween('tanggal_bayar', [$startDate, $endDate])
                    ->orWhere(fn ($sub) => $sub->whereNull('tanggal_bayar')->whereBetween('jatuh_tempo', [$startDate, $endDate]));
            })
            ->when($filter['unit_id'] ?? null, fn ($q, $u) => $q->whereHas('kontrak', fn ($k) => $k->where('unit_id', $u)))
            ->when($filter['lokasi_id'] ?? null, fn ($q, $l) => $q->whereHas('kontrak.unit', fn ($u) => $u->where('lokasi_id', $l)))
            ->orderByRaw('COALESCE(tanggal_bayar, jatuh_tempo) desc')
            ->get();

        $totalPemasukan = (int) $pembayaran->sum('nominal');

        // Query Pengeluaran (Operasional, Perbaikan Kerusakan & Upgrade Properti)
        $pengeluaran = Pengeluaran::with(['unit.lokasi', 'perbaikan'])
            ->whereBetween('tanggal', [$startDate, $endDate])
            ->when($filter['unit_id'] ?? null, fn ($q, $u) => $q->where('unit_id', $u))
            ->when($filter['lokasi_id'] ?? null, fn ($q, $l) => $q->whereHas('unit', fn ($u) => $u->where('lokasi_id', $l)))
            ->orderBy('tanggal', 'desc')
            ->get();

        $totalPengeluaran = (int) $pengeluaran->sum('nominal');

        // Pemisahan arus kas keluar: perbaikan kerusakan vs upgrade properti vs operasional umum
        $pengeluaranPerbaikan = (int) $pengeluaran->filter(fn ($p) => $p->perbaikan?->jenis === JenisPerbaikan::Kerusakan)->sum('nominal');
        $pengeluaranUpgrade = (int) $pengeluaran->filter(fn ($p) => $p->perbaikan?->jenis === JenisPerbaikan::Upgrade)->sum('nominal');
        $pengeluaranOperasionalUmum = (int) $pengeluaran->filter(fn ($p) => $p->perbaikan === null)->sum('nominal');

        // Daftar Akumulasi Tunggakan Sewa Aktif (Laporan Progres 3.7)
        $tunggakanAktif = Pembayaran::with(['kontrak.unit.lokasi', 'kontrak.penyewa'])
            ->where('status', StatusPembayaran::Nunggak)
            ->whereDate('jatuh_tempo', '<=', Carbon::today())
            ->when($filter['unit_id'] ?? null, fn ($q, $u) => $q->whereHas('kontrak', fn ($k) => $k->where('unit_id', $u)))
            ->when($filter['lokasi_id'] ?? null, fn ($q, $l) => $q->whereHas('kontrak.unit', fn ($u) => $u->where('lokasi_id', $l)))
            ->orderBy('jatuh_tempo')
            ->get();

        $totalTunggakanAktif = (int) $tunggakanAktif->sum('nominal');

        // Laba Bersih & Margin
        $labaBersih = $totalPemasukan - $totalPengeluaran;
        $profitMargin = $totalPemasukan > 0 ? round(($labaBersih / $totalPemasukan) * 100, 1) : 0;

        // Pengeluaran per kategori
        $pengeluaranPerKategori = collect(KategoriPengeluaran::cases())->mapWithKeys(function (KategoriPengeluaran $kat) use ($pengeluaran) {
            $sum = $pengeluaran->where('kategori', $kat)->sum('nominal');

            return [$kat->label() => (int) $sum];
        })->all();

        // Pemasukan per metode
        $pemasukanPerMetode = $pembayaran->groupBy(fn ($p) => $p->metode?->label() ?? 'Lainnya')
            ->map(fn ($group) => (int) $group->sum('nominal'))
            ->all();

        // Performa per Unit (khusus ringkasan jika tidak memfilter satu unit spesifik)
        $unitPerformance = collect();
        if (empty($filter['unit_id'])) {
            $targetUnits = Unit::with('lokasi')
                ->when($filter['lokasi_id'] ?? null, fn ($q, $l) => $q->where('lokasi_id', $l))
                ->orderBy('nomor_unit')
                ->get();

            $unitPerformance = $targetUnits->map(function (Unit $u) use ($pembayaran, $pengeluaran) {
                $masuk = $pembayaran->where('kontrak.unit_id', $u->id)->sum('nominal');
                $keluar = $pengeluaran->where('unit_id', $u->id)->sum('nominal');

                return [
                    'unit' => $u,
                    'pemasukan' => (int) $masuk,
                    'pengeluaran' => (int) $keluar,
                    'laba' => (int) ($masuk - $keluar),
                ];
            })->filter(fn ($item) => $item['pemasukan'] > 0 || $item['pengeluaran'] > 0);
        }

        return [
            'pembayaran' => $pembayaran,
            'pengeluaran' => $pengeluaran,
            'tunggakanAktif' => $tunggakanAktif,
            'totalTunggakanAktif' => $totalTunggakanAktif,
            'pengeluaranPerbaikan' => $pengeluaranPerbaikan,
            'pengeluaranUpgrade' => $pengeluaranUpgrade,
            'pengeluaranOperasionalUmum' => $pengeluaranOperasionalUmum,
            'totalPemasukan' => $totalPemasukan,
            'totalPengeluaran' => $totalPengeluaran,
            'labaBersih' => $labaBersih,
            'profitMargin' => $profitMargin,
            'pengeluaranPerKategori' => $pengeluaranPerKategori,
            'pemasukanPerMetode' => $pemasukanPerMetode,
            'unitPerformance' => $unitPerformance,
            'startDate' => $startDate,
            'endDate' => $endDate,
            'labelPeriode' => $labelPeriode,
            'filter' => $filter,
            'selectedLokasi' => $selectedLokasi,
            'selectedUnit' => $selectedUnit,
            'unitList' => Unit::with('lokasi')->orderBy('nomor_unit')->get(),
            'lokasiList' => Lokasi::orderBy('nama')->get(),
        ];
    }
}
