<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\Pembayaran;
use App\Models\User;
use App\Services\BookingRecapService;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AutoExpiryBookingTest extends TestCase
{
    use RefreshDatabase;

    private function createLapangan(string $nama = 'Lapangan A'): Lapangan
    {
        return Lapangan::create([
            'nama' => $nama,
            'tarif_per_jam' => 100000,
            'status' => 'aktif',
            'segera_hadir' => false,
        ]);
    }

    private function createPelanggan(string $phone = '081234567890', string $name = 'Pelanggan A'): User
    {
        return User::create([
            'name' => $name,
            'email' => null,
            'phone' => $phone,
            'password' => 'Password123!',
            'role' => 'pelanggan',
        ]);
    }

    public function test_temporary_booking_10_minute_hold_countdown_and_refresh_persistence(): void
    {
        $lapA = $this->createLapangan('Lapangan Utama');
        $user = $this->createPelanggan('081211112222', 'Rafi');
        $besok = now()->addDay()->toDateString();

        // 1. Pelanggan booking Lapangan A
        $res = $this->actingAs($user)->post(route('booking.simpan'), [
            'nama_pelanggan' => 'Rafi',
            'no_hp' => '081211112222',
            'lapangan_id' => $lapA->id,
            'tanggal' => $besok,
            'jam_mulai' => 18,
            'jam_selesai' => 20,
        ]);

        $booking = Booking::firstOrFail();
        $res->assertRedirect(route('status', ['kode' => $booking->kode, 'no_hp' => $booking->no_hp]));

        $this->assertSame('menunggu', $booking->status);
        $this->assertSame('MENUNGGU', $booking->booking_status);
        $this->assertSame('BELUM BAYAR', $booking->payment_status);
        $this->assertNotNull($booking->expires_at);
        $this->assertNull($booking->expired_at);
        $this->assertGreaterThanOrEqual(590, $booking->remainingSeconds());
        $this->assertLessThanOrEqual(600, $booking->remainingSeconds());

        // 2. Jadwal Lapangan A langsung berubah menjadi Booked (dipesan)
        $grid = BookingService::gridSlot($lapA, $besok);
        $this->assertSame('dipesan', $grid[18]);
        $this->assertSame('dipesan', $grid[19]);
        $this->assertSame('tersedia', $grid[20]);

        // 3. Halaman Status menampilkan konfirmasi booking WhatsApp + countdown 10 menit berdasarkan DB
        \App\Models\Setting::set('telepon', '0822-8366-3064');
        $statusPage = $this->actingAs($user)->get(route('status', ['kode' => $booking->kode, 'no_hp' => $booking->no_hp]));
        $statusPage->assertOk()
            ->assertSee('BOOKING BERHASIL DIBUAT!')
            ->assertSee('MENUNGGU KONFIRMASI ADMIN')
            ->assertSee('HUBUNGI ADMIN VIA WHATSAPP')
            ->assertSee('https://wa.me/6282283663064', false)
            ->assertSee('SISA WAKTU PEMBAYARAN')
            ->assertSee($booking->expires_at->toIso8601String(), false)
            ->assertSeeInOrder([
                'id="form-pembayaran"',
                'Nama Pelanggan',
                'SISA WAKTU PEMBAYARAN',
                'HUBUNGI ADMIN VIA WHATSAPP',
                'Cek Kode Booking Lainnya',
            ], false);

        // 4. Waktu berjalan 4 menit -> refresh halaman, countdown TIDAK kembali ke 10 menit (tetap berdasarkan DB)
        $expiresAtOriginal = $booking->expires_at->toIso8601String();
        $this->travel(4)->minutes();

        $afterRefresh = $this->actingAs($user)->get(route('status', ['kode' => $booking->kode, 'no_hp' => $booking->no_hp]));
        $afterRefresh->assertOk()
            ->assertSee($expiresAtOriginal, false);
        $this->assertMatchesRegularExpression('/05:5[0-9]|06:00/', $afterRefresh->getContent());
        $this->assertLessThanOrEqual(365, $booking->fresh()->remainingSeconds());
    }

    public function test_double_booking_prevented_and_field_isolation_preserved(): void
    {
        $lapA = $this->createLapangan('Lapangan A');
        $lapB = $this->createLapangan('Lapangan B');
        $user1 = $this->createPelanggan('081211110001', 'Pemesan 1');
        $user2 = $this->createPelanggan('081211110002', 'Pemesan 2');
        $besok = now()->addDay()->toDateString();

        // Pelanggan 1 mengunci jam 19:00-20:00 di Lapangan A
        $this->actingAs($user1)->post(route('booking.simpan'), [
            'nama_pelanggan' => 'Pemesan 1',
            'no_hp' => '081211110001',
            'lapangan_id' => $lapA->id,
            'tanggal' => $besok,
            'jam_mulai' => 19,
            'jam_selesai' => 20,
        ])->assertRedirect();

        // 10. Pelanggan 2 mencoba jam yang sama di Lapangan A -> ditolak (anti double booking)
        $this->actingAs($user2)->post(route('booking.simpan'), [
            'nama_pelanggan' => 'Pemesan 2',
            'no_hp' => '081211110002',
            'lapangan_id' => $lapA->id,
            'tanggal' => $besok,
            'jam_mulai' => 19,
            'jam_selesai' => 20,
        ])->assertSessionHasErrors('jam_mulai');

        // 11. Booking Lapangan A TIDAK memengaruhi Lapangan B -> Pelanggan 2 bisa memesan jam sama di Lapangan B
        $this->actingAs($user2)->post(route('booking.simpan'), [
            'nama_pelanggan' => 'Pemesan 2',
            'no_hp' => '081211110002',
            'lapangan_id' => $lapB->id,
            'tanggal' => $besok,
            'jam_mulai' => 19,
            'jam_selesai' => 20,
        ])->assertRedirect();

        $this->assertSame('dipesan', BookingService::gridSlot($lapA, $besok)[19]);
        $this->assertSame('dipesan', BookingService::gridSlot($lapB, $besok)[19]);
    }

    public function test_unpaid_booking_expires_after_10_minutes_releases_slot_and_preserves_history(): void
    {
        $lapA = $this->createLapangan('Lapangan Utama');
        $lapB = $this->createLapangan('Lapangan 2');
        $user1 = $this->createPelanggan('081311110001', 'Budi Telat');
        $user2 = $this->createPelanggan('081311110002', 'Siti Pengganti');
        $besok = now()->addDay()->toDateString();

        $this->actingAs($user1)->post(route('booking.simpan'), [
            'nama_pelanggan' => 'Budi Telat',
            'no_hp' => '081311110001',
            'lapangan_id' => $lapA->id,
            'tanggal' => $besok,
            'jam_mulai' => 15,
            'jam_selesai' => 16,
        ])->assertRedirect();

        $booking = Booking::firstOrFail();

        // 5. Pelanggan tidak membayar selama 10+ menit
        $this->travel(11)->minutes();

        // 6. Scheduler command berjalan (dan idempoten jika dipanggil lagi)
        $this->artisan('booking:expire-pending')->assertExitCode(0);
        $this->assertSame(0, BookingService::expirePendingBookings());

        $booking->refresh();
        $this->assertSame('expired', $booking->status);
        $this->assertSame('EXPIRED', $booking->booking_status);
        $this->assertSame('DIBATALKAN', $booking->payment_status);
        $this->assertNotNull($booking->expired_at);

        // 12. Riwayat booking kedaluwarsa tetap tersimpan & tercatat di Audit Log + tidak dihitung pendapatan
        $this->assertDatabaseHas('bookings', [
            'id' => $booking->id,
            'kode' => $booking->kode,
            'status' => 'expired',
        ]);
        $this->assertDatabaseHas('audit_logs', ['activity_type' => 'booking_expired']);

        $summary = BookingRecapService::summarize(Booking::with('pembayaran')->get());
        $this->assertSame(0, $summary['keuangan']['pembayaran_diterima']);
        $this->assertSame(1, $summary['ringkasan']['dibatalkan']);

        // Status page menampilkan pesan kedaluwarsa + tombol Booking Ulang & menyembunyikan form bayar
        $this->flushSession();
        $this->get(route('status', ['kode' => $booking->kode, 'no_hp' => $booking->no_hp]))
            ->assertOk()
            ->assertSee('Maaf, waktu pembayaran Anda telah habis.')
            ->assertSee('Booking Ulang');

        // Percobaan upload bukti setelah expired ditolak backend
        \App\Models\Setting::set('bank_bca_rekening', '1234567890');
        \App\Models\Setting::set('bank_bca_atas_nama', 'Kenji Arena');
        Storage::fake('public');
        $this->actingAs($user1)->post(route('status.bukti'), [
            'kode' => $booking->kode,
            'no_hp' => $booking->no_hp,
            'metode' => 'transfer_bank',
            'kanal' => 'bca',
            'jenis' => 'lunas',
            'bukti' => UploadedFile::fake()->image('telat.png', 100, 100),
        ])->assertSessionHasErrors('bukti');

        // 7 & 8. Jadwal kembali tersedia & pelanggan lain dapat memesan slot tersebut
        $this->assertSame('tersedia', BookingService::gridSlot($lapA, $besok)[15]);
        $this->flushSession();
        $this->actingAs($user2)->post(route('booking.simpan'), [
            'nama_pelanggan' => 'Siti Pengganti',
            'no_hp' => '081311110002',
            'lapangan_id' => $lapA->id,
            'tanggal' => $besok,
            'jam_mulai' => 15,
            'jam_selesai' => 16,
        ])->assertRedirect();

        $this->assertSame(2, Booking::count());
        $this->assertSame('dipesan', BookingService::gridSlot($lapA, $besok)[15]);

        // Cek isolasi Dashboard Admin Utama vs Admin 1 vs Admin 2 untuk riwayat kedaluwarsa
        $superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'super.exp@kenjiarena.test',
            'password' => 'Password123!',
            'role' => User::ROLE_SUPER_ADMIN,
        ]);
        $admin1 = User::create([
            'name' => 'Admin 1',
            'email' => 'adm1.exp@kenjiarena.test',
            'password' => 'Password123!',
            'role' => User::ROLE_ADMIN_1,
            'lapangan_id' => $lapA->id,
        ]);
        $admin2 = User::create([
            'name' => 'Admin 2',
            'email' => 'adm2.exp@kenjiarena.test',
            'password' => 'Password123!',
            'role' => User::ROLE_ADMIN_2,
            'lapangan_id' => $lapB->id,
        ]);

        $this->flushSession();
        $this->actingAs($superAdmin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Riwayat Booking Kedaluwarsa')
            ->assertSee($booking->kode);

        $this->flushSession();
        $this->actingAs($admin1)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee($booking->kode);

        $this->flushSession();
        $this->actingAs($admin2)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee($booking->kode);
    }

    public function test_paid_or_verifying_booking_is_never_expired_after_10_minutes(): void
    {
        Storage::fake('public');
        $lap = $this->createLapangan('Lapangan Utama');
        \App\Models\Setting::set('bank_bca_rekening', '1234567890');
        \App\Models\Setting::set('bank_bca_atas_nama', 'Kenji Arena');

        $userPaid = $this->createPelanggan('081411110001', 'Bayar Tepat Waktu');
        $userPending = $this->createPelanggan('081411110002', 'Menunggu Verifikasi');
        $besok = now()->addDay()->toDateString();

        // Booking 1: dibayar sebelum 10 menit
        $this->actingAs($userPaid)->post(route('booking.simpan'), [
            'nama_pelanggan' => 'Bayar Tepat Waktu',
            'no_hp' => '081411110001',
            'lapangan_id' => $lap->id,
            'tanggal' => $besok,
            'jam_mulai' => 10,
            'jam_selesai' => 11,
        ])->assertRedirect();

        $bPaid = Booking::where('no_hp', '081411110001')->firstOrFail();

        $this->actingAs($userPaid)->post(route('status.bukti'), [
            'kode' => $bPaid->kode,
            'no_hp' => $bPaid->no_hp,
            'metode' => 'transfer_bank',
            'kanal' => 'bca',
            'jenis' => 'dp',
            'bukti' => UploadedFile::fake()->image('dp-ok.png', 120, 120),
        ])->assertRedirect()->assertSessionHasNoErrors();

        // Booking 2: punya pembayaran berstatus 'menunggu' verifikasi admin
        $bPending = Booking::create([
            'kode' => 'KA-VERIFY1',
            'lapangan_id' => $lap->id,
            'nama_pelanggan' => 'Menunggu Verifikasi',
            'no_hp' => '081411110002',
            'tanggal' => $besok,
            'jam_mulai' => 12,
            'jam_selesai' => 13,
            'total' => 100000,
            'status' => 'menunggu',
        ]);
        Pembayaran::create([
            'booking_id' => $bPending->id,
            'metode' => 'transfer_bank',
            'kanal' => 'bca',
            'jenis' => 'lunas',
            'jumlah' => 100000,
            'status' => 'menunggu',
        ]);

        // 9. Lewati 15 menit dan jalankan expiry command -> keduanya TIDAK boleh kedaluwarsa atau lepas
        $this->travel(15)->minutes();
        $this->artisan('booking:expire-pending')->assertExitCode(0);

        $bPaid->refresh();
        $bPending->refresh();

        $this->assertSame('dikonfirmasi', $bPaid->status);
        $this->assertSame('BOOKED', $bPaid->booking_status);
        $this->assertNull($bPaid->expired_at);

        $this->assertSame('menunggu', $bPending->status);
        $this->assertNull($bPending->expired_at);

        $grid = BookingService::gridSlot($lap, $besok);
        $this->assertSame('dipesan', $grid[10]);
        $this->assertSame('dipesan', $grid[12]);
    }
}
