<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Galeri;
use App\Models\GalleryAlbum;
use App\Services\SecurityAuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class GaleriController extends Controller
{
    public function index(Request $request)
    {
        GalleryAlbum::ensureDefaults();

        $kategori = $request->query('kategori');
        $albumId = $request->filled('album_id') ? (int) $request->query('album_id') : null;

        $albums = GalleryAlbum::withCount('photos')
            ->with(['latestPhoto', 'photos' => fn ($q) => $q->limit(2)])
            ->orderBy('urutan')
            ->orderByDesc('id')
            ->get();

        $albumAktif = $albumId ? $albums->firstWhere('id', $albumId) : null;

        $daftar = Galeri::with('album:id,nama,slug')
            ->when($albumAktif, fn ($q) => $q->where('album_id', $albumAktif->id))
            ->when(! $albumAktif && $kategori && array_key_exists($kategori, Galeri::KATEGORI), fn ($q) => $q->where('kategori', $kategori))
            ->orderBy('urutan')
            ->orderByDesc('id')
            ->paginate(24)
            ->withQueryString();

        return view('admin.galeri.index', [
            'albums' => $albums,
            'albumAktif' => $albumAktif,
            'daftar' => $daftar,
            'kategoriAktif' => $kategori,
            'kategoriList' => GalleryAlbum::KATEGORI,
        ]);
    }

    /** Buat Folder / Album Foto Baru. */
    public function storeAlbum(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:150',
            'kategori' => 'required|in:'.implode(',', array_keys(GalleryAlbum::KATEGORI)),
            'deskripsi' => 'nullable|string|max:600',
            'urutan' => 'nullable|integer|min:0|max:9999',
            'is_active' => 'nullable|boolean',
            'cover_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ], [
            'nama.required' => 'Nama album wajib diisi.',
            'cover_photo.image' => 'Foto sampul harus berupa gambar (JPG, PNG, WEBP).',
            'cover_photo.max' => 'Ukuran foto sampul maksimal 5 MB.',
        ]);

        $coverPath = $request->hasFile('cover_photo')
            ? $request->file('cover_photo')->store('galeri', 'public')
            : null;

        $album = GalleryAlbum::create([
            'nama' => trim($data['nama']),
            'slug' => GalleryAlbum::uniqueSlug($data['nama']),
            'kategori' => $data['kategori'],
            'deskripsi' => filled($data['deskripsi'] ?? null) ? trim((string) $data['deskripsi']) : null,
            'cover_photo' => $coverPath,
            'urutan' => (int) ($data['urutan'] ?? (GalleryAlbum::max('urutan') + 1)),
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : true,
        ]);

        SecurityAuditService::logAudit('galeri_album_tambah', "Menambah album galeri: {$album->nama}", $request->user(), $request);

        return back()->with('sukses', "Album \"{$album->nama}\" berhasil dibuat.");
    }

    /** Perbarui Folder / Album Foto. */
    public function updateAlbum(Request $request, GalleryAlbum $album)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:150',
            'kategori' => 'required|in:'.implode(',', array_keys(GalleryAlbum::KATEGORI)),
            'deskripsi' => 'nullable|string|max:600',
            'urutan' => 'nullable|integer|min:0|max:9999',
            'is_active' => 'nullable|boolean',
            'cover_photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        $update = [
            'nama' => trim($data['nama']),
            'slug' => GalleryAlbum::uniqueSlug($data['nama'], $album->id),
            'kategori' => $data['kategori'],
            'deskripsi' => filled($data['deskripsi'] ?? null) ? trim((string) $data['deskripsi']) : null,
            'urutan' => (int) ($data['urutan'] ?? $album->urutan),
            'is_active' => $request->boolean('is_active'),
        ];

        if ($request->hasFile('cover_photo')) {
            if ($album->cover_photo) {
                Storage::disk('public')->delete($album->cover_photo);
            }
            $update['cover_photo'] = $request->file('cover_photo')->store('galeri', 'public');
        }

        $album->update($update);
        $album->photos()->update(['kategori' => $album->kategori]);

        SecurityAuditService::logAudit('galeri_album_ubah', "Memperbarui album galeri: {$album->nama}", $request->user(), $request);

        return back()->with('sukses', "Album \"{$album->nama}\" berhasil diperbarui.");
    }

    /** Aktifkan / Nonaktifkan Album dengan 1 klik. */
    public function toggleAlbum(Request $request, GalleryAlbum $album)
    {
        $album->update(['is_active' => ! $album->is_active]);

        return back()->with('sukses', "Album \"{$album->nama}\" sekarang ".($album->is_active ? 'ditampilkan di publik' : 'disembunyikan dari publik').'.');
    }

    /** Hapus Album beserta seluruh file foto di dalamnya dengan bersih. */
    public function destroyAlbum(Request $request, GalleryAlbum $album)
    {
        $nama = $album->nama;
        $photos = $album->photos()->get();

        foreach ($photos as $photo) {
            if ($photo->foto) {
                Storage::disk('public')->delete($photo->foto);
            }
        }

        if ($album->cover_photo) {
            Storage::disk('public')->delete($album->cover_photo);
        }

        $album->delete();

        SecurityAuditService::logAudit('galeri_album_hapus', "Menghapus album galeri: {$nama} beserta {$photos->count()} foto", $request->user(), $request, 'sukses', true);

        return redirect()->route('admin.galeri.index')->with('sukses', "Album \"{$nama}\" dan seluruh fotonya berhasil dihapus.");
    }

    /** Upload Banyak Foto Sekaligus ke Album Tujuan (tidak terbatas). */
    public function storePhotos(Request $request)
    {
        $data = $request->validate([
            'album_id' => 'required|integer|exists:gallery_albums,id',
            'judul' => 'nullable|string|max:150',
            'tanggal' => 'nullable|date',
            'keterangan' => 'nullable|string|max:500',
            'fotos' => 'required|array|min:1',
            'fotos.*' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ], [
            'album_id.required' => 'Pilih folder album tujuan terlebih dahulu.',
            'fotos.required' => 'Pilih minimal 1 foto untuk diunggah.',
            'fotos.*.image' => 'Setiap file wajib berupa gambar (JPG, PNG, WEBP).',
            'fotos.*.max' => 'Ukuran setiap foto maksimal 5 MB.',
        ]);

        $album = GalleryAlbum::findOrFail($data['album_id']);
        $baseUrutan = (int) ($album->photos()->max('urutan') ?? 0);
        $files = $request->file('fotos', []);
        $count = 0;

        foreach ($files as $idx => $file) {
            $path = $file->store('galeri', 'public');
            $baseName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $judulFoto = filled($data['judul'] ?? null)
                ? (count($files) > 1 ? trim((string) $data['judul']).' #'.($idx + 1) : trim((string) $data['judul']))
                : (trim((string) $baseName) ?: $album->nama.' #'.($baseUrutan + $idx + 1));

            Galeri::create([
                'album_id' => $album->id,
                'judul' => mb_substr($judulFoto, 0, 150),
                'kategori' => $album->kategori,
                'keterangan' => filled($data['keterangan'] ?? null) ? trim((string) $data['keterangan']) : null,
                'foto' => $path,
                'tanggal' => $data['tanggal'] ?? now()->toDateString(),
                'urutan' => $baseUrutan + $idx + 1,
            ]);
            $count++;
        }

        return back()->with('sukses', "{$count} foto berhasil diunggah ke album \"{$album->nama}\".");
    }

    /** Endpoint tunggal (kompatibel dengan alur tambah foto satuan). */
    public function store(Request $request)
    {
        GalleryAlbum::ensureDefaults();

        $data = $request->validate([
            'album_id' => 'nullable|integer|exists:gallery_albums,id',
            'judul' => 'required|string|max:150',
            'kategori' => 'required|in:'.implode(',', array_keys(Galeri::KATEGORI)),
            'tanggal' => 'nullable|date',
            'keterangan' => 'nullable|string|max:500',
            'foto' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
        ], [
            'foto.required' => 'Foto wajib diunggah.',
            'foto.image' => 'File harus berupa gambar (JPG, PNG, WEBP).',
            'foto.max' => 'Ukuran foto maksimal 5 MB.',
        ]);

        $album = ! empty($data['album_id'])
            ? GalleryAlbum::find($data['album_id'])
            : GalleryAlbum::where('kategori', $data['kategori'])->orderBy('urutan')->first();

        $data['album_id'] = $album?->id;
        $data['kategori'] = $album?->kategori ?? $data['kategori'];
        $data['foto'] = $request->file('foto')->store('galeri', 'public');
        $data['urutan'] = $album ? ((int) ($album->photos()->max('urutan') ?? 0) + 1) : 1;

        Galeri::create($data);

        return back()->with('sukses', 'Foto galeri berhasil ditambahkan.');
    }

    public function update(Request $request, Galeri $galeri)
    {
        $data = $request->validate([
            'album_id' => 'nullable|integer|exists:gallery_albums,id',
            'judul' => 'required|string|max:150',
            'kategori' => 'nullable|in:'.implode(',', array_keys(Galeri::KATEGORI)),
            'tanggal' => 'nullable|date',
            'keterangan' => 'nullable|string|max:500',
            'urutan' => 'nullable|integer|min:0|max:99999',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        if (! empty($data['album_id'])) {
            $album = GalleryAlbum::find($data['album_id']);
            if ($album) {
                $data['kategori'] = $album->kategori;
            }
        } elseif (empty($data['kategori'])) {
            $data['kategori'] = $galeri->kategori;
        }

        if ($request->hasFile('foto')) {
            if ($galeri->foto) {
                Storage::disk('public')->delete($galeri->foto);
            }
            $data['foto'] = $request->file('foto')->store('galeri', 'public');
        } else {
            unset($data['foto']);
        }

        $data['urutan'] = (int) ($data['urutan'] ?? $galeri->urutan);
        $galeri->update($data);

        return back()->with('sukses', 'Foto galeri berhasil diperbarui.');
    }

    /** Pilih foto ini sebagai sampul utama albumnya. */
    public function setCover(Galeri $galeri)
    {
        $album = $galeri->album;
        if (! $album) {
            return back()->with('error', 'Foto ini belum terhubung ke album mana pun.');
        }

        $album->photos()->update(['is_cover' => false]);
        $galeri->update(['is_cover' => true]);

        if ($album->cover_photo) {
            Storage::disk('public')->delete($album->cover_photo);
            $album->update(['cover_photo' => null]);
        }

        return back()->with('sukses', "Foto \"{$galeri->judul}\" dijadikan sampul utama album \"{$album->nama}\".");
    }

    public function destroy(Galeri $galeri)
    {
        if ($galeri->foto) {
            Storage::disk('public')->delete($galeri->foto);
        }

        $galeri->delete();

        return back()->with('sukses', 'Foto galeri dihapus.');
    }
}
