<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class EventTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Admin Event',
            'email' => 'admin.event@kenjiarena.test',
            'phone' => '081200001234',
            'password' => 'admin12345',
            'role' => 'admin',
        ]);
    }

    private function createPelanggan(): User
    {
        return User::create([
            'name' => 'Kapten Tim',
            'email' => 'kapten@example.com',
            'phone' => '081344445555',
            'password' => 'Password123!',
            'role' => 'pelanggan',
        ]);
    }

    public function test_public_navbar_and_event_pages_display_published_tournaments_only(): void
    {
        $buka = Event::create([
            'judul' => 'Kenji Arena Cup 2026',
            'slug' => 'kenji-arena-cup-2026',
            'kategori' => 'Umum',
            'lokasi' => 'GOR Kenji Futsal',
            'tanggal_mulai' => now()->addWeek()->toDateString(),
            'biaya_daftar' => 250000,
            'total_hadiah' => 'Rp10.000.000',
            'kuota_tim' => 16,
            'deskripsi' => 'Turnamen tahunan futsal 5v5.',
            'aturan' => 'Wajib hadir 30 menit sebelum kick off.',
            'status' => 'buka',
        ]);

        $draf = Event::create([
            'judul' => 'Turnamen Internal Draf',
            'slug' => 'turnamen-internal-draf',
            'kategori' => 'Internal',
            'tanggal_mulai' => now()->addWeeks(2)->toDateString(),
            'biaya_daftar' => 0,
            'kuota_tim' => 8,
            'status' => 'draf',
        ]);

        $this->get(route('beranda'))
            ->assertOk()
            ->assertSee('Event')
            ->assertSee(route('event.index'))
            ->assertDontSee($buka->judul)
            ->assertDontSee($draf->judul);

        $this->get(route('event.index'))
            ->assertOk()
            ->assertSee($buka->judul)
            ->assertSee('BIAYA')
            ->assertSee('Rp 250.000')
            ->assertSee('LOKASI')
            ->assertSee('GOR Kenji Futsal')
            ->assertSee('KICK OFF')
            ->assertSee('SLOT')
            ->assertSee('16 TIM')
            ->assertSee('Daftar Sekarang')
            ->assertDontSee($draf->judul);

        // Tamu mengklik Daftar Sekarang -> diarahkan ke login, lalu setelah login kembali ke halaman event
        $this->get(route('event.show', $buka))
            ->assertRedirect(route('login'));

        $pelanggan = $this->createPelanggan();
        $this->post(route('login.proses'), [
            'identitas' => $pelanggan->email,
            'password' => 'Password123!',
        ])->assertRedirect(route('event.show', $buka));

        $this->get(route('user.event.index'))
            ->assertOk()
            ->assertSee('Event & Turnamen')
            ->assertSee('Riwayat Pendaftaran Turnamen Saya')
            ->assertSee($buka->judul);

        Storage::fake('public');
        Setting::set('bank_bca_rekening', '8880001122');
        Setting::set('bank_bca_atas_nama', 'PT Kenji Arena');
        Setting::set('ewallet_dana_nomor', '081122334455');
        Setting::set('ewallet_dana_atas_nama', 'Kenji Arena Official');
        $qrisPath = UploadedFile::fake()->image('qris.png')->store('qris', 'public');
        Setting::set('qris_gambar', $qrisPath);
        Setting::set('qris_nama_merchant', 'Kenji Arena QR');

        $this->get(route('event.show', $buka))
            ->assertOk()
            ->assertSee('Turnamen tahunan futsal 5v5.')
            ->assertSee('REGULASI &amp; ATURAN PERTANDINGAN', false)
            ->assertSee('Wajib hadir 30 menit sebelum kick off.')
            ->assertSee('DAFTAR TIM')
            ->assertSee('Form Pendaftaran Turnamen')
            ->assertSee('Transfer Bank')
            ->assertSee('QRIS')
            ->assertSee('E-Wallet')
            ->assertSee('Tunai di Kasir')
            ->assertSee('8880001122')
            ->assertSee('081122334455')
            ->assertSee('Kenji Arena QR');

        $this->get(route('event.show', $draf))->assertNotFound();
    }

    public function test_admin_can_create_edit_and_delete_event_information(): void
    {
        Storage::fake('public');
        $admin = $this->createAdmin();
        $pelanggan = $this->createPelanggan();

        // Non-admin ditolak masuk menu admin event
        $this->actingAs($pelanggan)
            ->get(route('admin.event.index'))
            ->assertRedirect(route('user.dashboard'));

        // Admin menambah event baru
        $this->actingAs($admin)
            ->post(route('admin.event.store'), [
                'judul' => 'Liga Futsal Pelajar',
                'kategori' => 'Pelajar U-18',
                'lokasi' => 'Kenji Arena Court A',
                'tanggal_mulai' => now()->addDays(10)->toDateString(),
                'tanggal_selesai' => now()->addDays(12)->toDateString(),
                'batas_daftar' => now()->addDays(8)->toDateString(),
                'biaya_daftar' => 150000,
                'total_hadiah' => 'Rp5.000.000 + Trofi',
                'kuota_tim' => 12,
                'status' => 'buka',
                'deskripsi' => 'Khusus tim SMA/SMK sederajat.',
                'aturan' => 'Maksimal 12 pemain per tim.',
                'poster' => UploadedFile::fake()->image('poster1.png'),
            ])
            ->assertRedirect(route('admin.event.index'));

        $event = Event::where('judul', 'Liga Futsal Pelajar')->firstOrFail();
        $oldPoster = $event->poster;
        Storage::disk('public')->assertExists($oldPoster);

        // Admin membuka halaman edit lalu memperbarui informasi turnamen
        $this->actingAs($admin)
            ->get(route('admin.event.edit', $event))
            ->assertOk()
            ->assertSee('Edit Event')
            ->assertSee('Liga Futsal Pelajar');

        $this->actingAs($admin)
            ->put(route('admin.event.update', $event), [
                'judul' => 'Liga Futsal Pelajar Seri II',
                'kategori' => 'Pelajar U-19',
                'lokasi' => 'Kenji Arena Utama',
                'tanggal_mulai' => now()->addDays(14)->toDateString(),
                'biaya_daftar' => 200000,
                'total_hadiah' => 'Rp7.500.000 + Trofi',
                'kuota_tim' => 16,
                'status' => 'buka',
                'deskripsi' => 'Informasi diperbarui: wajib bawa kartu pelajar.',
                'aturan' => 'Wajib membawa kartu pelajar asli.',
                'poster' => UploadedFile::fake()->image('poster2.png'),
            ])
            ->assertRedirect(route('admin.event.index'));

        $event->refresh();
        $this->assertSame('Liga Futsal Pelajar Seri II', $event->judul);
        $this->assertSame(200000, $event->biaya_daftar);
        $this->assertSame(16, $event->kuota_tim);
        $this->assertSame('Wajib membawa kartu pelajar asli.', $event->aturan);
        Storage::disk('public')->assertMissing($oldPoster);
        Storage::disk('public')->assertExists($event->poster);

        // Admin menghapus event yang belum memiliki pendaftar
        $posterToDelete = $event->poster;
        $this->actingAs($admin)
            ->delete(route('admin.event.destroy', $event))
            ->assertRedirect(route('admin.event.index'));

        $this->assertDatabaseMissing('events', ['id' => $event->id]);
        Storage::disk('public')->assertMissing($posterToDelete);
    }

    public function test_users_can_register_with_quota_and_duplicate_guards_and_admin_can_verify(): void
    {
        Storage::fake('local');
        $admin = $this->createAdmin();
        $pelanggan = $this->createPelanggan();

        $event = Event::create([
            'judul' => 'Mini Soccer Cup',
            'slug' => 'mini-soccer-cup',
            'kategori' => 'Umum',
            'tanggal_mulai' => now()->addDays(5)->toDateString(),
            'batas_daftar' => now()->addDays(3)->toDateString(),
            'biaya_daftar' => 100000,
            'kuota_tim' => 2,
            'status' => 'buka',
        ]);

        // Tamu tidak bisa daftar langsung sebelum login
        $this->post(route('event.register', $event), [
            'nama_tim' => 'Tamu FC',
            'nama_kapten' => 'Tamu',
            'no_hp' => '081344445550',
        ])->assertRedirect(route('login'));

        // Harus menyetujui aturan turnamen
        $this->actingAs($pelanggan)
            ->post(route('event.register', $event), [
                'nama_tim' => 'Garuda FC',
                'nama_kapten' => 'Kapten Tim',
                'no_hp' => '081344445555',
            ])
            ->assertSessionHasErrors('setuju_aturan');

        // Metode bank yang belum diatur admin ditolak
        $this->actingAs($pelanggan)
            ->post(route('event.register', $event), [
                'nama_tim' => 'Garuda FC',
                'nama_kapten' => 'Kapten Tim',
                'no_hp' => '081344445555',
                'metode_bayar' => 'transfer_bank',
                'kanal_bayar' => 'bca',
                'setuju_aturan' => '1',
            ])
            ->assertSessionHasErrors('metode_bayar');

        Setting::set('bank_bca_rekening', '8880001122');
        Setting::set('bank_bca_atas_nama', 'PT Kenji Arena');

        // 1. Pendaftaran tim pertama via Transfer Bank BCA dengan bukti bayar
        $this->actingAs($pelanggan)
            ->post(route('event.register', $event), [
                'nama_tim' => 'Garuda FC',
                'nama_kapten' => 'Kapten Tim',
                'no_hp' => '081344445555',
                'email' => 'kapten@example.com',
                'catatan' => 'Jersey biru',
                'metode_bayar' => 'transfer_bank',
                'kanal_bayar' => 'bca',
                'bukti_bayar' => UploadedFile::fake()->image('bukti-tim.png'),
                'setuju_aturan' => '1',
            ])
            ->assertRedirect(route('event.show', $event))
            ->assertSessionHas('sukses');

        $reg1 = EventRegistration::where('nama_tim', 'Garuda FC')->firstOrFail();
        $this->assertSame($pelanggan->id, $reg1->user_id);
        $this->assertSame('transfer_bank', $reg1->metode_bayar);
        $this->assertSame('bca', $reg1->kanal_bayar);
        Storage::disk('local')->assertExists($reg1->bukti_bayar);

        // 2. Nama tim duplikat pada turnamen yang sama ditolak
        $this->actingAs($pelanggan)
            ->post(route('event.register', $event), [
                'nama_tim' => 'garuda fc',
                'nama_kapten' => 'Kapten Lain',
                'no_hp' => '081299990001',
                'metode_bayar' => 'tunai',
                'setuju_aturan' => '1',
            ])->assertSessionHasErrors('nama_tim');

        // 3. Pendaftaran tim kedua via Tunai di Kasir tanpa upload bukti memenuhi kuota (2/2)
        $pelanggan2 = User::create([
            'name' => 'Rudi Kapten',
            'email' => 'rudi.event@example.com',
            'phone' => '081299990002',
            'password' => 'Password123!',
            'role' => 'pelanggan',
        ]);
        $this->actingAs($pelanggan2)
            ->post(route('event.register', $event), [
                'nama_tim' => 'Elang FC',
                'nama_kapten' => 'Rudi',
                'no_hp' => '081299990002',
                'metode_bayar' => 'tunai',
                'setuju_aturan' => '1',
            ])->assertRedirect(route('event.show', $event));

        // 4. Tim ketiga ditolak karena kuota sudah penuh
        $this->actingAs($pelanggan2)
            ->post(route('event.register', $event), [
                'nama_tim' => 'Macan FC',
                'nama_kapten' => 'Andi',
                'no_hp' => '081299990003',
                'setuju_aturan' => '1',
            ])->assertSessionHasErrors('nama_tim');

        // Pelanggan lain melihat DAFTAR TIM -> tampil nama tim, tapi nomor HP kapten tetap privat
        $this->actingAs($pelanggan2)
            ->get(route('event.show', $event))
            ->assertOk()
            ->assertSee('DAFTAR TIM')
            ->assertSee('2 Tim')
            ->assertSee('Garuda FC')
            ->assertSee('Elang FC')
            ->assertDontSee('081344445555');

        $reg2 = EventRegistration::where('nama_tim', 'Elang FC')->firstOrFail();

        // 5. Event dengan peserta aktif tidak bisa langsung dihapus
        $this->actingAs($admin)
            ->delete(route('admin.event.destroy', $event))
            ->assertRedirect()
            ->assertSessionHas('error');

        // 6. Admin melihat peserta, mengakses bukti bayar privat, menerima Tim 1 & menolak Tim 2
        $this->actingAs($admin)
            ->get(route('admin.event.show', $event))
            ->assertOk()
            ->assertSee('Garuda FC')
            ->assertSee('Elang FC');

        $this->actingAs($admin)
            ->get(route('admin.event.registration.proof', $reg1))
            ->assertOk();

        $this->actingAs($admin)
            ->post(route('admin.event.registration.approve', [$event, $reg1]))
            ->assertRedirect();
        $this->assertSame('diterima', $reg1->fresh()->status);

        $this->actingAs($admin)
            ->post(route('admin.event.registration.reject', [$event, $reg2]), [
                'catatan_admin' => 'Belum melampirkan bukti bayar.',
            ])
            ->assertRedirect();
        $this->assertSame('ditolak', $reg2->fresh()->status);

        // Setelah 1 tim ditolak, kuota tersedia kembali (sisa 1)
        $this->assertSame(1, $event->fresh()->sisaKuota());
    }
}
