<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Cetak Laporan Pendapatan — {{ $brandName }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { font-family: system-ui, -apple-system, 'Segoe UI', sans-serif; color: #111827; background: #fff; }
        .kop { border-bottom: 3px solid #111827; padding-bottom: 12px; margin-bottom: 18px; }
        .stat-box { border: 1px solid #cbd5e1; border-radius: 6px; padding: 10px 12px; }
        table th, table td { font-size: 12px; vertical-align: middle; }
        @media print {
            .no-print { display: none !important; }
            @page { size: A4 landscape; margin: 12mm; }
        }
    </style>
</head>
<body class="p-4">
    <div class="no-print d-flex justify-content-end gap-2 mb-3">
        <button type="button" onclick="window.print()" class="btn btn-sm btn-primary">Cetak Sekarang</button>
        <button type="button" onclick="window.close()" class="btn btn-sm btn-outline-secondary">Tutup</button>
    </div>

    <div class="kop d-flex justify-content-between align-items-end">
        <div>
            <h1 class="h4 fw-bold mb-1">{{ strtoupper($brandName) }}</h1>
            <div class="small text-secondary">{{ $alamat ?: 'Futsal & Sport Center' }}</div>
        </div>
        <div class="text-end">
            <div class="fw-bold">LAPORAN PENDAPATAN &amp; REKAPAN PEMESANAN</div>
            <div class="small">Periode: <strong>{{ $periodLabel }}</strong></div>
            <div class="small text-secondary">Dicetak: {{ now()->format('d M Y, H:i') }}</div>
        </div>
    </div>

    <div class="row g-2 mb-3">
        <div class="col"><div class="stat-box"><div class="small text-secondary">Total Booking</div><div class="fw-bold fs-6">{{ $ringkasan['total'] }}</div></div></div>
        <div class="col"><div class="stat-box"><div class="small text-secondary">Menunggu</div><div class="fw-bold fs-6">{{ $ringkasan['menunggu'] }}</div></div></div>
        <div class="col"><div class="stat-box"><div class="small text-secondary">Dikonfirmasi</div><div class="fw-bold fs-6">{{ $ringkasan['dikonfirmasi'] }}</div></div></div>
        <div class="col"><div class="stat-box"><div class="small text-secondary">Selesai</div><div class="fw-bold fs-6">{{ $ringkasan['selesai'] }}</div></div></div>
        <div class="col"><div class="stat-box"><div class="small text-secondary">Dibatalkan</div><div class="fw-bold fs-6">{{ $ringkasan['dibatalkan'] }}</div></div></div>
    </div>

    <div class="row g-2 mb-4">
        <div class="col-3"><div class="stat-box"><div class="small text-secondary">Total Nilai Booking</div><div class="fw-bold">{{ \App\Support\Fmt::rupiah($keuangan['total_nilai_booking']) }}</div></div></div>
        <div class="col-3"><div class="stat-box"><div class="small text-secondary">Pembayaran Diterima</div><div class="fw-bold text-success">{{ \App\Support\Fmt::rupiah($keuangan['pembayaran_diterima']) }}</div></div></div>
        <div class="col-3"><div class="stat-box"><div class="small text-secondary">Belum Lunas</div><div class="fw-bold">{{ \App\Support\Fmt::rupiah($keuangan['pembayaran_belum_lunas']) }}</div></div></div>
        <div class="col-3"><div class="stat-box"><div class="small text-secondary">Booking Dibatalkan</div><div class="fw-bold text-danger">{{ \App\Support\Fmt::rupiah($keuangan['nilai_dibatalkan']) }}</div></div></div>
    </div>

    <table class="table table-bordered table-sm">
        <thead class="table-light">
            <tr>
                <th class="text-center">No</th>
                <th>Kode Booking</th>
                <th>Nama Pelanggan</th>
                <th>No. HP</th>
                <th>Nama Arena</th>
                <th>Tgl Booking</th>
                <th>Tgl Pemakaian</th>
                <th>Jam</th>
                <th>Durasi</th>
                <th class="text-end">Total Harga</th>
                <th>Status Booking</th>
                <th>Status Bayar</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($bookings as $i => $b)
                @php
                    $durasi = max(1, (int) $b->jam_selesai - (int) $b->jam_mulai);
                @endphp
                <tr>
                    <td class="text-center">{{ $i + 1 }}</td>
                    <td class="fw-semibold">{{ $b->kode }}</td>
                    <td>{{ $b->nama_pelanggan }}</td>
                    <td>{{ $b->no_hp }}</td>
                    <td>{{ $b->lapangan?->nama ?? '-' }}</td>
                    <td>{{ $b->created_at?->format('d/m/Y') ?? '-' }}</td>
                    <td>{{ $b->tanggal?->format('d/m/Y') ?? '-' }}</td>
                    <td>{{ sprintf('%02d:00 - %02d:00', $b->jam_mulai, $b->jam_selesai) }}</td>
                    <td>{{ $durasi }} jam</td>
                    <td class="text-end">{{ \App\Support\Fmt::rupiah((int) $b->total) }}</td>
                    <td>{{ \App\Services\BookingRecapService::statusLabel((string) $b->status) }}</td>
                    <td>{{ \App\Services\BookingRecapService::paymentStatusFor($b) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="12" class="text-center text-secondary py-3">Tidak ada data booking pada periode ini.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <script>
        window.addEventListener('load', function () {
            window.print();
        });
    </script>
</body>
</html>
