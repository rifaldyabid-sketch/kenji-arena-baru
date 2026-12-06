<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Langganan;
use App\Models\Lapangan;
use App\Models\Member;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MemberService
{
    /** Index sesuai Carbon: 0 = Minggu. */
    public const HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

    /** Tanggal terakhir langganan: 1 bulan dari tanggal mulai, dikurangi 1 hari. */
    public static function berakhir(string $tanggalMulai): Carbon
    {
        return Carbon::parse($tanggalMulai)->startOfDay()->addMonth()->subDay();
    }

    /** Semua tanggal untuk hari yang dipilih (misalnya setiap Rabu) dalam 1 bulan sejak tanggal mulai. */
    public static function tanggalSesi(string $tanggalMulai, int $hari): array
    {
        $cur = Carbon::parse($tanggalMulai)->startOfDay();
        $berakhir = self::berakhir($tanggalMulai);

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
     * Ajukan langganan. Jika SEMUA tanggal dalam 1 bulan kosong, jadwal langsung dikunci
     * atas nama member. Jika ada satu saja yang terisi, pengajuan ditolak.
     */
    public static function ajukan(array $data): Langganan
    {
        $lapangan = Lapangan::bisaDipesan()->whereKey($data['lapangan_id'])->firstOrFail();
        $mulai = (int) $data['jam_mulai'];
        $selesai = (int) $data['jam_selesai'];
        $hari = (int) $data['hari'];

        BookingService::validasiJam($mulai, $selesai);

        $tanggal = self::tanggalSesi($data['tanggal_mulai'], $hari);

        return DB::transaction(function () use ($data, $lapangan, $mulai, $selesai, $hari, $tanggal) {
            // Kunci lapangan supaya dua pengajuan tidak bisa mengambil jam yang sama bersamaan.
            Lapangan::whereKey($lapangan->id)->lockForUpdate()->first();

            $bentrok = array_values(array_filter(
                $tanggal,
                fn ($t) => BookingService::bentrok($lapangan->id, $t, $mulai, $selesai)
            ));

            if (count($bentrok) > 0) {
                $daftar = implode(', ', array_map(fn ($t) => Carbon::parse($t)->format('d M Y'), $bentrok));

                throw ValidationException::withMessages([
                    'jam_mulai' => "Jadwal tidak tersedia pada tanggal: {$daftar}. Pilih hari, jam, atau tanggal mulai lain.",
                ]);
            }

            $member = Member::where('no_hp', $data['no_hp'])->first();

            if ($member && $member->status !== 'aktif') {
                throw ValidationException::withMessages([
                    'no_hp' => 'Akun member ini nonaktif. Silakan hubungi admin.',
                ]);
            }

            $member ??= Member::create([
                'nama' => $data['nama_pelanggan'],
                'no_hp' => $data['no_hp'],
                'status' => 'aktif',
                'saldo_deposit' => 0,
            ]);

            $perSesi = ($selesai - $mulai) * $lapangan->tarif_per_jam;

            $langganan = Langganan::create([
                'kode' => 'LG-'.strtoupper(Str::random(6)),
                'member_id' => $member->id,
                'lapangan_id' => $lapangan->id,
                'hari' => $hari,
                'jam_mulai' => $mulai,
                'jam_selesai' => $selesai,
                'mulai' => $tanggal[0],
                'berakhir' => self::berakhir($data['tanggal_mulai'])->toDateString(),
                'total' => $perSesi * count($tanggal),
                'status' => 'aktif',
            ]);

            foreach ($tanggal as $t) {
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
                    'catatan_admin' => 'Sesi langganan member '.$langganan->kode,
                ]);
            }

            return $langganan->load('lapangan');
        });
    }

    /** Batalkan langganan: sesi yang belum lewat dilepas, sehingga jadwalnya kembali kosong. */
    public static function batalkan(Langganan $langganan): void
    {
        DB::transaction(function () use ($langganan) {
            Booking::where('langganan_id', $langganan->id)
                ->where('tanggal', '>=', now()->toDateString())
                ->whereIn('status', BookingService::STATUS_AKTIF)
                ->update([
                    'status' => 'ditolak',
                    'catatan_admin' => 'Langganan '.$langganan->kode.' dibatalkan admin',
                ]);

            $langganan->update(['status' => 'dibatalkan']);
        });
    }
}
