<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Arsip Laporan {{ $arsip->lapangan_nama }} — {{ $arsip->periode_label }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; color: #111827; margin: 24px; font-size: 12px; }
        .header { display: flex; align-items: center; justify-content: space-between; border-bottom: 2px solid #111827; padding-bottom: 12px; margin-bottom: 16px; }
        .brand { display: flex; align-items: center; gap: 12px; }
        .brand img { width: 52px; height: 52px; border-radius: 50%; object-fit: cover; border: 2px solid #facc15; }
        .title { font-size: 18px; font-weight: bold; margin: 0; }
        .sub { color: #4b5563; font-size: 11px; margin-top: 2px; }
        .grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin-bottom: 14px; }
        .box { border: 1px solid #d1d5db; border-radius: 6px; padding: 8px 10px; background: #f9fafb; }
        .box .lbl { font-size: 10px; color: #6b7280; text-transform: uppercase; }
        .box .val { font-size: 14px; font-weight: bold; margin-top: 2px; }
        table { width: 100%; border-collapse: collapse; margin-top: 8px; }
        th, td { border: 1px solid #d1d5db; padding: 6px 7px; text-align: left; }
        th { background: #111827; color: #facc15; font-size: 11px; }
        .num { text-align: right; white-space: nowrap; }
        .footer { margin-top: 18px; display: flex; justify-content: space-between; font-size: 11px; color: #4b5563; }
        @media print { .no-print { display: none; } body { margin: 8px; } }
    </style>
</head>
<body>
    <div class="no-print" style="margin-bottom:12px;">
        <button onclick="window.print()" style="padding:6px 14px; background:#111827; color:#facc15; border:none; border-radius:6px; cursor:pointer; font-weight:bold;">Cetak / Simpan PDF</button>
    </div>

    <div class="header">
        <div class="brand">
            <img src="{{ asset('img/logo.jpg') }}" alt="Logo Kenji Arena">
            <div>
                <p class="title">{{ strtoupper($brandName) }} — ARSIP LAPORAN PENDAPATAN</p>
                <div class="sub">Lapangan: <strong>{{ $arsip->lapangan_nama }}</strong> • Periode: <strong>{{ $arsip->periode_label }}</strong> • Status Arsip: <strong>{{ strtoupper($arsip->status) }}</strong></div>
                @if ($alamat)
                    <div class="sub">{{ $alamat }}</div>
                @endif
            </div>
        </div>
        <div style="text-align:right; font-size:11px; color:#4b5563;">
            <div>Tanggal Pembuatan Laporan:</div>
            <strong>{{ now()->format('d M Y H:i') }} WIB</strong>
            <div>Diarsipkan: {{ $arsip->created_at?->format('d M Y H:i') }}</div>
        </div>
    </div>

    <div class="grid">
        <div class="box"><div class="lbl">Total Booking</div><div class="val">{{ $arsip->total_booking }}</div></div>
        <div class="box"><div class="lbl">Booking Berhasil</div><div class="val">{{ $arsip->booking_berhasil }}</div></div>
        <div class="box"><div class="lbl">Menunggu Konfirmasi</div><div class="val">{{ $arsip->booking_menunggu }}</div></div>
        <div class="box"><div class="lbl">Booking Dibatalkan</div><div class="val">{{ $arsip->booking_dibatalkan }}</div></div>
        <div class="box"><div class="lbl">Total Nilai Booking</div><div class="val">{{ \App\Support\Fmt::rupiah($arsip->total_nilai_booking) }}</div></div>
        <div class="box"><div class="lbl">Pembayaran Diterima</div><div class="val">{{ \App\Support\Fmt::rupiah($arsip->total_pembayaran_diterima) }}</div></div>
        <div class="box"><div class="lbl">DP / Lunas</div><div class="val" style="font-size:12px;">{{ \App\Support\Fmt::rupiah($arsip->total_pembayaran_dp) }} / {{ \App\Support\Fmt::rupiah($arsip->total_pembayaran_lunas) }}</div></div>
        <div class="box"><div class="lbl">Sisa Tagihan</div><div class="val">{{ \App\Support\Fmt::rupiah($arsip->sisa_tagihan) }}</div></div>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Kode</th>
                <th>Pelanggan</th>
                <th>Tgl Booking</th>
                <th>Tgl Main</th>
                <th>Jam</th>
                <th class="num">Total</th>
                <th class="num">Diterima</th>
                <th class="num">Sisa</th>
                <th>Status</th>
                <th>Pembayaran</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($transaksi as $i => $t)
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>{{ $t['kode'] ?? '-' }}</td>
                    <td>{{ $t['nama_pelanggan'] ?? '-' }}</td>
                    <td>{{ $t['tgl_booking'] ?? '-' }}</td>
                    <td>{{ $t['tgl_pakai'] ?? '-' }}</td>
                    <td>{{ $t['jam'] ?? '-' }}</td>
                    <td class="num">{{ \App\Support\Fmt::rupiah((int) ($t['total'] ?? 0)) }}</td>
                    <td class="num">{{ \App\Support\Fmt::rupiah((int) ($t['diterima'] ?? 0)) }}</td>
                    <td class="num">{{ \App\Support\Fmt::rupiah((int) ($t['sisa'] ?? 0)) }}</td>
                    <td>{{ $t['status_label'] ?? '-' }}</td>
                    <td>{{ $t['status_bayar'] ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="11" style="text-align:center;">Tidak ada transaksi pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        <div>Catatan: Transaksi dibatalkan/kedaluwarsa tidak dihitung sebagai pendapatan diterima.</div>
        <div>Diarsipkan oleh: {{ $arsip->archived_by_name ?: 'Admin' }}</div>
    </div>
</body>
</html>
