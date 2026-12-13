<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Event;
use App\Models\Galeri;
use App\Models\GalleryAlbum;
use App\Models\HomeSlide;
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
        $slotHariIni = $utama ? BookingService::gridSlot($utama, $hariIni) : [];

        $path = Setting::get('background_hero');
        $backgroundUrl = ($path && Storage::disk('public')->exists($path))
            ? Fmt::mediaUrl($path)
            : null;

        $galeri = Schema::hasTable('galeris')
            ? Galeri::latest()->limit(6)->get()
            : collect();

        $latestEvent = Schema::hasTable('events')
            ? Event::publik()->orderByDesc('tanggal_mulai')->first()
            : null;

        HomeSlide::ensureDefaults();
        $homeSlides = Schema::hasTable('home_slides')
            ? HomeSlide::where('is_active', true)->orderBy('urutan')->orderBy('id')->get()
            : collect();

        return response()
            ->view('customer.home', compact(
                'lapangan',
                'segeraHadir',
                'utama',
                'ringkasan',
                'slotHariIni',
                'hariIni',
                'backgroundUrl',
                'galeri',
                'latestEvent',
                'homeSlides'
            ))
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache');
    }

    /** Halaman Galeri Folder Album publik (hanya menampilkan album aktif). */
    public function galeri(Request $request)
    {
        GalleryAlbum::ensureDefaults();

        $kategori = $request->query('kategori');
        $cari = trim((string) $request->query('cari', ''));
        $urut = (string) $request->query('urut', 'urutan');

        $albums = Schema::hasTable('gallery_albums')
            ? GalleryAlbum::query()
                ->where('is_active', true)
                ->withCount('photos')
                ->with(['photos' => fn ($q) => $q->limit(3)])
                ->when($kategori && array_key_exists($kategori, GalleryAlbum::KATEGORI), fn ($q) => $q->where('kategori', $kategori))
                ->when($cari !== '', function ($q) use ($cari) {
                    $term = '%'.$cari.'%';
                    $q->where(function ($sub) use ($term) {
                        $sub->where('nama', 'like', $term)
                            ->orWhere('deskripsi', 'like', $term);
                    });
                })
                ->when($urut === 'terbaru', fn ($q) => $q->orderByDesc('created_at')->orderByDesc('id'))
                ->when($urut === 'terlama', fn ($q) => $q->orderBy('created_at')->orderBy('id'))
                ->when(! in_array($urut, ['terbaru', 'terlama'], true), fn ($q) => $q->orderBy('urutan')->orderByDesc('id'))
                ->get()
            : collect();

        return view('customer.galeri', [
            'albums' => $albums,
            'kategoriAktif' => $kategori,
            'cari' => $cari,
            'urut' => $urut,
            'kategoriList' => GalleryAlbum::KATEGORI,
        ]);
    }

    /** Halaman Detail Isi Folder Album Foto publik. */
    public function galeriAlbum(GalleryAlbum $album)
    {
        abort_unless($album->is_active, 404);

        $photos = $album->photos()->paginate(24)->withQueryString();
        $totalPhotos = $album->photos()->count();
        $otherAlbums = GalleryAlbum::where('is_active', true)
            ->whereKeyNot($album->id)
            ->withCount('photos')
            ->orderBy('urutan')
            ->orderByDesc('id')
            ->get();

        return view('customer.galeri-album', [
            'album' => $album,
            'photos' => $photos,
            'totalPhotos' => $totalPhotos,
            'otherAlbums' => $otherAlbums,
        ]);
    }

    /** Halaman Peraturan Lapangan publik. */
    public function peraturan()
    {
        $raw = (string) Setting::get('peraturan', '');
        $daftarPeraturan = array_values(array_filter(array_map(
            'trim',
            preg_split('/\r\n|\r|\n/', $raw) ?: []
        )));

        return view('customer.peraturan', [
            'daftarPeraturan' => $daftarPeraturan,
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
            // Kunci baris lapangan supaya dua pemesan tidak bisa lolos bersamaan (anti double booking).
            $lapangan = Lapangan::whereKey($data['lapangan_id'])->lockForUpdate()->firstOrFail();

            // Cegah manipulasi lapangan tidak aktif / segera hadir / tarif tidak valid.
            if ($lapangan->status !== 'aktif' || $lapangan->segera_hadir || (int) $lapangan->tarif_per_jam <= 0) {
                throw ValidationException::withMessages([
                    'lapangan_id' => 'Lapangan yang dipilih sedang tidak tersedia untuk dipesan.',
                ]);
            }

            $tanggal = $data['tanggal'];
            $mulai = (int) $data['jam_mulai'];
            $selesai = (int) $data['jam_selesai'];

            if (BookingService::bentrok($lapangan->id, $tanggal, $mulai, $selesai)) {
                throw ValidationException::withMessages([
                    'jam_mulai' => 'Jadwal tersebut sudah dipesan atau ditutup. Silakan pilih jam lain.',
                ]);
            }

            // Total & rincian per jam dihitung mutlak di server berdasarkan tarif waktu dari database (anti manipulasi harga).
            $pricing = BookingService::hitungRincianHarga($lapangan, $mulai, $selesai);

            return Booking::create([
                'kode' => BookingService::buatKode(),
                'lapangan_id' => $lapangan->id,
                'nama_pelanggan' => $data['nama_pelanggan'],
                'no_hp' => $data['no_hp'],
                'tanggal' => $tanggal,
                'jam_mulai' => $mulai,
                'jam_selesai' => $selesai,
                'total' => $pricing['total'],
                'tarif_pagi_snapshot' => $pricing['tarif_pagi'],
                'tarif_malam_snapshot' => $pricing['tarif_malam'],
                'jam_pergantian_snapshot' => $pricing['jam_pergantian'],
                'rincian_harga' => $pricing['rincian'],
                'status' => 'menunggu',
                'expires_at' => now()->addMinutes(Booking::HOLD_MINUTES),
                'booking_status' => 'MENUNGGU',
                'payment_status' => 'BELUM BAYAR',
            ]);
        });

        return redirect()
            ->route('status', ['kode' => $booking->kode, 'no_hp' => $booking->no_hp])
            ->with('booking_baru', true)
            ->with('sukses', 'Booking berhasil dibuat! Silakan hubungi Admin melalui WhatsApp dan selesaikan pembayaran dalam 10 menit.');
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
            $booking = Booking::with(['lapangan', 'pembayaran.riwayatStatus.pengubah'])
                ->where('kode', strtoupper(trim($data['kode'])))
                ->where('no_hp', trim($data['no_hp']))
                ->first();

            if ($booking) {
                $booking = BookingService::expireIfNeeded($booking);
                $booking->load(['lapangan', 'pembayaran.riwayatStatus.pengubah']);
            }

            $gagal = $booking === null;
        }

        if ($request->wantsJson()) {
            return response()->json([
                'found' => $booking !== null,
                'status' => $booking?->status,
                'booking_status' => $booking?->booking_status,
                'payment_status' => $booking?->payment_status,
                'expired' => $booking?->status === 'expired',
                'remaining_seconds' => $booking ? $booking->remainingSeconds() : 0,
            ]);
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

        // Validasi keaslian konten file bukti transfer (magic bytes) & hitung hash SHA-256 anti duplikat.
        $buktiHash = null;
        $uploadedFile = $request->file('bukti');
        if ($uploadedFile !== null) {
            $realPath = $uploadedFile->getRealPath();
            if (! $realPath || ! is_file($realPath) || filesize($realPath) === 0) {
                return back()->withErrors(['bukti' => 'File bukti transfer kosong atau tidak valid.'])->withInput();
            }

            $ext = strtolower($uploadedFile->getClientOriginalExtension());
            if ($ext === 'pdf') {
                $header = file_get_contents($realPath, false, null, 0, 5);
                if ($header !== '%PDF-') {
                    return back()->withErrors(['bukti' => 'File PDF bukti transfer tidak valid atau rusak.'])->withInput();
                }
            } else {
                $imgInfo = @getimagesize($realPath);
                if ($imgInfo === false || ! in_array($imgInfo[2] ?? 0, [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
                    return back()->withErrors(['bukti' => 'File gambar bukti transfer harus berupa JPG atau PNG yang valid.'])->withInput();
                }
            }

            $buktiHash = hash_file('sha256', $realPath) ?: null;
        }

        // Cek & terapkan auto-expired terlebih dahulu sebelum membuka transaksi pembayaran.
        $preCheck = Booking::where('kode', strtoupper(trim($data['kode'])))
            ->where('no_hp', trim($data['no_hp']))
            ->first();

        if ($preCheck) {
            BookingService::expireIfNeeded($preCheck);
        }

        $booking = DB::transaction(function () use ($request, $data, $kanal, $uploadedFile, $buktiHash) {
            // Kunci baris booking selama transaksi agar tidak terjadi pembayaran ganda secara bersamaan.
            $booking = Booking::where('kode', strtoupper(trim($data['kode'])))
                ->where('no_hp', trim($data['no_hp']))
                ->lockForUpdate()
                ->firstOrFail();

            if (in_array($booking->status, ['ditolak', 'dibatalkan', 'selesai', 'expired'], true) || $booking->isExpired()) {
                throw ValidationException::withMessages([
                    'bukti' => $booking->status === 'expired' || $booking->isExpired()
                        ? 'Maaf, waktu pembayaran Anda (10 menit) telah habis dan booking sudah dibatalkan otomatis. Silakan lakukan booking ulang.'
                        : 'Booking ini sudah tidak aktif.',
                ]);
            }

            if (! PaymentConfig::isChannelAvailable($data['metode'], $kanal, $booking->lapangan_id)) {
                throw ValidationException::withMessages([
                    'metode' => 'Metode atau kanal pembayaran yang dipilih belum tersedia untuk lapangan ini. Silakan pilih metode lain yang sudah aktif.',
                ]);
            }

            // Cegah pembayaran ganda: tolak jika sudah lunas atau masih ada pembayaran menunggu.
            $terverifikasi = $booking->totalTerverifikasi();
            $sisaBayar = max(0, (int) $booking->total - $terverifikasi);

            if ($sisaBayar <= 0) {
                throw ValidationException::withMessages([
                    'bukti' => 'Pembayaran untuk booking ini sudah LUNAS. Pembayaran ganda tidak diperbolehkan.',
                ]);
            }

            if ($booking->pembayaran()->where('status', 'menunggu')->exists()) {
                throw ValidationException::withMessages([
                    'bukti' => 'Masih ada pembayaran yang sedang menunggu verifikasi untuk booking ini.',
                ]);
            }

            // Cegah pemakaian ulang file bukti transfer yang identik pada transaksi aktif lain.
            if ($buktiHash !== null && \App\Models\Pembayaran::where('bukti_hash', $buktiHash)
                ->whereIn('status', ['menunggu', 'diverifikasi'])
                ->exists()) {
                throw ValidationException::withMessages([
                    'bukti' => 'Bukti transfer yang sama sudah pernah digunakan. Unggah bukti pembayaran yang berbeda.',
                ]);
            }

            // Validasi & hitung nominal mutlak di server + sinkronisasi status DP / Lunas.
            $jumlah = $data['jenis'] === 'dp'
                ? max(1000, (int) round($sisaBayar * 0.5))
                : $sisaBayar;

            if ($jumlah <= 0 || $jumlah > $sisaBayar) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Nominal pembayaran tidak valid terhadap sisa tagihan booking.',
                ]);
            }

            $jenisTervalidasi = ($terverifikasi + $jumlah) >= (int) $booking->total ? 'lunas' : 'dp';

            $buktiPath = $uploadedFile !== null
                ? $uploadedFile->store('bukti', 'public')
                : null;

            $pembayaran = $booking->pembayaran()->create([
                'metode' => $data['metode'],
                'kanal' => $kanal,
                'jenis' => $jenisTervalidasi,
                'jumlah' => $jumlah,
                'bukti' => $buktiPath,
                'bukti_hash' => $buktiHash,
                'status' => 'diverifikasi',
                'diverifikasi_at' => now(),
            ]);

            $pembayaran->catatRiwayat(
                null,
                'diverifikasi',
                $request->user()?->id,
                $request->user() ? 'pelanggan' : 'tamu',
                'Pembayaran '.strtoupper($jenisTervalidasi).' ('.Fmt::rupiah($jumlah).') via '.PaymentConfig::formatLabel($data['metode'], $kanal),
                $request->ip()
            );

            $pembayaranStatusBaru = $jenisTervalidasi === 'lunas' ? 'LUNAS' : 'DP';
            $booking->update([
                'status' => in_array($booking->status, ['menunggu', 'dikonfirmasi'], true) ? 'dikonfirmasi' : $booking->status,
                'booking_status' => 'BOOKED',
                'payment_status' => $pembayaranStatusBaru,
            ]);

            return $booking;
        });

        $labelJenis = $data['jenis'] === 'dp' ? 'DP' : 'Lunas';
        $pesan = $data['metode'] === 'tunai'
            ? 'Konfirmasi pembayaran '.$labelJenis.' (Tunai di Kasir) tercatat. Status booking '.$booking->kode.' otomatis Booked & Dikonfirmasi.'
            : 'Pembayaran '.$labelJenis.' berhasil dikirim. Status booking '.$booking->kode.' otomatis Booked & Dikonfirmasi.';

        return redirect()
            ->route('status', ['kode' => $booking->kode, 'no_hp' => $booking->no_hp])
            ->with('sukses', $pesan);
    }
}
