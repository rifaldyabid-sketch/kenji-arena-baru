<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminUserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Admin Utama',
            'email' => 'admin@kenjiarena.test',
            'phone' => '081200000001',
            'password' => 'admin12345',
            'role' => 'admin',
        ]);
    }

    public function test_admin_can_list_create_update_and_delete_users(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->get(route('admin.users.index'))
            ->assertStatus(200)
            ->assertSee('Kelola Pengguna')
            ->assertDontSee($admin->email);

        // Tambah user baru
        $this->actingAs($admin)
            ->post(route('admin.users.store'), [
                'name' => 'User Baru',
                'email' => 'baru@example.com',
                'phone' => '081299990000',
                'role' => 'pelanggan',
                'password' => 'Password123!',
            ])
            ->assertRedirect();

        $created = User::where('email', 'baru@example.com')->first();
        $this->assertNotNull($created);
        $this->assertSame('pelanggan', $created->role);
        $this->assertTrue(Hash::check('Password123!', $created->password));

        // Edit user & ubah peran ke admin_1
        $lap = \App\Models\Lapangan::create(['nama' => 'Lapangan Uji', 'tarif_per_jam' => 100000, 'status' => 'aktif', 'segera_hadir' => false]);
        $this->actingAs($admin)
            ->put(route('admin.users.update', $created), [
                'name' => 'User Jadi Admin 1',
                'email' => 'baru@example.com',
                'phone' => '081299990001',
                'role' => 'admin_1',
                'lapangan_id' => $lap->id,
                'password' => '',
            ])
            ->assertRedirect();

        $created->refresh();
        $this->assertSame('User Jadi Admin 1', $created->name);
        $this->assertSame('admin_1', $created->role);

        // Hapus user (soft delete agar riwayat transaksi tetap aman)
        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $created))
            ->assertRedirect();

        $this->assertSoftDeleted('users', ['id' => $created->id]);
    }

    public function test_admin_cannot_delete_or_demote_self(): void
    {
        $admin = $this->createAdmin();

        $this->actingAs($admin)
            ->put(route('admin.users.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'phone' => $admin->phone,
                'role' => 'pelanggan',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame('admin', $admin->fresh()->role);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }
}
