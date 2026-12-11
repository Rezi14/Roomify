<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        Role::firstOrCreate(
            ['nama_role' => 'admin'],
            ['deskripsi' => 'Pengguna dengan hak akses penuh untuk mengelola sistem.']
        );

        Role::firstOrCreate(
            ['nama_role' => 'pelanggan'],
            ['deskripsi' => 'Pengguna biasa yang dapat memesan kamar.']
        );

        Role::firstOrCreate(
            ['nama_role' => 'resepsionis'],
            ['deskripsi' => 'Staf resepsionis yang mengelola pemesanan, check-in, check-out, dan kalender okupansi.']
        );

        Role::firstOrCreate(
            ['nama_role' => 'housekeeping'],
            ['deskripsi' => 'Staf housekeeping yang memantau dan memperbarui status kesiapan kamar.']
        );
    }
}
