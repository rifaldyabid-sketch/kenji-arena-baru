<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\Pembayaran;
use App\Models\PembayaranStatusLog;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TransactionSecurityTest extends TestCase
{
    use RefreshDatabase;

    private function createLapangan(array $overrides = []): Lapangan
    {
        return Lapangan::create(array_merge([
            'nama' => 'Lapangan Utama',
            'fasilitas' => 'Vinyl Pro',
            'tarif_per_jam' => 100000,
            'status' => 'aktif',
            'segera_hadir' => false,
        ], $overrides));
    }

    public function test_prevents_price_manipulation_and_double_booking(): void
    {
        $lapangan = $this->createLapangan(['tarif_per_jam' => 125000]);
        $lapanganNonAktif = $this->createLapangan(['nama' => 'Lapangan Tutup', 'status' => 'nonaktif']);
        $user = User::create([
            'name' => 'Pelanggan Aman',
            'email' => 'aman@example.com',
            'phone' => '081234560001',
            'password' => 'Password123!',
            'role' => 'pelanggan',
        ]);

        $tanggal = now()->addDay()->toDateString();

        // 1. Manipulasi harga (klien mengirim total=1000) tetap dihitung server 2 jam x 125.000 = 250.000
        $this->actingAs($user)
            ->post(route('booking.simpan'), [
                'nama_pelanggan' => 'Pelanggan Aman',
                'no_hp' => '081234560001',
                'lapangan_id' => $lapangan->id,
                'tanggal' => $tanggal,
                'jam_mulai' => 10,
                'jam_selesai' => 12,
                'total' => 1000,
                'tarif_per_jam' => 500,
            ])
            ->assertRedirect();

        $booking = Booking::firstOrFail();
        $this->assertSame(250000, (int) $booking->total);

        // 2. Lapangan nonaktif ditolak walau klien memanipulasi lapangan_id
        $this->actingAs($user)
            ->post(route('booking.simpan'), [
                'nama_pelanggan' => 'Pelanggan Aman',
                'no_hp' => '081234560001',
                'lapangan_id' => $lapanganNonAktif->id,
                'tanggal' => $tanggal,
                'jam_mulai' => 14,
                'jam_selesai' => 15,
            ])
            ->assertSessionHasErrors('lapangan_id');

        // 3. Jadwal sama atau bertabrakan (11:00-13:00 bentrok dengan 10:00-12:00) ditolak
        $this->actingAs($user)
            ->post(route('booking.simpan'), [
                'nama_pelanggan' => 'Pelanggan Lain',
                'no_hp' => '081234560002',
                'lapangan_id' => $lapangan->id,
                'tanggal' => $tanggal,
                'jam_mulai' => 11,
                'jam_selesai' => 13,
            ])
            ->assertSessionHasErrors('jam_mulai');

        $this->assertDatabaseCount('bookings', 1);
    }

    public function test_validates_proof_prevents_double_payment_and_logs_status_history(): void
    {
        Storage::fake('public');
        $lapangan = $this->createLapangan(['tarif_per_jam' => 100000]);

        Setting::set('bank_bca_rekening', '1122334455');
        Setting::set('bank_bca_atas_nama', 'Kenji Arena');

        $booking = Booking::create([
            'kode' => 'KA-SEC001',
            'lapangan_id' => $lapangan->id,
            'nama_pelanggan' => 'Rudi',
            'no_hp' => '081299998888',
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => 10,
            'jam_selesai' => 12,
            'total' => 200000,
            'status' => 'menunggu',
        ]);

        // 1. Validasi bukti transfer: file palsu (.jpg tapi berisi teks biasa) ditolak
        $fakeScript = UploadedFile::fake()->createWithContent('palsu.jpg', 'bukan gambar asli');
        $this->post(route('status.bukti'), [
            'kode' => $booking->kode,
            'no_hp' => $booking->no_hp,
            'metode' => 'transfer_bank',
            'kanal' => 'bca',
            'jenis' => 'dp',
            'bukti' => $fakeScript,
        ])->assertSessionHasErrors('bukti');

        $this->assertDatabaseCount('pembayarans', 0);

        // 2. Pembayaran DP sah (50% = 100.000) -> tercatat + status log dibuat
        $buktiDp = UploadedFile::fake()->image('dp-valid.jpg', 200, 200);
        $this->post(route('status.bukti'), [
            'kode' => $booking->kode,
            'no_hp' => $booking->no_hp,
            'metode' => 'transfer_bank',
            'kanal' => 'bca',
            'jenis' => 'dp',
            'jumlah' => 500, // manipulasi nominal klien diabaikan
            'bukti' => $buktiDp,
        ])->assertRedirect();

        $pembayaranDp = Pembayaran::firstOrFail();
        $this->assertSame(100000, (int) $pembayaranDp->jumlah);
        $this->assertSame('dp', $pembayaranDp->jenis);
        $this->assertNotNull($pembayaranDp->bukti_hash);
        $this->assertDatabaseHas('pembayaran_status_logs', [
            'pembayaran_id' => $pembayaranDp->id,
            'status_lama' => null,
            'status_baru' => 'diverifikasi',
        ]);

        // 3. Mencegah pemakaian ulang file bukti transfer identik (duplikat SHA-256)
        $booking2 = Booking::create([
            'kode' => 'KA-SEC002',
            'lapangan_id' => $lapangan->id,
            'nama_pelanggan' => 'Rudi 2',
            'no_hp' => '081299998888',
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => 14,
            'jam_selesai' => 15,
            'total' => 100000,
            'status' => 'menunggu',
        ]);

        $this->post(route('status.bukti'), [
            'kode' => $booking2->kode,
            'no_hp' => $booking2->no_hp,
            'metode' => 'transfer_bank',
            'kanal' => 'bca',
            'jenis' => 'lunas',
            'bukti' => UploadedFile::fake()->createWithContent(
                'salinan-dp.jpg',
                Storage::disk('public')->get($pembayaranDp->bukti)
            ),
        ])->assertSessionHasErrors('bukti');

        // 4. Pelunasan sisa 100.000 dengan bukti berbeda -> lunas
        $this->post(route('status.bukti'), [
            'kode' => $booking->kode,
            'no_hp' => $booking->no_hp,
            'metode' => 'transfer_bank',
            'kanal' => 'bca',
            'jenis' => 'lunas',
            'bukti' => UploadedFile::fake()->image('pelunasan-valid.png', 240, 240),
        ])->assertRedirect();

        $this->assertSame('lunas', $booking->fresh()->statusBayar());

        // 5. Mencegah pembayaran ganda setelah LUNAS
        $this->post(route('status.bukti'), [
            'kode' => $booking->kode,
            'no_hp' => $booking->no_hp,
            'metode' => 'transfer_bank',
            'kanal' => 'bca',
            'jenis' => 'lunas',
            'bukti' => UploadedFile::fake()->image('ganda.png', 300, 300),
        ])->assertSessionHasErrors('bukti');

        $this->assertSame(2, $booking->pembayaran()->count());

        // 6. Admin membatalkan booking -> tercatat di riwayat perubahan status pembayaran
        $admin = User::create([
            'name' => 'Admin Audit',
            'email' => 'audit@kenjiarena.test',
            'password' => 'admin12345',
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.pemesanan.batalkan', $booking))
            ->assertRedirect();

        $this->assertDatabaseHas('pembayaran_status_logs', [
            'pembayaran_id' => $pembayaranDp->id,
            'status_lama' => 'diverifikasi',
            'status_baru' => 'ditolak',
            'diubah_oleh' => $admin->id,
            'peran_pengubah' => 'admin',
        ]);

        $this->assertGreaterThanOrEqual(4, PembayaranStatusLog::count());

        // Riwayat perubahan status tampil di halaman Admin & Pelanggan
        $this->actingAs($admin)
            ->get(route('admin.pemesanan.index', ['lapangan_id' => $lapangan->id]))
            ->assertOk()
            ->assertSee('Riwayat status');

        auth()->logout();
        $this->get(route('status', ['kode' => $booking->kode, 'no_hp' => $booking->no_hp]))
            ->assertOk()
            ->assertSee('Riwayat Perubahan Status Pembayaran');
    }
}
