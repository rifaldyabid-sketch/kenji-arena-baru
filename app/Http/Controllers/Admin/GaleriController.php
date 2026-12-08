<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Galeri;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class GaleriController extends Controller
{
    public function index(Request $request)
    {
        $kategori = $request->query('kategori');

        $daftar = Galeri::query()
            ->when($kategori && array_key_exists($kategori, Galeri::KATEGORI), fn ($q) => $q->where('kategori', $kategori))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('admin.galeri.index', [
            'daftar' => $daftar,
            'kategoriAktif' => $kategori,
            'kategoriList' => Galeri::KATEGORI,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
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

        $data['foto'] = $request->file('foto')->store('galeri', 'public');

        Galeri::create($data);

        return back()->with('sukses', 'Foto galeri berhasil ditambahkan.');
    }

    public function update(Request $request, Galeri $galeri)
    {
        $data = $request->validate([
            'judul' => 'required|string|max:150',
            'kategori' => 'required|in:'.implode(',', array_keys(Galeri::KATEGORI)),
            'tanggal' => 'nullable|date',
            'keterangan' => 'nullable|string|max:500',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
        ]);

        if ($request->hasFile('foto')) {
            if ($galeri->foto) {
                Storage::disk('public')->delete($galeri->foto);
            }
            $data['foto'] = $request->file('foto')->store('galeri', 'public');
        } else {
            unset($data['foto']);
        }

        $galeri->update($data);

        return back()->with('sukses', 'Foto galeri berhasil diperbarui.');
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
