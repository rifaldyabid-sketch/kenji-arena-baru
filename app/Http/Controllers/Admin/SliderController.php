<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HomeSlide;
use App\Services\SecurityAuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SliderController extends Controller
{
    public function index()
    {
        HomeSlide::ensureDefaults();

        $slides = HomeSlide::orderBy('urutan')->orderBy('id')->get();

        return view('admin.slider.index', compact('slides'));
    }

    public function update(Request $request, HomeSlide $slide)
    {
        $data = $request->validate([
            'judul' => 'required|string|max:150',
            'subjudul' => 'nullable|string|max:120',
            'deskripsi' => 'nullable|string|max:600',
            'tombol_teks' => 'required|string|max:60',
            'urutan' => 'required|integer|min:1|max:20',
            'is_active' => 'nullable|boolean',
            'cover_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'hapus_cover' => 'nullable|boolean',
        ], [
            'cover_image.image' => 'Gambar cover harus berupa JPG, PNG, atau WEBP.',
            'cover_image.max' => 'Ukuran gambar cover maksimal 5 MB.',
        ]);

        if ($request->hasFile('cover_image')) {
            if ($slide->cover_image) {
                Storage::disk('public')->delete($slide->cover_image);
            }
            $slide->cover_image = $request->file('cover_image')->store('slider', 'public');
        } elseif ($request->boolean('hapus_cover')) {
            if ($slide->cover_image) {
                Storage::disk('public')->delete($slide->cover_image);
            }
            $slide->cover_image = null;
        }

        $slide->judul = trim($data['judul']);
        $slide->subjudul = trim((string) ($data['subjudul'] ?? ''));
        $slide->deskripsi = trim((string) ($data['deskripsi'] ?? ''));
        $slide->tombol_teks = trim($data['tombol_teks']);
        $slide->urutan = (int) $data['urutan'];
        $slide->is_active = $request->boolean('is_active');
        $slide->save();

        SecurityAuditService::logAudit(
            'slider_ubah',
            "Memperbarui slide beranda '{$slide->kategori}' (Urutan: {$slide->urutan}, Aktif: ".($slide->is_active ? 'Ya' : 'Tidak').')',
            $request->user(),
            $request
        );

        return back()->with('sukses', 'Pengaturan slide "'.ucfirst($slide->kategori).'" berhasil disimpan dan langsung tampil di Beranda.');
    }
}
