<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminHierarchyTest extends TestCase
{
    use RefreshDatabase;

    private function createSuperAdmin(): User
    {
        return User::create([
            'name' => 'Super Admin Utama',
            'username' => 'superadmin',
            'email' => 'super@kenjiarena.test',
            'phone' => '081200000001',
            'password' => 'SuperAdmin123!',
            'role' => 'super_admin',
            'is_active' => true,
        ]);
    }

    public function test_super_admin_can_crud_admin_1_and_admin_2_and_enforce_lapangan_isolation(): void
    {
        $superAdmin = $this->createSuperAdmin();

        $lapA = Lapangan::create([
            'nama' => 'Lapangan A (Utama)',
            'tarif_per_jam' => 100000,
            'status' => 'aktif',
            'segera_hadir' => false,
        ]);

        $lapB = Lapangan::create([
            'nama' => 'Lapangan B (Lapangan 2)',
            'tarif_per_jam' => 120000,
            'status' => 'aktif',
            'segera_hadir' => false,
        ]);

        // 1. Admin Utama berhasil membuat Admin 1 (Lapangan A)
        $this->actingAs($superAdmin)
            ->post(route('admin.users.store'), [
                'form_mode' => 'admin_create',
                'name' => 'Admin Lapangan Satu',
                'username' => 'admin_lap1',
                'email' => 'admin1@kenjiarena.test',
                'phone' => '081200000011',
                'password' => 'PasswordAdmin1!',
                'password_confirmation' => 'PasswordAdmin1!',
                'role' => 'admin_1',
                'lapangan_id' => $lapA->id,
                'is_active' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        // 2. Admin Utama berhasil membuat Admin 2 (Lapangan B)
        $this->actingAs($superAdmin)
            ->post(route('admin.users.store'), [
                'form_mode' => 'admin_create',
                'name' => 'Admin Lapangan Dua',
                'username' => 'admin_lap2',
                'email' => 'admin2@kenjiarena.test',
                'phone' => '081200000022',
                'password' => 'PasswordAdmin2!',
                'password_confirmation' => 'PasswordAdmin2!',
                'role' => 'admin_2',
                'lapangan_id' => $lapB->id,
                'is_active' => '1',
            ])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $admin1 = User::where('username', 'admin_lap1')->firstOrFail();
        $admin2 = User::where('username', 'admin_lap2')->firstOrFail();

        $this->assertSame('admin_1', $admin1->role);
        $this->assertSame($lapA->id, $admin1->lapangan_id);
        $this->assertSame('admin_2', $admin2->role);
        $this->assertSame($lapB->id, $admin2->lapangan_id);

        // 3. Admin Utama berhasil mengedit kedua akun
        $this->actingAs($superAdmin)
            ->put(route('admin.users.update', $admin1), [
                'name' => 'Admin 1 Updated',
                'username' => 'admin_lap1',
                'email' => 'admin1@kenjiarena.test',
                'phone' => '081299990011',
                'role' => 'admin_1',
                'lapangan_id' => $lapA->id,
                'is_active' => '1',
            ])
            ->assertRedirect();
        $this->assertSame('Admin 1 Updated', $admin1->fresh()->name);

        // 5. Admin Utama berhasil menonaktifkan & mengaktifkan kembali Admin 2
        $this->actingAs($superAdmin)
            ->post(route('admin.users.toggle', $admin2))
            ->assertRedirect();
        $this->assertFalse($admin2->fresh()->isActive());

        // Saat nonaktif, Admin 2 tidak bisa login
        auth()->logout();
        $this->post(route('login.proses'), [
            'identitas' => 'admin_lap2',
            'password' => 'PasswordAdmin2!',
        ])->assertSessionHasErrors('identitas');

        // Aktifkan kembali Admin 2
        $this->actingAs($superAdmin)
            ->post(route('admin.users.toggle', $admin2))
            ->assertRedirect();
        $this->assertTrue($admin2->fresh()->isActive());

        // Buat booking di Lapangan A & Lapangan B
        $bookingA = Booking::create([
            'kode' => 'KA-LAPA01',
            'lapangan_id' => $lapA->id,
            'nama_pelanggan' => 'Budi A',
            'no_hp' => '081311110001',
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => 9,
            'jam_selesai' => 10,
            'total' => 100000,
            'status' => 'menunggu',
        ]);

        $bookingB = Booking::create([
            'kode' => 'KA-LAPB01',
            'lapangan_id' => $lapB->id,
            'nama_pelanggan' => 'Siti B',
            'no_hp' => '081322220002',
            'tanggal' => now()->addDay()->toDateString(),
            'jam_mulai' => 11,
            'jam_selesai' => 12,
            'total' => 120000,
            'status' => 'menunggu',
        ]);

        // 6. Admin 1 hanya dapat mengakses Lapangan A (akses Lapangan B ditolak 403!)
        $this->actingAs($admin1)
            ->get(route('admin.pemesanan.index'))
            ->assertOk()
            ->assertSee('KA-LAPA01')
            ->assertDontSee('Siti B (081322220002)');

        $this->actingAs($admin1)
            ->get(route('admin.pemesanan.index', ['lapangan_id' => $lapB->id]))
            ->assertStatus(403);

        $this->actingAs($admin1)
            ->post(route('admin.pemesanan.konfirmasi', $bookingB))
            ->assertStatus(403);

        $this->actingAs($admin1)
            ->post(route('admin.pemesanan.konfirmasi', $bookingA))
            ->assertRedirect();
        $this->assertSame('dikonfirmasi', $bookingA->fresh()->status);

        $this->actingAs($admin1)
            ->get(route('admin.rekapan.index', ['lapangan_id' => $lapB->id]))
            ->assertStatus(403);

        // 7. Admin 2 hanya dapat mengakses Lapangan B (akses Lapangan A ditolak 403!)
        $this->actingAs($admin2)
            ->get(route('admin.pemesanan.index'))
            ->assertOk()
            ->assertSee('KA-LAPB01')
            ->assertDontSee('Budi A (081311110001)');

        $this->actingAs($admin2)
            ->get(route('admin.pemesanan.index', ['lapangan_id' => $lapA->id]))
            ->assertStatus(403);

        $this->actingAs($admin2)
            ->post(route('admin.pemesanan.konfirmasi', $bookingA))
            ->assertStatus(403);

        // 8 & 9. Admin 1 & Admin 2 dilarang mengakses Kelola Pengguna atau mengubah role sendiri menjadi Super Admin
        $this->actingAs($admin1)->getJson(route('admin.users.index'))->assertStatus(403);
        $this->actingAs($admin2)->getJson(route('admin.users.index'))->assertStatus(403);
        $this->actingAs($admin1)->putJson(route('admin.users.update', $admin1), [
            'name' => 'Hack Super',
            'email' => $admin1->email,
            'role' => 'super_admin',
        ])->assertStatus(403);
        $this->assertSame('admin_1', $admin1->fresh()->role);

        // 4. Admin Utama mengganti penugasan lapangan Admin 1 dari Lapangan A ke Lapangan B -> langsung berlaku!
        $this->actingAs($superAdmin)
            ->put(route('admin.users.update', $admin1), [
                'name' => 'Admin 1 Pindah B',
                'username' => 'admin_lap1',
                'email' => 'admin1@kenjiarena.test',
                'phone' => '081299990011',
                'role' => 'admin_1',
                'lapangan_id' => $lapB->id,
                'is_active' => '1',
            ])
            ->assertRedirect();

        $this->actingAs($admin1->fresh())
            ->get(route('admin.pemesanan.index'))
            ->assertOk()
            ->assertSee('KA-LAPB01');

        // 10. Soft delete Admin 1 -> akun terhapus lunak, data transaksi lama tetap aman
        $this->actingAs($superAdmin)
            ->delete(route('admin.users.destroy', $admin1))
            ->assertRedirect();

        $this->assertSoftDeleted('users', ['id' => $admin1->id]);
        $this->assertDatabaseHas('bookings', ['id' => $bookingA->id, 'kode' => 'KA-LAPA01']);
        $this->assertDatabaseHas('bookings', ['id' => $bookingB->id, 'kode' => 'KA-LAPB01']);
    }
}
