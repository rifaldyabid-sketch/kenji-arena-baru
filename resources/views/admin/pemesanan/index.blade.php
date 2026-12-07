@extends('layouts.admin')

@section('judul', 'Pemesanan & Pembayaran')
@section('subjudul', 'Konfirmasi pemesanan dan pembayaran pelanggan dalam satu tempat (1x konfirmasi langsung memperbarui status booking & pembayaran).')

@section('konten')
@php
    $adaKanalNonTunai = collect($channels['transfer_bank'])->contains('tersedia', true)
        || $channels['qris']['tersedia']
        || collect($channels['ewallet'])->contains('tersedia', true);
@endphp

{{-- Pengaturan Bank, QRIS & E-Wallet --}}
<div class="admin-card mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h2 class="h6 fw-bold mb-1">Rekening Bank &amp; Metode Pembayaran</h2>
            <div class="d-flex flex-wrap gap-1">
                @foreach ($channels['transfer_bank'] as $bank)
                    <span class="badge {{ $bank['tersedia'] ? 'bg-success' : 'bg-light text-secondary border' }}">
                        {{ $bank['nama'] }}: {{ $bank['tersedia'] ? $bank['rekening'] : 'Belum diisi' }}
                    </span>
                @endforeach
                <span class="badge {{ $channels['qris']['tersedia'] ? 'bg-success' : 'bg-light text-secondary border' }}">
                    QRIS: {{ $channels['qris']['tersedia'] ? 'Aktif' : 'Belum diunggah' }}
                </span>
                @foreach ($channels['ewallet'] as $ew)
                    <span class="badge {{ $ew['tersedia'] ? 'bg-success' : 'bg-light text-secondary border' }}">
                        {{ $ew['nama'] }}: {{ $ew['tersedia'] ? $ew['nomor'] : 'Belum diisi' }}
                    </span>
                @endforeach
                <span class="badge {{ $channels['tunai']['aktif'] ? 'bg-success' : 'bg-light text-secondary border' }}">
                    Tunai: {{ $channels['tunai']['aktif'] ? 'Aktif' : 'Nonaktif' }}
                </span>
            </div>
        </div>
        <button class="btn btn-outline-primary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#panel-pengaturan-pembayaran" aria-expanded="{{ $adaKanalNonTunai ? 'false' : 'true' }}">
            Atur Bank &amp; Metode Pembayaran
        </button>
    </div>

    <div class="collapse {{ $adaKanalNonTunai ? '' : 'show' }} mt-3 pt-3 border-top" id="panel-pengaturan-pembayaran">
        <form method="POST" action="{{ route('admin.pembayaran.pengaturan') }}" enctype="multipart/form-data" class="row g-3">
            @csrf @method('PUT')
            @include('admin.pembayaran._pengaturan-fields')
            <div class="col-12">
                <button class="btn btn-success">Simpan Pengaturan Pembayaran</button>
            </div>
        </form>
    </div>
</div>

{{-- Filter Status Konfirmasi --}}
<form method="GET" action="{{ route('admin.pemesanan.index') }}" class="admin-card mb-4 d-flex flex-wrap gap-3 align-items-end">
    <div>
        <label class="form-label" for="status_bayar">Status Pembayaran</label>
        <select id="status_bayar" name="status_bayar" class="form-select">
            <option value="">Semua</option>
            @foreach (['menunggu' => 'Menunggu', 'diverifikasi' => 'Dikonfirmasi', 'ditolak' => 'Ditolak'] as $s => $labelStatus)
                <option value="{{ $s }}" @selected($paymentStatus === $s)>{{ $labelStatus }}</option>
            @endforeach
        </select>
    </div>
    <button class="btn btn-outline-primary">Filter</button>
    @if ($paymentStatus)
        <a href="{{ route('admin.pemesanan.index') }}" class="btn btn-outline-secondary">Reset</a>
    @endif
</form>

{{-- Tabel Konfirmasi Pemesanan & Pembayaran (1 Pintu) --}}
<div class="admin-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Booking &amp; Jadwal</th>
                    <th>Metode &amp; Bukti</th>
                    <th>Jenis &amp; Jumlah</th>
                    <th>Status</th>
                    <th>Aksi Konfirmasi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pembayaran as $p)
                    @php
                        $booking = $p->booking;
                    @endphp
                    <tr>
                        <td>
                            <div class="fw-semibold text-primary">{{ $booking->kode }}</div>
                            <div class="small fw-semibold">{{ $booking->nama_pelanggan }} ({{ $booking->no_hp }})</div>
                            @if ($booking->lapangan)
                                <div class="small text-secondary">
                                    {{ $booking->lapangan->nama }} • {{ $booking->tanggal->format('d M Y') }}, {{ \App\Support\Fmt::jam($booking->jam_mulai) }}–{{ \App\Support\Fmt::jam($booking->jam_selesai) }}
                                </div>
                            @endif
                            <div class="small text-secondary">Total booking: {{ \App\Support\Fmt::rupiah($booking->total) }}</div>
                        </td>
                        <td>
                            <div class="badge bg-light text-dark border mb-1">{{ $p->labelMetode() }}</div>
                            <div>
                                @if ($p->buktiUrl())
                                    <a href="{{ $p->buktiUrl() }}" target="_blank" rel="noopener">Lihat bukti</a>
                                @elseif ($p->metode === 'tunai')
                                    <span class="small text-secondary">Bayar langsung di kasir</span>
                                @else
                                    <span class="small text-secondary">-</span>
                                @endif
                            </div>
                        </td>
                        <td class="text-nowrap">
                            <span class="text-uppercase fw-semibold">{{ $p->jenis }}</span>
                            <div>{{ \App\Support\Fmt::rupiah($p->jumlah) }}</div>
                        </td>
                        <td>
                            <div><span class="badge" style="{{ $p->badgeStatusStyle() }}">{{ $p->labelStatus() }}</span></div>
                            <div class="small text-secondary mt-1">
                                Booking: <strong class="text-uppercase">{{ $booking->status }}</strong>
                            </div>
                            @if ($p->verifikator)
                                <div class="small text-secondary mt-1">oleh {{ $p->verifikator->name }}<br>{{ $p->diverifikasi_at->format('d M Y H:i') }}</div>
                            @endif
                            @if ($p->catatan)
                                <div class="small text-secondary">{{ $p->catatan }}</div>
                            @endif
                        </td>
                        <td style="min-width: 310px">
                            {{-- 3 Tahap Status Aksi: Menunggu | Konfirmasi | Sukses --}}
                            <div class="row g-1 mb-2 text-center" style="font-size: .72rem;">
                                <div class="col-4">
                                    <div class="rounded py-1 px-1 fw-semibold border {{ $p->status === 'menunggu' ? 'bg-warning text-dark border-warning' : 'bg-light text-secondary' }}">
                                        1. Menunggu
                                    </div>
                                </div>
                                <div class="col-4">
                                    @if ($p->status === 'ditolak')
                                        <div class="rounded py-1 px-1 fw-semibold border bg-danger text-white border-danger">
                                            2. Ditolak
                                        </div>
                                    @elseif ($p->status === 'diverifikasi')
                                        <div class="rounded py-1 px-1 fw-semibold border" style="background:#dcfce7;color:#166534;border-color:#86efac !important;">
                                            2. Konfirmasi
                                        </div>
                                    @else
                                        <div class="rounded py-1 px-1 fw-semibold border bg-light text-secondary">
                                            2. Konfirmasi
                                        </div>
                                    @endif
                                </div>
                                <div class="col-4">
                                    @if ($p->status === 'diverifikasi')
                                        <div class="rounded py-1 px-1 fw-bold border text-white" style="background:#16a34a;border-color:#16a34a !important;">
                                            3. Sukses
                                        </div>
                                    @else
                                        <div class="rounded py-1 px-1 fw-semibold border bg-light text-secondary">
                                            3. Sukses
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <div class="d-flex justify-content-end mb-2">
                                <button type="button" class="btn btn-sm btn-outline-primary w-100" data-bs-toggle="modal" data-bs-target="#modalEditPembayaran{{ $p->id }}">
                                    Edit Pembayaran
                                </button>
                            </div>

                            @if ($p->status === 'diverifikasi')
                                <div class="rounded-2 py-2 px-3 text-center fw-bold small mb-2" style="background:#dcfce7;color:#166534;border:1px solid #86efac;">
                                    &check; Pembayaran &amp; Booking Sukses
                                </div>
                                @if ($booking->status === 'dikonfirmasi')
                                    <form method="POST" action="{{ route('admin.pemesanan.selesai', $booking) }}">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-success w-100">Tandai Pemakaian Selesai</button>
                                    </form>
                                @endif
                            @else
                                <form method="POST" action="{{ route('admin.pembayaran.verifikasi', $p) }}" class="row g-1 mb-2">
                                    @csrf
                                    <div class="col-5">
                                        <select name="jenis" class="form-select form-select-sm" required>
                                            <option value="dp" @selected($p->jenis === 'dp')>DP</option>
                                            <option value="lunas" @selected($p->jenis === 'lunas')>Lunas</option>
                                        </select>
                                    </div>
                                    <div class="col-7">
                                        <input type="number" name="jumlah" class="form-control form-control-sm" min="1" value="{{ $p->jumlah }}" required>
                                    </div>
                                    <div class="col-12">
                                        <input type="text" name="catatan" class="form-control form-control-sm" placeholder="Catatan (opsional)" maxlength="500">
                                    </div>
                                    <div class="col-12">
                                        <button class="btn btn-sm btn-success w-100">Konfirmasi</button>
                                    </div>
                                </form>
                                @if ($p->status !== 'ditolak')
                                    <form method="POST" action="{{ route('admin.pembayaran.tolak', $p) }}" class="row g-1">
                                        @csrf
                                        <div class="col-8">
                                            <input type="text" name="catatan" class="form-control form-control-sm" placeholder="Alasan penolakan" required maxlength="500">
                                        </div>
                                        <div class="col-4">
                                            <button class="btn btn-sm btn-outline-danger w-100">Tolak</button>
                                        </div>
                                    </form>
                                @endif
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-secondary">Belum ada data pemesanan &amp; pembayaran.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($pembayaran->hasPages())
        <div class="mt-3 d-flex justify-content-end">{{ $pembayaran->links('pagination::bootstrap-5') }}</div>
    @endif
</div>

{{-- Modal Edit Pembayaran --}}
@foreach ($pembayaran as $p)
    <div class="modal fade" id="modalEditPembayaran{{ $p->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('admin.pembayaran.update', $p) }}" class="modal-content">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Edit Pembayaran ({{ $p->booking->kode }})</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="edit_metode_{{ $p->id }}">Metode Pembayaran</label>
                        <select id="edit_metode_{{ $p->id }}" name="metode" class="form-select" required>
                            @foreach (\App\Support\PaymentConfig::METODE as $kodeMetode => $labelMetode)
                                <option value="{{ $kodeMetode }}" @selected($p->metode === $kodeMetode)>{{ $labelMetode }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="edit_kanal_{{ $p->id }}">Bank / E-Wallet</label>
                        <select id="edit_kanal_{{ $p->id }}" name="kanal" class="form-select">
                            <option value="">-- Otomatis / Tidak ada --</option>
                            <optgroup label="Transfer Bank">
                                @foreach (\App\Support\PaymentConfig::BANK_KANAL as $kodeBank => $namaBank)
                                    <option value="{{ $kodeBank }}" @selected($p->kanal === $kodeBank)>Bank {{ $namaBank }}</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="E-Wallet">
                                @foreach (\App\Support\PaymentConfig::EWALLET_KANAL as $kodeEw => $namaEw)
                                    <option value="{{ $kodeEw }}" @selected($p->kanal === $kodeEw)>{{ $namaEw }}</option>
                                @endforeach
                            </optgroup>
                            <optgroup label="Lainnya">
                                <option value="qris" @selected($p->kanal === 'qris')>QRIS</option>
                                <option value="kasir" @selected($p->kanal === 'kasir')>Kasir (Tunai)</option>
                            </optgroup>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="edit_jenis_{{ $p->id }}">Jenis Pembayaran</label>
                        <select id="edit_jenis_{{ $p->id }}" name="jenis" class="form-select" required>
                            <option value="dp" @selected($p->jenis === 'dp')>DP</option>
                            <option value="lunas" @selected($p->jenis === 'lunas')>Lunas</option>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="edit_jumlah_{{ $p->id }}">Jumlah (Rp)</label>
                        <input type="number" id="edit_jumlah_{{ $p->id }}" name="jumlah" class="form-control" min="1" value="{{ $p->jumlah }}" required>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="edit_catatan_{{ $p->id }}">Catatan</label>
                        <input type="text" id="edit_catatan_{{ $p->id }}" name="catatan" class="form-control" value="{{ $p->catatan }}" maxlength="500">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-success">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
@endforeach
@endsection
