<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\ChatMessage;
use App\Models\ChatThread;
use App\Models\Lapangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ChatTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $role = 'pelanggan', array $overrides = []): User
    {
        return User::create(array_merge([
            'name' => $role === 'admin' ? 'Admin Chat' : 'Budi Pelanggan',
            'email' => $role === 'admin' ? 'admin.chat@kenjiarena.test' : 'budi.chat@example.com',
            'phone' => $role === 'admin' ? '081200000099' : '081311112222',
            'password' => 'Password123!',
            'role' => $role,
        ], $overrides));
    }

    private function createLapangan(): Lapangan
    {
        return Lapangan::create([
            'nama' => 'Lapangan Utama',
            'fasilitas' => 'Vinyl Pro, Lampu LED',
            'tarif_per_jam' => 120000,
            'status' => 'aktif',
            'segera_hadir' => false,
        ]);
    }

    public function test_guests_and_non_admins_are_properly_restricted(): void
    {
        $pelanggan = $this->createUser('pelanggan');
        $admin = $this->createUser('admin');

        $this->get(route('user.chat'))->assertRedirect(route('login'));
        $this->get(route('admin.chat.index'))->assertRedirect(route('login'));

        $this->actingAs($pelanggan)
            ->get(route('admin.chat.index'))
            ->assertRedirect(route('user.dashboard'));

        $this->actingAs($pelanggan)
            ->getJson(route('admin.chat.threads'))
            ->assertStatus(403);

        $this->actingAs($admin)
            ->get(route('user.chat'))
            ->assertRedirect(route('admin.chat.index'));
    }

    public function test_customer_can_send_message_with_own_booking_and_cannot_attach_other_users_booking(): void
    {
        $pelanggan = $this->createUser('pelanggan', ['phone' => '081311112222']);
        $lain = $this->createUser('pelanggan', [
            'name' => 'Pelanggan Lain',
            'email' => 'lain@example.com',
            'phone' => '081399998888',
        ]);
        $lapangan = $this->createLapangan();

        $ownBooking = Booking::create([
            'kode' => 'KA-OWN001',
            'lapangan_id' => $lapangan->id,
            'nama_pelanggan' => $pelanggan->name,
            'no_hp' => '6281311112222',
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => 10,
            'jam_selesai' => 11,
            'total' => 120000,
            'status' => 'menunggu',
        ]);

        $otherBooking = Booking::create([
            'kode' => 'KA-OTH001',
            'lapangan_id' => $lapangan->id,
            'nama_pelanggan' => $lain->name,
            'no_hp' => $lain->phone,
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => 12,
            'jam_selesai' => 13,
            'total' => 120000,
            'status' => 'menunggu',
        ]);

        $this->actingAs($pelanggan)
            ->get(route('user.chat'))
            ->assertStatus(200)
            ->assertSee('Chat Admin')
            ->assertSee('KA-OWN001')
            ->assertDontSee('KA-OTH001');

        // Pesan kosong tanpa lampiran ditolak
        $this->actingAs($pelanggan)
            ->postJson(route('user.chat.store'), ['isi' => '   '])
            ->assertStatus(422)
            ->assertJsonValidationErrors('isi');

        // Tautkan booking milik orang lain ditolak (anti-IDOR)
        $this->actingAs($pelanggan)
            ->postJson(route('user.chat.store'), [
                'isi' => 'Cek booking ini min',
                'booking_id' => $otherBooking->id,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('booking_id');

        // Tautkan booking milik sendiri diterima
        $res = $this->actingAs($pelanggan)
            ->postJson(route('user.chat.store'), [
                'isi' => 'Halo min, mohon cek booking saya',
                'booking_id' => $ownBooking->id,
            ]);

        $res->assertStatus(201)
            ->assertJsonPath('message.isi', 'Halo min, mohon cek booking saya')
            ->assertJsonPath('message.booking.kode', 'KA-OWN001');

        $this->assertDatabaseHas('chat_messages', [
            'sender_id' => $pelanggan->id,
            'sender_role' => 'pelanggan',
            'booking_id' => $ownBooking->id,
            'isi' => 'Halo min, mohon cek booking saya',
        ]);
    }

    public function test_realtime_polling_read_receipts_and_admin_reply_work_end_to_end(): void
    {
        $pelanggan = $this->createUser('pelanggan');
        $admin = $this->createUser('admin');

        // 1. Pelanggan kirim pesan pertama
        $sendCustomer = $this->actingAs($pelanggan)
            ->postJson(route('user.chat.store'), ['isi' => 'Lapangan malam ini jam 20 kosong?'])
            ->assertStatus(201);

        $customerMsgId = $sendCustomer->json('message.id');
        $thread = ChatThread::where('user_id', $pelanggan->id)->firstOrFail();

        // 2. Admin melihat unread badge = 1 sebelum membuka thread
        $this->actingAs($admin)
            ->getJson(route('admin.chat.unread'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1);

        $this->actingAs($admin)
            ->getJson(route('admin.chat.threads'))
            ->assertOk()
            ->assertJsonPath('total_unread', 1)
            ->assertJsonPath('threads.0.unread_count', 1);

        // 3. Admin membuka halaman chat -> halaman pengaturan WhatsApp tampil & pesan thread tetap ditandai dibaca
        $this->actingAs($admin)
            ->get(route('admin.chat.index', ['thread' => $thread->id]))
            ->assertStatus(200)
            ->assertSee('Nomor WhatsApp Admin')
            ->assertDontSee('Daftar Percakapan');

        $this->assertNotNull(ChatMessage::find($customerMsgId)?->dibaca_at);

        // 4. Pelanggan melakukan polling status baca
        $this->actingAs($pelanggan)
            ->getJson(route('user.chat.messages', ['after_id' => $customerMsgId]))
            ->assertOk()
            ->assertJsonPath('other_last_read_id', $customerMsgId);

        // 5. Admin mengirim balasan
        $sendAdmin = $this->actingAs($admin)
            ->postJson(route('admin.chat.store', $thread), ['isi' => 'Kosong Kak, silakan langsung booking!'])
            ->assertStatus(201);

        $adminMsgId = $sendAdmin->json('message.id');

        // 6. Pelanggan memiliki 1 unread sebelum polling
        $this->actingAs($pelanggan)
            ->getJson(route('user.chat.unread'))
            ->assertOk()
            ->assertJsonPath('unread_count', 1);

        // 7. Pelanggan melakukan polling after_id = customerMsgId -> menerima balasan admin & menandai dibaca
        $this->actingAs($pelanggan)
            ->getJson(route('user.chat.messages', ['after_id' => $customerMsgId]))
            ->assertOk()
            ->assertJsonCount(1, 'messages')
            ->assertJsonPath('messages.0.id', $adminMsgId)
            ->assertJsonPath('messages.0.isi', 'Kosong Kak, silakan langsung booking!')
            ->assertJsonPath('unread_count', 0);

        $this->assertNotNull(ChatMessage::find($adminMsgId)?->dibaca_at);
    }

    public function test_attachments_are_private_and_authorized_per_participant(): void
    {
        Storage::fake('local');

        $pelanggan = $this->createUser('pelanggan');
        $pelangganLain = $this->createUser('pelanggan', [
            'name' => 'Pengintip',
            'email' => 'pengintip@example.com',
            'phone' => '081355556666',
        ]);
        $admin = $this->createUser('admin');

        $response = $this->actingAs($pelanggan)
            ->postJson(route('user.chat.store'), [
                'isi' => 'Ini bukti transfer saya min',
                'lampiran' => UploadedFile::fake()->image('bukti-tf.png'),
            ])
            ->assertStatus(201);

        $msgId = $response->json('message.id');
        $message = ChatMessage::findOrFail($msgId);
        Storage::disk('local')->assertExists($message->lampiran);

        // Pemilik thread dapat mengunduh/melihat lampiran
        $this->actingAs($pelanggan)
            ->get(route('user.chat.attachment', $message))
            ->assertOk();

        // Admin dapat mengunduh/melihat lampiran
        $this->actingAs($admin)
            ->get(route('admin.chat.attachment', $message))
            ->assertOk();

        // Pelanggan lain dilarang mengakses lampiran (anti-IDOR)
        $this->actingAs($pelangganLain)
            ->get(route('user.chat.attachment', $message))
            ->assertStatus(403);
    }

    public function test_admin_can_start_chat_with_registered_customer(): void
    {
        $admin = $this->createUser('admin');
        $pelanggan = $this->createUser('pelanggan');

        $this->actingAs($admin)
            ->post(route('admin.chat.start'), ['user_id' => $pelanggan->id])
            ->assertRedirect();

        $this->assertDatabaseHas('chat_threads', [
            'user_id' => $pelanggan->id,
        ]);
    }

    public function test_admin_can_filter_search_threads_and_submit_standard_form_post(): void
    {
        $admin = $this->createUser('admin');
        $budi = $this->createUser('pelanggan', [
            'name' => 'Budi Unread',
            'email' => 'budi.unread@example.com',
            'phone' => '081377770001',
        ]);
        $sari = $this->createUser('pelanggan', [
            'name' => 'Sari Read',
            'email' => 'sari.read@example.com',
            'phone' => '081377770002',
        ]);

        // Kedua pelanggan kirim pesan lewat form POST standar (non-AJAX)
        $this->actingAs($budi)
            ->post(route('user.chat.store'), ['isi' => '<script>alert("xss")</script> Halo min!'])
            ->assertRedirect(route('user.chat'));

        $this->actingAs($sari)
            ->post(route('user.chat.store'), ['isi' => 'Pesan Sari'])
            ->assertRedirect(route('user.chat'));

        $threadSari = ChatThread::where('user_id', $sari->id)->firstOrFail();

        // Admin buka thread Sari -> hanya Budi yang masih belum dibaca
        $this->actingAs($admin)
            ->get(route('admin.chat.index', ['thread' => $threadSari->id]))
            ->assertStatus(200);

        $this->actingAs($admin)
            ->getJson(route('admin.chat.threads', ['status' => 'belum_dibaca']))
            ->assertOk()
            ->assertJsonCount(1, 'threads')
            ->assertJsonPath('threads.0.name', 'Budi Unread');

        $this->actingAs($admin)
            ->getJson(route('admin.chat.threads', ['cari' => 'Sari']))
            ->assertOk()
            ->assertJsonCount(1, 'threads')
            ->assertJsonPath('threads.0.name', 'Sari Read');

        // Script payload tidak dieksekusi mentah pada halaman HTML admin
        $threadBudi = ChatThread::where('user_id', $budi->id)->firstOrFail();
        $this->actingAs($admin)
            ->get(route('admin.chat.index', ['thread' => $threadBudi->id]))
            ->assertStatus(200)
            ->assertDontSee('<script>alert("xss")</script>', false);

        // Admin balas lewat form POST standar
        $this->actingAs($admin)
            ->post(route('admin.chat.store', $threadBudi), ['isi' => 'Halo Budi, sudah kami cek ya.'])
            ->assertRedirect(route('admin.chat.index', ['thread' => $threadBudi->id]));

        $this->assertDatabaseHas('chat_messages', [
            'thread_id' => $threadBudi->id,
            'sender_role' => 'admin',
            'isi' => 'Halo Budi, sudah kami cek ya.',
        ]);
    }

    public function test_customer_and_admin_can_edit_and_delete_messages_with_realtime_sync_and_ownership_checks(): void
    {
        Storage::fake('local');

        $pelanggan = $this->createUser('pelanggan');
        $pelangganLain = $this->createUser('pelanggan', [
            'name' => 'Pelanggan Lain',
            'email' => 'lain.edit@example.com',
            'phone' => '081388887777',
        ]);
        $admin = $this->createUser('admin');
        $lapangan = $this->createLapangan();

        Booking::create([
            'kode' => 'KA-HIDE01',
            'lapangan_id' => $lapangan->id,
            'nama_pelanggan' => $pelanggan->name,
            'no_hp' => $pelanggan->phone,
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => 14,
            'jam_selesai' => 15,
            'total' => 120000,
            'status' => 'menunggu',
        ]);

        // Bagian tautkan booking hadir tapi tersembunyi secara default dan memiliki tombol toggle serta tampilan WhatsApp
        $this->actingAs($pelanggan)
            ->get(route('user.chat'))
            ->assertOk()
            ->assertSee('chat-booking-wrap', false)
            ->assertSee('chat-booking-toggle', false)
            ->assertSee('chat-plus-btn', false)
            ->assertSee('chat-send-circle', false)
            ->assertSee('href="'.route('user.dashboard').'"', false)
            ->assertSee('Tautkan booking (opsional)')
            ->assertSee('Sembunyikan');

        // 1. Pelanggan kirim pesan dengan lampiran
        $send = $this->actingAs($pelanggan)
            ->postJson(route('user.chat.store'), [
                'isi' => 'Pesan awal salah ketik',
                'lampiran' => UploadedFile::fake()->image('slip.png'),
            ])
            ->assertStatus(201);

        $msgId = $send->json('message.id');
        $message = ChatMessage::findOrFail($msgId);
        $thread = $message->thread;
        $attachmentPath = $message->lampiran;
        Storage::disk('local')->assertExists($attachmentPath);

        // Admin membuka / melakukan poll awal -> catat thread_version saat ini
        $initialPoll = $this->actingAs($admin)
            ->getJson(route('admin.chat.messages', $thread))
            ->assertOk();
        $v1 = $initialPoll->json('thread_version');

        // 2. Pelanggan lain dilarang mengedit atau menghapus pesan milik pelanggan
        $this->actingAs($pelangganLain)
            ->patchJson(route('user.chat.update', $message), ['isi' => 'Coba bajak'])
            ->assertStatus(403);

        $this->actingAs($pelangganLain)
            ->deleteJson(route('user.chat.destroy', $message))
            ->assertStatus(403);

        // Admin tidak bisa mengedit/menghapus pesan pelanggan via endpoint edit admin (khusus pesan admin)
        $this->actingAs($admin)
            ->patchJson(route('admin.chat.update', [$thread, $message]), ['isi' => 'Ubah paksa'])
            ->assertStatus(403);

        // 3. Pelanggan mengedit pesannya sendiri
        $this->actingAs($pelanggan)
            ->patchJson(route('user.chat.update', $message), ['isi' => 'Pesan sudah diperbaiki'])
            ->assertOk()
            ->assertJsonPath('message.isi', 'Pesan sudah diperbaiki')
            ->assertJsonPath('message.is_edited', true);

        $this->assertNotNull($message->fresh()->edited_at);

        // Admin polling dengan after_id dan thread_version lama -> menerima pembaruan pada `updates`
        $pollAfterEdit = $this->actingAs($admin)
            ->getJson(route('admin.chat.messages', [
                'thread' => $thread->id,
                'after_id' => $msgId,
                'thread_version' => $v1,
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'updates')
            ->assertJsonPath('updates.0.id', $msgId)
            ->assertJsonPath('updates.0.isi', 'Pesan sudah diperbaiki')
            ->assertJsonPath('updates.0.is_edited', true);

        $v2 = $pollAfterEdit->json('thread_version');
        $this->assertGreaterThan($v1, $v2);

        // 4. Pelanggan menghapus pesannya sendiri (lampiran fisik harus ikut terhapus)
        $this->actingAs($pelanggan)
            ->deleteJson(route('user.chat.destroy', $message))
            ->assertOk()
            ->assertJsonPath('message.is_deleted', true)
            ->assertJsonPath('message.isi', null);

        $message->refresh();
        $this->assertNotNull($message->deleted_at);
        $this->assertNull($message->isi);
        $this->assertNull($message->lampiran);
        Storage::disk('local')->assertMissing($attachmentPath);

        // Pesan yang sudah dihapus tidak bisa diedit lagi
        $this->actingAs($pelanggan)
            ->patchJson(route('user.chat.update', $message), ['isi' => 'Bangkitkan lagi'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('isi');

        // Admin polling -> menerima pembaruan hapus & preview thread diperbarui
        $this->actingAs($admin)
            ->getJson(route('admin.chat.messages', [
                'thread' => $thread->id,
                'after_id' => $msgId,
                'thread_version' => $v2,
            ]))
            ->assertOk()
            ->assertJsonCount(1, 'updates')
            ->assertJsonPath('updates.0.is_deleted', true);

        $this->actingAs($admin)
            ->getJson(route('admin.chat.threads'))
            ->assertOk()
            ->assertJsonPath('threads.0.preview', 'Pesan telah dihapus');

        // 5. Admin mengirim balasan, lalu mengedit dan menghapusnya; unread pelanggan tidak nyangkut
        $adminSend = $this->actingAs($admin)
            ->postJson(route('admin.chat.store', $thread), ['isi' => 'Balasan admin typo'])
            ->assertStatus(201);
        $adminMsgId = $adminSend->json('message.id');
        $adminMsg = ChatMessage::findOrFail($adminMsgId);

        // Pelanggan dilarang mengedit/menghapus pesan admin
        $this->actingAs($pelanggan)
            ->patchJson(route('user.chat.update', $adminMsg), ['isi' => 'Ubah pesan admin'])
            ->assertStatus(403);
        $this->actingAs($pelanggan)
            ->deleteJson(route('user.chat.destroy', $adminMsg))
            ->assertStatus(403);

        // Edit pesan tanpa isi (teks kosong tanpa lampiran) ditolak
        $this->actingAs($admin)
            ->patchJson(route('admin.chat.update', [$thread, $adminMsg]), ['isi' => '   '])
            ->assertStatus(422)
            ->assertJsonValidationErrors('isi');

        // Admin edit & hapus balasannya sendiri
        $this->actingAs($admin)
            ->patchJson(route('admin.chat.update', [$thread, $adminMsg]), ['isi' => 'Balasan admin rapi'])
            ->assertOk()
            ->assertJsonPath('message.isi', 'Balasan admin rapi')
            ->assertJsonPath('message.is_edited', true);

        $this->actingAs($admin)
            ->deleteJson(route('admin.chat.destroy', [$thread, $adminMsg]))
            ->assertOk()
            ->assertJsonPath('message.is_deleted', true);

        // Pesan admin dihapus sebelum dibaca pelanggan -> badge unread pelanggan harus 0 (tidak nyangkut)
        $this->actingAs($pelanggan)
            ->getJson(route('user.chat.unread'))
            ->assertOk()
            ->assertJsonPath('unread_count', 0);
    }

    public function test_admin_can_update_whatsapp_number_from_chat_page(): void
    {
        $admin = $this->createUser('admin');
        $pelanggan = $this->createUser('pelanggan');

        $this->actingAs($admin)
            ->put(route('admin.chat.whatsapp.update'), [
                'telepon' => '0822-6869-3899',
            ])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $this->actingAs($admin)
            ->get(route('admin.chat.index'))
            ->assertOk()
            ->assertSee('0822-6869-3899')
            ->assertSee('https://wa.me/6282268693899');

        $this->actingAs($pelanggan)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee('Hubungi Admin')
            ->assertSee('https://wa.me/6282268693899');
    }
}
