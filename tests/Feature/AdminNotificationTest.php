<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Lapangan;
use App\Models\Pembayaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_notification_endpoint_returns_incoming_counts_and_items(): void
    {
        $admin = User::create([
            'name' => 'Admin Notif',
            'email' => 'admin.notif@kenjiarena.test',
            'phone' => '081200001234',
            'password' => 'admin12345',
            'role' => 'admin',
        ]);

        $pelanggan = User::create([
            'name' => 'Pelanggan Notif',
            'email' => 'pelanggan.notif@example.com',
            'phone' => '081200005678',
            'password' => 'Password123!',
            'role' => 'pelanggan',
        ]);

        // Tamu dan pelanggan tidak boleh mengakses endpoint notifikasi admin
        $this->getJson(route('admin.notifikasi.index'))->assertStatus(401);
        $this->actingAs($pelanggan)->getJson(route('admin.notifikasi.index'))->assertStatus(403);

        $lapangan = Lapangan::create([
            'nama' => 'Lapangan Utama',
            'tarif_per_jam' => 100000,
            'status' => 'aktif',
        ]);

        $booking = Booking::create([
            'kode' => 'KA-NTF001',
            'lapangan_id' => $lapangan->id,
            'nama_pelanggan' => 'Budi',
            'no_hp' => '081200005678',
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => 10,
            'jam_selesai' => 12,
            'total' => 200000,
            'status' => 'menunggu',
        ]);

        Pembayaran::create([
            'booking_id' => $booking->id,
            'metode' => 'qris',
            'kanal' => 'qris',
            'jenis' => 'lunas',
            'jumlah' => 200000,
            'status' => 'menunggu',
        ]);

        $event = Event::create([
            'judul' => 'Kenji Cup 2026',
            'slug' => 'kenji-cup-2026',
            'kategori' => 'Turnamen Futsal',
            'tanggal_mulai' => now()->addDays(10)->toDateString(),
            'lokasi' => 'Lapangan Utama',
            'biaya_daftar' => 50000,
            'kuota_tim' => 16,
            'status' => 'buka',
        ]);

        EventRegistration::create([
            'event_id' => $event->id,
            'user_id' => $pelanggan->id,
            'kode' => 'EV-NTF001',
            'nama_tim' => 'Garuda FC',
            'nama_kapten' => 'Budi',
            'no_hp' => '081200005678',
            'status' => 'menunggu',
        ]);

        $thread = ChatThread::create([
            'user_id' => $pelanggan->id,
            'last_message_at' => now(),
        ]);

        ChatMessage::create([
            'thread_id' => $thread->id,
            'sender_id' => $pelanggan->id,
            'sender_role' => 'pelanggan',
            'body' => 'Halo admin, saya mau konfirmasi jadwal.',
        ]);

        $this->actingAs($admin)
            ->getJson(route('admin.notifikasi.index'))
            ->assertOk()
            ->assertJsonPath('counts.booking', 1)
            ->assertJsonPath('counts.pembayaran', 1)
            ->assertJsonPath('counts.event', 1)
            ->assertJsonPath('counts.chat', 1)
            ->assertJsonPath('counts.total', 4);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Notifikasi Masuk')
            ->assertSee('Booking baru KA-NTF001')
            ->assertSee('Pendaftar tim Garuda FC');
    }

    public function test_customer_receives_notification_when_booking_is_confirmed(): void
    {
        $admin = User::create([
            'name' => 'Admin Konfirmasi',
            'email' => 'admin.konf@kenjiarena.test',
            'phone' => '081200001119',
            'password' => 'admin12345',
            'role' => 'admin',
        ]);

        $pelanggan = User::create([
            'name' => 'Pelanggan Konfirmasi',
            'email' => 'pelanggan.konf@example.com',
            'phone' => '081299991111',
            'password' => 'Password123!',
            'role' => 'pelanggan',
        ]);

        $lapangan = Lapangan::create([
            'nama' => 'Lapangan Utama',
            'tarif_per_jam' => 100000,
            'status' => 'aktif',
        ]);

        $booking = Booking::create([
            'kode' => 'KA-CNF001',
            'lapangan_id' => $lapangan->id,
            'nama_pelanggan' => 'Pelanggan Konfirmasi',
            'no_hp' => '081299991111',
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => 14,
            'jam_selesai' => 16,
            'total' => 200000,
            'status' => 'menunggu',
        ]);

        // Sebelum dikonfirmasi, belum ada notifikasi konfirmasi
        $this->actingAs($pelanggan)
            ->getJson(route('user.notifikasi.index'))
            ->assertOk()
            ->assertJsonPath('unread_count', 0);

        // Admin mengonfirmasi booking
        $this->actingAs($admin)
            ->post(route('admin.pemesanan.konfirmasi', $booking))
            ->assertRedirect();

        // Pengguna langsung menerima notifikasi konfirmasi
        $this->actingAs($pelanggan)
            ->getJson(route('user.notifikasi.index'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1)
            ->assertJsonPath('items.0.type', 'confirmed')
            ->assertJsonPath('items.0.title', 'Booking Dikonfirmasi — KA-CNF001');

        $this->actingAs($pelanggan)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Notifikasi Booking')
            ->assertSee('Booking Dikonfirmasi — KA-CNF001');

        // Tandai sudah dibaca membersihkan unread_count
        $this->actingAs($pelanggan)
            ->postJson(route('user.notifikasi.read'))
            ->assertOk();

        $this->actingAs($pelanggan)
            ->getJson(route('user.notifikasi.index'))
            ->assertOk()
            ->assertJsonPath('unread_count', 0);
    }

    public function test_admin_bell_updates_for_new_and_paid_bookings_with_mark_read_and_field_scope(): void
    {
        $lap1 = Lapangan::create([
            'nama' => 'Lapangan Utama',
            'tarif_per_jam' => 100000,
            'status' => 'aktif',
        ]);
        $lap2 = Lapangan::create([
            'nama' => 'Lapangan 2',
            'tarif_per_jam' => 100000,
            'status' => 'aktif',
        ]);

        $superAdmin = User::create([
            'name' => 'Super Admin Notif',
            'email' => 'super.notif@kenjiarena.test',
            'phone' => '081200001001',
            'password' => 'admin12345',
            'role' => User::ROLE_SUPER_ADMIN,
        ]);
        $admin1 = User::create([
            'name' => 'Admin 1 Notif',
            'email' => 'admin1.notif@kenjiarena.test',
            'phone' => '081200001002',
            'password' => 'admin12345',
            'role' => User::ROLE_ADMIN_1,
            'lapangan_id' => $lap1->id,
        ]);
        $admin2 = User::create([
            'name' => 'Admin 2 Notif',
            'email' => 'admin2.notif@kenjiarena.test',
            'phone' => '081200001003',
            'password' => 'admin12345',
            'role' => User::ROLE_ADMIN_2,
            'lapangan_id' => $lap2->id,
        ]);

        // Booking baru pada Lapangan 1 yang langsung dibayar lunas (status = dikonfirmasi / Booked)
        $booking1 = Booking::create([
            'kode' => 'KA-PAID01',
            'lapangan_id' => $lap1->id,
            'nama_pelanggan' => 'Andi Bayar',
            'no_hp' => '081300001111',
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => 9,
            'jam_selesai' => 10,
            'total' => 100000,
            'status' => 'dikonfirmasi',
            'booking_status' => 'BOOKED',
            'payment_status' => 'LUNAS',
        ]);

        // Super Admin & Admin 1 langsung melihat notifikasi booking baru tersebut di lonceng, Admin 2 tidak (Lapangan 2 masih 0)
        $this->actingAs($superAdmin)
            ->getJson(route('admin.notifikasi.index'))
            ->assertOk()
            ->assertJsonPath('counts.booking', 1)
            ->assertJsonPath('counts.unread_confirmed', 1)
            ->assertJsonPath('counts.total', 1)
            ->assertJsonPath('items.0.key', 'booking-'.$booking1->id.'-dikonfirmasi-lunas');

        $this->actingAs($admin1)
            ->getJson(route('admin.notifikasi.index'))
            ->assertOk()
            ->assertJsonPath('counts.total', 1);

        $this->actingAs($admin2)
            ->getJson(route('admin.notifikasi.index'))
            ->assertOk()
            ->assertJsonPath('counts.total', 0);

        // Super Admin menandai sudah dibaca -> lonceng bersih
        $this->travel(2)->seconds();
        $this->actingAs($superAdmin)
            ->postJson(route('admin.notifikasi.read'))
            ->assertOk()
            ->assertJsonPath('counts.unread_confirmed', 0)
            ->assertJsonPath('counts.total', 0);

        // Ada booking baru masuk lagi di Lapangan 2 -> Super Admin & Admin 2 langsung terupdate!
        $this->travel(2)->seconds();
        Booking::create([
            'kode' => 'KA-NEWL2',
            'lapangan_id' => $lap2->id,
            'nama_pelanggan' => 'Budi Baru',
            'no_hp' => '081300002222',
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => 15,
            'jam_selesai' => 16,
            'total' => 100000,
            'status' => 'menunggu',
            'booking_status' => 'MENUNGGU',
            'payment_status' => 'BELUM BAYAR',
        ]);

        $this->actingAs($superAdmin)
            ->getJson(route('admin.notifikasi.index'))
            ->assertOk()
            ->assertJsonPath('counts.booking', 1)
            ->assertJsonPath('counts.total', 1);

        $this->actingAs($admin2)
            ->getJson(route('admin.notifikasi.index'))
            ->assertOk()
            ->assertJsonPath('counts.booking', 1)
            ->assertJsonPath('counts.total', 1);
    }
}
