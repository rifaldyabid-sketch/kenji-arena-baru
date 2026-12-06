<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\Setting;
use App\Services\BookingService;
use App\Support\PaymentConfig;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class HomeController extends Controller
{
    /** Beranda: hero, live status, daftar lapangan, fasilitas, lokasi. */
    public function beranda()
    {
        $lapangan = Lapangan::bisaDipesan()->orderBy('id')->get();
        $segeraHadir = Lapangan::segeraHadir()->orderBy('id')->get();
        $utama = $lapangan->first();
        $hariIni = now()->toDateString();

        $ringkasan = $utama ? BookingService::ringkasan($utama, $hariIni) : null;

        $path = Setting::get('background_hero');
        $backgroundUrl = ($path && Storage::disk('public')->exists($path))
            ? Storage::disk('public')->url($path)
            : null;

        return response()
            ->view('customer.home', compact('lapangan', 'segeraHadir', 'utama', 'ringkasan', 'hariIni', 'backgroundUrl'))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    /** Jadwal Lapangan publik (bisa dilihat sebelum daftar/booking). */
    public function jadwalLapangan(Request $request)
    {
        return view('customer.jadwal-lapangan', $this->scheduleData($request));
    }

    /** Booking & Jadwal: jadwal per jam dan form pemesanan. */
    public function jadwal(Request $request)
    {
        return view('customer.jadwal', $this->scheduleData($request));
    }

    private function scheduleData(Request $request): array
    {
        $data = $request->validate(['tanggal' => 'nullable|date']);
        $tanggal = $data['tanggal'] ?? now()->toDateString();

        $lapangan = Lapangan::bisaDipesan()->orderBy('id')->get();
        $grid = $lapangan->mapWithKeys(fn ($l) => [$l->id => BookingService::gridSlot($l, $tanggal)]);

        return [
            'lapangan' => $lapangan,
            'tanggal' => $tanggal,
            'grid' => $grid,
            'jamBuka' => BookingService::jamBuka(),
            'jamTutup' => BookingService::jamTutup(),
        ];
    }

    /** Simpan pengajuan booking. Jadwal dicek ulang di server dan dikunci agar tidak double booking. */
    public function simpanBooking(Request $request)
    {
        $data = $request->validate([
            'nama_pelanggan' => 'required|string|max:100',
            'no_hp' => 'required|string|max:20',
            'lapangan_id' => 'required|exists:lapangan,id',
            'tanggal' => 'required|date|after_or_equal:today',
            'jam_mulai' => 'required|integer|min:0|max:23',
            'jam_selesai' => 'required|integer|min:1|max:24',
        ]);

        BookingService::validasiJam((int) $data['jam_mulai'], (int) $data['jam_selesai']);

        $booking = DB::transaction(function () use ($data) {
            // Kunci baris lapangan supaya dua pemesan tidak bisa lolos bersamaan.
            $lapangan = Lapangan::whereKey($data['lapangan_id'])->lockForUpdate()->firstOrFail();

            $tanggal = $data['tanggal'];
            $mulai = (int) $data['jam_mulai'];
            $selesai = (int) $data['jam_selesai'];

            if (BookingService::bentrok($lapangan->id, $tanggal, $mulai, $selesai)) {
                throw ValidationException::withMessages([
                    'jam_mulai' => 'Jadwal tersebut sudah dipesan atau ditutup. Silakan pilih jam lain.',
                ]);
            }

            return Booking::create([
                'kode' => BookingService::buatKode(),
                'lapangan_id' => $lapangan->id,
                'nama_pelanggan' => $data['nama_pelanggan'],
                'no_hp' => $data['no_hp'],
                'tanggal' => $tanggal,
                'jam_mulai' => $mulai,
                'jam_selesai' => $selesai,
                'total' => ($selesai - $mulai) * $lapangan->tarif_per_jam,
                'status' => 'menunggu',
            ]);
        });

        return redirect()
            ->route('status', ['kode' => $booking->kode, 'no_hp' => $booking->no_hp])
            ->with('sukses', 'Pengajuan booking tersimpan. Kirim bukti DP atau pelunasan di bawah ini.');
    }

    /** Cek status booking dengan kode booking dan nomor HP. */
    public function status(Request $request)
    {
        if ($request->user()?->isAdmin()) {
            return redirect()->route('admin.dashboard')
                ->with('error', 'Halaman tersebut hanya dapat diakses oleh pengguna.');
        }

        $data = $request->validate([
            'kode' => 'nullable|string|max:20',
            'no_hp' => 'nullable|string|max:20',
        ]);

        $booking = null;
        $gagal = false;

        if (! empty($data['kode']) && ! empty($data['no_hp'])) {
            $booking = Booking::with(['lapangan', 'pembayaran'])
                ->where('kode', strtoupper(trim($data['kode'])))
                ->where('no_hp', trim($data['no_hp']))
                ->first();

            $gagal = $booking === null;
        }

        $paymentChannels = PaymentConfig::channels();

        return view('customer.status', compact('booking', 'gagal', 'paymentChannels'));
    }

    /** Pelanggan mengirim konfirmasi/bukti pembayaran sesuai metode yang dipilih. */
    public function uploadBukti(Request $request)
    {
        if ($request->user()?->isAdmin()) {
            return redirect()->route('admin.dashboard')
                ->with('error', 'Halaman tersebut hanya dapat diakses oleh pengguna.');
        }

        $metode = (string) $request->input('metode', 'transfer_bank');

        $data = $request->validate([
            'kode' => 'required|string|max:20',
            'no_hp' => 'required|string|max:20',
            'metode' => 'required|in:transfer_bank,qris,ewallet,tunai',
            'kanal' => 'nullable|string|max:30',
            'jenis' => 'required|in:dp,lunas',
            'bukti' => $metode === 'tunai'
                ? 'nullable|file|mimes:jpg,jpeg,png,pdf|mimetypes:image/jpeg,image/png,application/pdf|max:4096'
                : 'required|file|mimes:jpg,jpeg,png,pdf|mimetypes:image/jpeg,image/png,application/pdf|max:4096',
        ], [
            'bukti.required' => 'Bukti pembayaran wajib diunggah untuk metode ini.',
        ]);

        $kanal = match ($data['metode']) {
            'qris' => 'qris',
            'tunai' => 'kasir',
            default => $data['kanal'] ?? null,
        };

        if (! PaymentConfig::isChannelAvailable($data['metode'], $kanal)) {
            return back()
                ->withErrors(['metode' => 'Metode atau kanal pembayaran yang dipilih belum tersedia. Silakan pilih metode lain yang sudah aktif.'])
                ->withInput();
        }

        $booking = Booking::where('kode', strtoupper(trim($data['kode'])))
            ->where('no_hp', trim($data['no_hp']))
            ->firstOrFail();

        if (in_array($booking->status, ['ditolak', 'selesai'], true)) {
            return back()->withErrors(['bukti' => 'Booking ini sudah tidak aktif.'])->withInput();
        }

        $sisaBayar = max(0, $booking->total - $booking->totalTerverifikasi());
        $nominalLunas = $sisaBayar > 0 ? $sisaBayar : $booking->total;
        $jumlah = $data['jenis'] === 'dp'
            ? max(1000, (int) round($nominalLunas * 0.5))
            : $nominalLunas;

        $buktiPath = $request->hasFile('bukti')
            ? $request->file('bukti')->store('bukti', 'public')
            : null;

        $booking->pembayaran()->create([
            'metode' => $data['metode'],
            'kanal' => $kanal,
            'jenis' => $data['jenis'],
            'jumlah' => $jumlah,
            'bukti' => $buktiPath,
            'status' => 'menunggu',
        ]);

        $pesan = $data['metode'] === 'tunai'
            ? 'Konfirmasi pembayaran tunai di kasir tercatat. Tunjukkan kode booking '.$booking->kode.' ke kasir saat membayar.'
            : 'Bukti pembayaran terkirim. Mohon tunggu verifikasi admin.';

        return redirect()
            ->route('status', ['kode' => $booking->kode, 'no_hp' => $booking->no_hp])
            ->with('sukses', $pesan);
    }
}
