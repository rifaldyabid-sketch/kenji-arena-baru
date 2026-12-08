<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Galeri;
use App\Models\Lapangan;
use App\Models\Setting;
use App\Services\BookingService;
use App\Support\Fmt;
use App\Support\PaymentConfig;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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
            ? Fmt::mediaUrl($path)
            : null;

        $galeri = Schema::hasTable('galeris')
            ? Galeri::latest()->limit(6)->get()
            : collect();

        return response()
            ->view('customer.home', compact('lapangan', 'segeraHadir', 'utama', 'ringkasan', 'hariIni', 'backgroundUrl', 'galeri'))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    /** Halaman Galeri Foto publik (foto pemain, event/turnamen, & lapangan). */
    public function galeri(Request $request)
    {
        $kategori = $request->query('kategori');

        $daftar = Schema::hasTable('galeris')
            ? Galeri::query()
                ->when($kategori && array_key_exists($kategori, Galeri::KATEGORI), fn ($q) => $q->where('kategori', $kategori))
                ->latest()
                ->paginate(12)
                ->withQueryString()
            : collect();

        return view('customer.galeri', [
            'daftar' => $daftar,
            'kategoriAktif' => $kategori,
            'kategoriList' => Galeri::KATEGORI,
        ]);
    }

    /** Sajikan file media publik langsung dari storage agar tetap tampil walau symlink /storage diblokir hosting. */
    public function media(string $folder, string $filename)
    {
        $path = $folder.'/'.$filename;
        abort_if(str_contains($filename, '..') || ! Storage::disk('public')->exists($path), 404);

        return response()->file(Storage::disk('public')->path($path), [
            'Cache-Control' => 'public, max-age=86400',
        ]);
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

        $paymentChannels = PaymentConfig::channels($booking?->lapangan_id);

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

        $booking = Booking::where('kode', strtoupper(trim($data['kode'])))
            ->where('no_hp', trim($data['no_hp']))
            ->firstOrFail();

        if (! PaymentConfig::isChannelAvailable($data['metode'], $kanal, $booking->lapangan_id)) {
            return back()
                ->withErrors(['metode' => 'Metode atau kanal pembayaran yang dipilih belum tersedia untuk lapangan ini. Silakan pilih metode lain yang sudah aktif.'])
                ->withInput();
        }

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
            'status' => 'diverifikasi',
            'diverifikasi_at' => now(),
        ]);

        if ($booking->status === 'menunggu') {
            $booking->update(['status' => 'dikonfirmasi']);
        }

        $labelJenis = $data['jenis'] === 'dp' ? 'DP' : 'Lunas';
        $pesan = $data['metode'] === 'tunai'
            ? 'Konfirmasi pembayaran '.$labelJenis.' (Tunai di Kasir) tercatat. Status booking '.$booking->kode.' otomatis Booked & Dikonfirmasi.'
            : 'Pembayaran '.$labelJenis.' berhasil dikirim. Status booking '.$booking->kode.' otomatis Booked & Dikonfirmasi.';

        return redirect()
            ->route('status', ['kode' => $booking->kode, 'no_hp' => $booking->no_hp])
            ->with('sukses', $pesan);
    }
}
