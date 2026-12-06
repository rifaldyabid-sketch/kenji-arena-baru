<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ScheduleAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_navbar_shows_jadwal_lapangan_and_booked_slots_show_tidak_tersedia(): void
    {
        $lapangan = Lapangan::create([
            'nama' => 'Lapangan Utama – Kenji Arena',
            'fasilitas' => 'Vinyl Pro',
            'tarif_per_jam' => 100000,
            'status' => 'aktif',
            'segera_hadir' => false,
        ]);

        $tanggal = now()->addDay()->toDateString();

        Booking::create([
            'kode' => 'KA-SLOT01',
            'lapangan_id' => $lapangan->id,
            'nama_pelanggan' => 'Yudi',
            'no_hp' => '081234567890',
            'tanggal' => $tanggal,
            'jam_mulai' => 9,
            'jam_selesai' => 11,
            'total' => 200000,
            'status' => 'dikonfirmasi',
        ]);

        Booking::create([
            'kode' => 'KA-SLOT02',
            'lapangan_id' => $lapangan->id,
            'nama_pelanggan' => 'Budi',
            'no_hp' => '081234567891',
            'tanggal' => $tanggal,
            'jam_mulai' => 12,
            'jam_selesai' => 13,
            'total' => 100000,
            'status' => 'ditolak',
        ]);

        // Navbar halaman awal menampilkan menu Jadwal Lapangan
        $this->get(route('beranda'))
            ->assertOk()
            ->assertSee('Jadwal Lapangan')
            ->assertSee(route('jadwal.publik'));

        // Halaman Jadwal Lapangan publik menampilkan status Tidak Tersedia untuk jam yang dibooking
        $this->get(route('jadwal.publik', ['tanggal' => $tanggal]))
            ->assertOk()
            ->assertSee('Jadwal')
            ->assertSee('Tidak Tersedia')
            ->assertSee('Tersedia')
            ->assertDontSee('Dipesan');

        // Di halaman jadwal panel (setelah login) juga tampil Tidak Tersedia
        $user = User::create([
            'name' => 'Pelanggan Cek',
            'email' => 'cek.jadwal@example.com',
            'phone' => '081355551111',
            'password' => 'Password123!',
            'role' => 'pelanggan',
        ]);

        $this->actingAs($user)
            ->get(route('jadwal', ['tanggal' => $tanggal]))
            ->assertOk()
            ->assertSee('Tidak Tersedia')
            ->assertDontSee('Dipesan');
    }
}
