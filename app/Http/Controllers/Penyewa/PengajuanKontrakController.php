<?php

namespace App\Http\Controllers\Penyewa;

use App\Enums\PeriodeSewa;
use App\Enums\StatusKontrak;
use App\Enums\StatusUnit;
use App\Http\Controllers\Controller;
use App\Http\Requests\Penyewa\PengajuanKontrakRequest;
use App\Models\KontrakSewa;
use App\Models\Unit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PengajuanKontrakController extends Controller
{
    public function create(Request $request): View|RedirectResponse
    {
        $penyewa = $request->user()->penyewa;

        if ($penyewa && $this->punyaKontrakBerjalan($penyewa->id)) {
            return redirect()->route('dashboard')->with('error', 'Anda sudah memiliki kontrak aktif atau pengajuan yang sedang diproses.');
        }

        $units = Unit::with('lokasi')
            ->where('status', StatusUnit::Kosong)
            ->whereDoesntHave('kontrakAktif')
            ->orderBy('nomor_unit')
            ->get();

        return view('penyewa.pengajuan', [
            'penyewa' => $penyewa,
            'units' => $units,
        ]);
    }

    public function store(PengajuanKontrakRequest $request): RedirectResponse
    {
        $user = $request->user();
        $penyewa = $user->penyewa;

        if ($penyewa && $this->punyaKontrakBerjalan($penyewa->id)) {
            return redirect()->route('dashboard')->with('error', 'Anda sudah memiliki kontrak aktif atau pengajuan yang sedang diproses.');
        }

        $unit = Unit::whereKey($request->integer('unit_id'))
            ->where('status', StatusUnit::Kosong)
            ->whereDoesntHave('kontrakAktif')
            ->first();

        if (! $unit) {
            return back()->withInput()->withErrors(['unit_id' => 'Unit yang dipilih sudah tidak tersedia.']);
        }

        $periode = PeriodeSewa::from($request->string('periode')->toString());
        $mulai = Carbon::parse($request->string('tanggal_mulai')->toString());
        $durasi = $request->integer('durasi');
        $selesai = $periode === PeriodeSewa::Tahunan
            ? $mulai->copy()->addYears($durasi)->subDay()
            : $mulai->copy()->addMonths($durasi)->subDay();

        $tarif = $periode === PeriodeSewa::Tahunan
            ? ($unit->tarif_tahunan ?? ($unit->tarif_bulanan * 12))
            : $unit->tarif_bulanan;

        DB::transaction(function () use ($request, $user, &$penyewa, $unit, $periode, $mulai, $selesai, $tarif) {
            $ktpPath = $penyewa?->foto_ktp;
            if ($request->hasFile('foto_ktp')) {
                if ($ktpPath) {
                    Storage::disk('local')->delete($ktpPath);
                }
                $ktpPath = $request->file('foto_ktp')->store('ktp', 'local');
            }

            if ($penyewa) {
                $penyewa->update([
                    'nik' => $request->string('nik')->toString(),
                    'alamat_asal' => $request->string('alamat_asal')->toString(),
                    'foto_ktp' => $ktpPath,
                ]);
            } else {
                $penyewa = $user->penyewa()->create([
                    'nama' => $user->name,
                    'no_whatsapp' => $user->no_whatsapp ?: '628000000000',
                    'nik' => $request->string('nik')->toString(),
                    'alamat_asal' => $request->string('alamat_asal')->toString(),
                    'foto_ktp' => $ktpPath,
                ]);
            }

            KontrakSewa::create([
                'unit_id' => $unit->id,
                'penyewa_id' => $penyewa->id,
                'periode' => $periode,
                'tanggal_mulai' => $mulai,
                'tanggal_selesai' => $selesai,
                'tarif' => $tarif,
                'status' => StatusKontrak::Diajukan,
                'catatan' => $request->input('catatan'),
            ]);
        });

        return redirect()->route('dashboard')->with('success', 'Pengajuan kontrak sewa berhasil dikirim. Menunggu persetujuan pemilik.');
    }

    public function ktp(Request $request): StreamedResponse
    {
        $penyewa = $request->user()->penyewa;
        abort_unless($penyewa && $penyewa->foto_ktp && Storage::disk('local')->exists($penyewa->foto_ktp), 404);

        return Storage::disk('local')->response($penyewa->foto_ktp);
    }

    public function perjanjian(Request $request, KontrakSewa $kontrak): StreamedResponse
    {
        abort_unless($kontrak->penyewa_id === $request->user()->penyewa?->id, 403);
        abort_unless($kontrak->file_perjanjian && Storage::disk('local')->exists($kontrak->file_perjanjian), 404);

        return Storage::disk('local')->response($kontrak->file_perjanjian);
    }

    private function punyaKontrakBerjalan(int $penyewaId): bool
    {
        return KontrakSewa::query()
            ->where('penyewa_id', $penyewaId)
            ->whereIn('status', [StatusKontrak::Aktif, StatusKontrak::Diajukan])
            ->exists();
    }
}
