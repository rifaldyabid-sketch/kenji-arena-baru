<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Jadwal;
use App\Models\Langganan;
use App\Models\Lapangan;
use App\Models\Setting;
use App\Models\User;
use App\Support\Fmt;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    /** Status booking yang masih memakan jadwal. */
    public const STATUS_AKTIF = ['menunggu', 'dikonfirmasi'];

    /** Jam default pergantian tarif siang ke malam. */
    public const BATAS_SIANG = 17;

    /** Batas waktu pembayaran sementara (menit). */
    public const HOLD_MINUTES = Booking::HOLD_MINUTES;

    public static function jamPergantian(): int
    {
        return (int) Setting::get('jam_pergantian_tarif', self::BATAS_SIANG);
    }

    /**
     * Hitung total biaya sewa & rincian per jam berdasarkan kategori waktu (Pagi–Sore vs Malam).
     * Contoh (16:00–19:00, pergantian 17:00): 16–17 Rp100.000 + 17–18 Rp150.000 + 18–19 Rp150.000 = Rp400.000.
     *
     * @return array{
     *     total: int,
     *     durasi: int,
     *     tarif_pagi: int,
     *     tarif_malam: int,
     *     jam_pergantian: int,
     *     kategori_ringkas: string,
     *     rincian: array<int, array{jam: int, label: string, kategori: string, tarif: int}>
     * }
     */
    public static function hitungRincianHarga(Lapangan $lapangan, int $mulai, int $selesai): array
    {
        $tarifPagi = $lapangan->tarifPagiSore();
        $tarifMalam = $lapangan->tarifMalam();
        $batas = $lapangan->jamPergantianTarif();

        $rincian = [];
        $total = 0;
        $adaPagi = false;
        $adaMalam = false;

        for ($jam = $mulai; $jam < $selesai; $jam++) {
            $isMalam = $jam >= $batas;
            $tarifJam = $isMalam ? $tarifMalam : $tarifPagi;

            if ($isMalam) {
                $adaMalam = true;
            } else {
                $adaPagi = true;
            }

            $rincian[] = [
                'jam' => $jam,
                'label' => Fmt::jam($jam).'–'.Fmt::jam($jam + 1),
                'kategori' => $isMalam ? 'Malam' : 'Pagi – Sore',
                'tarif' => $tarifJam,
            ];
            $total += $tarifJam;
        }

        $kategoriRingkas = ($adaPagi && $adaMalam)
            ? 'Pagi – Sore & Malam (Campuran)'
            : ($adaMalam ? 'Malam' : 'Pagi – Sore');

        return [
            'total' => $total,
            'durasi' => max(0, $selesai - $mulai),
            'tarif_pagi' => $tarifPagi,
            'tarif_malam' => $tarifMalam,
            'jam_pergantian' => $batas,
            'kategori_ringkas' => $kategoriRingkas,
            'rincian' => $rincian,
        ];
    }

    /**
     * Kedaluwarsakan seluruh booking berstatus menunggu yang melewati batas 10 menit secara idempoten.
     * Booking yang sudah memiliki pembayaran terverifikasi atau sedang menunggu verifikasi TIDAK dilepaskan.
     */
    public static function expirePendingBookings(?int $lapanganId = null, bool $logActivity = true): int
    {
        if (! Schema::hasTable('bookings') || ! Schema::hasColumn('bookings', 'expires_at')) {
            return 0;
        }

        $candidateIds = Booking::query()
            ->whereNull('langganan_id')
            ->where('status', 'menunggu')
            ->whereNull('expired_at')
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->when($lapanganId !== null, fn ($q) => $q->where('lapangan_id', $lapanganId))
            ->pluck('id');

        $expiredCount = 0;

        foreach ($candidateIds as $id) {
            $didExpire = DB::transaction(function () use ($id, $logActivity) {
                $locked = Booking::whereKey($id)->lockForUpdate()->first();
                if (! $locked) {
                    return false;
                }

                return self::processLockedExpiry($locked, $logActivity);
            });

            if ($didExpire) {
                $expiredCount++;
            }
        }

        return $expiredCount;
    }

    /** Periksa dan kedaluwarsakan satu booking jika sudah melewati batas waktu 10 menit. */
    public static function expireIfNeeded(Booking $booking, bool $logActivity = true): Booking
    {
        if (
            $booking->langganan_id !== null
            || $booking->status !== 'menunggu'
            || $booking->expired_at !== null
            || ! $booking->expires_at
            || $booking->expires_at->isFuture()
        ) {
            return $booking;
        }

        DB::transaction(function () use ($booking, $logActivity) {
            $locked = Booking::whereKey($booking->id)->lockForUpdate()->first();
            if ($locked) {
                self::processLockedExpiry($locked, $logActivity);
            }
        });

        return $booking->fresh() ?? $booking;
    }

    /** Proses kedaluwarsa idempoten di dalam DB transaction + lockForUpdate(). */
    public static function processLockedExpiry(Booking $locked, bool $logActivity = true): bool
    {
        if (
            $locked->langganan_id !== null
            || $locked->status !== 'menunggu'
            || $locked->expired_at !== null
            || ! $locked->expires_at
            || $locked->expires_at->isFuture()
        ) {
            return false;
        }

        // Cek status pembayaran aktual di server sebelum melepaskan slot.
        $terverifikasi = $locked->totalTerverifikasi();
        if ($terverifikasi > 0) {
            $locked->update([
                'status' => 'dikonfirmasi',
                'booking_status' => 'BOOKED',
                'payment_status' => $terverifikasi >= (int) $locked->total ? 'LUNAS' : 'DP',
            ]);

            return false;
        }

        // Jangan melepaskan slot bila ada pembayaran yang sedang menunggu verifikasi admin.
        if ($locked->pembayaran()->where('status', 'menunggu')->exists()) {
            return false;
        }

        $now = now();
        $locked->update([
            'status' => 'expired',
            'expired_at' => $now,
            'booking_status' => 'EXPIRED',
            'payment_status' => 'DIBATALKAN',
            'catatan_admin' => $locked->catatan_admin ?: 'Booking dibatalkan otomatis karena melewati batas waktu pembayaran 10 menit.',
        ]);

        // Tandai baris pembayaran non-aktif (bila ada) sebagai dibatalkan & catat riwayat.
        $unpaidPayments = $locked->pembayaran()
            ->whereNotIn('status', ['diverifikasi', 'menunggu', 'dibatalkan'])
            ->get();

        foreach ($unpaidPayments as $p) {
            $lama = $p->status;
            $p->update([
                'status' => 'dibatalkan',
                'catatan' => $p->catatan ?: 'Dibatalkan otomatis karena booking kedaluwarsa.',
            ]);
            $p->catatRiwayat(
                $lama,
                'dibatalkan',
                null,
                'sistem',
                'Pembayaran dibatalkan otomatis (booking kedaluwarsa melewati batas waktu 10 menit).'
            );
        }

        if ($logActivity) {
            SecurityAuditService::logAudit(
                'booking_expired',
                "Booking {$locked->kode} ({$locked->nama_pelanggan}) dibatalkan otomatis (EXPIRED) karena tidak dibayar dalam 10 menit.",
                null,
                null,
                'expired',
                false
            );

            Log::info('Auto-expired pending booking after 10 minute hold.', [
                'booking_id' => $locked->id,
                'kode' => $locked->kode,
                'lapangan_id' => $locked->lapangan_id,
            ]);
        }

        return true;
    }

    public static function jamBuka(): int
    {
        return (int) Setting::get('jam_buka', 8);
    }

    public static function jamTutup(): int
    {
        return (int) Setting::get('jam_tutup', 24);
    }

    /** Memastikan rentang jam ada di dalam jam operasional. */
    public static function validasiJam(int $mulai, int $selesai): void
    {
        if ($selesai <= $mulai) {
            throw ValidationException::withMessages([
                'jam_selesai' => 'Jam selesai harus setelah jam mulai.',
            ]);
        }

        if ($mulai < self::jamBuka() || $selesai > self::jamTutup()) {
            throw ValidationException::withMessages([
                'jam_mulai' => sprintf('Jam operasional %02d:00 - %02d:00.', self::jamBuka(), self::jamTutup()),
            ]);
        }
    }

    /** Apakah sudah ada booking aktif atau jadwal tutup yang bertabrakan dengan rentang ini? */
    public static function bentrok(int $lapanganId, string $tanggal, int $mulai, int $selesai): bool
    {
        MemberService::sinkronkanMasaAktif();
        self::expirePendingBookings($lapanganId);

        $sudahDipesan = Booking::where('lapangan_id', $lapanganId)
            ->whereDate('tanggal', $tanggal)
            ->whereIn('status', self::STATUS_AKTIF)
            ->where('jam_mulai', '<', $selesai)
            ->where('jam_selesai', '>', $mulai)
            ->exists();

        if ($sudahDipesan) {
            return true;
        }

        $hariKe = Carbon::parse($tanggal)->dayOfWeek;
        $terkunciMember = Langganan::where('lapangan_id', $lapanganId)
            ->where('status', 'aktif')
            ->where('hari', $hariKe)
            ->whereDate('mulai', '<=', $tanggal)
            ->whereDate('berakhir', '>=', $tanggal)
            ->where('jam_mulai', '<', $selesai)
            ->where('jam_selesai', '>', $mulai)
            ->exists();

        if ($terkunciMember) {
            return true;
        }

        return Jadwal::where('lapangan_id', $lapanganId)
            ->whereDate('tanggal', $tanggal)
            ->where('status', 'ditutup')
            ->where('jam_mulai', '<', $selesai)
            ->where('jam_selesai', '>', $mulai)
            ->exists();
    }

    /**
     * Status tiap jam (08..23) untuk satu lapangan pada satu tanggal.
     * Hasil: [8 => 'tersedia', 9 => 'dipesan', 10 => 'ditutup', ...]
     */
    public static function gridSlot(Lapangan $lapangan, string $tanggal): array
    {
        MemberService::sinkronkanMasaAktif();
        self::expirePendingBookings($lapangan->id);

        $booking = Booking::where('lapangan_id', $lapangan->id)
            ->whereDate('tanggal', $tanggal)
            ->whereIn('status', self::STATUS_AKTIF)
            ->get(['jam_mulai', 'jam_selesai']);

        $hariKe = Carbon::parse($tanggal)->dayOfWeek;
        $memberAktif = Langganan::where('lapangan_id', $lapangan->id)
            ->where('status', 'aktif')
            ->where('hari', $hariKe)
            ->whereDate('mulai', '<=', $tanggal)
            ->whereDate('berakhir', '>=', $tanggal)
            ->get(['jam_mulai', 'jam_selesai']);

        $tutup = Jadwal::where('lapangan_id', $lapangan->id)
            ->whereDate('tanggal', $tanggal)
            ->where('status', 'ditutup')
            ->get(['jam_mulai', 'jam_selesai']);

        $slots = [];
        for ($jam = self::jamBuka(); $jam < self::jamTutup(); $jam++) {
            $status = 'tersedia';

            if ($tutup->contains(fn ($j) => $jam >= $j->jam_mulai && $jam < $j->jam_selesai)) {
                $status = 'ditutup';
            }

            if (
                $booking->contains(fn ($b) => $jam >= $b->jam_mulai && $jam < $b->jam_selesai)
                || $memberAktif->contains(fn ($m) => $jam >= $m->jam_mulai && $jam < $m->jam_selesai)
            ) {
                $status = 'dipesan';
            }

            $slots[$jam] = $status;
        }

        return $slots;
    }

    /** Ringkasan untuk kartu "Live Status Lapangan" di beranda. */
    public static function ringkasan(Lapangan $lapangan, string $tanggal): array
    {
        $slots = self::gridSlot($lapangan, $tanggal);
        $batas = $lapangan->jamPergantianTarif();

        $hasil = [
            'total' => count($slots),
            'kosong' => 0,
            'siang' => ['total' => 0, 'kosong' => 0],
            'malam' => ['total' => 0, 'kosong' => 0],
        ];

        foreach ($slots as $jam => $status) {
            $grup = $jam < $batas ? 'siang' : 'malam';
            $hasil[$grup]['total']++;

            if ($status === 'tersedia') {
                $hasil['kosong']++;
                $hasil[$grup]['kosong']++;
            }
        }

        $hasil['persen'] = $hasil['total'] > 0 ? (int) round($hasil['kosong'] / $hasil['total'] * 100) : 0;

        return $hasil;
    }

    public static function buatKode(): string
    {
        return 'KA-'.strtoupper(Str::random(6));
    }

    public static function labelSlot(string $status): string
    {
        return match ($status) {
            'tersedia' => 'Tersedia',
            'dipesan', 'ditutup' => 'Booked',
            default => ucfirst($status),
        };
    }

    /** Ambil daftar booking milik akun pengguna berdasarkan nomor HP yang telah dinormalisasi. */
    public static function bookingsForUser(User $user): Collection
    {
        $userPhone = Fmt::normalizePhone((string) $user->phone);

        if ($userPhone === '') {
            return collect();
        }

        return Booking::with(['lapangan', 'pembayaran'])
            ->latest()
            ->get()
            ->filter(fn (Booking $b) => Fmt::normalizePhone((string) $b->no_hp) === $userPhone)
            ->values();
    }
}
