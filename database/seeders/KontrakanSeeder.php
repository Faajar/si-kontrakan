<?php

namespace Database\Seeders;

use App\Enums\JenisPerbaikan;
use App\Enums\KategoriPengeluaran;
use App\Enums\MetodeBayar;
use App\Enums\PeriodeSewa;
use App\Enums\Role;
use App\Enums\StatusKontrak;
use App\Enums\StatusPembayaran;
use App\Enums\StatusPerbaikan;
use App\Enums\StatusUnit;
use App\Models\KontrakSewa;
use App\Models\Lokasi;
use App\Models\Pengeluaran;
use App\Models\Penyewa;
use App\Models\Perbaikan;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Data contoh fiktif untuk pengembangan (W11 — tanpa data asli mitra):
 * - 9 lokasi kontrakan & 11 unit hunian (pintu)
 * - Akun penyewa uji (penyewa@kontrakan.test + penyewa tambahan)
 * - >= 32 transaksi kontrak_sewa (riwayat selesai/ditolak + aktif + diajukan)
 * - >= 55 transaksi pembayaran (lunas, nunggak, jatuh tempo dekat)
 * - 12 catatan perbaikan & upgrade properti + rincian pengeluaran operasional
 */
class KontrakanSeeder extends Seeder
{
    public function run(): void
    {
        $lokasiData = [
            ['Kontrakan Contoh Telukjambe A', 'Jl. Simulasi Telukjambe No. 1, Karawang', -6.3227, 107.2873, 'Dekat kawasan industri (±10 menit), minimarket 200 m'],
            ['Kontrakan Contoh Telukjambe B', 'Jl. Simulasi Telukjambe No. 7, Karawang', -6.3241, 107.2902, 'Dekat sekolah negeri, pasar ±1 km'],
            ['Kontrakan Contoh Puseurjaya', 'Jl. Simulasi Puseurjaya No. 3, Karawang', -6.3105, 107.3001, 'Dekat area kampus, banyak warung makan'],
            ['Kontrakan Contoh Sukaluyu', 'Jl. Simulasi Sukaluyu No. 12, Karawang', -6.3010, 107.3122, 'Akses angkutan umum, dekat puskesmas'],
            ['Kontrakan Contoh Karangpawitan', 'Jl. Simulasi Karangpawitan No. 5, Karawang', -6.2954, 107.3205, 'Dekat pasar tradisional, masjid 100 m'],
            ['Kontrakan Contoh Adiarsa', 'Jl. Simulasi Adiarsa No. 9, Karawang', -6.3062, 107.2950, 'Dekat stasiun kereta (±2 km)'],
            ['Kontrakan Contoh Tanjungpura', 'Jl. Simulasi Tanjungpura No. 21, Karawang', -6.2899, 107.2987, 'Pinggir jalan utama, dekat SPBU'],
            ['Kontrakan Contoh Klari', 'Jl. Simulasi Klari No. 4, Karawang', -6.3555, 107.3460, 'Dekat kawasan pergudangan & pabrik'],
            ['Kontrakan Contoh Cikampek', 'Jl. Simulasi Cikampek No. 15, Karawang', -6.4083, 107.4600, 'Dekat akses gerbang tol'],
        ];

        $lokasi = collect($lokasiData)->map(fn ($l) => Lokasi::create([
            'nama' => $l[0],
            'alamat' => $l[1],
            'latitude' => $l[2],
            'longitude' => $l[3],
            'lingkungan_sekitar' => $l[4],
        ]));

        // 11 unit (pintu): dua lokasi pertama masing-masing punya 2 pintu.
        $lokasiPerUnit = [0, 0, 1, 1, 2, 3, 4, 5, 6, 7, 8];
        $units = collect($lokasiPerUnit)->map(function (int $i, int $n) use ($lokasi) {
            $tarif = [850_000, 850_000, 1_000_000, 1_000_000, 750_000, 900_000, 1_200_000, 800_000, 950_000, 1_100_000, 1_000_000][$n];

            return Unit::create([
                'lokasi_id' => $lokasi[$i]->id,
                'nomor_unit' => sprintf('U-%02d', $n + 1),
                'tarif_bulanan' => $tarif,
                'tarif_tahunan' => $tarif * 11,
                'jumlah_kamar' => $n % 3 === 0 ? 2 : 1,
                'luas_bangunan' => $n % 3 === 0 ? 45 : 30,
                'fasilitas' => 'Kamar mandi dalam, dapur, listrik token, air sumur',
                'status' => StatusUnit::Kosong,
                'ketentuan_penghuni' => $n % 2 === 0 ? 'Pasutri / Keluarga Kecil' : 'Karyawan / Mahasiswa',
                'izin_hewan' => $n % 4 !== 0,
            ]);
        });

        // Akun penyewa utama untuk pengujian
        $userPenyewa = User::factory()->create([
            'name' => 'Budi Santoso',
            'username' => 'penyewa',
            'email' => 'penyewa@kontrakan.test',
            'no_whatsapp' => '081200000001',
        ]);
        $userPenyewa->forceFill(['role' => Role::Penyewa, 'is_active' => true])->save();

        // Akun penyewa kedua untuk pengujian multi-penyewa
        $userPenyewa2 = User::factory()->create([
            'name' => 'Siti Rahmawati',
            'username' => 'penyewa2',
            'email' => 'siti@kontrakan.test',
            'no_whatsapp' => '081200000002',
        ]);
        $userPenyewa2->forceFill(['role' => Role::Penyewa, 'is_active' => true])->save();

        $penyewaData = [
            ['Budi Santoso', '081200000001', $userPenyewa->id],
            ['Siti Rahmawati', '081200000002', $userPenyewa2->id],
            ['Andi Pratama', '081200000003', null],
            ['Dewi Lestari', '081200000004', null],
            ['Rizky Hidayat', '081200000005', null],
            ['Nur Aisyah', '081200000006', null],
            ['Joko Susilo', '081200000007', null],
            ['Fitri Handayani', '081200000008', null],
            ['Bagus Setiawan', '081200000009', null],
            ['Lina Marlina', '081200000010', null],
            ['Dimas Saputra', '081200000011', null],
            ['Maya Sari', '081200000012', null],
        ];

        $penyewa = collect($penyewaData)->map(fn ($p, $i) => Penyewa::create([
            'user_id' => $p[2],
            'nama' => $p[0],
            'nik' => '32150'.str_pad((string) ($i + 1), 11, '0', STR_PAD_LEFT),
            'no_whatsapp' => $p[1],
            'alamat_asal' => 'Simulasi Alamat Blok '.chr(65 + $i).', Karawang',
        ]));

        // 1. Riwayat kontrak sewa periode terdahulu (22 kontrak selesai / ditolak) agar total kontrak >= 32 (memenuhi W11 >= 30 transaksi)
        for ($h = 0; $h < 22; $h++) {
            $unitHist = $units[$h % 11];
            $penyewaHist = $penyewa[($h + 2) % $penyewa->count()];
            $mulaiHist = Carbon::today()->subMonths(26 - ($h % 12))->subDays(($h * 2) % 15);
            $statusHist = $h % 6 === 5 ? StatusKontrak::Ditolak : StatusKontrak::Selesai;

            $kontrakHist = KontrakSewa::create([
                'unit_id' => $unitHist->id,
                'penyewa_id' => $penyewaHist->id,
                'periode' => PeriodeSewa::Bulanan,
                'tanggal_mulai' => $mulaiHist,
                'tanggal_selesai' => $mulaiHist->copy()->addMonths(6)->subDay(),
                'tarif' => $unitHist->tarif_bulanan,
                'status' => $statusHist,
                'catatan' => $statusHist === StatusKontrak::Ditolak
                    ? 'Berkas administrasi contoh belum lengkap.'
                    : 'Kontrak periode lampau telah selesai.',
            ]);

            if ($statusHist === StatusKontrak::Selesai) {
                $kontrakHist->pembayaran()->create([
                    'jatuh_tempo' => $mulaiHist,
                    'nominal' => $kontrakHist->tarif,
                    'status' => StatusPembayaran::Lunas,
                    'tanggal_bayar' => $mulaiHist->copy()->addDay(),
                    'metode' => $h % 2 === 0 ? MetodeBayar::Transfer : MetodeBayar::Tunai,
                    'diverifikasi_pada' => $mulaiHist->copy()->addDays(2),
                ]);
            }
        }

        // 2. Kontrak sewa aktif berjalan (7 kontrak aktif + tagihan bulanan/tahunan)
        $kontrakAktifData = [
            [0, 0, PeriodeSewa::Bulanan, 5, 1],
            [2, 1, PeriodeSewa::Bulanan, 8, 0],
            [3, 2, PeriodeSewa::Bulanan, 3, 2],
            [5, 3, PeriodeSewa::Tahunan, 4, 0],
            [6, 4, PeriodeSewa::Bulanan, 6, 0],
            [8, 5, PeriodeSewa::Bulanan, 2, 1],
            [9, 6, PeriodeSewa::Bulanan, 10, 0],
        ];

        foreach ($kontrakAktifData as [$u, $p, $periode, $mundur, $nunggak]) {
            $unit = $units[$u];
            $mulai = Carbon::today()->subMonths($mundur)->subDays(10);
            $tahunan = $periode === PeriodeSewa::Tahunan;

            $kontrak = KontrakSewa::create([
                'unit_id' => $unit->id,
                'penyewa_id' => $penyewa[$p]->id,
                'periode' => $periode,
                'tanggal_mulai' => $mulai,
                'tanggal_selesai' => $mulai->copy()->addYear()->subDay(),
                'tarif' => $tahunan ? $unit->tarif_tahunan : $unit->tarif_bulanan,
                'status' => StatusKontrak::Aktif,
            ]);
            $unit->update(['status' => StatusUnit::Terisi]);

            $jumlahTagihan = $tahunan ? 1 : $mundur + 1;
            for ($k = 0; $k < $jumlahTagihan; $k++) {
                $jatuhTempo = $mulai->copy()->addMonths($k);
                $lunas = $k < $jumlahTagihan - $nunggak;

                $kontrak->pembayaran()->create([
                    'jatuh_tempo' => $jatuhTempo,
                    'nominal' => $kontrak->tarif,
                    'status' => $lunas ? StatusPembayaran::Lunas : StatusPembayaran::Nunggak,
                    'tanggal_bayar' => $lunas ? $jatuhTempo->copy()->addDays($k % 3) : null,
                    'metode' => $lunas ? ($k % 2 ? MetodeBayar::Tunai : MetodeBayar::Transfer) : null,
                    'diverifikasi_pada' => $lunas ? $jatuhTempo->copy()->addDays(3) : null,
                ]);
            }
        }

        // Tagihan jatuh tempo dalam 4 hari ke depan agar widget Jatuh Tempo 7 Hari terisi
        $kontrakU03 = KontrakSewa::where('unit_id', $units[2]->id)->where('status', StatusKontrak::Aktif)->first();
        if ($kontrakU03) {
            $kontrakU03->pembayaran()->create([
                'jatuh_tempo' => Carbon::today()->addDays(4),
                'nominal' => $kontrakU03->tarif,
                'status' => StatusPembayaran::Nunggak,
            ]);
        }

        // 3. Kontrak berstatus Diajukan (3 pengajuan baru menunggu persetujuan) -> total KontrakSewa = 22 + 7 + 3 = 32!
        $bulanDepan = Carbon::now()->startOfMonth()->addMonth();
        foreach ([[1, 7], [7, 8], [10, 9]] as [$unitIdx, $penyewaIdx]) {
            KontrakSewa::create([
                'unit_id' => $units[$unitIdx]->id,
                'penyewa_id' => $penyewa[$penyewaIdx]->id,
                'periode' => PeriodeSewa::Bulanan,
                'tanggal_mulai' => $bulanDepan,
                'tanggal_selesai' => $bulanDepan->copy()->addYear()->subDay(),
                'tarif' => $units[$unitIdx]->tarif_bulanan,
                'status' => StatusKontrak::Diajukan,
                'catatan' => 'Pengajuan sewa contoh menunggu verifikasi.',
            ]);
        }

        // 4. Catatan Perbaikan Kerusakan & Upgrade Properti (semua status terwakili)
        $bulanIni = Carbon::now()->startOfMonth();

        $bocor = Perbaikan::create([
            'unit_id' => $units[0]->id,
            'penyewa_id' => $penyewa[0]->id,
            'jenis' => JenisPerbaikan::Kerusakan,
            'judul' => 'Atap kamar mandi bocor',
            'deskripsi' => 'Air menetes saat hujan deras.',
            'tanggal_lapor' => $bulanIni->copy()->subMonth()->addDays(10),
            'tanggal_selesai' => $bulanIni->copy()->subMonth()->addDays(13),
            'status' => StatusPerbaikan::Selesai,
        ]);
        $this->biaya($bocor, [
            [KategoriPengeluaran::Material, 'Genteng & semen pelapis', 275_000],
            [KategoriPengeluaran::UpahTukang, 'Upah tukang 1 hari', 150_000],
        ]);

        Perbaikan::create([
            'unit_id' => $units[3]->id,
            'penyewa_id' => $penyewa[2]->id,
            'jenis' => JenisPerbaikan::Kerusakan,
            'judul' => 'Keran dapur rusak',
            'deskripsi' => 'Keran patah pada sambungan pipa.',
            'tanggal_lapor' => Carbon::today()->subDays(3),
            'status' => StatusPerbaikan::Dilaporkan,
        ]);

        Perbaikan::create([
            'unit_id' => $units[6]->id,
            'penyewa_id' => $penyewa[4]->id,
            'jenis' => JenisPerbaikan::Kerusakan,
            'judul' => 'Saklar lampu ruang tamu longgar',
            'deskripsi' => 'Kadang percikan kecil saat dinyalakan.',
            'tanggal_lapor' => Carbon::today()->subDays(1),
            'status' => StatusPerbaikan::Dilaporkan,
        ]);

        $units[4]->update(['status' => StatusUnit::Perbaikan]);
        $cat = Perbaikan::create([
            'unit_id' => $units[4]->id,
            'jenis' => JenisPerbaikan::Upgrade,
            'judul' => 'Pengecatan ulang seluruh unit',
            'deskripsi' => 'Peremajaan warna dinding interior dan teras.',
            'tanggal_lapor' => Carbon::today()->subDays(5),
            'status' => StatusPerbaikan::Diproses,
        ]);
        $this->biaya($cat, [
            [KategoriPengeluaran::Material, 'Cat tembok 2 pail & kuas', 640_000],
            [KategoriPengeluaran::UpahTukang, 'Upah tukang cat 3 hari', 450_000],
        ]);

        $kanopi = Perbaikan::create([
            'unit_id' => $units[2]->id,
            'jenis' => JenisPerbaikan::Upgrade,
            'judul' => 'Pemasangan kanopi baja ringan teras',
            'tanggal_lapor' => Carbon::today()->subMonths(2),
            'tanggal_selesai' => Carbon::today()->subMonths(2)->addDays(2),
            'status' => StatusPerbaikan::Selesai,
        ]);
        $this->biaya($kanopi, [
            [KategoriPengeluaran::Material, 'Rangka baja ringan & spandek', 1_150_000],
            [KategoriPengeluaran::UpahTukang, 'Ongkos pasang kanopi', 350_000],
        ]);

        Perbaikan::create([
            'unit_id' => $units[8]->id,
            'penyewa_id' => $penyewa[5]->id,
            'jenis' => JenisPerbaikan::Kerusakan,
            'judul' => 'Permintaan ganti warna keramik teras',
            'deskripsi' => 'Bukan kerusakan fungsi, ditolak karena kondisi masih baik.',
            'tanggal_lapor' => Carbon::today()->subDays(12),
            'status' => StatusPerbaikan::Ditolak,
        ]);

        // 5. Pengeluaran operasional umum
        Pengeluaran::create([
            'unit_id' => null,
            'kategori' => KategoriPengeluaran::Operasional,
            'tanggal' => Carbon::today()->subDays(4),
            'keterangan' => 'Iuran kebersihan lingkungan & lampu jalan kontrakan',
            'nominal' => 180_000,
        ]);
        Pengeluaran::create([
            'unit_id' => $units[0]->id,
            'kategori' => KategoriPengeluaran::Operasional,
            'tanggal' => Carbon::today()->subMonths(1)->addDays(2),
            'keterangan' => 'Kuras toren air berkala',
            'nominal' => 120_000,
        ]);
    }

    /** @param  array<int, array{0: KategoriPengeluaran, 1: string, 2: int}>  $rincian */
    private function biaya(Perbaikan $perbaikan, array $rincian): void
    {
        foreach ($rincian as [$kategori, $ket, $nominal]) {
            $perbaikan->biaya()->create([
                'unit_id' => $perbaikan->unit_id,
                'kategori' => $kategori,
                'tanggal' => $perbaikan->tanggal_selesai ?? $perbaikan->tanggal_lapor,
                'keterangan' => $ket,
                'nominal' => $nominal,
            ]);
        }
    }
}
