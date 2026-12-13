<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\Setting;
use App\Models\TarifLog;
use App\Models\User;
use App\Services\BookingRecapService;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TimeBasedPricingTest extends TestCase
{
    use RefreshDatabase;

    private function seedLapangan(string $nama = 'Lapangan Utama'): Lapangan
    {
        return Lapangan::create([
            'nama' => $nama,
            'tarif_per_jam' => 100000,
            'tarif_malam' => 150000,
            'jam_pergantian_tarif' => 17,
            'status' => 'aktif',
            'segera_hadir' => false,
        ]);
    }

    private function seedPelanggan(string $phone = '081234567890'): User
    {
        return User::create([
            'name' => 'Pelanggan Tarif',
            'email' => null,
            'phone' => $phone,
            'password' => 'Password123!',
            'role' => 'pelanggan',
        ]);
    }

    public function test_morning_afternoon_night_multihour_and_crossover_pricing_with_payment_and_recap(): void
    {
        Storage::fake('public');
        Setting::set('jam_buka', '8');
        Setting::set('jam_tutup', '23');
        Setting::set('qris_nama_merchant', 'Kenji Arena QRIS');
        Setting::set('qris_gambar', UploadedFile::fake()->image('qris.png', 200, 200)->store('qris', 'public'));

        $lap = $this->seedLapangan('Lapangan Utama');
        $user = $this->seedPelanggan('081277778888');
        $besok = now()->addDay()->toDateString();

        // 1. Booking pagi 08:00–09:00 = Rp100.000
        $this->actingAs($user)->post(route('booking.simpan'), [
            'nama_pelanggan' => 'Pelanggan Pagi',
            'no_hp' => '081277778888',
            'lapangan_id' => $lap->id,
            'tanggal' => $besok,
            'jam_mulai' => 8,
            'jam_selesai' => 9,
        ])->assertRedirect();

        $bPagi = Booking::latest('id')->firstOrFail();
        $this->assertSame(100000, (int) $bPagi->total);

        // 2. Booking sore 16:00–17:00 = Rp100.000 (gunakan hari lusa agar slot terpisah jelas)
        $lusa = now()->addDays(2)->toDateString();
        $this->actingAs($user)->post(route('booking.simpan'), [
            'nama_pelanggan' => 'Pelanggan Sore',
            'no_hp' => '081277778888',
            'lapangan_id' => $lap->id,
            'tanggal' => $lusa,
            'jam_mulai' => 16,
            'jam_selesai' => 17,
        ])->assertRedirect();

        $bSore = Booking::latest('id')->firstOrFail();
        $this->assertSame(100000, (int) $bSore->total);

        // 3. Booking malam 17:00–18:00 = Rp150.000
        $this->actingAs($user)->post(route('booking.simpan'), [
            'nama_pelanggan' => 'Pelanggan Malam',
            'no_hp' => '081277778888',
            'lapangan_id' => $lap->id,
            'tanggal' => $lusa,
            'jam_mulai' => 17,
            'jam_selesai' => 18,
        ])->assertRedirect();

        $bMalam = Booking::latest('id')->firstOrFail();
        $this->assertSame(150000, (int) $bMalam->total);

        // 4. Booking lebih dari satu jam: 12:00–14:00 = Rp200.000 dan 19:00–21:00 = Rp300.000
        $this->actingAs($user)->post(route('booking.simpan'), [
            'nama_pelanggan' => 'Pelanggan Siang 2 Jam',
            'no_hp' => '081277778888',
            'lapangan_id' => $lap->id,
            'tanggal' => $besok,
            'jam_mulai' => 12,
            'jam_selesai' => 14,
        ])->assertRedirect();
        $this->assertSame(200000, (int) Booking::latest('id')->firstOrFail()->total);

        $this->actingAs($user)->post(route('booking.simpan'), [
            'nama_pelanggan' => 'Pelanggan Malam 2 Jam',
            'no_hp' => '081277778888',
            'lapangan_id' => $lap->id,
            'tanggal' => $besok,
            'jam_mulai' => 19,
            'jam_selesai' => 21,
        ])->assertRedirect();
        $this->assertSame(300000, (int) Booking::latest('id')->firstOrFail()->total);

        // 5. Booking melewati pergantian tarif 16:00–19:00 = 100.000 + 150.000 + 150.000 = Rp400.000
        //    Sekaligus uji manipulasi harga klien (total=1000) & cek integrasi countdown 10 menit + pembayaran QRIS
        $this->actingAs($user)->post(route('booking.simpan'), [
            'nama_pelanggan' => 'Pelanggan Lintas Tarif',
            'no_hp' => '081277778888',
            'lapangan_id' => $lap->id,
            'tanggal' => $besok,
            'jam_mulai' => 16,
            'jam_selesai' => 19,
            'total' => 1000,
        ])->assertRedirect();

        $bCross = Booking::latest('id')->firstOrFail();
        $this->assertSame(400000, (int) $bCross->total);
        $this->assertCount(3, $bCross->rincian_harga);
        $this->assertNotNull($bCross->expires_at);

        // Status page menampilkan rincian tarif per jam & countdown 10 menit + pembayaran QRIS lunas Rp400.000
        $this->actingAs($user)
            ->get(route('status', ['kode' => $bCross->kode, 'no_hp' => $bCross->no_hp]))
            ->assertOk()
            ->assertSee('SISA WAKTU PEMBAYARAN')
            ->assertSee('Rp400.000')
            ->assertSee('Rincian Tarif Per Jam');

        $this->actingAs($user)->post(route('status.bukti'), [
            'kode' => $bCross->kode,
            'no_hp' => $bCross->no_hp,
            'metode' => 'qris',
            'jenis' => 'lunas',
            'jumlah' => 1000, // diabaikan server, harus tercatat Rp400.000
            'bukti' => UploadedFile::fake()->image('bukti-qris.png', 150, 150),
        ])->assertRedirect()->assertSessionHasNoErrors();

        $bCross->refresh();
        $this->assertSame('dikonfirmasi', $bCross->status);
        $this->assertSame('lunas', $bCross->statusBayar());
        $this->assertSame(400000, $bCross->totalTerverifikasi());

        // 8. Total tagihan & laporan pendapatan sesuai (Rp400.000 terverifikasi masuk)
        $summary = BookingRecapService::summarize(Booking::with('pembayaran')->get());
        $this->assertSame(400000, $summary['keuangan']['pembayaran_diterima']);
    }

    public function test_super_admin_can_update_pricing_with_history_and_old_bookings_remain_unchanged(): void
    {
        Setting::set('jam_buka', '8');
        Setting::set('jam_tutup', '23');

        $lapA = $this->seedLapangan('Lapangan Utama');
        $lapB = $this->seedLapangan('Lapangan 2');

        $superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'super.harga@kenjiarena.test',
            'password' => 'Password123!',
            'role' => User::ROLE_SUPER_ADMIN,
        ]);
        $admin1 = User::create([
            'name' => 'Admin 1',
            'email' => 'adm1.harga@kenjiarena.test',
            'password' => 'Password123!',
            'role' => User::ROLE_ADMIN_1,
            'lapangan_id' => $lapA->id,
        ]);
        $user = $this->seedPelanggan('081388889999');
        $besok = now()->addDay()->toDateString();

        // Pelanggan membuat booking 16:00–19:00 sebelum harga berubah -> total terkunci Rp400.000
        $this->actingAs($user)->post(route('booking.simpan'), [
            'nama_pelanggan' => 'Transaksi Lama',
            'no_hp' => '081388889999',
            'lapangan_id' => $lapA->id,
            'tanggal' => $besok,
            'jam_mulai' => 16,
            'jam_selesai' => 19,
        ])->assertRedirect();

        $bookingLama = Booking::firstOrFail();
        $this->assertSame(400000, (int) $bookingLama->total);

        // Admin 1 hanya bisa melihat harga lapangannya sendiri & TIDAK boleh mengubah harga (403)
        $this->flushSession();
        $this->actingAs($admin1)
            ->get(route('admin.harga.index'))
            ->assertOk()
            ->assertSee('Mode Lihat Saja')
            ->assertSee($lapA->nama)
            ->assertDontSee($lapB->nama)
            ->assertDontSee('Simpan Perubahan Harga');

        $this->actingAs($admin1)
            ->put(route('admin.harga.update'), [
                'target_lapangan_id' => 'semua',
                'tarif_pagi_sore' => 120000,
                'tarif_malam' => 180000,
                'jam_pergantian_tarif' => 18,
                'jam_buka' => 8,
                'jam_tutup' => 23,
            ])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('error');

        $this->actingAs($admin1)
            ->putJson(route('admin.harga.update'), [
                'target_lapangan_id' => 'semua',
                'tarif_pagi_sore' => 120000,
                'tarif_malam' => 180000,
                'jam_pergantian_tarif' => 18,
                'jam_buka' => 8,
                'jam_tutup' => 23,
            ])
            ->assertStatus(403);

        // 6. Admin Utama mengubah harga pagi–sore (120.000), malam (180.000), pergantian (18:00), jam operasional (07:00–24:00)
        $this->flushSession();
        $this->actingAs($superAdmin)
            ->put(route('admin.harga.update'), [
                'target_lapangan_id' => 'semua',
                'tarif_pagi_sore' => 120000,
                'tarif_malam' => 180000,
                'jam_pergantian_tarif' => 18,
                'jam_buka' => 7,
                'jam_tutup' => 24,
                'catatan' => 'Kenaikan tarif libur panjang',
            ])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        // Riwayat perubahan harga tercatat di tarif_logs & audit_logs
        $this->assertDatabaseHas('tarif_logs', [
            'tarif_pagi_lama' => 100000,
            'tarif_pagi_baru' => 120000,
            'tarif_malam_lama' => 150000,
            'tarif_malam_baru' => 180000,
            'jam_pergantian_lama' => 17,
            'jam_pergantian_baru' => 18,
            'catatan' => 'Kenaikan tarif libur panjang',
        ]);
        $this->assertDatabaseHas('audit_logs', ['activity_type' => 'harga_ubah']);
        $this->assertSame(1, TarifLog::count());

        // 7. Harga transaksi lama TIDAK berubah
        $bookingLama->refresh();
        $this->assertSame(400000, (int) $bookingLama->total);

        // Booking baru memakai tarif baru: 17:00–19:00 (17–18 Pagi–Sore Rp120.000 + 18–19 Malam Rp180.000 = Rp300.000)
        $lusa = now()->addDays(2)->toDateString();
        $this->flushSession();
        $this->actingAs($user)->post(route('booking.simpan'), [
            'nama_pelanggan' => 'Transaksi Baru',
            'no_hp' => '081388889999',
            'lapangan_id' => $lapA->id,
            'tanggal' => $lusa,
            'jam_mulai' => 17,
            'jam_selesai' => 19,
        ])->assertRedirect();

        $bookingBaru = Booking::latest('id')->firstOrFail();
        $this->assertSame(300000, (int) $bookingBaru->total);
        $this->assertSame(7, BookingService::jamBuka());
        $this->assertSame(24, BookingService::jamTutup());
    }
}
