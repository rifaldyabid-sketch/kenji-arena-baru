<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Langganan;
use App\Models\Lapangan;
use App\Models\Member;
use App\Models\User;
use App\Services\BookingService;
use App\Services\MemberService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class MemberMembershipTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        MemberService::resetSyncFlag();
    }

    public function test_member_one_month_locks_schedule_and_prevents_conflicts(): void
    {
        $lapangan = Lapangan::create(['nama' => 'Lapangan Utama', 'tarif_per_jam' => 100000, 'status' => 'aktif']);

        $mulai = now()->addDay()->startOfDay();
        $hari = $mulai->dayOfWeek;

        $langganan = MemberService::ajukan([
            'nama_pelanggan' => 'Member Satu',
            'no_hp' => '081234560011',
            'lapangan_id' => $lapangan->id,
            'hari' => $hari,
            'jam_mulai' => 19,
            'jam_selesai' => 21,
            'tanggal_mulai' => $mulai->toDateString(),
        ]);

        // Masa aktif 1 bulan tersimpan akurat
        $this->assertSame($mulai->toDateString(), $langganan->mulai->toDateString());
        $this->assertSame($mulai->copy()->addMonth()->subDay()->toDateString(), $langganan->berakhir->toDateString());
        $this->assertSame('aktif', $langganan->status);
        $this->assertSame('aktif', $langganan->member->status);

        // Jadwal terkunci terhadap pemesanan lain
        $this->assertTrue(BookingService::bentrok($lapangan->id, $mulai->toDateString(), 19, 21));

        // Member kedua tidak dapat mengambil jadwal yang bertabrakan
        $this->expectException(ValidationException::class);
        MemberService::ajukan([
            'nama_pelanggan' => 'Member Dua',
            'no_hp' => '081234560022',
            'lapangan_id' => $lapangan->id,
            'hari' => $hari,
            'jam_mulai' => 20,
            'jam_selesai' => 22,
            'tanggal_mulai' => $mulai->toDateString(),
        ]);
    }

    public function test_expired_membership_becomes_inactive_frees_schedule_and_keeps_history(): void
    {
        $lapangan = Lapangan::create(['nama' => 'Lapangan Utama', 'tarif_per_jam' => 100000, 'status' => 'aktif']);
        $member = Member::create([
            'nama' => 'Member Lama',
            'no_hp' => '081234560033',
            'status' => 'aktif',
            'saldo_deposit' => 50000,
        ]);

        $mulai = now()->subMonth()->subDays(5)->toDateString();
        $berakhir = now()->subDays(2)->toDateString();

        $lg = Langganan::create([
            'kode' => 'LG-EXP001',
            'member_id' => $member->id,
            'lapangan_id' => $lapangan->id,
            'hari' => now()->dayOfWeek,
            'jam_mulai' => 18,
            'jam_selesai' => 20,
            'mulai' => $mulai,
            'berakhir' => $berakhir,
            'total' => 800000,
            'status' => 'aktif',
        ]);

        // Sesi lampau & sesi sisa yang belum lewat
        $sesiLampau = Booking::create([
            'kode' => 'KA-EXP001',
            'lapangan_id' => $lapangan->id,
            'member_id' => $member->id,
            'langganan_id' => $lg->id,
            'nama_pelanggan' => $member->nama,
            'no_hp' => $member->no_hp,
            'tanggal' => now()->subDays(5)->toDateString(),
            'jam_mulai' => 18,
            'jam_selesai' => 20,
            'total' => 200000,
            'status' => 'dikonfirmasi',
        ]);

        $tanggalMendatang = now()->addDays(2)->toDateString();
        Booking::create([
            'kode' => 'KA-EXP002',
            'lapangan_id' => $lapangan->id,
            'member_id' => $member->id,
            'langganan_id' => $lg->id,
            'nama_pelanggan' => $member->nama,
            'no_hp' => $member->no_hp,
            'tanggal' => $tanggalMendatang,
            'jam_mulai' => 18,
            'jam_selesai' => 20,
            'total' => 200000,
            'status' => 'dikonfirmasi',
        ]);

        // Jalankan command scheduler pengecekan masa aktif
        $this->artisan('member:sync-expiry')->assertSuccessful();

        // Status member & langganan otomatis Tidak Aktif, riwayat TIDAK dihapus
        $this->assertSame('nonaktif', $member->fresh()->status);
        $this->assertSame('dibatalkan', $lg->fresh()->status);
        $this->assertSame('selesai', $sesiLampau->fresh()->status);
        $this->assertDatabaseHas('members', ['id' => $member->id, 'saldo_deposit' => 50000]);
        $this->assertDatabaseHas('langganan', ['id' => $lg->id]);

        // Jadwal mendatang otomatis kembali Tersedia
        $this->assertFalse(BookingService::bentrok($lapangan->id, $tanggalMendatang, 18, 20));
    }

    public function test_admin_can_change_schedule_and_reactivate_inactive_member(): void
    {
        $admin = User::create([
            'name' => 'Admin Member',
            'email' => 'admin.member@kenjiarena.test',
            'phone' => '081200005566',
            'password' => 'admin12345',
            'role' => 'admin',
        ]);

        $lapangan = Lapangan::create(['nama' => 'Lapangan Utama', 'tarif_per_jam' => 100000, 'status' => 'aktif']);
        $mulai = now()->addDay()->startOfDay();

        $lg = MemberService::ajukan([
            'nama_pelanggan' => 'Member Ubah',
            'no_hp' => '081234560044',
            'lapangan_id' => $lapangan->id,
            'hari' => $mulai->dayOfWeek,
            'jam_mulai' => 10,
            'jam_selesai' => 12,
            'tanggal_mulai' => $mulai->toDateString(),
        ]);

        // Admin mengubah jam dari 10-12 ke 15-17
        $this->actingAs($admin)
            ->put(route('admin.langganan.ubah', $lg), [
                'lapangan_id' => $lapangan->id,
                'hari' => $mulai->dayOfWeek,
                'jam_mulai' => 15,
                'jam_selesai' => 17,
            ])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $this->assertSame(15, $lg->fresh()->jam_mulai);
        $this->assertFalse(BookingService::bentrok($lapangan->id, $mulai->toDateString(), 10, 12));
        $this->assertTrue(BookingService::bentrok($lapangan->id, $mulai->toDateString(), 15, 17));

        // Nonaktifkan lalu aktifkan kembali untuk 1 bulan baru
        MemberService::batalkan($lg->fresh());
        $this->assertSame('nonaktif', $lg->member->fresh()->status);

        $this->actingAs($admin)
            ->post(route('admin.langganan.aktifkan', $lg), [
                'lapangan_id' => $lapangan->id,
                'hari' => $mulai->dayOfWeek,
                'jam_mulai' => 16,
                'jam_selesai' => 18,
                'tanggal_mulai' => $mulai->toDateString(),
            ])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $this->assertSame('aktif', $lg->member->fresh()->status);
        $this->assertSame(2, Langganan::where('member_id', $lg->member_id)->count());
        $this->assertTrue(BookingService::bentrok($lapangan->id, $mulai->toDateString(), 16, 18));
    }

    public function test_confirmed_member_payment_locks_all_monthly_slots_as_tidak_tersedia(): void
    {
        $admin = User::create([
            'name' => 'Admin Konfirmasi Member',
            'email' => 'admin.memkonf@kenjiarena.test',
            'phone' => '081200008899',
            'password' => 'admin12345',
            'role' => 'admin',
        ]);

        $lapangan = Lapangan::create(['nama' => 'Lapangan Utama', 'tarif_per_jam' => 100000, 'status' => 'aktif']);
        $mulai = now()->addDay()->startOfDay();

        $lg = MemberService::ajukan([
            'nama_pelanggan' => 'Member Bayar',
            'no_hp' => '081234560099',
            'lapangan_id' => $lapangan->id,
            'hari' => $mulai->dayOfWeek,
            'jam_mulai' => 18,
            'jam_selesai' => 20,
            'tanggal_mulai' => $mulai->toDateString(),
        ], true, [
            'metode' => 'tunai',
            'kanal' => 'kasir',
            'bukti' => null,
        ]);

        $pembayaran = $lg->bookings()->first()->pembayaran()->first();

        $this->actingAs($admin)
            ->post(route('admin.pembayaran.verifikasi', $pembayaran), [
                'jenis' => 'lunas',
                'jumlah' => $pembayaran->jumlah,
            ])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        // Semua sesi 1 bulan berstatus dikonfirmasi dan gridSlot menandainya 'dipesan' (Tidak Tersedia)
        foreach ($lg->bookings()->get() as $booking) {
            $this->assertSame('dikonfirmasi', $booking->status);
            $grid = BookingService::gridSlot($lapangan, $booking->tanggal->toDateString());
            $this->assertSame('dipesan', $grid[18]);
            $this->assertSame('dipesan', $grid[19]);
            $this->assertSame('Tidak Tersedia', BookingService::labelSlot($grid[18]));
        }
    }
}
