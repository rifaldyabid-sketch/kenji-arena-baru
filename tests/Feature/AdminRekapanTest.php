<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\Pembayaran;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminRekapanTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_access_rekapan_and_exports(): void
    {
        $pelanggan = User::create([
            'name' => 'Pelanggan Biasa',
            'email' => 'pelanggan.rekap@example.com',
            'phone' => '081211112222',
            'password' => 'Password123!',
            'role' => 'pelanggan',
        ]);

        $urls = [
            route('admin.rekapan.index'),
            route('admin.rekapan.cetak'),
            route('admin.rekapan.pdf'),
            route('admin.rekapan.excel'),
        ];

        foreach ($urls as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        foreach ($urls as $url) {
            $this->actingAs($pelanggan)->get($url)->assertRedirect(route('user.dashboard'));
        }
    }

    public function test_admin_rekapan_filters_financials_and_exports_work(): void
    {
        $admin = User::create([
            'name' => 'Admin Rekapan',
            'email' => 'admin.rekap@kenjiarena.test',
            'phone' => '081200001122',
            'password' => 'admin12345',
            'role' => 'admin',
        ]);

        $arenaA = Lapangan::create(['nama' => 'Lapangan Utama', 'tarif_per_jam' => 100000, 'status' => 'aktif']);
        $arenaB = Lapangan::create(['nama' => 'Lapangan Sintetis B', 'tarif_per_jam' => 150000, 'status' => 'aktif']);

        $tglPeriode = Carbon::create(2026, 5, 10, 9, 0, 0);

        $bSelesai = Booking::create([
            'kode' => 'KA-RKP001',
            'lapangan_id' => $arenaA->id,
            'nama_pelanggan' => 'Andi',
            'no_hp' => '081234560001',
            'tanggal' => '2026-05-12',
            'jam_mulai' => 10,
            'jam_selesai' => 12,
            'total' => 200000,
            'status' => 'selesai',
        ]);
        $bSelesai->forceFill(['created_at' => $tglPeriode, 'updated_at' => $tglPeriode])->save();

        Pembayaran::create([
            'booking_id' => $bSelesai->id,
            'metode' => 'qris',
            'kanal' => 'qris',
            'jenis' => 'lunas',
            'jumlah' => 200000,
            'status' => 'diverifikasi',
            'diverifikasi_oleh' => $admin->id,
            'diverifikasi_at' => $tglPeriode,
        ]);

        $bKonfirmasi = Booking::create([
            'kode' => 'KA-RKP002',
            'lapangan_id' => $arenaB->id,
            'nama_pelanggan' => 'Budi',
            'no_hp' => '081234560002',
            'tanggal' => '2026-05-15',
            'jam_mulai' => 14,
            'jam_selesai' => 16,
            'total' => 300000,
            'status' => 'dikonfirmasi',
        ]);
        $bKonfirmasi->forceFill(['created_at' => $tglPeriode, 'updated_at' => $tglPeriode])->save();

        Pembayaran::create([
            'booking_id' => $bKonfirmasi->id,
            'metode' => 'transfer_bank',
            'kanal' => 'bca',
            'jenis' => 'dp',
            'jumlah' => 150000,
            'status' => 'diverifikasi',
            'diverifikasi_oleh' => $admin->id,
            'diverifikasi_at' => $tglPeriode,
        ]);

        // Booking dibatalkan dengan pembayaran lama: TIDAK boleh dihitung sebagai pendapatan diterima
        $bBatal = Booking::create([
            'kode' => 'KA-RKP003',
            'lapangan_id' => $arenaA->id,
            'nama_pelanggan' => 'Citra',
            'no_hp' => '081234560003',
            'tanggal' => '2026-05-18',
            'jam_mulai' => 18,
            'jam_selesai' => 20,
            'total' => 200000,
            'status' => 'ditolak',
            'catatan_admin' => 'Dibatalkan pelanggan',
        ]);
        $bBatal->forceFill(['created_at' => $tglPeriode, 'updated_at' => $tglPeriode])->save();

        Pembayaran::create([
            'booking_id' => $bBatal->id,
            'metode' => 'qris',
            'kanal' => 'qris',
            'jenis' => 'lunas',
            'jumlah' => 200000,
            'status' => 'diverifikasi',
            'diverifikasi_oleh' => $admin->id,
            'diverifikasi_at' => $tglPeriode,
        ]);

        // Cek halaman rekapan periode Mei 2026
        $this->actingAs($admin)
            ->get(route('admin.rekapan.index', ['bulan' => 5, 'tahun' => 2026]))
            ->assertOk()
            ->assertSee('Laporan Pendapatan')
            ->assertSee('Mei 2026')
            ->assertSee('KA-RKP001')
            ->assertSee('KA-RKP002')
            ->assertSee('KA-RKP003')
            ->assertSee('Rp500.000') // total nilai booking aktif (200k + 300k)
            ->assertSee('Rp350.000') // pembayaran diterima (200k + 150k, batal tidak dihitung)
            ->assertSee('Rp150.000'); // belum lunas (300k - 150k)

        // Cek filter nama arena
        $this->actingAs($admin)
            ->get(route('admin.rekapan.index', ['bulan' => 5, 'tahun' => 2026, 'lapangan_id' => $arenaB->id]))
            ->assertOk()
            ->assertSee('KA-RKP002')
            ->assertDontSee('KA-RKP001');

        // Cek cetak laporan
        $this->actingAs($admin)
            ->get(route('admin.rekapan.cetak', ['bulan' => 5, 'tahun' => 2026]))
            ->assertOk()
            ->assertSee('LAPORAN PENDAPATAN')
            ->assertSee('KA-RKP001');

        // Cek export Excel
        $this->actingAs($admin)
            ->get(route('admin.rekapan.excel', ['bulan' => 5, 'tahun' => 2026]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.ms-excel; charset=UTF-8')
            ->assertSee('KA-RKP001');

        // Cek export PDF
        $pdfRes = $this->actingAs($admin)
            ->get(route('admin.rekapan.pdf', ['bulan' => 5, 'tahun' => 2026]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertStringStartsWith('%PDF-1.4', $pdfRes->getContent());
    }

    public function test_admin_can_reset_rekapan_archive_with_double_confirmation(): void
    {
        $admin = User::create([
            'name' => 'Admin Reset',
            'email' => 'admin.reset@kenjiarena.test',
            'phone' => '081200007788',
            'password' => 'admin12345',
            'role' => 'admin',
        ]);

        $arena = Lapangan::create(['nama' => 'Lapangan Utama', 'tarif_per_jam' => 100000, 'status' => 'aktif']);

        $bMei = Booking::create([
            'kode' => 'KA-RST001',
            'lapangan_id' => $arena->id,
            'nama_pelanggan' => 'Dodi',
            'no_hp' => '081299990001',
            'tanggal' => '2026-05-10',
            'jam_mulai' => 10,
            'jam_selesai' => 11,
            'total' => 100000,
            'status' => 'selesai',
        ]);
        $bMei->forceFill(['created_at' => Carbon::create(2026, 5, 10), 'updated_at' => Carbon::create(2026, 5, 10)])->save();

        $bJuni = Booking::create([
            'kode' => 'KA-RST002',
            'lapangan_id' => $arena->id,
            'nama_pelanggan' => 'Eka',
            'no_hp' => '081299990002',
            'tanggal' => '2026-06-10',
            'jam_mulai' => 10,
            'jam_selesai' => 11,
            'total' => 100000,
            'status' => 'selesai',
        ]);
        $bJuni->forceFill(['created_at' => Carbon::create(2026, 6, 10), 'updated_at' => Carbon::create(2026, 6, 10)])->save();

        // Password salah ditolak
        $this->actingAs($admin)
            ->post(route('admin.rekapan.reset.execute'), [
                'cakupan' => 'periode',
                'bulan' => 5,
                'tahun' => 2026,
                'status' => 'semua',
                'konfirmasi_teks' => 'RESET',
                'password_admin' => 'salah-password',
            ])
            ->assertSessionHasErrors('password_admin');

        $this->assertDatabaseHas('bookings', ['kode' => 'KA-RST001']);

        // Reset periode Mei 2026 berhasil, data Juni 2026 tetap aman
        $this->actingAs($admin)
            ->post(route('admin.rekapan.reset.execute'), [
                'cakupan' => 'periode',
                'bulan' => 5,
                'tahun' => 2026,
                'status' => 'semua',
                'konfirmasi_teks' => 'RESET',
                'password_admin' => 'admin12345',
            ])
            ->assertRedirect(route('admin.rekapan.index'))
            ->assertSessionHas('sukses');

        $this->assertDatabaseMissing('bookings', ['kode' => 'KA-RST001']);
        $this->assertDatabaseHas('bookings', ['kode' => 'KA-RST002']);
    }
}
