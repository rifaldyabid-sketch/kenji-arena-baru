<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Arsip Periode {{ $lapangan->nama }} {{ $periodTitle }}</title>
</head>
<body>
    <table border="1" cellspacing="0" cellpadding="6">
        <tr>
            <th colspan="12" style="background:#111827;color:#facc15;font-size:15px;">
                {{ strtoupper($brandName) }} — ARSIP LAPORAN PENDAPATAN ({{ strtoupper($lapangan->nama) }})
            </th>
        </tr>
        <tr>
            <td colspan="12">
                Periode: <strong>{{ $periodTitle }}</strong> |
                Tanggal Pembuatan: <strong>{{ now()->format('d M Y H:i') }} WIB</strong>
            </td>
        </tr>
        <tr style="background:#111827;color:#ffffff;font-weight:bold;">
            <th>No</th>
            <th>Periode</th>
            <th>Status Arsip</th>
            <th>Total Booking</th>
            <th>Berhasil</th>
            <th>Menunggu</th>
            <th>Dibatalkan</th>
            <th>Nilai Booking</th>
            <th>Diterima</th>
            <th>DP</th>
            <th>Lunas</th>
            <th>Sisa Tagihan</th>
        </tr>
        @foreach ($archives as $i => $a)
            <tr>
                <td>{{ $i + 1 }}</td>
                <td>{{ $a->periode_label }}</td>
                <td>{{ strtoupper($a->status) }}</td>
                <td>{{ $a->total_booking }}</td>
                <td>{{ $a->booking_berhasil }}</td>
                <td>{{ $a->booking_menunggu }}</td>
                <td>{{ $a->booking_dibatalkan }}</td>
                <td>{{ $a->total_nilai_booking }}</td>
                <td>{{ $a->total_pembayaran_diterima }}</td>
                <td>{{ $a->total_pembayaran_dp }}</td>
                <td>{{ $a->total_pembayaran_lunas }}</td>
                <td>{{ $a->sisa_tagihan }}</td>
            </tr>
        @endforeach
        <tr style="background:#e5e7eb;font-weight:bold;">
            <td colspan="3">TOTAL KESELURUHAN</td>
            <td>{{ $archives->sum('total_booking') }}</td>
            <td>{{ $archives->sum('booking_berhasil') }}</td>
            <td>{{ $archives->sum('booking_menunggu') }}</td>
            <td>{{ $archives->sum('booking_dibatalkan') }}</td>
            <td>{{ $archives->sum('total_nilai_booking') }}</td>
            <td>{{ $archives->sum('total_pembayaran_diterima') }}</td>
            <td>{{ $archives->sum('total_pembayaran_dp') }}</td>
            <td>{{ $archives->sum('total_pembayaran_lunas') }}</td>
            <td>{{ $archives->sum('sisa_tagihan') }}</td>
        </tr>
    </table>
</body>
</html>
