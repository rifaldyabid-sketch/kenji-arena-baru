<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Lapangan;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class BookingRecapService
{
    public const BULAN_LABELS = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * Validasi dan normalisasi parameter filter dari request.
     *
     * @return array{bulan: ?int, tahun: int, status: ?string, lapangan_id: ?int, cari: ?string, urut: string}
     */
    public static function parseFilters(Request $request): array
    {
        $data = $request->validate([
            'bulan' => 'nullable|integer|min:1|max:12',
            'tahun' => 'nullable|integer|min:2020|max:2100',
            'status' => 'nullable|in:menunggu,dikonfirmasi,selesai,ditolak,expired',
            'lapangan_id' => 'nullable|integer|exists:lapangan,id',
            'cari' => 'nullable|string|max:100',
            'urut' => 'nullable|in:terbaru,terlama,pemakaian_terbaru,pemakaian_terlama,total_tertinggi,total_terendah',
        ]);

        // Jika halaman dibuka pertama kali tanpa parameter tahun & bulan, default ke bulan & tahun berjalan.
        $hasAnyFilter = $request->hasAny(['bulan', 'tahun', 'status', 'lapangan_id', 'cari', 'urut']);

        $bulan = $request->filled('bulan')
            ? (int) $data['bulan']
            : ($hasAnyFilter ? null : (int) now()->month);

        $tahun = $request->filled('tahun')
            ? (int) $data['tahun']
            : (int) now()->year;

        return [
            'bulan' => $bulan,
            'tahun' => $tahun,
            'status' => $data['status'] ?? null,
            'lapangan_id' => isset($data['lapangan_id']) ? (int) $data['lapangan_id'] : null,
            'cari' => filled($data['cari'] ?? null) ? trim((string) $data['cari']) : null,
            'urut' => $data['urut'] ?? 'terbaru',
        ];
    }

    /**
     * Rentang waktu berdasarkan tanggal booking dibuat (created_at).
     *
     * @param  array{bulan: ?int, tahun: int}  $filters
     * @return array{0: Carbon, 1: Carbon}
     */
    public static function periodRange(array $filters): array
    {
        if ($filters['bulan'] !== null) {
            $awal = Carbon::create($filters['tahun'], $filters['bulan'], 1, 0, 0, 0)->startOfMonth();
            $akhir = $awal->copy()->endOfMonth();

            return [$awal, $akhir];
        }

        $awal = Carbon::create($filters['tahun'], 1, 1, 0, 0, 0)->startOfYear();
        $akhir = $awal->copy()->endOfYear();

        return [$awal, $akhir];
    }

    /**
     * Label periode yang mudah dibaca, misal "Desember 2026" atau "Tahun 2026".
     *
     * @param  array{bulan: ?int, tahun: int}  $filters
     */
    public static function periodLabel(array $filters): string
    {
        if ($filters['bulan'] !== null) {
            $namaBulan = self::BULAN_LABELS[$filters['bulan']] ?? (string) $filters['bulan'];

            return "{$namaBulan} {$filters['tahun']}";
        }

        return "Semua Bulan Tahun {$filters['tahun']}";
    }

    /**
     * Query dasar booking sesuai filter periode, arena, status, dan pencarian.
     *
     * @param  array{bulan: ?int, tahun: int, status: ?string, lapangan_id: ?int, cari: ?string, urut: string}  $filters
     */
    public static function baseQuery(array $filters, bool $includeStatusAndSearch = true): Builder
    {
        [$awal, $akhir] = self::periodRange($filters);

        $query = Booking::query()
            ->with(['lapangan', 'pembayaran'])
            ->whereBetween('created_at', [$awal, $akhir]);

        if ($filters['lapangan_id'] !== null) {
            $query->where('lapangan_id', $filters['lapangan_id']);
        }

        if ($includeStatusAndSearch) {
            if ($filters['status'] !== null) {
                if ($filters['status'] === 'ditolak') {
                    $query->whereIn('status', ['ditolak', 'dibatalkan']);
                } else {
                    $query->where('status', $filters['status']);
                }
            }

            if ($filters['cari'] !== null) {
                $term = '%'.$filters['cari'].'%';
                $query->where(function (Builder $q) use ($term) {
                    $q->where('kode', 'like', $term)
                        ->orWhere('nama_pelanggan', 'like', $term)
                        ->orWhere('no_hp', 'like', $term)
                        ->orWhereHas('lapangan', fn (Builder $lq) => $lq->where('nama', 'like', $term));
                });
            }
        }

        return $query;
    }

    /**
     * Terapkan pengurutan data pada query booking.
     */
    public static function applySort(Builder $query, string $urut): Builder
    {
        return match ($urut) {
            'terlama' => $query->orderBy('created_at')->orderBy('id'),
            'pemakaian_terbaru' => $query->orderByDesc('tanggal')->orderByDesc('jam_mulai'),
            'pemakaian_terlama' => $query->orderBy('tanggal')->orderBy('jam_mulai'),
            'total_tertinggi' => $query->orderByDesc('total')->orderByDesc('id'),
            'total_terendah' => $query->orderBy('total')->orderBy('id'),
            default => $query->orderByDesc('created_at')->orderByDesc('id'),
        };
    }

    /**
     * Hitung ringkasan status & rekapan keuangan untuk periode dan arena terpilih.
     * Booking yang dibatalkan/ditolak TIDAK dihitung sebagai pendapatan diterima.
     *
     * @param  Collection<int, Booking>  $bookings
     * @return array{ringkasan: array<string, int>, keuangan: array<string, int>}
     */
    public static function summarize(Collection $bookings): array
    {
        $total = $bookings->count();
        $menunggu = 0;
        $dikonfirmasi = 0;
        $selesai = 0;
        $dibatalkan = 0;

        $nilaiBookingAktif = 0;
        $pembayaranDiterima = 0;
        $pembayaranBelumLunas = 0;
        $nilaiDibatalkan = 0;

        foreach ($bookings as $booking) {
            $status = (string) $booking->status;
            $isCancelled = in_array($status, ['ditolak', 'dibatalkan', 'expired'], true);

            if ($status === 'menunggu') {
                $menunggu++;
            } elseif ($status === 'dikonfirmasi') {
                $dikonfirmasi++;
            } elseif ($status === 'selesai') {
                $selesai++;
            } elseif ($isCancelled) {
                $dibatalkan++;
            }

            if ($isCancelled) {
                $nilaiDibatalkan += (int) $booking->total;

                continue;
            }

            $totalHarga = (int) $booking->total;
            $terverifikasi = (int) $booking->pembayaran
                ->where('status', 'diverifikasi')
                ->sum('jumlah');

            $nilaiBookingAktif += $totalHarga;
            $pembayaranDiterima += $terverifikasi;
            $pembayaranBelumLunas += max(0, $totalHarga - $terverifikasi);
        }

        return [
            'ringkasan' => [
                'total' => $total,
                'menunggu' => $menunggu,
                'dikonfirmasi' => $dikonfirmasi,
                'selesai' => $selesai,
                'dibatalkan' => $dibatalkan,
            ],
            'keuangan' => [
                'total_nilai_booking' => $nilaiBookingAktif,
                'pembayaran_diterima' => $pembayaranDiterima,
                'pembayaran_belum_lunas' => $pembayaranBelumLunas,
                'nilai_dibatalkan' => $nilaiDibatalkan,
                'jumlah_dibatalkan' => $dibatalkan,
            ],
        ];
    }

    /**
     * Data grafik 12 bulan untuk tahun terpilih (Jan–Des), mengikuti filter arena bila dipilih.
     *
     * @return array{labels: array<int, string>, total: array<int, int>, dikonfirmasi: array<int, int>, selesai: array<int, int>, dibatalkan: array<int, int>, menunggu: array<int, int>}
     */
    public static function monthlyChartData(int $tahun, ?int $lapanganId = null): array
    {
        $awalTahun = Carbon::create($tahun, 1, 1, 0, 0, 0)->startOfYear();
        $akhirTahun = $awalTahun->copy()->endOfYear();

        $rows = Booking::query()
            ->select(['id', 'status', 'created_at'])
            ->whereBetween('created_at', [$awalTahun, $akhirTahun])
            ->when($lapanganId !== null, fn (Builder $q) => $q->where('lapangan_id', $lapanganId))
            ->get();

        $total = array_fill(1, 12, 0);
        $menunggu = array_fill(1, 12, 0);
        $dikonfirmasi = array_fill(1, 12, 0);
        $selesai = array_fill(1, 12, 0);
        $dibatalkan = array_fill(1, 12, 0);

        foreach ($rows as $row) {
            if (! $row->created_at) {
                continue;
            }
            $m = (int) $row->created_at->month;
            $total[$m]++;

            match ($row->status) {
                'menunggu' => $menunggu[$m]++,
                'dikonfirmasi' => $dikonfirmasi[$m]++,
                'selesai' => $selesai[$m]++,
                'ditolak', 'dibatalkan', 'expired' => $dibatalkan[$m]++,
                default => null,
            };
        }

        return [
            'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'],
            'total' => array_values($total),
            'menunggu' => array_values($menunggu),
            'dikonfirmasi' => array_values($dikonfirmasi),
            'selesai' => array_values($selesai),
            'dibatalkan' => array_values($dibatalkan),
        ];
    }

    /**
     * Daftar tahun tersedia untuk dropdown filter.
     *
     * @return array<int, int>
     */
    public static function availableYears(int $selectedYear): array
    {
        $years = Booking::query()
            ->select(['created_at'])
            ->get()
            ->map(fn (Booking $b) => $b->created_at?->year)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $currentYear = (int) now()->year;
        $years[] = $currentYear;
        $years[] = $currentYear - 1;
        $years[] = $selectedYear;

        $years = array_values(array_unique(array_map('intval', $years)));
        rsort($years);

        return $years;
    }

    /**
     * Daftar seluruh arena (lapangan) untuk dropdown filter.
     *
     * @return Collection<int, Lapangan>
     */
    public static function arenas(): Collection
    {
        return Lapangan::query()->orderBy('nama')->get(['id', 'nama']);
    }

    /**
     * Label status booking yang ramah dibaca.
     */
    public static function statusLabel(string $status): string
    {
        return match ($status) {
            'menunggu' => 'Menunggu Konfirmasi',
            'dikonfirmasi' => 'Dikonfirmasi',
            'selesai' => 'Selesai',
            'expired' => 'Kedaluwarsa',
            'ditolak', 'dibatalkan' => 'Dibatalkan',
            default => ucfirst($status),
        };
    }

    /**
     * Status pembayaran terhitung dari relasi pembayaran yang sudah di-eager-load.
     */
    public static function paymentStatusFor(Booking $booking): string
    {
        $dibayar = (int) $booking->pembayaran
            ->where('status', 'diverifikasi')
            ->sum('jumlah');

        if ($dibayar > 0 && $dibayar >= (int) $booking->total) {
            return 'Lunas';
        }

        return $dibayar > 0 ? 'DP' : 'Belum Bayar';
    }
}
