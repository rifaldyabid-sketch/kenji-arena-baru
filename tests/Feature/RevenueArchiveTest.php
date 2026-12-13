<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\Pembayaran;
use App\Models\RevenueArchive;
use App\Models\User;
use App\Services\RevenueArchiveService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RevenueArchiveTest extends TestCase
{
    use RefreshDatabase;

    private function seedActorsAndFields(): array
    {
        $lap1 = Lapangan::create([
            'nama' => 'Lapangan Utama – Kenji Arena',
            'tarif_per_jam' => 100000,
            'tarif_malam' => 150000,
            'jam_pergantian_tarif' => 17,
            'status' => 'aktif',
        ]);

        $lap2 = Lapangan::create([
            'nama' => 'Lapangan 2',
            'tarif_per_jam' => 100000,
            'tarif_malam' => 150000,
            'jam_pergantian_tarif' => 17,
            'status' => 'aktif',
        ]);

        $superAdmin = User::create([
            'name' => 'Super Admin',
            'email' => 'super@kenjiarena.test',
            'phone' => '081200000001',
            'password' => 'Password123!',
            'role' => User::ROLE_SUPER_ADMIN,
            'is_active' => true,
        ]);

        $admin1 = User::create([
            'name' => 'Admin Lapangan 1',
            'email' => 'admin1@kenjiarena.test',
            'phone' => '081200000002',
            'password' => 'Password123!',
            'role' => User::ROLE_ADMIN_1,
            'lapangan_id' => $lap1->id,
            'is_active' => true,
        ]);

        $admin2 = User::create([
            'name' => 'Admin Lapangan 2',
            'email' => 'admin2@kenjiarena.test',
            'phone' => '081200000003',
            'password' => 'Password123!',
            'role' => User::ROLE_ADMIN_2,
            'lapangan_id' => $lap2->id,
            'is_active' => true,
        ]);

        return [$lap1, $lap2, $superAdmin, $admin1, $admin2];
    }

    private function createBookingWithPayment(
        Lapangan $lapangan,
        string $kode,
        string $status,
        int $total,
        Carbon $createdAt,
        ?array $payment = null
    ): Booking {
        $booking = new Booking([
            'kode' => $kode,
            'lapangan_id' => $lapangan->id,
            'nama_pelanggan' => 'Pelanggan '.$kode,
            'no_hp' => '081234567890',
            'tanggal' => $createdAt->toDateString(),
            'jam_mulai' => 10,
            'jam_selesai' => 12,
            'total' => $total,
            'status' => $status,
        ]);
        $booking->created_at = $createdAt;
        $booking->updated_at = $createdAt;
        $booking->save();

        if ($payment !== null) {
            Pembayaran::create(array_merge([
                'booking_id' => $booking->id,
                'metode' => 'qris',
                'jenis' => 'lunas',
                'jumlah' => $total,
                'status' => 'diverifikasi',
                'diverifikasi_at' => $createdAt,
            ], $payment));
        }

        return $booking;
    }

    public function test_archives_separate_revenue_per_field_exclude_cancelled_and_prevent_duplicates(): void
    {
        [$lap1, $lap2, $superAdmin] = $this->seedActorsAndFields();

        $dec2026 = Carbon::create(2026, 12, 10, 14, 0, 0);

        // Lapangan 1: 1 Lunas (Rp200.000), 1 DP (Rp50.000 dari Rp200.000), 1 Dibatalkan (Rp300.000 -> tidak boleh masuk pendapatan)
        $this->createBookingWithPayment($lap1, 'KA-L1-LUNAS', 'selesai', 200000, $dec2026, [
            'jenis' => 'lunas',
            'jumlah' => 200000,
            'status' => 'diverifikasi',
        ]);
        $this->createBookingWithPayment($lap1, 'KA-L1-DP', 'dikonfirmasi', 200000, $dec2026, [
            'jenis' => 'dp',
            'jumlah' => 50000,
            'status' => 'diverifikasi',
        ]);
        $this->createBookingWithPayment($lap1, 'KA-L1-BATAL', 'dibatalkan', 300000, $dec2026, [
            'jenis' => 'lunas',
            'jumlah' => 300000,
            'status' => 'diverifikasi',
        ]);

        // Lapangan 2: 1 Lunas (Rp150.000), 1 Menunggu (Rp100.000 belum bayar)
        $this->createBookingWithPayment($lap2, 'KA-L2-LUNAS', 'dikonfirmasi', 150000, $dec2026, [
            'jenis' => 'lunas',
            'jumlah' => 150000,
            'status' => 'diverifikasi',
        ]);
        $this->createBookingWithPayment($lap2, 'KA-L2-WAIT', 'menunggu', 100000, $dec2026);

        // Arsipkan Lapangan 1 & Lapangan 2 melalui endpoint Admin
        $this->actingAs($superAdmin)->post(route('admin.arsip.store'), [
            'lapangan_id' => $lap1->id,
            'tahun' => 2026,
            'bulan' => 12,
        ])->assertRedirect();

        $this->actingAs($superAdmin)->post(route('admin.arsip.store'), [
            'lapangan_id' => $lap2->id,
            'tahun' => 2026,
            'bulan' => 12,
        ])->assertRedirect();

        // Cegah duplikasi: kirim ulang periode & lapangan yang sama
        $this->actingAs($superAdmin)->post(route('admin.arsip.store'), [
            'lapangan_id' => $lap1->id,
            'tahun' => 2026,
            'bulan' => 12,
        ])->assertRedirect();

        $this->assertSame(1, RevenueArchive::where('lapangan_id', $lap1->id)->where('tahun', 2026)->where('bulan', 12)->count());
        $this->assertSame(1, RevenueArchive::where('lapangan_id', $lap2->id)->where('tahun', 2026)->where('bulan', 12)->count());

        $arsip1 = RevenueArchive::where('lapangan_id', $lap1->id)->firstOrFail();
        $arsip2 = RevenueArchive::where('lapangan_id', $lap2->id)->firstOrFail();

        // Verifikasi Lapangan 1 tidak tercampur Lapangan 2 dan transaksi batal tidak dihitung
        $this->assertSame(3, $arsip1->total_booking);
        $this->assertSame(2, $arsip1->booking_berhasil);
        $this->assertSame(0, $arsip1->booking_menunggu);
        $this->assertSame(1, $arsip1->booking_dibatalkan);
        $this->assertSame(400000, $arsip1->total_nilai_booking);
        $this->assertSame(250000, $arsip1->total_pembayaran_diterima);
        $this->assertSame(50000, $arsip1->total_pembayaran_dp);
        $this->assertSame(200000, $arsip1->total_pembayaran_lunas);
        $this->assertSame(150000, $arsip1->sisa_tagihan);

        // Verifikasi Lapangan 2 terpisah sempurna
        $this->assertSame(2, $arsip2->total_booking);
        $this->assertSame(1, $arsip2->booking_berhasil);
        $this->assertSame(1, $arsip2->booking_menunggu);
        $this->assertSame(0, $arsip2->booking_dibatalkan);
        $this->assertSame(250000, $arsip2->total_nilai_booking);
        $this->assertSame(150000, $arsip2->total_pembayaran_diterima);
        $this->assertSame(0, $arsip2->total_pembayaran_dp);
        $this->assertSame(150000, $arsip2->total_pembayaran_lunas);
        $this->assertSame(100000, $arsip2->sisa_tagihan);

        // Sahkan arsip Lapangan 1 -> terkunci & tidak berubah meskipun ada booking baru di bulan berikutnya
        $this->actingAs($superAdmin)->post(route('admin.arsip.finalize', $arsip1))->assertRedirect();
        $this->assertTrue($arsip1->fresh()->isLocked());

        $this->createBookingWithPayment($lap1, 'KA-L1-JAN27', 'selesai', 500000, Carbon::create(2027, 1, 5, 10, 0, 0), [
            'jenis' => 'lunas',
            'jumlah' => 500000,
            'status' => 'diverifikasi',
        ]);

        // Refresh pada arsip yang sudah disahkan ditolak
        $this->actingAs($superAdmin)->post(route('admin.arsip.refresh', $arsip1))
            ->assertSessionHas('error');

        $this->assertSame(250000, $arsip1->fresh()->total_pembayaran_diterima);
    }

    public function test_three_admin_rbac_and_exports_and_auto_archive_command(): void
    {
        [$lap1, $lap2, $superAdmin, $admin1, $admin2] = $this->seedActorsAndFields();

        $nov2026 = Carbon::create(2026, 11, 15, 19, 0, 0);
        $this->createBookingWithPayment($lap1, 'KA-NOV-L1', 'selesai', 300000, $nov2026, [
            'jenis' => 'lunas',
            'jumlah' => 300000,
            'status' => 'diverifikasi',
        ]);
        $this->createBookingWithPayment($lap2, 'KA-NOV-L2', 'selesai', 150000, $nov2026, [
            'jenis' => 'lunas',
            'jumlah' => 150000,
            'status' => 'diverifikasi',
        ]);

        // Uji command pengarsipan otomatis untuk periode November 2026
        $this->artisan('laporan:archive-monthly', ['--tahun' => 2026, '--bulan' => 11])
            ->assertExitCode(0);

        $arsip1 = RevenueArchive::where('lapangan_id', $lap1->id)->where('tahun', 2026)->where('bulan', 11)->firstOrFail();
        $arsip2 = RevenueArchive::where('lapangan_id', $lap2->id)->where('tahun', 2026)->where('bulan', 11)->firstOrFail();
        $this->assertTrue($arsip1->is_auto);
        $this->assertTrue($arsip2->is_auto);

        // Super Admin dapat melihat keduanya
        $this->actingAs($superAdmin)->get(route('admin.arsip.index', ['lapangan_id' => $lap1->id]))->assertOk()->assertSee('November 2026');
        $this->actingAs($superAdmin)->get(route('admin.arsip.index', ['lapangan_id' => $lap2->id]))->assertOk()->assertSee('November 2026');
        $this->actingAs($superAdmin)->get(route('admin.arsip.show', $arsip1))->assertOk()->assertSee('KA-NOV-L1');
        $this->actingAs($superAdmin)->get(route('admin.arsip.show', $arsip2))->assertOk()->assertSee('KA-NOV-L2');

        // Admin 1 hanya dapat melihat & mengunduh Lapangan 1, ditolak 403 untuk Lapangan 2
        $this->actingAs($admin1)->get(route('admin.arsip.index'))->assertOk()->assertSee($lap1->nama);
        $this->actingAs($admin1)->get(route('admin.arsip.show', $arsip1))->assertOk()->assertSee('KA-NOV-L1');
        $this->actingAs($admin1)->get(route('admin.arsip.index', ['lapangan_id' => $lap2->id]))->assertForbidden();
        $this->actingAs($admin1)->get(route('admin.arsip.show', $arsip2))->assertForbidden();
        $this->actingAs($admin1)->get(route('admin.arsip.pdf', $arsip2))->assertForbidden();
        $this->actingAs($admin1)->get(route('admin.arsip.excel', $arsip2))->assertForbidden();

        // Admin 2 hanya dapat melihat & mengunduh Lapangan 2, ditolak 403 untuk Lapangan 1
        $this->actingAs($admin2)->get(route('admin.arsip.index'))->assertOk()->assertSee($lap2->nama);
        $this->actingAs($admin2)->get(route('admin.arsip.show', $arsip2))->assertOk()->assertSee('KA-NOV-L2');
        $this->actingAs($admin2)->get(route('admin.arsip.index', ['lapangan_id' => $lap1->id]))->assertForbidden();
        $this->actingAs($admin2)->get(route('admin.arsip.show', $arsip1))->assertForbidden();
        $this->actingAs($admin2)->get(route('admin.arsip.pdf', $arsip1))->assertForbidden();
        $this->actingAs($admin2)->get(route('admin.arsip.excel', $arsip1))->assertForbidden();

        // Uji Export PDF, Excel, Cetak, dan Download Periode
        $pdfRes = $this->actingAs($admin1)->get(route('admin.arsip.pdf', $arsip1));
        $pdfRes->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', $pdfRes->getContent());

        $xlsRes = $this->actingAs($admin1)->get(route('admin.arsip.excel', $arsip1));
        $xlsRes->assertOk()->assertSee('KA-NOV-L1')->assertSee('300000');

        $this->actingAs($admin1)->get(route('admin.arsip.cetak', $arsip1))
            ->assertOk()
            ->assertSee('KA-NOV-L1')
            ->assertSee('ARSIP LAPORAN PENDAPATAN');

        $periodPdf = $this->actingAs($superAdmin)->get(route('admin.arsip.download-period', [
            'lapangan_id' => $lap1->id,
            'tahun' => 2026,
            'format' => 'pdf',
        ]));
        $periodPdf->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }
}
