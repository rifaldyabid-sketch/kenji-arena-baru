<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Services\MemberService;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    public function ajukan(Request $request)
    {
        $data = $request->validate([
            'nama_pelanggan' => 'required|string|max:100',
            'no_hp' => 'required|string|max:20',
            'lapangan_id' => 'required|exists:lapangan,id',
            'hari' => 'required|integer|between:0,6',
            'jam_mulai' => 'required|integer|min:0|max:23',
            'jam_selesai' => 'required|integer|min:1|max:24',
            'tanggal_mulai' => 'required|date|after_or_equal:today',
        ]);

        // Jika ada tanggal yang bentrok, MemberService melempar ValidationException
        // dan Laravel otomatis kembali ke form dengan pesan error.
        $langganan = MemberService::ajukan($data);

        $jumlahSesi = $langganan->bookings()->count();

        return redirect()
            ->route('jadwal', ['tanggal' => $langganan->mulai->toDateString()])
            ->with('sukses', sprintf(
                'Langganan member %s aktif. %d sesi setiap %s %02d:00–%02d:00 dikunci sampai %s.',
                $langganan->kode,
                $jumlahSesi,
                $langganan->labelHari(),
                $langganan->jam_mulai,
                $langganan->jam_selesai,
                $langganan->berakhir->format('d M Y')
            ));
    }
}
