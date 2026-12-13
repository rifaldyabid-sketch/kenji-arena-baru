<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lapangan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LapanganController extends Controller
{
    public function index()
    {
        $lapangan = Lapangan::withCount('bookings')->orderBy('id')->get();

        return view('admin.lapangan.index', compact('lapangan'));
    }

    public function create()
    {
        return view('admin.lapangan.form', ['lapangan' => new Lapangan(['status' => 'aktif'])]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        $data['foto'] = $request->hasFile('foto') ? $request->file('foto')->store('lapangan', 'public') : null;

        $lapangan = Lapangan::create($data);
        \App\Services\SecurityAuditService::logAudit(
            'lapangan_tambah',
            "Menambah lapangan baru: {$lapangan->nama} (Tarif Rp".number_format($lapangan->tarif_per_jam, 0, ',', '.').'/jam)',
            $request->user(),
            $request,
            'sukses',
            true
        );

        return redirect()->route('admin.lapangan.index')->with('sukses', 'Lapangan berhasil ditambahkan.');
    }

    public function edit(Lapangan $lapangan)
    {
        return view('admin.lapangan.form', compact('lapangan'));
    }

    public function update(Request $request, Lapangan $lapangan)
    {
        $data = $this->validasi($request);

        if ($request->hasFile('foto')) {
            if ($lapangan->foto) {
                Storage::disk('public')->delete($lapangan->foto);
            }
            $data['foto'] = $request->file('foto')->store('lapangan', 'public');
        } else {
            unset($data['foto']);
        }

        $tarifLama = (int) $lapangan->tarif_per_jam;
        $tarifMalamLama = $lapangan->tarifMalam();
        $jamPergantianLama = $lapangan->jamPergantianTarif();
        $lapangan->update($data);

        if (
            $tarifLama !== (int) $lapangan->tarif_per_jam
            || $tarifMalamLama !== $lapangan->tarifMalam()
            || $jamPergantianLama !== $lapangan->jamPergantianTarif()
        ) {
            \App\Models\TarifLog::create([
                'user_id' => $request->user()->id,
                'user_name' => $request->user()->name,
                'lapangan_id' => $lapangan->id,
                'lapangan_nama' => $lapangan->nama,
                'tarif_pagi_lama' => $tarifLama,
                'tarif_pagi_baru' => (int) $lapangan->tarif_per_jam,
                'tarif_malam_lama' => $tarifMalamLama,
                'tarif_malam_baru' => $lapangan->tarifMalam(),
                'jam_pergantian_lama' => $jamPergantianLama,
                'jam_pergantian_baru' => $lapangan->jamPergantianTarif(),
                'jam_buka_lama' => \App\Services\BookingService::jamBuka(),
                'jam_buka_baru' => \App\Services\BookingService::jamBuka(),
                'jam_tutup_lama' => \App\Services\BookingService::jamTutup(),
                'jam_tutup_baru' => \App\Services\BookingService::jamTutup(),
                'catatan' => 'Diubah melalui menu Kelola Lapangan.',
                'created_at' => now(),
            ]);
        }

        $infoTarif = $tarifLama !== (int) $lapangan->tarif_per_jam || $tarifMalamLama !== $lapangan->tarifMalam()
            ? ' | Perubahan tarif Pagi-Sore: Rp'.number_format($tarifLama, 0, ',', '.').' -> Rp'.number_format($lapangan->tarif_per_jam, 0, ',', '.').' | Malam: Rp'.number_format($tarifMalamLama, 0, ',', '.').' -> Rp'.number_format($lapangan->tarifMalam(), 0, ',', '.')
            : '';
        \App\Services\SecurityAuditService::logAudit(
            'lapangan_ubah',
            "Mengubah data lapangan: {$lapangan->nama}{$infoTarif}",
            $request->user(),
            $request,
            'sukses',
            $infoTarif !== ''
        );

        return redirect()->route('admin.lapangan.index')->with('sukses', 'Data lapangan diperbarui.');
    }

    public function destroy(Lapangan $lapangan)
    {
        if ($lapangan->bookings()->exists()) {
            return back()->with('error', 'Lapangan ini punya riwayat pemesanan. Ubah statusnya menjadi nonaktif saja.');
        }

        if ($lapangan->foto) {
            Storage::disk('public')->delete($lapangan->foto);
        }
        $namaHapus = $lapangan->nama;
        $lapangan->delete();
        \App\Services\SecurityAuditService::logAudit(
            'lapangan_hapus',
            "Menghapus lapangan: {$namaHapus}",
            request()->user(),
            request(),
            'sukses',
            true
        );

        return redirect()->route('admin.lapangan.index')->with('sukses', 'Lapangan dihapus.');
    }

    private function validasi(Request $request): array
    {
        $data = $request->validate([
            'nama' => 'required|string|max:100',
            'alamat' => 'nullable|string|max:255',
            'tarif_per_jam' => 'required|integer|min:0',
            'tarif_malam' => 'nullable|integer|min:0',
            'jam_pergantian_tarif' => 'nullable|integer|min:1|max:23',
            'status' => 'required|in:aktif,nonaktif',
            'foto' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
        ]);

        $data['tarif_malam'] = (int) ($data['tarif_malam'] ?? \App\Models\Setting::get('tarif_malam', 150000));
        $data['jam_pergantian_tarif'] = (int) ($data['jam_pergantian_tarif'] ?? \App\Services\BookingService::jamPergantian());

        // Centang "Segera hadir" pada form akan mengirim nilai 1, jika tidak dicentang nilainya false.
        $data['segera_hadir'] = $request->boolean('segera_hadir');

        return $data;
    }
}
