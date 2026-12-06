<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Jadwal;
use App\Models\Lapangan;
use App\Services\BookingService;
use Illuminate\Http\Request;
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

        return view('admin.jadwal.index', compact('lapangan', 'jadwal', 'tanggal'));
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
                    'jam_mulai' => 'Ada pemesanan aktif pada rentang jam ini. Tolak atau selesaikan booking tersebut dulu.',
                ]);
            }
        }

        Jadwal::create($data);

        return back()->with('sukses', 'Jadwal disimpan.');
    }

    public function destroy(Jadwal $jadwal)
    {
        $jadwal->delete();

        return back()->with('sukses', 'Jadwal dihapus.');
    }
}
