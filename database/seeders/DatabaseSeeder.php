<?php

namespace Database\Seeders;

use App\Models\Lapangan;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Daftar akun admin. Login memakai NAMA dan PASSWORD.
     * GANTI semua password setelah pertama kali masuk.
     */
    private array $admin = [
        ['name' => 'Admin Kenji',  'email' => 'kenji@kenjiarena.test',  'password' => 'admin12345', 'phone' => '0812-3456-7890'],
        ['name' => 'Admin Rizky',  'email' => 'rizky@kenjiarena.test',  'password' => 'rizky12345', 'phone' => '0812-0000-0001'],
        ['name' => 'Admin Dimas',  'email' => 'dimas@kenjiarena.test',  'password' => 'dimas12345', 'phone' => '0812-0000-0002'],
        ['name' => 'Admin Sari',   'email' => 'sari@kenjiarena.test',   'password' => 'sari12345',  'phone' => '0812-0000-0003'],
        ['name' => 'Admin Kasir',  'email' => 'kasir@kenjiarena.test',  'password' => 'kasir12345', 'phone' => '0812-0000-0004'],
    ];

    public function run(): void
    {
        foreach ($this->admin as $a) {
            User::updateOrCreate(
                ['email' => $a['email']],
                [
                    'name' => $a['name'],
                    'password' => $a['password'],
                    'role' => 'admin',
                    'phone' => $a['phone'],
                ]
            );
        }

        Lapangan::firstOrCreate(
            ['nama' => 'Lapangan Utama – Kenji Arena'],
            [
                'fasilitas' => 'Vinyl Pro Taraflex (Standar FIFA), Parkir luas, Toilet, Musholla',
                'tarif_per_jam' => 100000,
                'status' => 'aktif',
                'segera_hadir' => false,
            ]
        );

        Lapangan::firstOrCreate(
            ['nama' => 'Lapangan 2'],
            [
                'fasilitas' => 'Vinyl Taraflex, Parkir, Toilet',
                'tarif_per_jam' => 100000,
                'status' => 'aktif',
                'segera_hadir' => false,
            ]
        );

        // Contoh lapangan yang akan datang. Ubah atau hapus dari menu Kelola lapangan.
        Lapangan::firstOrCreate(
            ['nama' => 'Lapangan 3 (Indoor)'],
            [
                'fasilitas' => 'Vinyl Pro Taraflex, AC, Ruang ganti',
                'tarif_per_jam' => 120000,
                'status' => 'aktif',
                'segera_hadir' => true,
            ]
        );

        $pengaturan = [
            'nama_brand' => 'Kenji Arena',
            'tagline' => 'Arena futsal standar nasional #1 di Indonesia',
            'promo_teks' => 'Promo Weekend: Diskon Sewa Rompi & Bola Gratis untuk booking minimal 2 jam berturut-turut!',
            'deskripsi_hero' => 'Rasakan sensasi bertanding di lantai Vinyl Taraflex Pro, rumput sintetis berkualitas, dan pencahayaan terang untuk permainan malam hari.',
            'jam_buka' => '8',
            'jam_tutup' => '24',
            'telepon' => '0812-3456-7890',
            'alamat' => 'Isi alamat lengkap Kenji Arena di sini',
            'fasilitas' => "Lantai Vinyl Pro Taraflex (Standar FIFA)\nParkir luas\nToilet & ruang ganti\nKantin\nMusholla\nRompi & bola (promo weekend)",
        ];

        foreach ($pengaturan as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
    }
}
