<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\PaymentConfig;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PengaturanController extends Controller
{
    public function index()
    {
        $pengaturan = Setting::pluck('value', 'key');

        return view('admin.pengaturan.index', compact('pengaturan'));
    }

    public function update(Request $request)
    {
        $rules = array_merge([
            'nama_brand' => 'required|string|max:100',
            'tagline' => 'nullable|string|max:200',
            'promo_teks' => 'nullable|string|max:300',
            'deskripsi_hero' => 'nullable|string|max:500',
            'jam_buka' => 'required|integer|min:0|max:23',
            'jam_tutup' => 'required|integer|min:1|max:24|gt:jam_buka',
            'telepon' => 'nullable|string|max:30',
            'alamat' => 'nullable|string|max:300',
            'fasilitas' => 'nullable|string|max:2000',
            'peraturan' => 'nullable|string|max:4000',
            'background' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'hapus_background' => 'nullable|boolean',
        ], PaymentConfig::validationRules());

        $data = $request->validate($rules);

        // Background: upload gambar baru atau hapus yang lama.
        $lama = Setting::get('background_hero');

        if ($request->hasFile('background') || $request->boolean('hapus_background')) {
            if ($lama) {
                Storage::disk('public')->delete($lama);
            }
            Setting::set('background_hero', $request->hasFile('background')
                ? $request->file('background')->store('background', 'public')
                : null);
        }

        $paymentKeys = array_keys(PaymentConfig::validationRules());
        PaymentConfig::saveFromRequest($request, array_intersect_key($data, array_flip($paymentKeys)));

        $kecuali = array_merge(['background', 'hapus_background'], $paymentKeys);

        foreach (array_diff_key($data, array_flip($kecuali)) as $key => $value) {
            Setting::set($key, is_string($value) ? trim($value) : $value);
        }

        return back()->with('sukses', 'Pengaturan website disimpan.');
    }

    public function peraturan()
    {
        $peraturan = (string) Setting::get('peraturan', '');

        return view('admin.peraturan.index', compact('peraturan'));
    }

    public function updatePeraturan(Request $request)
    {
        $data = $request->validate([
            'peraturan' => 'nullable|string|max:4000',
        ], [
            'peraturan.max' => 'Peraturan maksimal 4.000 karakter.',
        ]);

        Setting::set('peraturan', trim((string) ($data['peraturan'] ?? '')));

        return back()->with('sukses', 'Peraturan lapangan berhasil disimpan.');
    }
}
