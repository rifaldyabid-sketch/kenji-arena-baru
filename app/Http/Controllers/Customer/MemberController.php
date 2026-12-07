<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Langganan;
use App\Models\Lapangan;
use App\Models\Member;
use App\Services\BookingService;
use App\Services\MemberService;
use App\Support\Fmt;
use App\Support\PaymentConfig;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MemberController extends Controller
{
    /** Halaman khusus Pendaftaran & Status Member (terpisah dari Booking reguler). */
    public function index(Request $request)
    {
        MemberService::sinkronkanMasaAktif();

        $user = $request->user();
        $lapangan = Lapangan::bisaDipesan()->orderBy('id')->get();
        $jamBuka = BookingService::jamBuka();
        $jamTutup = BookingService::jamTutup();
        $paymentChannels = PaymentConfig::channels();

        $userPhone = Fmt::normalizePhone((string) $user->phone);
        $member = $userPhone !== ''
            ? Member::all()->first(fn (Member $m) => Fmt::normalizePhone((string) $m->no_hp) === $userPhone)
            : null;

        $riwayatLangganan = $member
            ? Langganan::with(['lapangan', 'bookings.pembayaran'])
                ->where('member_id', $member->id)
                ->latest('id')
                ->get()
            : collect();

        return view('customer.member', compact(
            'lapangan',
            'jamBuka',
            'jamTutup',
            'paymentChannels',
            'member',
            'riwayatLangganan'
        ));
    }

    /** Pengajuan Member 1 bulan dengan pembayaran terlebih dahulu. */
    public function ajukan(Request $request)
    {
        $metode = (string) $request->input('metode', 'transfer_bank');

        $data = $request->validate([
            'nama_pelanggan' => 'required|string|max:100',
            'no_hp' => 'required|string|max:20',
            'lapangan_id' => 'required|exists:lapangan,id',
            'hari' => 'required|integer|between:0,6',
            'jam_mulai' => 'required|integer|min:0|max:23',
            'jam_selesai' => 'required|integer|min:1|max:24',
            'tanggal_mulai' => 'required|date|after_or_equal:today',
            'metode' => 'required|in:transfer_bank,qris,ewallet,tunai',
            'kanal' => 'nullable|string|max:30',
            'bukti' => $metode === 'tunai'
                ? 'nullable|file|mimes:jpg,jpeg,png,pdf|mimetypes:image/jpeg,image/png,application/pdf|max:4096'
                : 'required|file|mimes:jpg,jpeg,png,pdf|mimetypes:image/jpeg,image/png,application/pdf|max:4096',
        ], [
            'bukti.required' => 'Bukti pembayaran wajib diunggah terlebih dahulu sebelum mengajukan member.',
        ]);

        $kanal = match ($data['metode']) {
            'qris' => 'qris',
            'tunai' => 'kasir',
            default => $data['kanal'] ?? null,
        };

        if (! PaymentConfig::isChannelAvailable($data['metode'], $kanal)) {
            return back()
                ->withErrors(['metode' => 'Metode atau kanal pembayaran yang dipilih belum tersedia. Silakan pilih metode lain yang aktif.'])
                ->withInput();
        }

        $buktiPath = $request->hasFile('bukti')
            ? $request->file('bukti')->store('bukti', 'public')
            : null;

        try {
            $langganan = MemberService::ajukan($data, true, [
                'metode' => $data['metode'],
                'kanal' => $kanal,
                'bukti' => $buktiPath,
            ]);
        } catch (\Throwable $e) {
            if ($buktiPath && Storage::disk('public')->exists($buktiPath)) {
                Storage::disk('public')->delete($buktiPath);
            }
            throw $e;
        }

        $jumlahSesi = $langganan->bookings->count();
        $pesanBayar = $data['metode'] === 'tunai'
            ? 'Tunjukkan kode langganan ke kasir saat membayar.'
            : 'Bukti pembayaran telah diterima dan sedang menunggu konfirmasi admin.';

        return redirect()
            ->route('user.member.index')
            ->with('sukses', sprintf(
                'Pengajuan member %s tercatat! %d sesi setiap %s %02d:00–%02d:00 dikunci selama 1 bulan (%s – %s). %s',
                $langganan->kode,
                $jumlahSesi,
                $langganan->labelHari(),
                $langganan->jam_mulai,
                $langganan->jam_selesai,
                $langganan->mulai->format('d M Y'),
                $langganan->berakhir->format('d M Y'),
                $pesanBayar
            ));
    }
}
