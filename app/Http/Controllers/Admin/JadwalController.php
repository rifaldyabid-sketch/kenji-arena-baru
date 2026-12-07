<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Jadwal;
use App\Models\Lapangan;
use App\Services\BookingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class JadwalController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['tanggal' => 'nullable|date']);
        $tanggal = $request->query('tanggal', now()->toDateString());

        $lapangan = Lapangan::orderBy('id')->get();
        $jadwal = Jadwal::with('lapangan')
            ->whereDate('tanggal', $tanggal)
            ->orderBy('jam_mulai')
            ->get();

        $jamBuka = BookingService::jamBuka();
        $jamTutup = BookingService::jamTutup();
        $grid = $lapangan->mapWithKeys(fn (Lapangan $l) => [$l->id => BookingService::gridSlot($l, $tanggal)]);

        return view('admin.jadwal.index', compact('lapangan', 'jadwal', 'tanggal', 'grid', 'jamBuka', 'jamTutup'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'lapangan_id' => 'required|exists:lapangan,id',
            'tanggal' => 'required|date',
            'jam_mulai' => 'required|integer|min:0|max:23',
            'jam_selesai' => 'required|integer|min:1|max:24',
            'status' => 'required|in:tersedia,ditutup',
            'keterangan' => 'nullable|string|max:150',
        ]);

        BookingService::validasiJam((int) $data['jam_mulai'], (int) $data['jam_selesai']);

        // Menutup lapangan tidak boleh menimpa booking yang sudah ada.
        if ($data['status'] === 'ditutup') {
            $adaBooking = Booking::where('lapangan_id', $data['lapangan_id'])
                ->whereDate('tanggal', $data['tanggal'])
                ->whereIn('status', BookingService::STATUS_AKTIF)
                ->where('jam_mulai', '<', $data['jam_selesai'])
                ->where('jam_selesai', '>', $data['jam_mulai'])
                ->exists();

            if ($adaBooking) {
                throw ValidationException::withMessages([
                    'jam_mulai' => 'Ada pemesanan aktif pada rentang jam ini. Reset atau tolak booking tersebut terlebih dahulu.',
                ]);
            }
        }

        Jadwal::create($data);

        return back()->with('sukses', 'Jadwal berhasil disimpan.');
    }

    /** Ubah status 1 slot jam secara cepat menjadi Tersedia atau Tidak Tersedia. */
    public function toggle(Request $request)
    {
        $data = $request->validate([
            'lapangan_id' => 'required|exists:lapangan,id',
            'tanggal' => 'required|date',
            'jam' => 'required|integer|min:0|max:23',
            'aksi' => 'required|in:tersedia,tidak_tersedia',
        ]);

        $lapanganId = (int) $data['lapangan_id'];
        $tanggal = $data['tanggal'];
        $jam = (int) $data['jam'];
        $jamSelesai = $jam + 1;

        BookingService::validasiJam($jam, $jamSelesai);

        DB::transaction(function () use ($lapanganId, $tanggal, $jam, $jamSelesai, $data) {
            if ($data['aksi'] === 'tidak_tersedia') {
                // Jika sudah ditutup, tidak perlu duplikasi.
                $sudahTutup = Jadwal::where('lapangan_id', $lapanganId)
                    ->whereDate('tanggal', $tanggal)
                    ->where('status', 'ditutup')
                    ->where('jam_mulai', '<', $jamSelesai)
                    ->where('jam_selesai', '>', $jam)
                    ->exists();

                if (! $sudahTutup) {
                    Jadwal::create([
                        'lapangan_id' => $lapanganId,
                        'tanggal' => $tanggal,
                        'jam_mulai' => $jam,
                        'jam_selesai' => $jamSelesai,
                        'status' => 'ditutup',
                        'keterangan' => 'Ditandai tidak tersedia oleh admin',
                    ]);
                }

                return;
            }

            // Aksi: buat tersedia -> hapus/potong penutupan jadwal & lepas booking aktif pada jam ini.
            $penutupan = Jadwal::where('lapangan_id', $lapanganId)
                ->whereDate('tanggal', $tanggal)
                ->where('status', 'ditutup')
                ->where('jam_mulai', '<', $jamSelesai)
                ->where('jam_selesai', '>', $jam)
                ->get();

            foreach ($penutupan as $j) {
                $awalLama = (int) $j->jam_mulai;
                $akhirLama = (int) $j->jam_selesai;
                $ket = $j->keterangan;
                $j->delete();

                if ($awalLama < $jam) {
                    Jadwal::create([
                        'lapangan_id' => $lapanganId,
                        'tanggal' => $tanggal,
                        'jam_mulai' => $awalLama,
                        'jam_selesai' => $jam,
                        'status' => 'ditutup',
                        'keterangan' => $ket,
                    ]);
                }
                if ($akhirLama > $jamSelesai) {
                    Jadwal::create([
                        'lapangan_id' => $lapanganId,
                        'tanggal' => $tanggal,
                        'jam_mulai' => $jamSelesai,
                        'jam_selesai' => $akhirLama,
                        'status' => 'ditutup',
                        'keterangan' => $ket,
                    ]);
                }
            }

            Booking::where('lapangan_id', $lapanganId)
                ->whereDate('tanggal', $tanggal)
                ->whereIn('status', BookingService::STATUS_AKTIF)
                ->where('jam_mulai', '<', $jamSelesai)
                ->where('jam_selesai', '>', $jam)
                ->update([
                    'status' => 'ditolak',
                    'catatan_admin' => 'Jadwal direset menjadi tersedia oleh admin',
                ]);
        });

        $labelJam = sprintf('%02d:00–%02d:00', $jam, $jamSelesai);
        $pesan = $data['aksi'] === 'tersedia'
            ? "Slot {$labelJam} berhasil direset menjadi Tersedia."
            : "Slot {$labelJam} berhasil diubah menjadi Tidak Tersedia.";

        return back()->with('sukses', $pesan);
    }

    /** Reset seluruh jadwal pada tanggal terpilih (atau tutup seharian). */
    public function reset(Request $request)
    {
        $data = $request->validate([
            'tanggal' => 'required|date',
            'lapangan_id' => 'nullable|exists:lapangan,id',
            'mode' => 'required|in:reset_tutup,reset_semua,tutup_seharian',
        ]);

        $tanggal = $data['tanggal'];
        $lapanganId = isset($data['lapangan_id']) ? (int) $data['lapangan_id'] : null;
        $mode = $data['mode'];

        DB::transaction(function () use ($tanggal, $lapanganId, $mode) {
            if ($mode === 'tutup_seharian') {
                $targetLapangan = $lapanganId
                    ? Lapangan::whereKey($lapanganId)->get()
                    : Lapangan::bisaDipesan()->get();

                $buka = BookingService::jamBuka();
                $tutup = BookingService::jamTutup();

                foreach ($targetLapangan as $lap) {
                    Jadwal::where('lapangan_id', $lap->id)
                        ->whereDate('tanggal', $tanggal)
                        ->where('status', 'ditutup')
                        ->delete();

                    Jadwal::create([
                        'lapangan_id' => $lap->id,
                        'tanggal' => $tanggal,
                        'jam_mulai' => $buka,
                        'jam_selesai' => $tutup,
                        'status' => 'ditutup',
                        'keterangan' => 'Lapangan ditutup seharian oleh admin',
                    ]);
                }

                return;
            }

            // Hapus semua penutupan jadwal pada tanggal tersebut
            Jadwal::whereDate('tanggal', $tanggal)
                ->when($lapanganId, fn ($q) => $q->where('lapangan_id', $lapanganId))
                ->delete();

            if ($mode === 'reset_semua') {
                Booking::whereDate('tanggal', $tanggal)
                    ->when($lapanganId, fn ($q) => $q->where('lapangan_id', $lapanganId))
                    ->whereNull('langganan_id')
                    ->whereIn('status', BookingService::STATUS_AKTIF)
                    ->update([
                        'status' => 'ditolak',
                        'catatan_admin' => 'Jadwal direset oleh admin',
                    ]);
            }
        });

        $pesan = match ($mode) {
            'tutup_seharian' => "Seluruh jam pada tanggal {$tanggal} berhasil diubah menjadi Tidak Tersedia.",
            'reset_semua' => "Jadwal tanggal {$tanggal} berhasil direset (penutupan & booking reguler dilepas menjadi Tersedia).",
            default => "Semua penutupan jadwal pada tanggal {$tanggal} berhasil direset menjadi Tersedia.",
        };

        return back()->with('sukses', $pesan);
    }

    public function destroy(Jadwal $jadwal)
    {
        $jadwal->delete();

        return back()->with('sukses', 'Jadwal dihapus.');
    }
}
