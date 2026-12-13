<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\RevenueArchive;
use App\Models\RevenueArchiveLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RevenueArchiveService
{
    /**
     * Buat atau perbarui arsip laporan pendapatan untuk 1 lapangan dan 1 periode bulan-tahun.
     * Menjalankan DB transaction + row locking untuk mencegah duplikasi & menjaga integritas data.
     *
     * @return array{status: 'created'|'updated'|'duplicate'|'locked', archive: RevenueArchive, message: string}
     */
    public static function archivePeriod(
        Lapangan $lapangan,
        int $tahun,
        int $bulan,
        ?User $actor = null,
        bool $isAuto = false,
        bool $allowRefreshDraft = false,
        ?string $catatan = null,
        ?Request $request = null
    ): array {
        $namaBulan = BookingRecapService::BULAN_LABELS[$bulan] ?? (string) $bulan;
        $periodeLabel = "{$namaBulan} {$tahun}";

        return DB::transaction(function () use ($lapangan, $tahun, $bulan, $periodeLabel, $actor, $isAuto, $allowRefreshDraft, $catatan, $request) {
            $existing = RevenueArchive::where('lapangan_id', $lapangan->id)
                ->where('tahun', $tahun)
                ->where('bulan', $bulan)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                if ($existing->isLocked()) {
                    return [
                        'status' => 'locked',
                        'archive' => $existing,
                        'message' => "Arsip {$lapangan->nama} periode {$periodeLabel} sudah disahkan dan tidak dapat diubah.",
                    ];
                }

                if (! $allowRefreshDraft) {
                    return [
                        'status' => 'duplicate',
                        'archive' => $existing,
                        'message' => "Arsip {$lapangan->nama} periode {$periodeLabel} sudah tersedia (tidak dibuat ganda).",
                    ];
                }
            }

            $snapshot = self::computeSnapshot($lapangan, $tahun, $bulan);
            $actorName = $actor?->name ?? ($isAuto ? 'Sistem Otomatis (Scheduler)' : 'Admin');

            $payload = array_merge($snapshot, [
                'lapangan_id' => $lapangan->id,
                'lapangan_nama' => $lapangan->nama,
                'tahun' => $tahun,
                'bulan' => $bulan,
                'periode_label' => $periodeLabel,
                'archived_by' => $actor?->id,
                'archived_by_name' => $actorName,
                'is_auto' => $isAuto,
            ]);

            if ($catatan !== null) {
                $payload['catatan'] = $catatan;
            }

            if ($existing) {
                $existing->fill($payload);
                $existing->save();
                $archive = $existing;
                $resultStatus = 'updated';
                $aksi = 'perbarui_arsip';
                $deskripsi = "Memperbarui snapshot arsip {$lapangan->nama} periode {$periodeLabel} ({$archive->total_booking} booking).";
                $message = "Arsip {$lapangan->nama} periode {$periodeLabel} berhasil diperbarui.";
            } else {
                $payload['status'] = RevenueArchive::STATUS_DRAFT;
                $archive = RevenueArchive::create($payload);
                $resultStatus = 'created';
                $aksi = $isAuto ? 'buat_arsip_otomatis' : 'buat_arsip';
                $deskripsi = ($isAuto ? 'Pengarsipan otomatis' : 'Mengarsipkan laporan')." {$lapangan->nama} periode {$periodeLabel} ({$archive->total_booking} booking, diterima Rp".number_format($archive->total_pembayaran_diterima, 0, ',', '.').').';
                $message = "Arsip laporan {$lapangan->nama} periode {$periodeLabel} berhasil disimpan.";
            }

            self::recordLog($archive, $aksi, $deskripsi, $actor);

            SecurityAuditService::logAudit(
                'arsip_laporan',
                $deskripsi,
                $actor,
                $request,
                'sukses',
                true
            );

            return [
                'status' => $resultStatus,
                'archive' => $archive,
                'message' => $message,
            ];
        });
    }

    /**
     * Sahkan arsip laporan sehingga terkunci permanen dan tidak bisa diubah sembarangan.
     */
    public static function finalize(RevenueArchive $archive, User $actor, ?Request $request = null): RevenueArchive
    {
        return DB::transaction(function () use ($archive, $actor, $request) {
            $locked = RevenueArchive::whereKey($archive->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isLocked()) {
                $locked->update([
                    'status' => RevenueArchive::STATUS_DISAHKAN,
                    'disahkan_at' => now(),
                    'disahkan_by' => $actor->id,
                ]);

                $deskripsi = "Mengesahkan (mengunci) arsip {$locked->lapangan_nama} periode {$locked->periode_label}.";
                self::recordLog($locked, 'sahkan_arsip', $deskripsi, $actor);

                SecurityAuditService::logAudit(
                    'arsip_disahkan',
                    $deskripsi,
                    $actor,
                    $request,
                    'sukses',
                    true
                );
            }

            return $locked->fresh();
        });
    }

    /**
     * Arsipkan otomatis bulan tertentu (default bulan sebelumnya) untuk seluruh lapangan secara terpisah.
     *
     * @return array{created: int, skipped: int, total_lapangan: int, periode: string}
     */
    public static function archiveAllLapanganForPeriod(int $tahun, int $bulan, ?User $actor = null, bool $isAuto = true): array
    {
        $lapanganList = Lapangan::orderBy('id')->get();
        $created = 0;
        $skipped = 0;

        foreach ($lapanganList as $lapangan) {
            $res = self::archivePeriod($lapangan, $tahun, $bulan, $actor, $isAuto, false);
            if ($res['status'] === 'created') {
                $created++;
            } else {
                $skipped++;
            }
        }

        $namaBulan = BookingRecapService::BULAN_LABELS[$bulan] ?? (string) $bulan;

        return [
            'created' => $created,
            'skipped' => $skipped,
            'total_lapangan' => $lapanganList->count(),
            'periode' => "{$namaBulan} {$tahun}",
        ];
    }

    /**
     * Hitung seluruh metrik & snapshot transaksi khusus untuk 1 lapangan dan 1 bulan-tahun.
     * Transaksi yang dibatalkan / ditolak / kedaluwarsa TIDAK pernah dihitung sebagai pendapatan diterima.
     *
     * @return array<string, mixed>
     */
    public static function computeSnapshot(Lapangan $lapangan, int $tahun, int $bulan): array
    {
        $awal = Carbon::create($tahun, $bulan, 1, 0, 0, 0)->startOfMonth();
        $akhir = $awal->copy()->endOfMonth();

        $bookings = Booking::query()
            ->with(['pembayaran'])
            ->where('lapangan_id', $lapangan->id)
            ->whereBetween('created_at', [$awal, $akhir])
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();

        $totalBooking = $bookings->count();
        $bookingBerhasil = 0;
        $bookingMenunggu = 0;
        $bookingDibatalkan = 0;

        $totalNilaiBooking = 0;
        $totalPembayaranDiterima = 0;
        $totalPembayaranDp = 0;
        $totalPembayaranLunas = 0;
        $sisaTagihan = 0;
        $nilaiDibatalkan = 0;

        $riwayat = [];

        foreach ($bookings as $booking) {
            $status = (string) $booking->status;
            $isCancelled = in_array($status, ['ditolak', 'dibatalkan', 'expired'], true);

            if ($status === 'menunggu') {
                $bookingMenunggu++;
            } elseif (in_array($status, ['dikonfirmasi', 'selesai'], true)) {
                $bookingBerhasil++;
            } elseif ($isCancelled) {
                $bookingDibatalkan++;
            }

            $totalHarga = (int) $booking->total;
            $verifiedPayments = $booking->pembayaran->where('status', 'diverifikasi');
            $verifiedAmount = $isCancelled ? 0 : (int) $verifiedPayments->sum('jumlah');

            if ($isCancelled) {
                $nilaiDibatalkan += $totalHarga;
            } else {
                $totalNilaiBooking += $totalHarga;
                $totalPembayaranDiterima += $verifiedAmount;
                $sisaTagihan += max(0, $totalHarga - $verifiedAmount);

                foreach ($verifiedPayments as $pay) {
                    $jenis = strtolower((string) ($pay->jenis ?? ''));
                    if ($jenis === 'dp') {
                        $totalPembayaranDp += (int) $pay->jumlah;
                    } elseif ($jenis === 'lunas') {
                        $totalPembayaranLunas += (int) $pay->jumlah;
                    } elseif ($verifiedAmount >= $totalHarga) {
                        $totalPembayaranLunas += (int) $pay->jumlah;
                    } else {
                        $totalPembayaranDp += (int) $pay->jumlah;
                    }
                }
            }

            $latestPay = $booking->pembayaran->sortByDesc('id')->first();
            $durasi = max(1, (int) $booking->jam_selesai - (int) $booking->jam_mulai);

            $riwayat[] = [
                'booking_id' => $booking->id,
                'kode' => (string) $booking->kode,
                'nama_pelanggan' => (string) $booking->nama_pelanggan,
                'no_hp' => (string) ($booking->no_hp ?? '-'),
                'tgl_booking' => $booking->created_at?->format('d/m/Y H:i') ?? '-',
                'tgl_pakai' => $booking->tanggal?->format('d/m/Y') ?? '-',
                'jam' => sprintf('%02d:00-%02d:00', $booking->jam_mulai, $booking->jam_selesai),
                'durasi' => $durasi,
                'total' => $totalHarga,
                'diterima' => $verifiedAmount,
                'sisa' => $isCancelled ? 0 : max(0, $totalHarga - $verifiedAmount),
                'status' => $status,
                'status_label' => BookingRecapService::statusLabel($status),
                'status_bayar' => $isCancelled ? 'Dibatalkan' : BookingRecapService::paymentStatusFor($booking),
                'jenis_bayar' => $latestPay?->jenis ? strtoupper((string) $latestPay->jenis) : '-',
                'metode_bayar' => $latestPay?->metode ? strtoupper((string) $latestPay->metode) : '-',
            ];
        }

        return [
            'total_booking' => $totalBooking,
            'booking_berhasil' => $bookingBerhasil,
            'booking_menunggu' => $bookingMenunggu,
            'booking_dibatalkan' => $bookingDibatalkan,
            'total_nilai_booking' => $totalNilaiBooking,
            'total_pembayaran_diterima' => $totalPembayaranDiterima,
            'total_pembayaran_dp' => $totalPembayaranDp,
            'total_pembayaran_lunas' => $totalPembayaranLunas,
            'sisa_tagihan' => $sisaTagihan,
            'nilai_dibatalkan' => $nilaiDibatalkan,
            'riwayat_transaksi' => $riwayat,
        ];
    }

    public static function recordLog(RevenueArchive $archive, string $aksi, string $deskripsi, ?User $actor = null): RevenueArchiveLog
    {
        return RevenueArchiveLog::create([
            'revenue_archive_id' => $archive->id,
            'user_id' => $actor?->id,
            'user_name' => $actor?->name ?? 'Sistem Otomatis',
            'aksi' => $aksi,
            'deskripsi' => $deskripsi,
            'created_at' => now(),
        ]);
    }
}
