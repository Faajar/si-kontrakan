<?php

namespace App\Http\Controllers;

use App\Enums\StatusKontrak;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPerbaikan;
use App\Enums\StatusUnit;
use App\Models\KontrakSewa;
use App\Models\Lokasi;
use App\Models\Pembayaran;
use App\Models\Pengeluaran;
use App\Models\Perbaikan;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        if ($user->isAdmin()) {
            return $this->admin();
        }

        if ($user->isPetugas()) {
            return $this->petugas();
        }

        return $this->penyewa($request);
    }

    private function admin(): View
    {
        $hariIni = Carbon::today();
        $awalBulan = Carbon::now()->startOfMonth();
        $akhirBulan = Carbon::now()->endOfMonth();

        $statusUnit = Unit::query()
            ->selectRaw('status, count(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $kontrakStatusRaw = KontrakSewa::query()
            ->selectRaw('status, count(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $perbaikanStatusRaw = Perbaikan::query()
            ->selectRaw('status, count(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $tunggakan = Pembayaran::with('kontrak.penyewa', 'kontrak.unit.lokasi')
            ->where('status', StatusPembayaran::Nunggak)
            ->whereDate('jatuh_tempo', '<', $hariIni)
            ->orderBy('jatuh_tempo')
            ->get();

        $jatuhTempo = Pembayaran::with('kontrak.penyewa', 'kontrak.unit')
            ->where('status', StatusPembayaran::Nunggak)
            ->whereBetween('jatuh_tempo', [$hariIni, $hariIni->copy()->addDays(7)])
            ->orderBy('jatuh_tempo')
            ->get();

        $kontrakSegeraBerakhir = KontrakSewa::with(['unit.lokasi', 'penyewa'])
            ->where('status', StatusKontrak::Aktif)
            ->whereBetween('tanggal_selesai', [$hariIni, $hariIni->copy()->addDays(30)])
            ->orderBy('tanggal_selesai')
            ->limit(6)
            ->get();

        $jadwalBulanIni = Pembayaran::with(['kontrak.unit', 'kontrak.penyewa'])
            ->whereBetween('jatuh_tempo', [$awalBulan, $akhirBulan])
            ->orderBy('jatuh_tempo')
            ->limit(8)
            ->get();

        return view('admin.dashboard', [
            'jumlahLokasi' => Lokasi::count(),
            'jumlahUnit' => $statusUnit->sum(),
            'jumlahPengguna' => User::count(),
            'statusUnit' => collect(StatusUnit::cases())->mapWithKeys(
                fn (StatusUnit $s) => [$s->label() => (int) ($statusUnit[$s->value] ?? 0)]
            ),
            'kontrakPerStatus' => collect(StatusKontrak::cases())->mapWithKeys(
                fn (StatusKontrak $s) => [$s->label() => (int) ($kontrakStatusRaw[$s->value] ?? 0)]
            ),
            'perbaikanPerStatus' => collect(StatusPerbaikan::cases())->mapWithKeys(
                fn (StatusPerbaikan $s) => [$s->label() => (int) ($perbaikanStatusRaw[$s->value] ?? 0)]
            ),
            'transaksiHariIni' => [
                'pembayaran_hari_ini' => Pembayaran::whereDate('tanggal_bayar', $hariIni)->count(),
                'pengajuan_hari_ini' => KontrakSewa::whereDate('created_at', $hariIni)->count(),
                'laporan_hari_ini' => Perbaikan::whereDate('tanggal_lapor', $hariIni)->count(),
            ],
            'totalPemasukan' => Pembayaran::where('status', StatusPembayaran::Lunas)->sum('nominal'),
            'totalPengeluaran' => Pengeluaran::sum('nominal'),
            'totalTunggakan' => $tunggakan->sum('nominal'),
            'tunggakan' => $tunggakan,
            'jatuhTempo' => $jatuhTempo,
            'kontrakSegeraBerakhir' => $kontrakSegeraBerakhir,
            'jadwalBulanIni' => $jadwalBulanIni,
            'pengajuanBaru' => KontrakSewa::where('status', StatusKontrak::Diajukan)->count(),
            'menungguVerifikasi' => Pembayaran::where('status', StatusPembayaran::Nunggak)->whereNotNull('bukti_bayar')->count(),
            'laporanKerusakanBaru' => Perbaikan::where('status', StatusPerbaikan::Dilaporkan)->count(),
            'arusKas' => $this->arusKas(6),
        ]);
    }

    private function petugas(): View
    {
        $hariIni = Carbon::today();

        $statusUnit = Unit::query()
            ->selectRaw('status, count(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $kontrakStatusRaw = KontrakSewa::query()
            ->selectRaw('status, count(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $perbaikanStatusRaw = Perbaikan::query()
            ->selectRaw('status, count(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $menungguVerifikasiList = Pembayaran::with(['kontrak.penyewa', 'kontrak.unit.lokasi'])
            ->where('status', StatusPembayaran::Nunggak)
            ->whereNotNull('bukti_bayar')
            ->orderBy('jatuh_tempo')
            ->limit(8)
            ->get();

        $tunggakan = Pembayaran::with('kontrak.penyewa', 'kontrak.unit.lokasi')
            ->where('status', StatusPembayaran::Nunggak)
            ->whereDate('jatuh_tempo', '<', $hariIni)
            ->orderBy('jatuh_tempo')
            ->limit(8)
            ->get();

        $jatuhTempo = Pembayaran::with('kontrak.penyewa', 'kontrak.unit')
            ->where('status', StatusPembayaran::Nunggak)
            ->whereBetween('jatuh_tempo', [$hariIni, $hariIni->copy()->addDays(7)])
            ->orderBy('jatuh_tempo')
            ->limit(8)
            ->get();

        $perbaikanAktif = Perbaikan::with(['unit.lokasi', 'pelapor'])
            ->whereIn('status', [StatusPerbaikan::Dilaporkan, StatusPerbaikan::Diproses])
            ->orderByRaw('status = ? desc', [StatusPerbaikan::Dilaporkan->value])
            ->latest('tanggal_lapor')
            ->limit(8)
            ->get();

        return view('petugas.dashboard', [
            'jumlahUnit' => $statusUnit->sum(),
            'statusUnit' => collect(StatusUnit::cases())->mapWithKeys(
                fn (StatusUnit $s) => [$s->label() => (int) ($statusUnit[$s->value] ?? 0)]
            ),
            'kontrakPerStatus' => collect(StatusKontrak::cases())->mapWithKeys(
                fn (StatusKontrak $s) => [$s->label() => (int) ($kontrakStatusRaw[$s->value] ?? 0)]
            ),
            'perbaikanPerStatus' => collect(StatusPerbaikan::cases())->mapWithKeys(
                fn (StatusPerbaikan $s) => [$s->label() => (int) ($perbaikanStatusRaw[$s->value] ?? 0)]
            ),
            'transaksiHariIni' => [
                'pembayaran_hari_ini' => Pembayaran::whereDate('tanggal_bayar', $hariIni)->count(),
                'pengajuan_hari_ini' => KontrakSewa::whereDate('created_at', $hariIni)->count(),
                'laporan_hari_ini' => Perbaikan::whereDate('tanggal_lapor', $hariIni)->count(),
            ],
            'pengajuanBaru' => KontrakSewa::where('status', StatusKontrak::Diajukan)->count(),
            'menungguVerifikasi' => Pembayaran::where('status', StatusPembayaran::Nunggak)->whereNotNull('bukti_bayar')->count(),
            'laporanKerusakanBaru' => Perbaikan::where('status', StatusPerbaikan::Dilaporkan)->count(),
            'menungguVerifikasiList' => $menungguVerifikasiList,
            'tunggakan' => $tunggakan,
            'jatuhTempo' => $jatuhTempo,
            'perbaikanAktif' => $perbaikanAktif,
        ]);
    }

    /**
     * Pemasukan (pembayaran lunas, menurut tanggal bayar) vs pengeluaran per bulan.
     *
     * @return array<int, array{bulan: string, masuk: int, keluar: int}>
     */
    private function arusKas(int $bulan): array
    {
        $mulai = Carbon::now()->startOfMonth()->subMonths($bulan - 1);

        $masuk = Pembayaran::where('status', StatusPembayaran::Lunas)
            ->where(function ($q) use ($mulai) {
                $q->whereDate('tanggal_bayar', '>=', $mulai)
                    ->orWhere(fn ($sub) => $sub->whereNull('tanggal_bayar')->whereDate('jatuh_tempo', '>=', $mulai));
            })
            ->get(['tanggal_bayar', 'jatuh_tempo', 'nominal'])
            ->groupBy(fn ($p) => ($p->tanggal_bayar ?? $p->jatuh_tempo)?->format('Y-m') ?? '')
            ->map->sum('nominal');

        $keluar = Pengeluaran::whereDate('tanggal', '>=', $mulai)
            ->get(['tanggal', 'nominal'])
            ->groupBy(fn ($p) => $p->tanggal->format('Y-m'))
            ->map->sum('nominal');

        return collect(range(0, $bulan - 1))->map(function (int $i) use ($mulai, $masuk, $keluar) {
            $b = $mulai->copy()->addMonths($i);

            return [
                'bulan' => $b->translatedFormat('M Y'),
                'masuk' => (int) ($masuk[$b->format('Y-m')] ?? 0),
                'keluar' => (int) ($keluar[$b->format('Y-m')] ?? 0),
            ];
        })->all();
    }

    private function penyewa(Request $request): View
    {
        $penyewa = $request->user()->penyewa;

        $kontrak = $penyewa?->kontrak()
            ->with('unit.lokasi')
            ->whereIn('status', [StatusKontrak::Aktif, StatusKontrak::Diajukan])
            ->orderByRaw('status = ? desc', [StatusKontrak::Aktif->value])
            ->latest('tanggal_mulai')
            ->first();

        $tagihanBerikut = $kontrak?->pembayaran()
            ->where('status', StatusPembayaran::Nunggak)
            ->orderBy('jatuh_tempo')
            ->first();

        $pembayaranTerakhir = $kontrak?->pembayaran()
            ->where(fn ($q) => $q->where('status', StatusPembayaran::Lunas)->orWhereNotNull('bukti_bayar'))
            ->latest('jatuh_tempo')
            ->first();

        $kontrakDitolak = ! $kontrak
            ? $penyewa?->kontrak()->with('unit.lokasi')->where('status', StatusKontrak::Ditolak)->latest()->first()
            : null;

        $ringkasanPenyewa = [
            'tagihan_lunas' => $penyewa
                ? Pembayaran::whereHas('kontrak', fn ($q) => $q->where('penyewa_id', $penyewa->id))->where('status', StatusPembayaran::Lunas)->count()
                : 0,
            'tagihan_nunggak' => $penyewa
                ? Pembayaran::whereHas('kontrak', fn ($q) => $q->where('penyewa_id', $penyewa->id))->where('status', StatusPembayaran::Nunggak)->count()
                : 0,
            'laporan_aktif' => $penyewa
                ? Perbaikan::where('penyewa_id', $penyewa->id)->whereIn('status', [StatusPerbaikan::Dilaporkan, StatusPerbaikan::Diproses])->count()
                : 0,
            'laporan_selesai' => $penyewa
                ? Perbaikan::where('penyewa_id', $penyewa->id)->where('status', StatusPerbaikan::Selesai)->count()
                : 0,
        ];

        return view('penyewa.dashboard', [
            'penyewa' => $penyewa,
            'kontrak' => $kontrak,
            'kontrakDitolak' => $kontrakDitolak,
            'tagihanBerikut' => $tagihanBerikut,
            'pembayaranTerakhir' => $pembayaranTerakhir,
            'ringkasanPenyewa' => $ringkasanPenyewa,
            'rekeningTransfer' => config('kontrakan.rekening_transfer', []),
            'sisaHari' => $kontrak && $kontrak->status === StatusKontrak::Aktif
                ? max(0, (int) Carbon::today()->diffInDays($kontrak->tanggal_selesai, false))
                : null,
        ]);
    }
}
