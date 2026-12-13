<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Arsip {{ $arsip->lapangan_nama }} {{ $arsip->periode_label }}</title>
</head>
<body>
    <table border="1" cellspacing="0" cellpadding="6">
        <tr>
            <th colspan="11" style="background:#111827;color:#facc15;font-size:15px;">
                {{ strtoupper($brandName) }} — ARSIP LAPORAN PENDAPATAN ({{ strtoupper($arsip->lapangan_nama) }})
            </th>
        </tr>
        <tr>
            <td colspan="11">
                Periode: <strong>{{ $arsip->periode_label }}</strong> |
                Status Arsip: <strong>{{ strtoupper($arsip->status) }}</strong> |
                Tanggal Pembuatan: <strong>{{ now()->format('d M Y H:i') }} WIB</strong>
            </td>
        </tr>
        <tr><td colspan="11"></td></tr>
        <tr style="background:#e5e7eb;font-weight:bold;">
            <td>Total Booking</td>
            <td>Berhasil</td>
            <td>Menunggu</td>
            <td>Dibatalkan</td>
            <td colspan="2">Total Nilai Booking</td>
            <td colspan="2">Pembayaran Diterima</td>
            <td>DP</td>
            <td>Lunas</td>
            <td>Sisa Tagihan</td>
        </tr>
        <tr>
            <td>{{ $arsip->total_booking }}</td>
            <td>{{ $arsip->booking_berhasil }}</td>
            <td>{{ $arsip->booking_menunggu }}</td>
            <td>{{ $arsip->booking_dibatalkan }}</td>
            <td colspan="2">{{ \App\Support\Fmt::rupiah($arsip->total_nilai_booking) }}</td>
            <td colspan="2">{{ \App\Support\Fmt::rupiah($arsip->total_pembayaran_diterima) }}</td>
            <td>{{ \App\Support\Fmt::rupiah($arsip->total_pembayaran_dp) }}</td>
            <td>{{ \App\Support\Fmt::rupiah($arsip->total_pembayaran_lunas) }}</td>
            <td>{{ \App\Support\Fmt::rupiah($arsip->sisa_tagihan) }}</td>
        </tr>
        <tr><td colspan="11"></td></tr>
        <tr style="background:#111827;color:#ffffff;font-weight:bold;">
            <th>No</th>
            <th>Kode</th>
            <th>Pelanggan</th>
            <th>Tgl Booking</th>
            <th>Tgl Main</th>
            <th>Jam</th>
            <th>Total</th>
            <th>Diterima</th>
            <th>Sisa</th>
            <th>Status</th>
            <th>Pembayaran</th>
        </tr>
        @forelse ($transaksi as $i => $t)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $t['kode'] ?? '-' }}</td>
                <td>{{ $t['nama_pelanggan'] ?? '-' }}</td>
                <td>{{ $t['tgl_booking'] ?? '-' }}</td>
                <td>{{ $t['tgl_pakai'] ?? '-' }}</td>
                <td>{{ $t['jam'] ?? '-' }}</td>
                <td>{{ (int) ($t['total'] ?? 0) }}</td>
                <td>{{ (int) ($t['diterima'] ?? 0) }}</td>
                <td>{{ (int) ($t['sisa'] ?? 0) }}</td>
                <td>{{ $t['status_label'] ?? '-' }}</td>
                <td>{{ $t['status_bayar'] ?? '-' }}</td>
            </tr>
        @empty
            <tr><td colspan="11">Tidak ada transaksi pada periode ini.</td></tr>
        @endforelse
    </table>
</body>
</html>
