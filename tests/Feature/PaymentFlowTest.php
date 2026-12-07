<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\Pembayaran;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    private function createBooking(): Booking
    {
        $lapangan = Lapangan::create([
            'nama' => 'Lapangan Utama',
            'fasilitas' => 'Vinyl Pro',
            'tarif_per_jam' => 100000,
            'status' => 'aktif',
            'segera_hadir' => false,
        ]);

        return Booking::create([
            'kode' => 'KA-TEST01',
            'lapangan_id' => $lapangan->id,
            'nama_pelanggan' => 'Budi',
            'no_hp' => '08123456789',
            'tanggal' => now()->toDateString(),
            'jam_mulai' => 10,
            'jam_selesai' => 12,
            'total' => 200000,
            'status' => 'menunggu',
        ]);
    }

    public function test_unconfigured_transfer_bank_is_rejected_and_shows_no_fake_account(): void
    {
        $booking = $this->createBooking();

        $page = $this->get(route('status', ['kode' => $booking->kode, 'no_hp' => $booking->no_hp]));
        $page->assertStatus(200)
            ->assertSee('Transfer Bank')
            ->assertSee('QRIS')
            ->assertSee('E-Wallet')
            ->assertSee('Tunai di Kasir')
            ->assertSee('Nomor rekening Bank BCA belum diatur oleh admin');

        Storage::fake('public');

        $response = $this->post(route('status.bukti'), [
            'kode' => $booking->kode,
            'no_hp' => $booking->no_hp,
            'metode' => 'transfer_bank',
            'kanal' => 'bca',
            'jenis' => 'dp',
            'jumlah' => 100000,
            'bukti' => UploadedFile::fake()->image('bukti.jpg'),
        ]);

        $response->assertSessionHasErrors('metode');
        $this->assertDatabaseCount('pembayarans', 0);
    }

    public function test_configured_bank_ewallet_and_qris_accept_payment_proof(): void
    {
        Storage::fake('public');
        $booking = $this->createBooking();

        Setting::set('bank_bca_rekening', '8880001122');
        Setting::set('bank_bca_atas_nama', 'PT Kenji Arena');
        Setting::set('ewallet_dana_nomor', '081122334455');
        Setting::set('ewallet_dana_atas_nama', 'Kenji Arena Official');
        $qrisPath = UploadedFile::fake()->image('qris.png')->store('qris', 'public');
        Setting::set('qris_gambar', $qrisPath);
        Setting::set('qris_nama_merchant', 'Kenji Arena Sport');

        // 1. Transfer Bank BCA (DP 50% = 100.000, walau klien mencoba mengirim jumlah berbeda)
        $this->post(route('status.bukti'), [
            'kode' => $booking->kode,
            'no_hp' => $booking->no_hp,
            'metode' => 'transfer_bank',
            'kanal' => 'bca',
            'jenis' => 'dp',
            'jumlah' => 1000,
            'bukti' => UploadedFile::fake()->image('bca.jpg'),
        ])->assertRedirect();

        // 2. E-Wallet DANA (DP 50% = 100.000)
        $this->post(route('status.bukti'), [
            'kode' => $booking->kode,
            'no_hp' => $booking->no_hp,
            'metode' => 'ewallet',
            'kanal' => 'dana',
            'jenis' => 'dp',
            'bukti' => UploadedFile::fake()->image('dana.jpg'),
        ])->assertRedirect();

        // 3. QRIS (Pelunasan = 200.000)
        $this->post(route('status.bukti'), [
            'kode' => $booking->kode,
            'no_hp' => $booking->no_hp,
            'metode' => 'qris',
            'jenis' => 'lunas',
            'bukti' => UploadedFile::fake()->image('qris-bukti.jpg'),
        ])->assertRedirect();

        $this->assertDatabaseHas('pembayarans', [
            'booking_id' => $booking->id,
            'metode' => 'transfer_bank',
            'kanal' => 'bca',
            'jumlah' => 100000,
        ]);
        $this->assertDatabaseHas('pembayarans', [
            'booking_id' => $booking->id,
            'metode' => 'ewallet',
            'kanal' => 'dana',
            'jumlah' => 100000,
        ]);
        $this->assertDatabaseHas('pembayarans', [
            'booking_id' => $booking->id,
            'metode' => 'qris',
            'kanal' => 'qris',
            'jumlah' => 200000,
        ]);
    }

    public function test_cash_at_cashier_works_without_uploading_proof(): void
    {
        $booking = $this->createBooking();

        $response = $this->post(route('status.bukti'), [
            'kode' => $booking->kode,
            'no_hp' => $booking->no_hp,
            'metode' => 'tunai',
            'jenis' => 'lunas',
            'jumlah' => 200000,
        ]);

        $response->assertRedirect(route('status', ['kode' => $booking->kode, 'no_hp' => $booking->no_hp]))
            ->assertSessionHas('sukses');

        $pembayaran = Pembayaran::first();
        $this->assertNotNull($pembayaran);
        $this->assertSame('tunai', $pembayaran->metode);
        $this->assertSame('kasir', $pembayaran->kanal);
        $this->assertNull($pembayaran->bukti);
        $this->assertSame('menunggu', $pembayaran->status);
    }

    public function test_admin_can_configure_payment_settings_and_view_payment_methods(): void
    {
        Storage::fake('public');

        $admin = User::create([
            'name' => 'Admin Kenji',
            'email' => 'kenji@kenjiarena.test',
            'password' => 'admin12345',
            'role' => 'admin',
        ]);

        $this->actingAs($admin)
            ->put(route('admin.pengaturan.update'), [
                'nama_brand' => 'Kenji Arena',
                'jam_buka' => 8,
                'jam_tutup' => 24,
                'bank_mandiri_rekening' => '144000998877',
                'bank_mandiri_atas_nama' => 'Kenji Arena',
                'ewallet_gopay_nomor' => '085566778899',
                'ewallet_gopay_atas_nama' => 'Kenji Arena',
                'qris_nama_merchant' => 'Kenji Arena Sport',
                'qris_gambar' => UploadedFile::fake()->image('qris.png'),
                'tunai_aktif' => '1',
                'tunai_catatan' => 'Bayar di kasir 15 menit sebelum main.',
            ])
            ->assertRedirect();

        $this->assertSame('144000998877', Setting::get('bank_mandiri_rekening'));
        $this->assertSame('085566778899', Setting::get('ewallet_gopay_nomor'));
        $this->assertSame('1', Setting::get('tunai_aktif'));
        $this->assertNotNull(Setting::get('qris_gambar'));
    }

    public function test_admin_can_configure_banks_and_edit_payment_from_pembayaran_page(): void
    {
        $booking = $this->createBooking();
        $pembayaran = $booking->pembayaran()->create([
            'metode' => 'transfer_bank',
            'kanal' => 'bca',
            'jenis' => 'dp',
            'jumlah' => 50000,
            'status' => 'menunggu',
        ]);

        $admin = User::create([
            'name' => 'Admin Pembayaran',
            'email' => 'pembayaran@kenjiarena.test',
            'password' => 'admin12345',
            'role' => 'admin',
        ]);

        // 1. Halaman pembayaran admin menampilkan form pengaturan bank, 3 tahap aksi, & tombol Edit Pembayaran
        $this->actingAs($admin)
            ->get(route('admin.pembayaran.index'))
            ->assertStatus(200)
            ->assertSee('Rekening Bank')
            ->assertSee('1. Menunggu')
            ->assertSee('2. Konfirmasi')
            ->assertSee('3. Sukses')
            ->assertSee('Edit Pembayaran');

        // 2. Admin menyimpan rekening bank langsung dari halaman pembayaran
        $this->actingAs($admin)
            ->put(route('admin.pembayaran.pengaturan'), [
                'bank_bca_rekening' => '1230004567',
                'bank_bca_atas_nama' => 'Kenji Arena',
                'tunai_aktif' => '1',
            ])
            ->assertRedirect();

        $this->assertSame('1230004567', Setting::get('bank_bca_rekening'));
        $this->assertSame('Kenji Arena', Setting::get('bank_bca_atas_nama'));

        // 3. Admin mengedit data pembayaran (mis. koreksi bank ke BRI, jenis ke lunas, jumlah 200000)
        $this->actingAs($admin)
            ->put(route('admin.pembayaran.update', $pembayaran), [
                'metode' => 'transfer_bank',
                'kanal' => 'bri',
                'jenis' => 'lunas',
                'jumlah' => 200000,
                'catatan' => 'Dikoreksi admin ke BRI pelunasan',
            ])
            ->assertRedirect();

        $pembayaran->refresh();
        $this->assertSame('transfer_bank', $pembayaran->metode);
        $this->assertSame('bri', $pembayaran->kanal);
        $this->assertSame('lunas', $pembayaran->jenis);
        $this->assertSame(200000, $pembayaran->jumlah);
        $this->assertSame('Dikoreksi admin ke BRI pelunasan', $pembayaran->catatan);

        // 4. Admin mengonfirmasi pembayaran -> status booking otomatis berubah dari menunggu menjadi dikonfirmasi
        $this->actingAs($admin)
            ->post(route('admin.pembayaran.verifikasi', $pembayaran), [
                'jenis' => 'lunas',
                'jumlah' => 200000,
            ])
            ->assertRedirect();

        $this->assertSame('diverifikasi', $pembayaran->fresh()->status);
        $this->assertSame('dikonfirmasi', $booking->fresh()->status);

        auth()->logout();
        $this->get(route('status', ['kode' => $booking->kode, 'no_hp' => $booking->no_hp]))
            ->assertOk()
            ->assertSee('dikonfirmasi')
            ->assertSee('Dikonfirmasi');

        $this->actingAs($admin)
            ->get(route('admin.pembayaran.index'))
            ->assertOk()
            ->assertSee('Pembayaran & Booking Sukses');
    }
}
