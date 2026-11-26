<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Akun uji pengembangan lokal (tanpa data asli mitra — W11):
     *   1. Pemilik (Admin)     : admin@kontrakan.test   | username: admin   | WA: 081100000001 | sandi: password
     *   2. Pengelola (Petugas) : petugas@kontrakan.test | username: petugas | WA: 081100000002 | sandi: password
     *   3. Penyewa             : penyewa@kontrakan.test | username: penyewa | WA: 081200000001 | sandi: password
     */
    public function run(): void
    {
        $admin = User::factory()->create([
            'name' => 'Hendra Wijaya (Pemilik Demo)',
            'username' => 'admin',
            'email' => 'admin@kontrakan.test',
            'no_whatsapp' => '081100000001',
        ]);
        $admin->forceFill(['role' => Role::Admin, 'is_active' => true])->save();

        $petugas = User::factory()->create([
            'name' => 'Rina Kartika (Pengelola Demo)',
            'username' => 'petugas',
            'email' => 'petugas@kontrakan.test',
            'no_whatsapp' => '081100000002',
        ]);
        $petugas->forceFill(['role' => Role::Petugas, 'is_active' => true])->save();

        $this->call(KontrakanSeeder::class);
    }
}
