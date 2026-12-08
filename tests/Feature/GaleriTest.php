<?php

namespace Tests\Feature;

use App\Models\Galeri;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GaleriTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_crud_galeri_and_public_can_view_by_category(): void
    {
        Storage::fake('public');

        $admin = User::create([
            'name' => 'Admin Galeri',
            'email' => 'galeri@kenjiarena.test',
            'password' => 'admin12345',
            'role' => 'admin',
        ]);

        $pelanggan = User::create([
            'name' => 'Pelanggan Biasa',
            'email' => 'user.galeri@example.com',
            'password' => 'Password123!',
            'role' => 'pelanggan',
        ]);

        // Pelanggan dilarang akses halaman admin galeri
        $this->actingAs($pelanggan)
            ->get(route('admin.galeri.index'))
            ->assertRedirect();
        $this->actingAs($pelanggan)
            ->getJson(route('admin.galeri.index'))
            ->assertStatus(403);

        // 1. Admin mengunggah foto pemain & foto event
        $this->actingAs($admin)
            ->post(route('admin.galeri.store'), [
                'judul' => 'Skuad Futsal Pedekik',
                'kategori' => 'pemain',
                'tanggal' => now()->toDateString(),
                'keterangan' => 'Foto bersama usai tanding malam.',
                'foto' => UploadedFile::fake()->image('pemain.jpg'),
            ])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $this->actingAs($admin)
            ->post(route('admin.galeri.store'), [
                'judul' => 'Final Kenji Cup 2026',
                'kategori' => 'event',
                'tanggal' => now()->toDateString(),
                'keterangan' => 'Penyerahan piala juara 1.',
                'foto' => UploadedFile::fake()->image('event.jpg'),
            ])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $this->assertDatabaseCount('galeris', 2);

        $fotoPemain = Galeri::where('kategori', 'pemain')->firstOrFail();
        Storage::disk('public')->assertExists($fotoPemain->foto);

        // 2. Publik melihat galeri melalui halaman /galeri (tidak ditampilkan di Beranda) & filter kategori
        auth()->logout();
        $this->get(route('beranda'))
            ->assertOk()
            ->assertSee('Galeri')
            ->assertDontSee('Lihat Semua Galeri');

        $this->get(route('galeri.index'))
            ->assertOk()
            ->assertSee('Skuad Futsal Pedekik')
            ->assertSee('Final Kenji Cup 2026');

        $this->get(route('galeri.index', ['kategori' => 'event']))
            ->assertOk()
            ->assertSee('Final Kenji Cup 2026')
            ->assertDontSee('Skuad Futsal Pedekik');

        // 3. Admin mengedit & menghapus foto
        $this->actingAs($admin)
            ->put(route('admin.galeri.update', $fotoPemain), [
                'judul' => 'Skuad Futsal Pedekik Updated',
                'kategori' => 'pemain',
                'keterangan' => 'Keterangan diperbarui',
            ])
            ->assertRedirect();

        $this->assertSame('Skuad Futsal Pedekik Updated', $fotoPemain->fresh()->judul);

        $oldPath = $fotoPemain->foto;
        $this->actingAs($admin)
            ->delete(route('admin.galeri.destroy', $fotoPemain))
            ->assertRedirect();

        $this->assertDatabaseCount('galeris', 1);
        Storage::disk('public')->assertMissing($oldPath);
    }
}
