@extends('layouts.panel')

@section('judul', 'Status Booking & Pembayaran')
@section('subjudul', 'Masukkan kode booking dan nomor HP untuk melihat status serta melakukan pembayaran.')

@section('konten')
<div style="max-width: 920px">
    @if (! $booking)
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
    @endif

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

            $durasiJam = $booking->durasiJam();
            $tarifPagiSnap = (int) ($booking->tarif_pagi_snapshot ?: ($booking->lapangan?->tarifPagiSore() ?? 100000));
            $tarifMalamSnap = (int) ($booking->tarif_malam_snapshot ?: ($booking->lapangan?->tarifMalam() ?? 150000));
            $jamPergantianSnap = (int) ($booking->jam_pergantian_snapshot ?: ($booking->lapangan?->jamPergantianTarif() ?? 17));

            $pesanWaKonfirmasi = implode("\n", [
                'Halo Admin '.$site->get('nama_brand', 'Kenji Arena').', saya ingin mengonfirmasi pemesanan lapangan.',
                '',
                'Kode Booking: '.$booking->kode,
                'Nama: '.$booking->nama_pelanggan,
                'Lapangan: '.($booking->lapangan?->nama ?? '-'),
                'Tanggal: '.$booking->tanggal->translatedFormat('d F Y'),
                'Jam: '.\App\Support\Fmt::jam($booking->jam_mulai).' - '.\App\Support\Fmt::jam($booking->jam_selesai).' ('.$durasiJam.' jam)',
                'Total Pembayaran: '.\App\Support\Fmt::rupiah($booking->total),
                '',
                'Mohon bantu konfirmasi status booking dan pembayaran saya. Terima kasih.',
            ]);
            $waKonfirmasiUrl = \App\Support\Fmt::whatsappUrl($site->get('telepon'), $pesanWaKonfirmasi);
            $statusBookingLabel = $booking->labelStatusBooking();
            $statusBayarLabel = $booking->labelStatusPembayaran();
        @endphp

        {{-- Notifikasi Saat Booking Kedaluwarsa --}}
        <div class="admin-card mb-4 border-danger {{ $booking->status === 'expired' ? '' : 'd-none' }}" id="booking-expired-card" style="background: #fef2f2;">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                <div>
                    <span class="badge bg-danger text-uppercase mb-2">BOOKING KEDALUWARSA (EXPIRED)</span>
                    <p class="mb-1 fw-semibold text-danger-emphasis">
                        Maaf, waktu pembayaran Anda telah habis. Booking otomatis dibatalkan dan jadwal lapangan sekarang tersedia kembali. Silakan lakukan pemesanan ulang.
                    </p>
                    @if ($booking->expired_at)
                        <div class="small text-secondary">
                            Kedaluwarsa pada: {{ $booking->expired_at->timezone('Asia/Jakarta')->format('d M Y, H:i:s') }} WIB
                        </div>
                    @endif
                </div>
                <div>
                    <a href="{{ route('jadwal', ['lapangan_id' => $booking->lapangan_id]) }}#form-booking" class="btn btn-primary fw-semibold px-4">
                        Booking Ulang
                    </a>
                </div>
            </div>
        </div>

        {{-- Notifikasi Pelanggan Berdasarkan Status Verifikasi Admin --}}
        @if ($booking->status === 'dikonfirmasi' || ($terverifikasi > 0 && $booking->status !== 'expired' && $booking->status !== 'ditolak'))
            <div class="alert alert-success border-success d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4">
                <div>
                    <div class="fw-bold">Pembayaran Anda telah berhasil diverifikasi. Booking lapangan Anda telah dikonfirmasi.</div>
                    <div class="small">Jadwal Anda sudah terkunci. Tunjukkan kode booking <strong>{{ $booking->kode }}</strong> saat datang ke lapangan.</div>
                </div>
                @if ($waKonfirmasiUrl)
                    <a href="{{ $waKonfirmasiUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success fw-semibold">
                        Chat Admin via WhatsApp
                    </a>
                @endif
            </div>
        @elseif ($booking->status === 'ditolak' || $booking->status === 'dibatalkan' || $booking->pembayaran->contains('status', 'ditolak'))
            <div class="alert alert-danger border-danger mb-4">
                <div class="fw-bold mb-1">Booking / Pembayaran Ditolak atau Dibatalkan</div>
                <div class="small">
                    {{ $booking->catatan_admin ?: ($booking->pembayaran->where('status', 'ditolak')->first()?->catatan ?: 'Bukti pembayaran tidak valid atau booking dibatalkan oleh admin. Silakan hubungi Admin melalui WhatsApp untuk informasi lebih lanjut.') }}
                </div>
                <div class="mt-2 d-flex flex-wrap gap-2">
                    @if ($waKonfirmasiUrl)
                        <a href="{{ $waKonfirmasiUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-success fw-semibold">
                            HUBUNGI ADMIN VIA WHATSAPP
                        </a>
                    @endif
                    <a href="{{ route('jadwal', ['lapangan_id' => $booking->lapangan_id]) }}#form-booking" class="btn btn-sm btn-outline-danger fw-semibold">
                        Booking Ulang
                    </a>
                </div>
            </div>
        @endif

        {{-- 1. Transaksi Pembayaran (Langsung Tampil Paling Atas) --}}
        @if ($booking->statusBayar() === 'lunas')
            <div class="alert alert-success mb-4">Pembayaran untuk booking <strong>{{ $booking->kode }}</strong> sudah lunas dan terverifikasi.</div>
        @elseif (in_array($booking->status, ['menunggu', 'dikonfirmasi'], true))
            @php
                $metodeAktif = old('metode', 'transfer_bank');
                $kanalAktif = old('kanal');
            @endphp

            <form method="POST" action="{{ route('status.bukti') }}" enctype="multipart/form-data" class="admin-card mb-4" id="form-pembayaran">
                @csrf
                <input type="hidden" name="kode" value="{{ $booking->kode }}">
                <input type="hidden" name="no_hp" value="{{ $booking->no_hp }}">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-1">
                    <h2 class="h5 fw-bold mb-0">Pembayaran</h2>
                    <span class="badge bg-primary-subtle text-primary border">{{ $booking->kode }} &bull; {{ \App\Support\Fmt::rupiah($nominalLunas) }}</span>
                </div>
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

        {{-- 2. Kode Booking & Detail Pemesanan (Di Bawah Tampilan Pembayaran) --}}
        <div class="admin-card mb-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div>
                    <div class="small text-secondary">Kode booking</div>
                    <div class="fs-4 fw-bold text-primary">{{ $booking->kode }}</div>
                </div>
                @php
                    $bookingBadgeStyle = match ($booking->status) {
                        'dikonfirmasi', 'selesai' => 'background:#16a34a;color:#fff;',
                        'ditolak', 'dibatalkan', 'expired' => 'background:#dc2626;color:#fff;',
                        default => 'background:#f59e0b;color:#111827;',
                    };
                    $bookingStatusLabel = match ($booking->status) {
                        'dikonfirmasi' => 'DIKONFIRMASI',
                        'selesai' => 'SELESAI',
                        'expired' => 'KEDALUWARSA',
                        'ditolak', 'dibatalkan' => 'DIBATALKAN',
                        default => 'MENUNGGU KONFIRMASI',
                    };
                @endphp
                <span class="badge fs-6 text-uppercase" id="booking-status-badge" style="{{ $bookingBadgeStyle }}">{{ $bookingStatusLabel }}</span>
            </div>

            <div class="row g-3">
                <div class="col-sm-6 col-md-4"><div class="small text-secondary">Nama Pelanggan</div><div class="fw-semibold">{{ $booking->nama_pelanggan }}</div></div>
                <div class="col-sm-6 col-md-4"><div class="small text-secondary">Lapangan</div><div class="fw-semibold">{{ $booking->lapangan->nama }}</div></div>
                <div class="col-sm-6 col-md-4"><div class="small text-secondary">Tanggal Pemesanan</div><div class="fw-semibold">{{ $booking->tanggal->translatedFormat('d F Y') }}</div></div>
                <div class="col-sm-6 col-md-4"><div class="small text-secondary">Jam Bermain</div><div class="fw-semibold">{{ \App\Support\Fmt::jam($booking->jam_mulai) }} – {{ \App\Support\Fmt::jam($booking->jam_selesai) }}</div></div>
                <div class="col-sm-6 col-md-4"><div class="small text-secondary">Durasi</div><div class="fw-semibold">{{ $durasiJam }} jam</div></div>
                <div class="col-sm-6 col-md-4">
                    <div class="small text-secondary">Harga per Jam</div>
                    <div class="small fw-semibold">
                        Pagi–Sore: {{ \App\Support\Fmt::rupiah($tarifPagiSnap) }} &bull; Malam ({{ \App\Support\Fmt::jam($jamPergantianSnap) }}): {{ \App\Support\Fmt::rupiah($tarifMalamSnap) }}
                    </div>
                </div>
                <div class="col-sm-3"><div class="small text-secondary">Total Pembayaran</div><div class="fw-bold text-primary">{{ \App\Support\Fmt::rupiah($booking->total) }}</div></div>
                <div class="col-sm-3"><div class="small text-secondary">Sudah Dibayar</div><div class="fw-semibold">{{ \App\Support\Fmt::rupiah($terverifikasi) }}</div></div>
                <div class="col-sm-3"><div class="small text-secondary">Sisa Tagihan</div><div class="fw-semibold">{{ \App\Support\Fmt::rupiah($sisaBayar) }}</div></div>
                <div class="col-sm-3"><div class="small text-secondary">Status Pembayaran</div><div class="fw-bold text-uppercase" id="payment-status-label">{{ $statusBayarLabel }}</div></div>
            </div>

            @if (! empty($booking->rincian_harga) && is_array($booking->rincian_harga))
                <div class="mt-3 pt-3 border-top">
                    <div class="small fw-bold text-secondary mb-2">Rincian Tarif Per Jam (Terkunci Saat Booking):</div>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach ($booking->rincian_harga as $slotHarga)
                            <span class="badge bg-light text-dark border px-2 py-1">
                                {{ $slotHarga['label'] ?? '' }} &bull; {{ $slotHarga['kategori'] ?? '' }}:
                                <strong class="text-primary">{{ \App\Support\Fmt::rupiah((int) ($slotHarga['tarif'] ?? 0)) }}</strong>
                            </span>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($booking->catatan_admin)
                <div class="alert alert-warning mt-3 mb-0">Catatan admin: {{ $booking->catatan_admin }}</div>
            @endif
        </div>

        {{-- 3. Countdown 10 Menit untuk Booking Sementara --}}
        @if ($booking->status === 'menunggu' && $booking->expires_at && ! $booking->isExpired())
            @php
                $sisaDetikAwal = $booking->remainingSeconds();
                $menitAwal = intdiv($sisaDetikAwal, 60);
                $detikAwal = $sisaDetikAwal % 60;
            @endphp
            <div class="admin-card mb-4 border-2 border-warning"
                 id="booking-countdown-card"
                 data-expires-at="{{ $booking->expires_at->toIso8601String() }}"
                 data-server-now="{{ now()->toIso8601String() }}"
                 data-sync-url="{{ route('status', ['kode' => $booking->kode, 'no_hp' => $booking->no_hp]) }}"
                 style="background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div>
                        <div class="small fw-bold text-uppercase text-warning-emphasis" style="letter-spacing:.08em;">SISA WAKTU PEMBAYARAN</div>
                        <p class="mb-0 small text-dark mt-1" style="max-width: 600px;">
                            Silakan selesaikan pembayaran dalam waktu 10 menit. Jika waktu habis, pemesanan akan dibatalkan secara otomatis dan jadwal kembali tersedia.
                        </p>
                    </div>
                    <div class="text-center px-4 py-2 rounded-3 bg-dark text-warning shadow-sm" style="min-width: 145px;">
                        <div class="small text-light opacity-75" style="font-size: .7rem; letter-spacing:.08em;">BATAS WAKTU</div>
                        <div id="booking-countdown-timer" class="fs-2 fw-bold font-monospace lh-1 mt-1">
                            {{ sprintf('%02d:%02d', $menitAwal, $detikAwal) }}
                        </div>
                    </div>
                </div>
                <div id="booking-countdown-warning" class="alert alert-danger py-2 px-3 mt-3 mb-0 small fw-semibold {{ $sisaDetikAwal <= 120 ? '' : 'd-none' }}">
                    Perhatian! Sisa waktu pembayaran tinggal kurang dari 2 menit. Segera kirim bukti pembayaran sebelum slot jadwal dilepas otomatis.
                </div>
            </div>
        @endif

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

        {{-- 4. Kartu Konfirmasi Booking & Hubungi Admin WhatsApp (Di Bawah Transaksi Pembayaran) --}}
        @if ($booking->status === 'menunggu' && ! $booking->isExpired())
            <div class="admin-card mb-4 border-2 border-primary" id="booking-wa-confirm-card" style="background: linear-gradient(135deg, #f8fbff 0%, #eef5ff 100%);">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-2">
                    <div>
                        <span class="badge bg-warning text-dark text-uppercase fw-bold mb-2">MENUNGGU KONFIRMASI ADMIN</span>
                        <h2 class="h4 fw-bold text-dark mb-1">BOOKING BERHASIL DIBUAT!</h2>
                    </div>
                    <span class="badge bg-primary-subtle text-primary border fs-6">{{ $booking->kode }}</span>
                </div>
                <p class="text-secondary mb-3">
                    Terima kasih telah melakukan pemesanan di {{ $site->get('nama_brand', 'Kenji Arena') }}. Silakan hubungi Admin melalui WhatsApp untuk mengonfirmasi pembayaran dan memastikan status booking Anda.
                </p>

                <div class="d-flex flex-wrap align-items-center gap-2">
                    @if ($waKonfirmasiUrl)
                        <a href="{{ $waKonfirmasiUrl }}"
                           target="_blank"
                           rel="noopener noreferrer"
                           id="btn-hubungi-admin-wa"
                           class="btn btn-success fw-bold px-4 py-2 d-inline-flex align-items-center gap-2 shadow-sm">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/>
                            </svg>
                            <span>HUBUNGI ADMIN VIA WHATSAPP</span>
                        </a>
                    @else
                        <span class="badge bg-secondary">Nomor WhatsApp Admin belum diatur di Pengaturan.</span>
                    @endif
                    <span class="small text-secondary">
                        *Menghubungi WhatsApp tidak otomatis mengubah status pembayaran menjadi lunas &amp; tidak menghentikan batas waktu 10 menit.
                    </span>
                </div>
            </div>
        @endif

        {{-- 5. Form Cek Status Booking Lain (Di Bawah) --}}
        <form method="GET" action="{{ route('status') }}" class="admin-card">
            <div class="small fw-semibold text-secondary mb-2">Cek Kode Booking Lainnya</div>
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

    const countdownCard = document.getElementById('booking-countdown-card');
    if (countdownCard) {
        const timerEl = document.getElementById('booking-countdown-timer');
        const warningEl = document.getElementById('booking-countdown-warning');
        const expiredCard = document.getElementById('booking-expired-card');
        const waConfirmCard = document.getElementById('booking-wa-confirm-card');
        const formBayar = document.getElementById('form-pembayaran');
        const badgeEl = document.getElementById('booking-status-badge');
        const payLabelEl = document.getElementById('payment-status-label');

        const expiresMs = Date.parse(countdownCard.dataset.expiresAt || '');
        const serverNowMs = Date.parse(countdownCard.dataset.serverNow || '');
        const clientNowMs = Date.now();
        const clockOffsetMs = Number.isFinite(serverNowMs) ? (serverNowMs - clientNowMs) : 0;
        const syncUrl = countdownCard.dataset.syncUrl || '';
        let syncedExpiry = false;

        function renderCountdown() {
            if (!Number.isFinite(expiresMs)) return;
            const nowCorrected = Date.now() + clockOffsetMs;
            const remainingSec = Math.max(0, Math.floor((expiresMs - nowCorrected) / 1000));
            const mm = String(Math.floor(remainingSec / 60)).padStart(2, '0');
            const ss = String(remainingSec % 60).padStart(2, '0');

            if (timerEl) {
                timerEl.textContent = mm + ':' + ss;
            }

            if (warningEl && remainingSec <= 120 && remainingSec > 0) {
                warningEl.classList.remove('d-none');
                countdownCard.classList.remove('border-warning');
                countdownCard.classList.add('border-danger');
            }

            if (remainingSec <= 0 && !syncedExpiry) {
                syncedExpiry = true;
                window.clearInterval(intervalId);

                if (syncUrl) {
                    fetch(syncUrl, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                        .then(function (r) { return r.json(); })
                        .then(function (res) {
                            if (res && res.expired) {
                                countdownCard.classList.add('d-none');
                                if (waConfirmCard) waConfirmCard.classList.add('d-none');
                                if (expiredCard) expiredCard.classList.remove('d-none');
                                if (formBayar) formBayar.classList.add('d-none');
                                if (badgeEl) {
                                    badgeEl.textContent = 'KEDALUWARSA';
                                    badgeEl.style.background = '#dc2626';
                                    badgeEl.style.color = '#fff';
                                }
                                if (payLabelEl) payLabelEl.textContent = 'DIBATALKAN';
                            } else {
                                window.location.reload();
                            }
                        })
                        .catch(function () {
                            window.location.reload();
                        });
                } else {
                    window.location.reload();
                }
            }
        }

        renderCountdown();
        const intervalId = window.setInterval(renderCountdown, 1000);
    }
});
</script>
@endpush
