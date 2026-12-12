@extends('layouts.panel')

@section('judul', 'Status Booking & Pembayaran')
@section('subjudul', 'Masukkan kode booking dan nomor HP untuk melihat status serta melakukan pembayaran.')

@section('konten')
<div style="max-width: 920px">
    <form method="GET" action="{{ route('status') }}" class="admin-card mb-4">
        <div class="row g-3 align-items-end">
            <div class="col-md-5">
                <label class="form-label" for="kode">Kode booking</label>
                <input type="text" id="kode" name="kode" class="form-control text-uppercase" value="{{ request('kode') }}" placeholder="KA-XXXXXX" required>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="no_hp_cek">Nomor HP</label>
                <input type="text" id="no_hp_cek" name="no_hp" class="form-control" value="{{ request('no_hp', auth()->user()->phone ?? '') }}" required>
            </div>
            <div class="col-md-3">
                <button class="btn btn-success w-100">Cek Status</button>
            </div>
        </div>
    </form>

    @if ($gagal)
        <div class="alert alert-danger">Kode booking atau nomor HP tidak cocok.</div>
    @endif

    @if ($booking)
        @php
            $terverifikasi = $booking->totalTerverifikasi();
            $sisaBayar = max(0, $booking->total - $terverifikasi);
            $nominalLunas = $sisaBayar > 0 ? $sisaBayar : $booking->total;
            $nominalDp = max(1000, (int) round($nominalLunas * 0.5));
            $jenisAwal = old('jenis', 'lunas');
            $jumlahAwal = old('jumlah', $jenisAwal === 'dp' ? $nominalDp : $nominalLunas);
        @endphp

        <div class="admin-card mb-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div>
                    <div class="small text-secondary">Kode booking</div>
                    <div class="fs-4 fw-bold text-primary">{{ $booking->kode }}</div>
                </div>
                @php
                    $bookingBadgeStyle = match ($booking->status) {
                        'dikonfirmasi', 'selesai' => 'background:#16a34a;color:#fff;',
                        'ditolak' => 'background:#dc2626;color:#fff;',
                        default => 'background:#f59e0b;color:#111827;',
                    };
                    $bookingStatusLabel = match ($booking->status) {
                        'dikonfirmasi' => 'Booked • Dikonfirmasi',
                        'selesai' => 'Booked • Selesai',
                        default => $booking->status,
                    };
                @endphp
                <span class="badge fs-6 text-uppercase" style="{{ $bookingBadgeStyle }}">{{ $bookingStatusLabel }}</span>
            </div>

            <div class="row g-3">
                <div class="col-sm-6"><div class="small text-secondary">Nama</div><div class="fw-semibold">{{ $booking->nama_pelanggan }}</div></div>
                <div class="col-sm-6"><div class="small text-secondary">Lapangan</div><div class="fw-semibold">{{ $booking->lapangan->nama }}</div></div>
                <div class="col-sm-6"><div class="small text-secondary">Tanggal</div><div class="fw-semibold">{{ $booking->tanggal->translatedFormat('d F Y') }}</div></div>
                <div class="col-sm-6"><div class="small text-secondary">Jam</div><div class="fw-semibold">{{ \App\Support\Fmt::jam($booking->jam_mulai) }} – {{ \App\Support\Fmt::jam($booking->jam_selesai) }}</div></div>
                <div class="col-sm-3"><div class="small text-secondary">Total</div><div class="fw-semibold">{{ \App\Support\Fmt::rupiah($booking->total) }}</div></div>
                <div class="col-sm-3"><div class="small text-secondary">Sudah dibayar</div><div class="fw-semibold">{{ \App\Support\Fmt::rupiah($terverifikasi) }}</div></div>
                <div class="col-sm-3"><div class="small text-secondary">Sisa tagihan</div><div class="fw-semibold text-primary">{{ \App\Support\Fmt::rupiah($sisaBayar) }}</div></div>
                <div class="col-sm-3"><div class="small text-secondary">Status pembayaran</div><div class="fw-semibold text-uppercase">{{ $booking->statusBayar() }}</div></div>
            </div>

            @if ($booking->catatan_admin)
                <div class="alert alert-warning mt-3 mb-0">Catatan admin: {{ $booking->catatan_admin }}</div>
            @endif
        </div>

        @if ($booking->pembayaran->count())
            <div class="admin-card mb-4">
                <h2 class="h5 fw-bold mb-3">Riwayat pembayaran</h2>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead><tr><th>Metode</th><th>Jenis</th><th>Jumlah</th><th>Status</th><th>Catatan</th></tr></thead>
                        <tbody>
                            @foreach ($booking->pembayaran as $p)
                                <tr>
                                    <td>{{ $p->labelMetode() }}</td>
                                    <td class="text-uppercase">{{ $p->jenis }}</td>
                                    <td>{{ \App\Support\Fmt::rupiah($p->jumlah) }}</td>
                                    <td>
                                        <span class="badge" style="{{ $p->badgeStatusStyle() }}">
                                            {{ $p->labelStatus() }}
                                        </span>
                                    </td>
                                    <td class="small text-secondary">{{ $p->catatan }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @php
                    $semuaLog = $booking->pembayaran
                        ->flatMap(fn ($bayar) => $bayar->riwayatStatus)
                        ->sortByDesc('id');
                @endphp
                @if ($semuaLog->isNotEmpty())
                    <div class="mt-3 pt-3 border-top">
                        <div class="small fw-bold mb-2">Riwayat Perubahan Status Pembayaran</div>
                        <ul class="list-unstyled mb-0 ps-2 border-start">
                            @foreach ($semuaLog as $log)
                                <li class="small text-secondary mb-2">
                                    <span class="fw-semibold text-dark">
                                        {{ \App\Models\PembayaranStatusLog::labelStatus($log->status_lama) }} &rarr; {{ \App\Models\PembayaranStatusLog::labelStatus($log->status_baru) }}
                                    </span>
                                    <span class="ms-1">({{ $log->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB)</span>
                                    @if ($log->catatan)
                                        <div class="small">{{ $log->catatan }}</div>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>
        @endif

        @if ($booking->statusBayar() === 'lunas')
            <div class="alert alert-success">Pembayaran untuk booking ini sudah lunas dan terverifikasi.</div>
        @elseif (in_array($booking->status, ['menunggu', 'dikonfirmasi'], true))
            @php
                $metodeAktif = old('metode', 'transfer_bank');
                $kanalAktif = old('kanal');
            @endphp

            <form method="POST" action="{{ route('status.bukti') }}" enctype="multipart/form-data" class="admin-card" id="form-pembayaran">
                @csrf
                <input type="hidden" name="kode" value="{{ $booking->kode }}">
                <input type="hidden" name="no_hp" value="{{ $booking->no_hp }}">
                <h2 class="h5 fw-bold mb-1">Pembayaran</h2>
                <p class="small text-secondary mb-3">Pilih metode pembayaran yang tersedia di bawah ini.</p>

                @include('customer._metode-pembayaran', [
                    'paymentChannels' => $paymentChannels,
                    'fieldMetode' => 'metode',
                    'fieldKanal' => 'kanal',
                    'metodeAktif' => $metodeAktif,
                    'kanalAktif' => $kanalAktif,
                    'tunaiFallback' => 'Kirim konfirmasi di bawah ini, lalu tunjukkan kode booking '.$booking->kode.' ke meja kasir Kenji Arena saat melakukan pembayaran.',
                ])

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label" for="jenis">Jenis Pembayaran</label>
                        <select id="jenis" name="jenis" class="form-select" required>
                            <option value="dp" @selected($jenisAwal === 'dp')>DP (50%)</option>
                            <option value="lunas" @selected($jenisAwal === 'lunas')>Pelunasan</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="jumlah">Jumlah (Rp)</label>
                        <input type="text" id="jumlah" name="jumlah" class="form-control bg-light" value="{{ $jumlahAwal }}" data-dp="{{ $nominalDp }}" data-lunas="{{ $nominalLunas }}" readonly required>
                        <div class="form-text text-secondary">Nominal dihitung otomatis oleh sistem dan tidak dapat diubah.</div>
                    </div>
                    <div class="col-md-4" id="grup-bukti">
                        <label class="form-label" for="bukti">Bukti pembayaran (JPG/PNG/PDF, maks 4MB)</label>
                        <input type="file" id="bukti" name="bukti" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                    </div>
                    <div class="col-12 text-end">
                        <button class="btn btn-success px-4" id="btn-submit-pembayaran">Kirim Pembayaran</button>
                    </div>
                </div>
            </form>
        @endif
    @endif
</div>
@endsection

@push('skrip')
<script src="{{ asset('js/metode-pembayaran.js') }}?v={{ filemtime(public_path('js/metode-pembayaran.js')) }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectJenis = document.getElementById('jenis');
    const inputJumlah = document.getElementById('jumlah');

    if (selectJenis && inputJumlah) {
        selectJenis.addEventListener('change', function () {
            inputJumlah.value = selectJenis.value === 'dp'
                ? inputJumlah.dataset.dp
                : inputJumlah.dataset.lunas;
        });
    }

    window.initKenjiPaymentSelector({
        formId: 'form-pembayaran',
        fieldMetode: 'metode',
        grupBuktiId: 'grup-bukti',
        inputBuktiId: 'bukti',
        submitBtnId: 'btn-submit-pembayaran',
        requireProofForNonTunai: true,
        tunaiSubmitLabel: 'Konfirmasi Bayar di Kasir',
        nonTunaiSubmitLabel: 'Kirim Bukti Pembayaran'
    });
});
</script>
@endpush
