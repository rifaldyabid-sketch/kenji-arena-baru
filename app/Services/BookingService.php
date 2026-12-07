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
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BookingService
{
    /** Status booking yang masih memakan jadwal. */
    public const STATUS_AKTIF = ['menunggu', 'dikonfirmasi'];

    /** Jam sebelum angka ini dihitung sebagai "siang", sisanya "malam". */
    public const BATAS_SIANG = 17;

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

        $hasil = [
            'total' => count($slots),
            'kosong' => 0,
            'siang' => ['total' => 0, 'kosong' => 0],
            'malam' => ['total' => 0, 'kosong' => 0],
        ];

        foreach ($slots as $jam => $status) {
            $grup = $jam < self::BATAS_SIANG ? 'siang' : 'malam';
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
            'dipesan', 'ditutup' => 'Tidak Tersedia',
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
