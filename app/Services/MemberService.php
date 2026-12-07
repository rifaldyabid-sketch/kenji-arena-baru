<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Langganan;
use App\Models\Lapangan;
use App\Models\Member;
use App\Models\Pembayaran;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MemberService
{
    /** Index sesuai Carbon: 0 = Minggu. */
    public const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    private static bool $syncedInRequest = false;

    /** Tanggal terakhir langganan: 1 bulan dari tanggal mulai, dikurangi 1 hari. */
    public static function berakhir(string $tanggalMulai): Carbon
    {
        return Carbon::parse($tanggalMulai)->startOfDay()->addMonth()->subDay();
    }

    /** Semua tanggal untuk hari yang dipilih (misalnya setiap Rabu) dalam rentang tanggal mulai hingga berakhir. */
    public static function tanggalSesi(string $tanggalMulai, int $hari, ?string $tanggalBerakhir = null): array
    {
        $cur = Carbon::parse($tanggalMulai)->startOfDay();
        $berakhir = $tanggalBerakhir
            ? Carbon::parse($tanggalBerakhir)->startOfDay()
            : self::berakhir($tanggalMulai);

        while ($cur->dayOfWeek !== $hari) {
            $cur->addDay();
        }

        $tanggal = [];
        while ($cur->lte($berakhir)) {
            $tanggal[] = $cur->toDateString();
            $cur->addWeek();
        }

        return $tanggal;
    }

    /**
     * Sinkronisasi otomatis masa aktif member (1 bulan):
     * - Langganan yang melewati tanggal berakhir diubah statusnya menjadi nonaktif (dibatalkan) tanpa menghapus riwayat.
     * - Booking langganan yang sudah lewat ditandai selesai; booking mendatang yang masih aktif dilepas agar jadwal kembali Tersedia.
     * - Member yang tidak memiliki langganan aktif lagi otomatis diubah statusnya menjadi 'nonaktif' (Tidak Aktif).
     */
    public static function sinkronkanMasaAktif(bool $force = false): int
    {
        if (self::$syncedInRequest && ! $force) {
            return 0;
        }

        if (! Schema::hasTable('langganan') || ! Schema::hasTable('members') || ! Schema::hasTable('bookings')) {
            return 0;
        }

        self::$syncedInRequest = true;
        $hariIni = now()->toDateString();

        $expired = Langganan::where('status', 'aktif')
            ->whereDate('berakhir', '<', $hariIni)
            ->get();

        if ($expired->isEmpty()) {
            return 0;
        }

        return DB::transaction(function () use ($expired, $hariIni): int {
            $memberIds = [];

            foreach ($expired as $lg) {
                // Tandai sesi yang sudah lewat sebagai selesai (riwayat tetap tersimpan).
                Booking::where('langganan_id', $lg->id)
                    ->whereDate('tanggal', '<', $hariIni)
                    ->where('status', 'dikonfirmasi')
                    ->update(['status' => 'selesai']);

                // Lepas jadwal mendatang jika masih ada yang berstatus aktif agar kembali Tersedia.
                Booking::where('langganan_id', $lg->id)
                    ->whereDate('tanggal', '>=', $hariIni)
                    ->whereIn('status', BookingService::STATUS_AKTIF)
                    ->update([
                        'status' => 'ditolak',
                        'catatan_admin' => 'Masa aktif member '.$lg->kode.' berakhir (1 bulan)',
                    ]);

                $lg->update(['status' => 'dibatalkan']);
                $memberIds[] = $lg->member_id;
            }

            foreach (array_unique($memberIds) as $memberId) {
                $masihPunyaAktif = Langganan::where('member_id', $memberId)
                    ->where('status', 'aktif')
                    ->whereDate('berakhir', '>=', $hariIni)
                    ->exists();

                if (! $masihPunyaAktif) {
                    Member::whereKey($memberId)->update(['status' => 'nonaktif']);
                }
            }

            return $expired->count();
        });
    }

    /** Reset flag per-request (berguna saat pengujian otomatis). */
    public static function resetSyncFlag(): void
    {
        self::$syncedInRequest = false;
    }

    /**
     * Ajukan / daftarkan langganan member selama 1 bulan.
     * Jika SEMUA tanggal dalam 1 bulan kosong, jadwal langsung dikunci atas nama member.
     * Jika ada satu saja yang bertabrakan dengan member/booking lain, pengajuan ditolak.
     */
    public static function ajukan(array $data, bool $izinkanAktifkanMemberNonaktif = false, ?array $paymentData = null): Langganan
    {
        self::sinkronkanMasaAktif();

        $lapangan = Lapangan::bisaDipesan()->whereKey($data['lapangan_id'])->firstOrFail();
        $mulai = (int) $data['jam_mulai'];
        $selesai = (int) $data['jam_selesai'];
        $hari = (int) $data['hari'];
        $tanggalMulai = Carbon::parse($data['tanggal_mulai'])->startOfDay()->toDateString();
        $tanggalBerakhir = self::berakhir($tanggalMulai)->toDateString();

        BookingService::validasiJam($mulai, $selesai);

        $tanggal = self::tanggalSesi($tanggalMulai, $hari, $tanggalBerakhir);

        if (count($tanggal) === 0) {
            throw ValidationException::withMessages([
                'hari' => 'Tidak ada jadwal sesi yang cocok dalam rentang masa aktif 1 bulan.',
            ]);
        }

        return DB::transaction(function () use ($data, $lapangan, $mulai, $selesai, $hari, $tanggal, $tanggalMulai, $tanggalBerakhir, $izinkanAktifkanMemberNonaktif, $paymentData) {
            // Kunci lapangan supaya dua pengajuan tidak bisa mengambil jam yang sama bersamaan.
            Lapangan::whereKey($lapangan->id)->lockForUpdate()->first();

            $bentrok = array_values(array_filter(
                $tanggal,
                fn ($t) => BookingService::bentrok($lapangan->id, $t, $mulai, $selesai)
            ));

            if (count($bentrok) > 0) {
                $daftar = implode(', ', array_map(fn ($t) => Carbon::parse($t)->format('d M Y'), $bentrok));

                throw ValidationException::withMessages([
                    'jam_mulai' => "Jadwal tidak tersedia (bertabrakan) pada tanggal: {$daftar}. Pilih hari, jam, atau tanggal mulai lain.",
                ]);
            }

            $member = Member::where('no_hp', $data['no_hp'])->first();

            if ($member && $member->status !== 'aktif') {
                if ($izinkanAktifkanMemberNonaktif) {
                    $member->update([
                        'nama' => $data['nama_pelanggan'] ?? $member->nama,
                        'status' => 'aktif',
                    ]);
                } else {
                    throw ValidationException::withMessages([
                        'no_hp' => 'Akun member ini sedang tidak aktif. Silakan hubungi admin untuk aktivasi kembali.',
                    ]);
                }
            }

            $member ??= Member::create([
                'nama' => $data['nama_pelanggan'],
                'no_hp' => $data['no_hp'],
                'status' => 'aktif',
                'saldo_deposit' => 0,
            ]);

            $perSesi = ($selesai - $mulai) * $lapangan->tarif_per_jam;
            $totalLangganan = $perSesi * count($tanggal);

            $langganan = Langganan::create([
                'kode' => 'LG-'.strtoupper(Str::random(6)),
                'member_id' => $member->id,
                'lapangan_id' => $lapangan->id,
                'hari' => $hari,
                'jam_mulai' => $mulai,
                'jam_selesai' => $selesai,
                'mulai' => $tanggalMulai,
                'berakhir' => $tanggalBerakhir,
                'total' => $totalLangganan,
                'status' => 'aktif',
            ]);

            $bookingStatus = $paymentData !== null ? 'menunggu' : 'dikonfirmasi';
            $firstBooking = null;

            foreach ($tanggal as $t) {
                $createdBooking = Booking::create([
                    'kode' => BookingService::buatKode(),
                    'lapangan_id' => $lapangan->id,
                    'member_id' => $member->id,
                    'langganan_id' => $langganan->id,
                    'nama_pelanggan' => $member->nama,
                    'no_hp' => $member->no_hp,
                    'tanggal' => $t,
                    'jam_mulai' => $mulai,
                    'jam_selesai' => $selesai,
                    'total' => $perSesi,
                    'status' => $bookingStatus,
                    'catatan_admin' => 'Sesi langganan member '.$langganan->kode,
                ]);

                $firstBooking ??= $createdBooking;
            }

            if ($paymentData !== null && $firstBooking !== null) {
                Pembayaran::create([
                    'booking_id' => $firstBooking->id,
                    'metode' => $paymentData['metode'],
                    'kanal' => $paymentData['kanal'] ?? null,
                    'jenis' => 'lunas',
                    'jumlah' => $totalLangganan,
                    'bukti' => $paymentData['bukti'] ?? null,
                    'status' => 'menunggu',
                    'catatan' => 'Pembayaran keanggotaan member 1 bulan ('.$langganan->kode.', '.count($tanggal).' sesi)',
                ]);
            }

            return $langganan->load(['lapangan', 'member', 'bookings']);
        });
    }

    /**
     * Admin mengubah jadwal (lapangan, hari, jam) pada langganan member yang masih aktif.
     * Jadwal mendatang lama dilepas dan jadwal baru dicek bentroknya sebelum dikunci.
     */
    public static function ubahJadwal(Langganan $langganan, array $data): Langganan
    {
        self::sinkronkanMasaAktif();
        $langganan->refresh();

        if (! $langganan->isAktifSaatIni()) {
            throw ValidationException::withMessages([
                'jam_mulai' => 'Langganan ini sudah tidak aktif. Gunakan fitur Aktifkan Kembali untuk membuat periode 1 bulan baru.',
            ]);
        }

        $lapangan = Lapangan::bisaDipesan()->whereKey($data['lapangan_id'])->firstOrFail();
        $mulai = (int) $data['jam_mulai'];
        $selesai = (int) $data['jam_selesai'];
        $hari = (int) $data['hari'];

        BookingService::validasiJam($mulai, $selesai);

        $hariIni = now()->startOfDay();
        $mulaiHitung = $langganan->mulai->gt($hariIni) ? $langganan->mulai->toDateString() : $hariIni->toDateString();
        $tanggalBaru = self::tanggalSesi($mulaiHitung, $hari, $langganan->berakhir->toDateString());

        if (count($tanggalBaru) === 0) {
            throw ValidationException::withMessages([
                'hari' => 'Tidak ada tanggal sesi tersisa untuk hari tersebut sebelum masa aktif berakhir ('.$langganan->berakhir->format('d M Y').').',
            ]);
        }

        return DB::transaction(function () use ($langganan, $lapangan, $mulai, $selesai, $hari, $tanggalBaru, $hariIni) {
            Lapangan::whereKey($lapangan->id)->lockForUpdate()->first();

            // Cek bentrok terhadap booking lain (abaikan booking mendatang milik langganan ini sendiri).
            $bentrok = [];
            foreach ($tanggalBaru as $t) {
                $ditutup = \App\Models\Jadwal::where('lapangan_id', $lapangan->id)
                    ->whereDate('tanggal', $t)
                    ->where('status', 'ditutup')
                    ->where('jam_mulai', '<', $selesai)
                    ->where('jam_selesai', '>', $mulai)
                    ->exists();

                $terpakaiLain = Booking::where('lapangan_id', $lapangan->id)
                    ->whereDate('tanggal', $t)
                    ->whereIn('status', BookingService::STATUS_AKTIF)
                    ->where(function ($q) use ($langganan) {
                        $q->whereNull('langganan_id')
                            ->orWhere('langganan_id', '!=', $langganan->id);
                    })
                    ->where('jam_mulai', '<', $selesai)
                    ->where('jam_selesai', '>', $mulai)
                    ->exists();

                if ($ditutup || $terpakaiLain) {
                    $bentrok[] = $t;
                }
            }

            if (count($bentrok) > 0) {
                $daftar = implode(', ', array_map(fn ($t) => Carbon::parse($t)->format('d M Y'), $bentrok));

                throw ValidationException::withMessages([
                    'jam_mulai' => "Jadwal baru bertabrakan pada tanggal: {$daftar}. Pilih hari atau jam lain.",
                ]);
            }

            // Lepas sesi mendatang dari jadwal lama (riwayat sesi lalu tetap utuh).
            Booking::where('langganan_id', $langganan->id)
                ->whereDate('tanggal', '>=', $hariIni->toDateString())
                ->whereIn('status', BookingService::STATUS_AKTIF)
                ->update([
                    'status' => 'ditolak',
                    'catatan_admin' => 'Jadwal langganan '.$langganan->kode.' diubah oleh admin',
                ]);

            $perSesi = ($selesai - $mulai) * $lapangan->tarif_per_jam;
            $member = $langganan->member;

            foreach ($tanggalBaru as $t) {
                Booking::create([
                    'kode' => BookingService::buatKode(),
                    'lapangan_id' => $lapangan->id,
                    'member_id' => $member->id,
                    'langganan_id' => $langganan->id,
                    'nama_pelanggan' => $member->nama,
                    'no_hp' => $member->no_hp,
                    'tanggal' => $t,
                    'jam_mulai' => $mulai,
                    'jam_selesai' => $selesai,
                    'total' => $perSesi,
                    'status' => 'dikonfirmasi',
                    'catatan_admin' => 'Perubahan jadwal langganan member '.$langganan->kode,
                ]);
            }

            $totalAktif = (int) Booking::where('langganan_id', $langganan->id)
                ->whereIn('status', ['dikonfirmasi', 'selesai'])
                ->sum('total');

            $langganan->update([
                'lapangan_id' => $lapangan->id,
                'hari' => $hari,
                'jam_mulai' => $mulai,
                'jam_selesai' => $selesai,
                'total' => $totalAktif,
            ]);

            return $langganan->fresh(['lapangan', 'member']);
        });
    }

    /**
     * Admin mengaktifkan kembali jadwal member yang sudah tidak aktif / berakhir untuk masa aktif 1 bulan baru.
     * Riwayat langganan lama tetap tersimpan utuh.
     */
    public static function aktifkanKembali(Langganan $langgananLama, array $data): Langganan
    {
        $member = $langgananLama->member;

        return self::ajukan([
            'nama_pelanggan' => $member->nama,
            'no_hp' => $member->no_hp,
            'lapangan_id' => $data['lapangan_id'] ?? $langgananLama->lapangan_id,
            'hari' => $data['hari'] ?? $langgananLama->hari,
            'jam_mulai' => $data['jam_mulai'] ?? $langgananLama->jam_mulai,
            'jam_selesai' => $data['jam_selesai'] ?? $langgananLama->jam_selesai,
            'tanggal_mulai' => $data['tanggal_mulai'] ?? now()->toDateString(),
        ], true);
    }

    /** Batalkan langganan: sesi yang belum lewat dilepas, sehingga jadwalnya kembali kosong. Riwayat tetap disimpan. */
    public static function batalkan(Langganan $langganan): void
    {
        DB::transaction(function () use ($langganan) {
            Booking::where('langganan_id', $langganan->id)
                ->whereDate('tanggal', '>=', now()->toDateString())
                ->whereIn('status', BookingService::STATUS_AKTIF)
                ->update([
                    'status' => 'ditolak',
                    'catatan_admin' => 'Langganan '.$langganan->kode.' dibatalkan admin',
                ]);

            $langganan->update(['status' => 'dibatalkan']);

            $masihAktif = Langganan::where('member_id', $langganan->member_id)
                ->where('status', 'aktif')
                ->whereDate('berakhir', '>=', now()->toDateString())
                ->exists();

            if (! $masihAktif) {
                Member::whereKey($langganan->member_id)->update(['status' => 'nonaktif']);
            }
        });
    }
}
