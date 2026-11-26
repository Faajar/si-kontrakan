<?php

namespace Database\Factories;

use App\Enums\PeriodeSewa;
use App\Enums\StatusKontrak;
use App\Models\KontrakSewa;
use App\Models\Lokasi;
use App\Models\Penyewa;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<KontrakSewa>
 */
class KontrakSewaFactory extends Factory
{
    protected $model = KontrakSewa::class;

    public function definition(): array
    {
        $mulai = fake()->dateTimeBetween('-18 months', '-1 month');
        $selesai = (clone $mulai)->modify('+6 months');

        return [
            'unit_id' => fn () => Unit::first()?->id ?? Unit::create([
                'lokasi_id' => Lokasi::first()?->id ?? Lokasi::create(['nama' => 'Lokasi Contoh', 'alamat' => 'Jl. Contoh'])->id,
                'nomor_unit' => 'U-'.fake()->unique()->numerify('##'),
                'tarif_bulanan' => 850_000,
            ])->id,
            'penyewa_id' => fn () => Penyewa::create([
                'nama' => fake()->name(),
                'no_whatsapp' => '0812'.fake()->unique()->numerify('########'),
            ])->id,
            'periode' => PeriodeSewa::Bulanan,
            'tanggal_mulai' => $mulai->format('Y-m-d'),
            'tanggal_selesai' => $selesai->format('Y-m-d'),
            'tarif' => 850_000,
            'status' => StatusKontrak::Selesai,
            'catatan' => 'Kontrak contoh pengembangan',
        ];
    }
}
