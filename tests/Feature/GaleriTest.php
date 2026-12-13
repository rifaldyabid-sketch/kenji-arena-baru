<?php

namespace Tests\Feature;

use App\Models\Galeri;
use App\Models\GalleryAlbum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GaleriTest extends TestCase
{
    use RefreshDatabase;

    public function test_gallery_album_folders_multi_upload_lightbox_visibility_and_rbac(): void
    {
        Storage::fake('public');

        $superAdmin = User::create([
            'name' => 'Super Admin Galeri',
            'email' => 'galeri@kenjiarena.test',
            'password' => 'admin12345',
            'role' => User::ROLE_SUPER_ADMIN,
        ]);

        $admin1 = User::create([
            'name' => 'Admin 1 Operasional',
            'email' => 'admin1.galeri@kenjiarena.test',
            'password' => 'Password123!',
            'role' => User::ROLE_ADMIN_1,
        ]);

        $pelanggan = User::create([
            'name' => 'Pelanggan Biasa',
            'email' => 'user.galeri@example.com',
            'password' => 'Password123!',
            'role' => 'pelanggan',
        ]);

        // 12. Admin selain Admin Utama (Admin 1) & Pelanggan dilarang mengelola galeri
        $this->actingAs($pelanggan)->getJson(route('admin.galeri.index'))->assertStatus(403);
        $this->actingAs($admin1)->getJson(route('admin.galeri.index'))->assertStatus(403);
        $this->actingAs($admin1)->postJson(route('admin.galeri.album.store'), [
            'nama' => 'Album Ilegal',
            'kategori' => 'pemain',
        ])->assertStatus(403);

        // 1. Admin Utama membuat 2 album baru (1 dengan sampul eksplisit)
        $this->actingAs($superAdmin)->post(route('admin.galeri.album.store'), [
            'nama' => 'Turnamen Kenji Cup 2026',
            'kategori' => 'event',
            'deskripsi' => 'Dokumentasi lengkap final Kenji Cup.',
            'urutan' => 1,
            'is_active' => '1',
            'cover_photo' => UploadedFile::fake()->image('cover-cup.jpg', 400, 300),
        ])->assertRedirect()->assertSessionHas('sukses');

        $this->actingAs($superAdmin)->post(route('admin.galeri.album.store'), [
            'nama' => 'Skuad Pemain Malam',
            'kategori' => 'pemain',
            'deskripsi' => 'Album foto pemain sesi malam.',
            'urutan' => 2,
            'is_active' => '1',
        ])->assertRedirect()->assertSessionHas('sukses');

        $albumEvent = GalleryAlbum::where('nama', 'Turnamen Kenji Cup 2026')->firstOrFail();
        $albumPemain = GalleryAlbum::where('nama', 'Skuad Pemain Malam')->firstOrFail();
        Storage::disk('public')->assertExists($albumEvent->cover_photo);

        // 2 & 3. Admin mengunggah banyak foto sekaligus (multi-upload) ke album tujuan yang benar
        $this->actingAs($superAdmin)->post(route('admin.galeri.photos.store'), [
            'album_id' => $albumEvent->id,
            'judul' => 'Momen Final',
            'keterangan' => 'Suasana lapangan final',
            'tanggal' => now()->toDateString(),
            'fotos' => [
                UploadedFile::fake()->image('final1.jpg', 300, 200),
                UploadedFile::fake()->image('final2.jpg', 300, 200),
                UploadedFile::fake()->image('final3.jpg', 300, 200),
            ],
        ])->assertRedirect()->assertSessionHas('sukses');

        $this->actingAs($superAdmin)->post(route('admin.galeri.photos.store'), [
            'album_id' => $albumPemain->id,
            'judul' => 'Tim Pedekik FC',
            'fotos' => [
                UploadedFile::fake()->image('tim1.jpg', 300, 200),
            ],
        ])->assertRedirect()->assertSessionHas('sukses');

        $this->assertSame(3, $albumEvent->photos()->count());
        $this->assertSame(1, $albumPemain->photos()->count());

        // 4. Halaman utama /galeri menampilkan folder album (bukan langsung semua foto individual) + cover + filter + pencarian
        auth()->logout();
        $this->get(route('galeri.index'))
            ->assertOk()
            ->assertSee('Turnamen Kenji Cup 2026')
            ->assertSee('3 Foto')
            ->assertSee($albumEvent->coverUrl(), false)
            ->assertDontSee('Momen Final #1');

        $this->get(route('galeri.index', ['kategori' => 'event', 'cari' => 'Kenji Cup', 'urut' => 'terbaru']))
            ->assertOk()
            ->assertSee('Turnamen Kenji Cup 2026')
            ->assertDontSee('Skuad Pemain Malam');

        // 5, 6, 7, 8, 9. Pengunjung membuka folder album -> seluruh foto album tampil + lightbox + breadcrumb + tombol kembali
        $this->get(route('galeri.show', $albumEvent))
            ->assertOk()
            ->assertSee('Turnamen Kenji Cup 2026')
            ->assertSee('Momen Final #1')
            ->assertSee('Momen Final #2')
            ->assertSee('Momen Final #3')
            ->assertDontSee('Tim Pedekik FC')
            ->assertSee('Kembali ke Semua Album')
            ->assertSee('kenji-lightbox')
            ->assertSee('1 dari 3');

        // 10. Foto tetap tersimpan setelah refresh / login ulang
        $this->actingAs($superAdmin)->get(route('galeri.show', $albumEvent))
            ->assertOk()
            ->assertSee('Momen Final #1');

        // 11. Album yang dinonaktifkan tidak tampil di publik dan 404 saat diakses langsung
        $this->actingAs($superAdmin)->post(route('admin.galeri.album.toggle', $albumPemain))
            ->assertRedirect();
        $this->assertFalse($albumPemain->fresh()->is_active);

        auth()->logout();
        $this->flushSession();
        $this->get(route('galeri.index'))->assertOk()->assertDontSee('Skuad Pemain Malam');
        $this->get(route('galeri.show', $albumPemain))->assertStatus(404);

        // Hapus album -> seluruh file foto & sampul ikut terhapus bersih dari storage
        $pathsToDelete = $albumEvent->photos()->pluck('foto')->all();
        $coverPath = $albumEvent->cover_photo;

        $this->actingAs($superAdmin)->delete(route('admin.galeri.album.destroy', $albumEvent))
            ->assertRedirect(route('admin.galeri.index'));

        $this->assertDatabaseMissing('gallery_albums', ['id' => $albumEvent->id]);
        $this->assertSame(0, Galeri::where('album_id', $albumEvent->id)->count());
        Storage::disk('public')->assertMissing($coverPath);
        foreach ($pathsToDelete as $p) {
            Storage::disk('public')->assertMissing($p);
        }
    }
}
