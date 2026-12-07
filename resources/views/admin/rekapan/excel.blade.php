<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekapan Pemesanan {{ $brandName }}</title>
    <style>
        body { font-family: Calibri, Arial, sans-serif; font-size: 11pt; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #94a3b8; padding: 6px 8px; text-align: left; }
        th { background: #e2e8f0; font-weight: bold; }
        .num { text-align: right; }
        .title { font-size: 14pt; font-weight: bold; border: 0; }
        .meta { font-size: 10pt; border: 0; }
    </style>
</head>
<body>
    <table>
        <tr><td colspan="12" class="title">{{ strtoupper($brandName) }} — LAPORAN PENDAPATAN</td></tr>
        <tr><td colspan="12" class="meta">Periode: {{ $periodLabel }} | Dicetak: {{ now()->format('d M Y H:i') }}</td></tr>
        <tr><td colspan="12" class="meta"></td></tr>
        <tr>
            <th colspan="2">Total Booking</th><td>{{ $ringkasan['total'] }}</td>
            <th colspan="2">Menunggu Konfirmasi</th><td>{{ $ringkasan['menunggu'] }}</td>
            <th colspan="2">Dikonfirmasi</th><td>{{ $ringkasan['dikonfirmasi'] }}</td>
            <th colspan="2">Selesai / Dibatalkan</th><td>{{ $ringkasan['selesai'] }} / {{ $ringkasan['dibatalkan'] }}</td>
        </tr>
        <tr>
            <th colspan="2">Total Nilai Booking</th><td class="num">{{ \App\Support\Fmt::rupiah($keuangan['total_nilai_booking']) }}</td>
            <th colspan="2">Pembayaran Diterima</th><td class="num">{{ \App\Support\Fmt::rupiah($keuangan['pembayaran_diterima']) }}</td>
            <th colspan="2">Belum Lunas</th><td class="num">{{ \App\Support\Fmt::rupiah($keuangan['pembayaran_belum_lunas']) }}</td>
            <th colspan="2">Nilai Dibatalkan</th><td class="num">{{ \App\Support\Fmt::rupiah($keuangan['nilai_dibatalkan']) }}</td>
        </tr>
        <tr><td colspan="12" class="meta"></td></tr>
        <tr>
            <th>No</th>
            <th>Kode Booking</th>
            <th>Nama Pelanggan</th>
            <th>No. Telepon</th>
            <th>Nama Arena</th>
            <th>Tanggal Booking</th>
            <th>Tanggal Pemakaian</th>
            <th>Jam Mulai</th>
            <th>Jam Selesai</th>
            <th>Durasi</th>
            <th>Total Harga</th>
            <th>Status Booking / Bayar</th>
        </tr>
        @forelse ($bookings as $i => $b)
            @php
                $durasi = max(1, (int) $b->jam_selesai - (int) $b->jam_mulai);
            @endphp
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $b->kode }}</td>
                <td>{{ $b->nama_pelanggan }}</td>
                <td>="{{ $b->no_hp }}"</td>
                <td>{{ $b->lapangan?->nama ?? '-' }}</td>
                <td>{{ $b->created_at?->format('Y-m-d H:i') ?? '-' }}</td>
                <td>{{ $b->tanggal?->format('Y-m-d') ?? '-' }}</td>
                <td>{{ sprintf('%02d:00', $b->jam_mulai) }}</td>
                <td>{{ sprintf('%02d:00', $b->jam_selesai) }}</td>
                <td>{{ $durasi }} jam</td>
                <td class="num">{{ (int) $b->total }}</td>
                <td>{{ \App\Services\BookingRecapService::statusLabel((string) $b->status) }} ({{ \App\Services\BookingRecapService::paymentStatusFor($b) }})</td>
            </tr>
        @empty
            <tr>
                <td colspan="12">Tidak ada data booking pada periode ini.</td>
            </tr>
        @endforelse
    </table>
</body>
</html>
