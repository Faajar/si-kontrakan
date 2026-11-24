<?php

namespace App\Http\Controllers\Admin;

use App\Enums\StatusKontrak;
use App\Enums\StatusPembayaran;
use App\Http\Controllers\Controller;
use App\Models\KontrakSewa;
use App\Models\Lokasi;
use App\Models\Pembayaran;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class KalenderSewaController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'bulan' => ['nullable', 'regex:/^\d{4}-\d{2}$/'],
            'lokasi_id' => ['nullable', 'integer'],
            'unit_id' => ['nullable', 'integer'],
        ]);

        $bulanStr = $filter['bulan'] ?? now()->format('Y-m');
        $c = Carbon::parse($bulanStr.'-01');

        $startOfMonth = $c->copy()->startOfMonth();
        $endOfMonth = $c->copy()->endOfMonth();

        $prevMonth = $c->copy()->subMonth()->format('Y-m');
        $nextMonth = $c->copy()->addMonth()->format('Y-m');

        // Rentang grid kalender (mulai Senin s/d Minggu)
        $startOfCalendar = $startOfMonth->copy()->startOfWeek(Carbon::MONDAY);
        $endOfCalendar = $endOfMonth->copy()->endOfWeek(Carbon::SUNDAY);

        $unitId = $filter['unit_id'] ?? null;
        $lokasiId = $filter['lokasi_id'] ?? null;

        // 1. Tagihan Jatuh Tempo dalam rentang kalender
        $pembayaran = Pembayaran::with(['kontrak.unit.lokasi', 'kontrak.penyewa'])
            ->whereBetween('jatuh_tempo', [$startOfCalendar, $endOfCalendar])
            ->when($unitId, fn ($q) => $q->whereHas('kontrak', fn ($k) => $k->where('unit_id', $unitId)))
            ->when($lokasiId, fn ($q) => $q->whereHas('kontrak.unit', fn ($u) => $u->where('lokasi_id', $lokasiId)))
            ->get();

        // 2. Kontrak yang berakhir dalam rentang kalender
        $kontrakBerakhir = KontrakSewa::with(['unit.lokasi', 'penyewa'])
            ->whereBetween('tanggal_selesai', [$startOfCalendar, $endOfCalendar])
            ->when($unitId, fn ($q) => $q->where('unit_id', $unitId))
            ->when($lokasiId, fn ($q) => $q->whereHas('unit', fn ($u) => $u->where('lokasi_id', $lokasiId)))
            ->get();

        // 3. Kontrak yang mulai dalam rentang kalender
        $kontrakMulai = KontrakSewa::with(['unit.lokasi', 'penyewa'])
            ->whereBetween('tanggal_mulai', [$startOfCalendar, $endOfCalendar])
            ->when($unitId, fn ($q) => $q->where('unit_id', $unitId))
            ->when($lokasiId, fn ($q) => $q->whereHas('unit', fn ($u) => $u->where('lokasi_id', $lokasiId)))
            ->get();

        // 4. Masa Kontrak Aktif di bulan terpilih (berjalan melintasi bulan ini)
        $kontrakAktifBulanIni = KontrakSewa::with(['unit.lokasi', 'penyewa'])
            ->where('status', StatusKontrak::Aktif)
            ->where('tanggal_mulai', '<=', $endOfMonth)
            ->where('tanggal_selesai', '>=', $startOfMonth)
            ->when($unitId, fn ($q) => $q->where('unit_id', $unitId))
            ->when($lokasiId, fn ($q) => $q->whereHas('unit', fn ($u) => $u->where('lokasi_id', $lokasiId)))
            ->orderBy('tanggal_selesai')
            ->get();

        // Kontrak yang akan segera berakhir (dalam 30 hari dari sekarang atau selesai di bulan ini)
        $hariIni = Carbon::today();
        $kontrakSegeraBerakhir = $kontrakAktifBulanIni->filter(function (KontrakSewa $k) use ($hariIni) {
            $sisaHari = (int) $hariIni->diffInDays($k->tanggal_selesai, false);

            return $sisaHari >= 0 && $sisaHari <= 30;
        })->values();

        // Kelompokkan event berdasarkan tanggal (Y-m-d)
        $eventsByDate = [];

        foreach ($pembayaran as $p) {
            $tgl = $p->jatuh_tempo->format('Y-m-d');
            $eventsByDate[$tgl][] = [
                'type' => 'pembayaran',
                'id' => $p->id,
                'status' => $p->status->value,
                'is_lunas' => $p->status === StatusPembayaran::Lunas,
                'menunggu_verifikasi' => $p->menungguVerifikasi(),
                'unit' => $p->kontrak->unit->nomor_unit ?? '-',
                'lokasi' => $p->kontrak->unit->lokasi->nama ?? '-',
                'penyewa' => $p->kontrak->penyewa->nama ?? '-',
                'whatsapp' => $p->kontrak->penyewa->no_whatsapp ?? null,
                'wa_link' => $p->status === StatusPembayaran::Nunggak ? $p->linkPengingatWa() : null,
                'nominal' => $p->nominal,
                'tanggal_bayar' => $p->tanggal_bayar?->format('d/m/Y'),
                'label' => ($p->status === StatusPembayaran::Lunas ? '✓ Lunas: ' : ($p->menungguVerifikasi() ? '⏳ Verif: ' : '⚠ Jatuh Tempo: '))
                    .($p->kontrak->unit->nomor_unit ?? '-').' ('.rupiah($p->nominal).')',
            ];
        }

        foreach ($kontrakBerakhir as $kb) {
            $tgl = $kb->tanggal_selesai->format('Y-m-d');
            $sisa = (int) $hariIni->diffInDays($kb->tanggal_selesai, false);
            $eventsByDate[$tgl][] = [
                'type' => 'kontrak_berakhir',
                'id' => $kb->id,
                'unit' => $kb->unit->nomor_unit ?? '-',
                'lokasi' => $kb->unit->lokasi->nama ?? '-',
                'penyewa' => $kb->penyewa->nama ?? '-',
                'whatsapp' => $kb->penyewa->no_whatsapp ?? null,
                'status_kontrak' => $kb->status->value,
                'sisa_hari' => $sisa,
                'label' => '🏁 Berakhir: '.($kb->unit->nomor_unit ?? '-').' ('.($kb->penyewa->nama ?? '-').')',
            ];
        }

        foreach ($kontrakMulai as $km) {
            $tgl = $km->tanggal_mulai->format('Y-m-d');
            $eventsByDate[$tgl][] = [
                'type' => 'kontrak_mulai',
                'id' => $km->id,
                'unit' => $km->unit->nomor_unit ?? '-',
                'lokasi' => $km->unit->lokasi->nama ?? '-',
                'penyewa' => $km->penyewa->nama ?? '-',
                'label' => '🚀 Mulai: '.($km->unit->nomor_unit ?? '-').' ('.($km->penyewa->nama ?? '-').')',
            ];
        }

        // Susun hari untuk grid kalender
        $calendarDays = [];
        $cursor = $startOfCalendar->copy();
        while ($cursor->lte($endOfCalendar)) {
            $dateStr = $cursor->format('Y-m-d');
            $calendarDays[] = [
                'date' => $cursor->copy(),
                'dateString' => $dateStr,
                'dayNumber' => $cursor->day,
                'isCurrentMonth' => $cursor->month === $c->month,
                'isToday' => $cursor->isToday(),
                'isPast' => $cursor->isPast() && ! $cursor->isToday(),
                'events' => $eventsByDate[$dateStr] ?? [],
            ];
            $cursor->addDay();
        }

        // Statistik bulanan (khusus dalam bulan kalender murni)
        $pembayaranBulanIni = $pembayaran->filter(fn ($p) => $p->jatuh_tempo->between($startOfMonth, $endOfMonth));
        $totalTagihanBulanIni = (int) $pembayaranBulanIni->sum('nominal');
        $tagihanLunasBulanIni = (int) $pembayaranBulanIni->where('status', StatusPembayaran::Lunas)->sum('nominal');
        $tagihanNunggakBulanIni = (int) $pembayaranBulanIni->where('status', StatusPembayaran::Nunggak)->sum('nominal');
        $kontrakBerakhirBulanIniCount = $kontrakBerakhir->filter(fn ($kb) => $kb->tanggal_selesai->between($startOfMonth, $endOfMonth))->count();

        return view('admin.kalender.index', [
            'calendarDays' => $calendarDays,
            'currentMonth' => $c,
            'prevMonth' => $prevMonth,
            'nextMonth' => $nextMonth,
            'filter' => $filter,
            'unitList' => Unit::with('lokasi')->orderBy('nomor_unit')->get(),
            'lokasiList' => Lokasi::orderBy('nama')->get(),
            'totalTagihanBulanIni' => $totalTagihanBulanIni,
            'tagihanLunasBulanIni' => $tagihanLunasBulanIni,
            'tagihanNunggakBulanIni' => $tagihanNunggakBulanIni,
            'kontrakAktifBulanIni' => $kontrakAktifBulanIni,
            'kontrakSegeraBerakhir' => $kontrakSegeraBerakhir,
            'kontrakBerakhirBulanIniCount' => $kontrakBerakhirBulanIniCount,
        ]);
    }
}

