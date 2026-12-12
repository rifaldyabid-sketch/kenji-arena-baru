<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Event;
use App\Models\HomeSlide;
use App\Models\Lapangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HomeSliderTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_shows_live_status_and_four_dynamic_slider_categories_managed_by_admin(): void
    {
        Storage::fake('public');

        $lapangan = Lapangan::create([
            'nama' => 'Lapangan Utama',
            'fasilitas' => 'Parkir luas, Toilet bersih',
            'tarif_per_jam' => 100000,
            'status' => 'aktif',
            'segera_hadir' => false,
        ]);

        Booking::create([
            'kode' => 'KA-SLD01',
            'lapangan_id' => $lapangan->id,
            'nama_pelanggan' => 'Dani',
            'no_hp' => '08123456789',
            'tanggal' => now()->toDateString(),
            'jam_mulai' => 10,
            'jam_selesai' => 12,
            'total' => 200000,
            'status' => 'dikonfirmasi',
        ]);

        Event::create([
            'judul' => 'Turnamen Futsal Kenji Cup',
            'slug' => 'turnamen-futsal-kenji-cup',
            'kategori' => 'Turnamen',
            'lokasi' => 'Lapangan Utama',
            'tanggal_mulai' => now()->addDays(5)->toDateString(),
            'biaya_daftar' => 150000,
            'kuota_tim' => 16,
            'deskripsi' => 'Kompetisi futsal bergengsi Kenji Arena.',
            'status' => 'buka',
        ]);

        // 1. Beranda menampilkan LIVE STATUS + 4 kategori slider otomatis dengan data nyata
        $this->get(route('beranda'))
            ->assertOk()
            ->assertSee('LIVE STATUS LAPANGAN HARI INI')
            ->assertSee('kenji-home-slider')
            ->assertSee('data-slide-kategori="galeri"', false)
            ->assertSee('data-slide-kategori="jadwal"', false)
            ->assertSee('data-slide-kategori="fasilitas"', false)
            ->assertSee('data-slide-kategori="event"', false)
            ->assertSee('2 Slot Booked')
            ->assertSee('Turnamen Futsal Kenji Cup');

        // 2. Admin dapat mengelola urutan, status aktif/nonaktif, & gambar cover slide
        $admin = User::create([
            'name' => 'Admin Slider',
            'email' => 'slider@kenjiarena.test',
            'password' => 'Admin12345!',
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.slider.index'))
            ->assertOk()
            ->assertSee('Slider Beranda');

        $slideFasilitas = HomeSlide::where('kategori', 'fasilitas')->firstOrFail();

        $this->actingAs($admin)
            ->put(route('admin.slider.update', $slideFasilitas), [
                'judul' => 'Fasilitas Premium Updated',
                'subjudul' => 'FASILITAS',
                'deskripsi' => 'Ruang tunggu dan parkir luas.',
                'tombol_teks' => 'Lihat Fasilitas',
                'urutan' => 1,
                'is_active' => '0',
                'cover_image' => UploadedFile::fake()->image('cover-fasilitas.jpg', 400, 240),
            ])
            ->assertRedirect()
            ->assertSessionHas('sukses');

        $slideFasilitas->refresh();
        $this->assertFalse($slideFasilitas->is_active);
        $this->assertNotNull($slideFasilitas->cover_image);
        Storage::disk('public')->assertExists($slideFasilitas->cover_image);

        // Slide yang dinonaktifkan otomatis hilang dari Beranda
        auth()->logout();
        $this->get(route('beranda'))
            ->assertOk()
            ->assertDontSee('data-slide-kategori="fasilitas"', false)
            ->assertSee('data-slide-kategori="galeri"', false);
    }
}
