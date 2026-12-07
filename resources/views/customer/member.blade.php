@extends('layouts.panel')

@section('judul', 'Keanggotaan Member')
@section('subjudul', 'Daftar member bulanan (masa aktif 1 bulan) dengan pembayaran terlebih dahulu agar jadwal rutin Anda langsung dikunci.')

@section('konten')
{{-- Status & Riwayat Keanggotaan Saya --}}
@if ($riwayatLangganan->isNotEmpty())
    <div class="admin-card mb-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <h2 class="h5 fw-bold mb-0">Keanggotaan Member Saya</h2>
            @if ($member)
                <span class="badge {{ $member->status === 'aktif' ? 'bg-success' : 'bg-secondary' }}">
                    Status Akun: {{ $member->status === 'aktif' ? 'Aktif' : 'Tidak Aktif' }}
                </span>
            @endif
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0" style="font-size:.9rem;">
                <thead class="table-light">
                    <tr>
                        <th>Kode</th>
                        <th>Lapangan &amp; Jadwal Rutin</th>
                        <th>Masa Aktif (1 Bulan)</th>
                        <th>Total</th>
                        <th>Status Pembayaran</th>
                        <th>Status Member</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($riwayatLangganan as $lg)
                        @php
                            $firstBooking = $lg->bookings->first();
                            $bayar = $firstBooking?->pembayaran?->sortByDesc('id')->first();
                            $aktifSaatIni = $lg->isAktifSaatIni();
                            $sisaHari = $aktifSaatIni ? now()->startOfDay()->diffInDays($lg->berakhir, false) : null;
                        @endphp
                        <tr>
                            <td class="fw-bold text-primary text-nowrap">{{ $lg->kode }}</td>
                            <td>
                                <div class="fw-semibold">{{ $lg->lapangan?->nama ?? '-' }}</div>
                                <div class="small text-secondary">Setiap {{ $lg->labelHari() }}, {{ \App\Support\Fmt::jam($lg->jam_mulai) }}–{{ \App\Support\Fmt::jam($lg->jam_selesai) }} ({{ $lg->bookings->count() }} sesi)</div>
                            </td>
                            <td class="text-nowrap small">
                                <div><strong>{{ $lg->mulai->format('d M Y') }}</strong> – <strong>{{ $lg->berakhir->format('d M Y') }}</strong></div>
                                @if ($aktifSaatIni && $sisaHari !== null)
                                    <div class="text-success">Sisa {{ $sisaHari }} hari</div>
                                @elseif ($lg->isExpired())
                                    <div class="text-danger">Masa aktif berakhir</div>
                                @endif
                            </td>
                            <td class="fw-semibold text-nowrap">{{ \App\Support\Fmt::rupiah((int) $lg->total) }}</td>
                            <td>
                                @if ($bayar)
                                    <span class="badge" style="{{ $bayar->badgeStatusStyle() }}">{{ $bayar->labelStatus() }}</span>
                                    <div class="small text-secondary mt-1">{{ $bayar->labelMetode() }}</div>
                                @else
                                    <span class="badge bg-success">Dikonfirmasi</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $aktifSaatIni ? 'bg-success' : 'bg-secondary' }}">{{ $lg->labelStatus() }}</span>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif

{{-- Form Daftar Member Bulanan (Bayar Terlebih Dahulu) --}}
<div class="admin-card">
    <div class="mb-3">
        <h2 class="h5 fw-bold mb-1">Daftar Member Bulanan (Masa Aktif 1 Bulan)</h2>
        <p class="small text-secondary mb-0">
            Pilih hari dan jam rutin Anda. Lakukan pembayaran terlebih dahulu dan unggah bukti pembayaran agar jadwal selama 1 bulan langsung dikunci untuk Anda.
        </p>
    </div>

    <form id="form-member" method="POST" action="{{ route('member.ajukan') }}" enctype="multipart/form-data">
        @csrf
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="mnama">Nama Lengkap</label>
                <input type="text" id="mnama" name="nama_pelanggan" class="form-control" value="{{ old('nama_pelanggan', auth()->user()->name ?? '') }}" required maxlength="100">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="mhp">Nomor HP / WhatsApp</label>
                <input type="text" id="mhp" name="no_hp" class="form-control" value="{{ old('no_hp', auth()->user()->phone ?? '') }}" required maxlength="20">
            </div>

            <div class="col-md-4">
                <label class="form-label" for="mlapangan">Pilih Lapangan</label>
                <select id="mlapangan" name="lapangan_id" class="form-select" required>
                    @foreach ($lapangan as $l)
                        <option value="{{ $l->id }}" data-tarif="{{ $l->tarif_per_jam }}" @selected(old('lapangan_id') == $l->id)>
                            {{ $l->nama }} ({{ \App\Support\Fmt::rupiah($l->tarif_per_jam) }}/jam)
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="mhari">Hari Rutin</label>
                <select id="mhari" name="hari" class="form-select" required>
                    @foreach (array_merge(range(1, 6), [0]) as $h)
                        <option value="{{ $h }}" @selected(old('hari', 3) == $h)>{{ \App\Services\MemberService::HARI[$h] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="mjm">Jam Mulai</label>
                <select id="mjm" name="jam_mulai" class="form-select" required>
                    @for ($jam = $jamBuka; $jam < $jamTutup; $jam++)
                        <option value="{{ $jam }}" @selected(old('jam_mulai', 18) == $jam)>{{ \App\Support\Fmt::jam($jam) }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="mjs">Jam Selesai</label>
                <select id="mjs" name="jam_selesai" class="form-select" required>
                    @for ($jam = $jamBuka + 1; $jam <= $jamTutup; $jam++)
                        <option value="{{ $jam }}" @selected(old('jam_selesai', 20) == $jam)>{{ \App\Support\Fmt::jam($jam) }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="mtgl">Tanggal Mulai</label>
                <input type="date" id="mtgl" name="tanggal_mulai" class="form-control" value="{{ old('tanggal_mulai', now()->toDateString()) }}" min="{{ now()->toDateString() }}" required>
            </div>

            {{-- Estimasi Biaya Member 1 Bulan --}}
            <div class="col-12">
                <div class="border rounded-3 p-3 bg-light d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <div>
                        <div class="small text-secondary">Estimasi Total Pembayaran Member (1 Bulan)</div>
                        <div class="fs-4 fw-bold text-primary" id="member-estimasi">-</div>
                    </div>
                    <div class="small text-secondary" id="member-periode-info">Masa aktif 1 bulan sejak tanggal mulai.</div>
                </div>
            </div>

            {{-- Pembayaran Terlebih Dahulu --}}
            <div class="col-12 pt-2 border-top">
                <h3 class="h6 fw-bold mb-1">Pembayaran Keanggotaan Member</h3>
                <p class="small text-secondary mb-3">Selesaikan pembayaran terlebih dahulu dan unggah bukti transfer/QRIS sebelum mengajukan member.</p>

                @include('customer._metode-pembayaran', [
                    'paymentChannels' => $paymentChannels,
                    'fieldMetode' => 'metode',
                    'fieldKanal' => 'kanal',
                    'metodeAktif' => old('metode', 'transfer_bank'),
                    'kanalAktif' => old('kanal'),
                ])

                <div class="mt-3" id="grup-bukti-member">
                    <label class="form-label" for="bukti-member">Unggah Bukti Pembayaran (JPG, PNG, atau PDF, maks. 4 MB)</label>
                    <input type="file" id="bukti-member" name="bukti" class="form-control" accept=".jpg,.jpeg,.png,.pdf" required>
                </div>
            </div>

            <div class="col-12 d-flex justify-content-end pt-2">
                <button type="submit" id="btn-submit-member" class="btn btn-success px-4">Bayar &amp; Ajukan Member</button>
            </div>
        </div>
    </form>
</div>
@endsection

@push('skrip')
<script src="{{ asset('js/metode-pembayaran.js') }}?v={{ filemtime(public_path('js/metode-pembayaran.js')) }}"></script>
<script>
(function () {
    const lap = document.getElementById('mlapangan');
    const hariEl = document.getElementById('mhari');
    const mulaiEl = document.getElementById('mjm');
    const selesaiEl = document.getElementById('mjs');
    const tglEl = document.getElementById('mtgl');
    const estEl = document.getElementById('member-estimasi');
    const infoEl = document.getElementById('member-periode-info');

    function hitungSesi1Bulan(startStr, targetDow) {
        if (!startStr) return { count: 0, endStr: '' };
        const parts = startStr.split('-').map(Number);
        const start = new Date(parts[0], parts[1] - 1, parts[2]);
        const end = new Date(start.getFullYear(), start.getMonth() + 1, start.getDate() - 1);

        const cur = new Date(start.getTime());
        while (cur.getDay() !== targetDow) {
            cur.setDate(cur.getDate() + 1);
        }
        let count = 0;
        while (cur <= end) {
            count++;
            cur.setDate(cur.getDate() + 7);
        }

        const endFmt = end.toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' });
        return { count: count, endFmt: endFmt };
    }

    function updateEstimasi() {
        if (!lap || !lap.selectedOptions.length) return;
        const tarif = Number(lap.selectedOptions[0].dataset.tarif || 0);
        const durasi = Number(selesaiEl.value) - Number(mulaiEl.value);
        if (durasi <= 0) {
            estEl.textContent = 'Jam selesai harus lebih besar dari jam mulai';
            return;
        }
        const { count, endFmt } = hitungSesi1Bulan(tglEl.value, Number(hariEl.value));
        const total = count * durasi * tarif;
        estEl.textContent = 'Rp' + total.toLocaleString('id-ID') + ' (' + count + ' sesi × ' + durasi + ' jam)';
        if (infoEl && endFmt) {
            infoEl.textContent = 'Masa aktif 1 bulan sampai ' + endFmt + ' (' + count + ' pertemuan rutin).';
        }
    }

    [lap, hariEl, mulaiEl, selesaiEl, tglEl].forEach(function (el) {
        if (el) el.addEventListener('change', updateEstimasi);
    });
    updateEstimasi();

    if (typeof window.initKenjiPaymentSelector === 'function') {
        window.initKenjiPaymentSelector({
            formId: 'form-member',
            fieldMetode: 'metode',
            grupBuktiId: 'grup-bukti-member',
            inputBuktiId: 'bukti-member',
            submitBtnId: 'btn-submit-member',
            requireProofForNonTunai: true,
            nonTunaiSubmitLabel: 'Bayar & Ajukan Member',
            tunaiSubmitLabel: 'Konfirmasi Bayar di Kasir & Ajukan Member',
        });
    }
})();
</script>
@endpush
