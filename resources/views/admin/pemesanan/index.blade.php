@extends('layouts.admin')

@section('judul', 'Pemesanan & Pembayaran')
@section('subjudul', 'Semua booking reguler (baik yang sudah maupun belum unggah bukti bayar) tampil sinkron di sini — 1x klik Konfirmasi langsung memperbarui status.')

@section('konten')
@php
    $adaKanalNonTunai = collect($channels['transfer_bank'])->contains('tersedia', true)
        || $channels['qris']['tersedia']
        || collect($channels['ewallet'])->contains('tersedia', true);
@endphp

{{-- Tab Pemisahan Pemesanan & Pembayaran Per Lapangan --}}
@if ($lapanganList->isNotEmpty())
    <div class="d-flex flex-wrap gap-3 mb-4 pt-1">
        @foreach ($lapanganList as $lap)
            @php
                $isActiveLap = $lapanganAktifId === $lap->id;
                $menungguLap = $menungguPerLapangan[$lap->id] ?? 0;
            @endphp
            <a href="{{ route('admin.pemesanan.index', ['lapangan_id' => $lap->id]) }}"
               class="btn {{ $isActiveLap ? 'btn-primary shadow-sm' : 'btn-white bg-white border text-dark' }} position-relative d-inline-flex align-items-center gap-2 px-3 py-2 fw-semibold">
                <span>{{ $lap->nama }}</span>
                <span data-lapangan-badge="{{ $lap->id }}"
                      class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger border border-2 border-white shadow-sm {{ $menungguLap > 0 ? '' : 'd-none' }}"
                      style="font-size: .72rem; min-width: 1.5rem;">
                    {{ $menungguLap > 99 ? '99+' : $menungguLap }}
                </span>
            </a>
        @endforeach
    </div>
@endif

{{-- Pengaturan Bank, QRIS & E-Wallet Khusus Lapangan Aktif --}}
<div class="admin-card mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div>
            <h2 class="h6 fw-bold mb-1">
                Rekening Bank &amp; Metode Pembayaran
                @if ($lapanganAktif)
                    <span class="badge bg-primary-subtle text-primary ms-1">{{ $lapanganAktif->nama }}</span>
                @endif
            </h2>
            <div class="d-flex flex-wrap gap-1">
                @php $adaMetodeAktif = false; @endphp
                @foreach ($channels['transfer_bank'] as $bank)
                    @if ($bank['tersedia'])
                        @php $adaMetodeAktif = true; @endphp
                        <span class="badge bg-success">
                            {{ $bank['nama'] }}: {{ $bank['rekening'] }}
                        </span>
                    @endif
                @endforeach
                @if ($channels['qris']['tersedia'])
                    @php $adaMetodeAktif = true; @endphp
                    <span class="badge bg-success">QRIS: Aktif</span>
                @endif
                @foreach ($channels['ewallet'] as $ew)
                    @if ($ew['tersedia'])
                        @php $adaMetodeAktif = true; @endphp
                        <span class="badge bg-success">
                            {{ $ew['nama'] }}: {{ $ew['nomor'] }}
                        </span>
                    @endif
                @endforeach
                @if ($channels['tunai']['aktif'])
                    @php $adaMetodeAktif = true; @endphp
                    <span class="badge bg-success">Tunai: Aktif</span>
                @endif
                @if (! $adaMetodeAktif)
                    <span class="badge bg-light text-secondary border">Belum ada metode pembayaran aktif</span>
                @endif
            </div>
        </div>
        <button class="btn btn-outline-primary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#panel-pengaturan-pembayaran" aria-expanded="{{ $adaKanalNonTunai ? 'false' : 'true' }}">
            Atur Bank &amp; Metode Pembayaran
        </button>
    </div>

    <div class="collapse {{ $adaKanalNonTunai ? '' : 'show' }} mt-3 pt-3 border-top" id="panel-pengaturan-pembayaran">
        <form method="POST" action="{{ route('admin.pembayaran.pengaturan') }}" enctype="multipart/form-data" class="row g-3">
            @csrf @method('PUT')
            @if ($lapanganAktifId)
                <input type="hidden" name="lapangan_id" value="{{ $lapanganAktifId }}">
            @endif
            @include('admin.pembayaran._pengaturan-fields')
            <div class="col-12">
                <button class="btn btn-success">Simpan Pengaturan Pembayaran {{ $lapanganAktif ? '('.$lapanganAktif->nama.')' : '' }}</button>
            </div>
        </form>
    </div>
</div>

{{-- Filter Status --}}
<form method="GET" action="{{ route('admin.pemesanan.index') }}" class="admin-card mb-4 d-flex flex-wrap gap-3 align-items-end">
    @if ($lapanganAktifId)
        <input type="hidden" name="lapangan_id" value="{{ $lapanganAktifId }}">
    @endif
    <div>
        <label class="form-label" for="status_bayar">Status</label>
        <select id="status_bayar" name="status_bayar" class="form-select">
            <option value="">Semua</option>
            @foreach (['menunggu' => 'Menunggu', 'dikonfirmasi' => 'Dikonfirmasi', 'selesai' => 'Selesai', 'expired' => 'Kedaluwarsa (Expired)', 'ditolak' => 'Ditolak / Dibatalkan'] as $s => $labelStatus)
                <option value="{{ $s }}" @selected($paymentStatus === $s || ($s === 'dikonfirmasi' && $paymentStatus === 'diverifikasi'))>{{ $labelStatus }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="form-label" for="tanggal">Tanggal Main</label>
        <input type="date" id="tanggal" name="tanggal" class="form-control" value="{{ request('tanggal') }}">
    </div>
    <button class="btn btn-outline-primary">Filter</button>
    @if ($paymentStatus || request('tanggal'))
        <a href="{{ route('admin.pemesanan.index', ['lapangan_id' => $lapanganAktifId]) }}" class="btn btn-outline-secondary">Reset</a>
    @endif
</form>

{{-- Tabel Konfirmasi Pemesanan & Pembayaran (1 Pintu, Sinkron Notifikasi) --}}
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
                @forelse ($bookings as $booking)
                    @php
                        $p = $booking->pembayaran->sortByDesc('id')->first();
                        $isConfirmed = $p ? ($p->status === 'diverifikasi') : in_array($booking->status, ['dikonfirmasi', 'selesai'], true);
                        $isRejected = $p ? in_array($p->status, ['ditolak', 'dibatalkan'], true) : in_array($booking->status, ['ditolak', 'dibatalkan', 'expired'], true);
                        $isWaiting = ! $isConfirmed && ! $isRejected;
                        $badgeBooking = match ($booking->status) {
                            'dikonfirmasi', 'selesai' => 'background:#16a34a;color:#fff;',
                            'ditolak', 'dibatalkan', 'expired' => 'background:#dc2626;color:#fff;',
                            default => 'background:#f59e0b;color:#111827;',
                        };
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
                            @if ($p)
                                <div class="badge bg-light text-dark border mb-1">{{ $p->labelMetode() }}</div>
                                <div>
                                    @if ($p->buktiUrl())
                                        <a href="{{ $p->buktiUrl() }}" target="_blank" rel="noopener">Lihat bukti</a>
                                    @elseif ($p->bukti)
                                        <span class="small text-secondary" title="File bukti berasal dari server lokal/lama dan belum ada di server ini">File bukti tidak ada di server</span>
                                    @elseif ($p->metode === 'tunai')
                                        <span class="small text-secondary">Bayar langsung di kasir</span>
                                    @else
                                        <span class="small text-secondary">-</span>
                                    @endif
                                </div>
                            @else
                                <span class="badge bg-light text-secondary border">Belum kirim bukti bayar</span>
                            @endif
                        </td>
                        <td class="text-nowrap">
                            @if ($p)
                                <span class="text-uppercase fw-semibold">{{ $p->jenis }}</span>
                                <div>{{ \App\Support\Fmt::rupiah($p->jumlah) }}</div>
                            @else
                                <span class="small text-secondary">Tagihan</span>
                                <div class="fw-semibold">{{ \App\Support\Fmt::rupiah($booking->total) }}</div>
                            @endif
                        </td>
                        <td>
                            @if ($p)
                                <div><span class="badge" style="{{ $p->badgeStatusStyle() }}">{{ $p->labelStatus() }}</span></div>
                            @else
                                <div><span class="badge text-uppercase" style="{{ $badgeBooking }}">{{ $booking->status }}</span></div>
                            @endif
                            <div class="small text-secondary mt-1">
                                Booking: <strong class="text-uppercase">{{ $booking->status }}</strong>
                            </div>
                            @if ($p && $p->verifikator)
                                <div class="small text-secondary mt-1">oleh {{ $p->verifikator->name }}<br>{{ $p->diverifikasi_at->format('d M Y H:i') }}</div>
                            @endif
                            @if ($p && $p->catatan)
                                <div class="small text-secondary">{{ $p->catatan }}</div>
                            @elseif ($booking->catatan_admin)
                                <div class="small text-secondary">{{ $booking->catatan_admin }}</div>
                            @endif
                            @if ($p && $p->riwayatStatus->isNotEmpty())
                                <details class="mt-2 small">
                                    <summary class="text-primary fw-semibold" style="cursor:pointer;">
                                        Riwayat status ({{ $p->riwayatStatus->count() }})
                                    </summary>
                                    <ul class="list-unstyled mt-1 mb-0 ps-2 border-start">
                                        @foreach ($p->riwayatStatus as $log)
                                            <li class="mb-1 text-secondary" style="font-size:.75rem;">
                                                <div class="fw-semibold text-dark">
                                                    {{ \App\Models\PembayaranStatusLog::labelStatus($log->status_lama) }} &rarr; {{ \App\Models\PembayaranStatusLog::labelStatus($log->status_baru) }}
                                                </div>
                                                <div>
                                                    {{ $log->created_at?->timezone('Asia/Jakarta')->format('d M Y H:i') }} WIB
                                                    &bull; {{ $log->pengubah?->name ?? ucfirst($log->peran_pengubah) }}
                                                </div>
                                                @if ($log->catatan)
                                                    <div class="fst-italic">{{ $log->catatan }}</div>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </details>
                            @endif
                        </td>
                        <td style="min-width: 310px">
                            {{-- 3 Tahap Status Aksi: Menunggu | Konfirmasi | Sukses --}}
                            <div class="row g-1 mb-2 text-center" style="font-size: .72rem;">
                                <div class="col-4">
                                    <div class="rounded py-1 px-1 fw-semibold border {{ $isWaiting ? 'bg-warning text-dark border-warning' : 'bg-light text-secondary' }}">
                                        1. Menunggu
                                    </div>
                                </div>
                                <div class="col-4">
                                    @if ($isRejected)
                                        <div class="rounded py-1 px-1 fw-semibold border bg-danger text-white border-danger">
                                            2. Ditolak
                                        </div>
                                    @elseif ($isConfirmed)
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
                                    @if ($isConfirmed)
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

                            @if ($p)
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
                                        <form method="POST" action="{{ route('admin.pemesanan.batalkan', $booking) }}" onsubmit="return confirm('Batalkan booking ini? Jadwal akan kembali tersedia.')">
                                            @csrf
                                            <button class="btn btn-sm btn-outline-danger w-100">Dibatalkan</button>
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
                            @else
                                {{-- Booking belum mengunggah bukti pembayaran: admin tetap bisa langsung Konfirmasi / Tolak --}}
                                @if ($booking->status === 'menunggu')
                                    <form method="POST" action="{{ route('admin.pemesanan.konfirmasi', $booking) }}" class="mb-2">
                                        @csrf
                                        <button class="btn btn-sm btn-success w-100">Konfirmasi Booking</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.pemesanan.tolak', $booking) }}" class="row g-1" onsubmit="return confirm('Tolak booking ini?')">
                                        @csrf
                                        <div class="col-8">
                                            <input type="text" name="catatan_admin" class="form-control form-control-sm" placeholder="Alasan penolakan" required maxlength="500">
                                        </div>
                                        <div class="col-4">
                                            <button class="btn btn-sm btn-outline-danger w-100">Tolak</button>
                                        </div>
                                    </form>
                                @elseif ($booking->status === 'dikonfirmasi')
                                    <div class="rounded-2 py-2 px-3 text-center fw-bold small mb-2" style="background:#dcfce7;color:#166534;border:1px solid #86efac;">
                                        &check; Booking Dikonfirmasi
                                    </div>
                                    <form method="POST" action="{{ route('admin.pemesanan.batalkan', $booking) }}" onsubmit="return confirm('Batalkan booking ini? Jadwal akan kembali tersedia.')">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-danger w-100">Dibatalkan</button>
                                    </form>
                                @elseif ($booking->status === 'selesai')
                                    <div class="rounded-2 py-2 px-3 text-center fw-bold small" style="background:#dcfce7;color:#166534;border:1px solid #86efac;">
                                        &check; Pemakaian Selesai
                                    </div>
                                @elseif ($booking->status === 'expired')
                                    <div class="rounded-2 py-2 px-3 text-center fw-bold small bg-danger-subtle text-danger border border-danger-subtle">
                                        Booking Kedaluwarsa (10 Menit)
                                    </div>
                                @else
                                    <div class="rounded-2 py-2 px-3 text-center fw-bold small bg-danger-subtle text-danger border border-danger-subtle">
                                        Booking Ditolak
                                    </div>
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
    @if ($bookings->hasPages())
        <div class="mt-3 d-flex justify-content-end">{{ $bookings->links('pagination::bootstrap-5') }}</div>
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
