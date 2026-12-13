<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Lapangan;
use App\Models\Setting;
use App\Models\TarifLog;
use App\Services\BookingService;
use App\Services\SecurityAuditService;
use App\Support\Fmt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class HargaController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $isSuperAdmin = $user->isSuperAdmin();
        $assignedId = $user->assignedLapanganId();

        $lapanganList = Lapangan::query()
            ->when($user->isOperationalAdmin(), fn ($q) => $q->where('id', $assignedId ?? -1))
            ->orderBy('id')
            ->get();

        $globalHarga = [
            'tarif_pagi_sore' => (int) Setting::get('tarif_pagi_sore', 100000),
            'tarif_malam' => (int) Setting::get('tarif_malam', 150000),
            'jam_pergantian_tarif' => BookingService::jamPergantian(),
            'jam_buka' => BookingService::jamBuka(),
            'jam_tutup' => BookingService::jamTutup(),
        ];

        $logs = TarifLog::with('lapangan')
            ->when($user->isOperationalAdmin(), function ($q) use ($assignedId) {
                $q->where(function ($sub) use ($assignedId) {
                    $sub->whereNull('lapangan_id')
                        ->orWhere('lapangan_id', $assignedId ?? -1);
                });
            })
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        return view('admin.harga.index', compact(
            'lapanganList',
            'globalHarga',
            'logs',
            'isSuperAdmin'
        ));
    }

    public function update(Request $request)
    {
        abort_unless($request->user()?->isSuperAdmin(), 403, 'Hanya Admin Utama yang dapat mengubah pengaturan harga.');

        $data = $request->validate([
            'target_lapangan_id' => 'required|string',
            'tarif_pagi_sore' => 'required|integer|min:0|max:100000000',
            'tarif_malam' => 'required|integer|min:0|max:100000000',
            'jam_pergantian_tarif' => 'required|integer|min:1|max:23',
            'jam_buka' => 'required|integer|min:0|max:23',
            'jam_tutup' => 'required|integer|min:1|max:24|gt:jam_buka',
            'catatan' => 'nullable|string|max:500',
        ], [
            'tarif_pagi_sore.required' => 'Harga pagi–sore wajib diisi.',
            'tarif_malam.required' => 'Harga malam wajib diisi.',
            'jam_pergantian_tarif.required' => 'Jam pergantian tarif wajib diisi.',
            'jam_tutup.gt' => 'Jam tutup harus lebih besar dari jam buka.',
        ]);

        $jamBukaBaru = (int) $data['jam_buka'];
        $jamTutupBaru = (int) $data['jam_tutup'];
        $jamPergantianBaru = (int) $data['jam_pergantian_tarif'];

        if ($jamPergantianBaru < $jamBukaBaru || $jamPergantianBaru > $jamTutupBaru) {
            throw ValidationException::withMessages([
                'jam_pergantian_tarif' => "Jam pergantian tarif harus berada di dalam jam operasional ({$jamBukaBaru}:00–{$jamTutupBaru}:00).",
            ]);
        }

        $targetRaw = trim($data['target_lapangan_id']);
        $targetLapangan = null;
        if ($targetRaw !== 'semua') {
            $targetLapangan = Lapangan::find($targetRaw);
            if (! $targetLapangan) {
                throw ValidationException::withMessages([
                    'target_lapangan_id' => 'Lapangan yang dipilih tidak ditemukan.',
                ]);
            }
        }

        $tarifPagiBaru = (int) $data['tarif_pagi_sore'];
        $tarifMalamBaru = (int) $data['tarif_malam'];

        DB::transaction(function () use (
            $request,
            $targetLapangan,
            $tarifPagiBaru,
            $tarifMalamBaru,
            $jamPergantianBaru,
            $jamBukaBaru,
            $jamTutupBaru,
            $data
        ) {
            $jamBukaLama = BookingService::jamBuka();
            $jamTutupLama = BookingService::jamTutup();

            if ($targetLapangan) {
                $tarifPagiLama = $targetLapangan->tarifPagiSore();
                $tarifMalamLama = $targetLapangan->tarifMalam();
                $jamPergantianLama = $targetLapangan->jamPergantianTarif();

                $targetLapangan->update([
                    'tarif_per_jam' => $tarifPagiBaru,
                    'tarif_malam' => $tarifMalamBaru,
                    'jam_pergantian_tarif' => $jamPergantianBaru,
                ]);
            } else {
                $tarifPagiLama = (int) Setting::get('tarif_pagi_sore', 100000);
                $tarifMalamLama = (int) Setting::get('tarif_malam', 150000);
                $jamPergantianLama = BookingService::jamPergantian();

                Setting::set('tarif_pagi_sore', (string) $tarifPagiBaru);
                Setting::set('tarif_malam', (string) $tarifMalamBaru);
                Setting::set('jam_pergantian_tarif', (string) $jamPergantianBaru);

                Lapangan::query()->update([
                    'tarif_per_jam' => $tarifPagiBaru,
                    'tarif_malam' => $tarifMalamBaru,
                    'jam_pergantian_tarif' => $jamPergantianBaru,
                ]);
            }

            Setting::set('jam_buka', (string) $jamBukaBaru);
            Setting::set('jam_tutup', (string) $jamTutupBaru);

            TarifLog::create([
                'user_id' => $request->user()->id,
                'user_name' => $request->user()->name,
                'lapangan_id' => $targetLapangan?->id,
                'lapangan_nama' => $targetLapangan ? $targetLapangan->nama : 'Semua Lapangan',
                'tarif_pagi_lama' => $tarifPagiLama,
                'tarif_pagi_baru' => $tarifPagiBaru,
                'tarif_malam_lama' => $tarifMalamLama,
                'tarif_malam_baru' => $tarifMalamBaru,
                'jam_pergantian_lama' => $jamPergantianLama,
                'jam_pergantian_baru' => $jamPergantianBaru,
                'jam_buka_lama' => $jamBukaLama,
                'jam_buka_baru' => $jamBukaBaru,
                'jam_tutup_lama' => $jamTutupLama,
                'jam_tutup_baru' => $jamTutupBaru,
                'catatan' => filled($data['catatan'] ?? null) ? trim((string) $data['catatan']) : null,
                'created_at' => now(),
            ]);

            $targetNama = $targetLapangan ? $targetLapangan->nama : 'Semua Lapangan';
            SecurityAuditService::logAudit(
                'harga_ubah',
                "Admin Utama memperbarui tarif ({$targetNama}): Pagi-Sore ".Fmt::rupiah($tarifPagiBaru).', Malam '.Fmt::rupiah($tarifMalamBaru).", Pergantian ".Fmt::jam($jamPergantianBaru).", Operasional ".Fmt::jam($jamBukaBaru).'–'.Fmt::jam($jamTutupBaru),
                $request->user(),
                $request,
                'sukses',
                true
            );
        });

        return back()->with('sukses', 'Pengaturan harga sewa & jam operasional berhasil disimpan. Transaksi booking lama tetap memakai harga sebelumnya.');
    }
}
