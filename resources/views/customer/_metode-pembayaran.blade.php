@php
    $fieldMetode = $fieldMetode ?? 'metode';
    $fieldKanal = $fieldKanal ?? 'kanal';
    $metodeAktif = $metodeAktif ?? 'transfer_bank';
    $kanalAktif = $kanalAktif ?? null;
    $tunaiFallback = $tunaiFallback ?? 'Kirim konfirmasi di bawah ini, lalu lakukan pembayaran langsung di meja kasir Kenji Arena.';
@endphp

<div class="payment-selector-root" data-field-metode="{{ $fieldMetode }}">
    {{-- Pilihan Metode Utama --}}
    <div class="mb-3">
        <label class="form-label">Metode Pembayaran</label>
        <div class="row g-2">
            @foreach (\App\Support\PaymentConfig::METODE as $kodeMetode => $labelMetode)
                <div class="col-6 col-md-3">
                    <input type="radio"
                           class="btn-check"
                           name="{{ $fieldMetode }}"
                           id="{{ $fieldMetode }}_{{ $kodeMetode }}"
                           value="{{ $kodeMetode }}"
                           @checked($metodeAktif === $kodeMetode)
                           autocomplete="off">
                    <label class="btn btn-outline-primary w-100 py-2 text-center small fw-semibold" for="{{ $fieldMetode }}_{{ $kodeMetode }}">
                        {{ $labelMetode }}
                    </label>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Panel Transfer Bank --}}
    <div class="panel-metode mb-3" data-metode="transfer_bank">
        <label class="form-label" for="kanal_bank">Pilih Bank Tujuan</label>
        <select id="kanal_bank" class="form-select mb-2 kanal-select">
            @foreach ($paymentChannels['transfer_bank'] as $kode => $bank)
                <option value="{{ $kode }}" @selected($metodeAktif === 'transfer_bank' && $kanalAktif === $kode)>
                    Bank {{ $bank['nama'] }}{{ $bank['tersedia'] ? '' : ' (Belum diatur admin)' }}
                </option>
            @endforeach
        </select>
        @foreach ($paymentChannels['transfer_bank'] as $kode => $bank)
            <div class="border rounded-3 p-3 bg-light info-kanal d-none" data-kanal-group="transfer_bank" data-kanal="{{ $kode }}" data-tersedia="{{ $bank['tersedia'] ? '1' : '0' }}">
                @if ($bank['tersedia'])
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <div class="small text-secondary">Transfer ke Bank {{ $bank['nama'] }}</div>
                            <div class="fs-5 fw-bold text-primary">{{ $bank['rekening'] }}</div>
                            <div class="small">a.n. <span class="fw-semibold">{{ $bank['atas_nama'] }}</span></div>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-primary btn-salin" data-salin="{{ $bank['rekening'] }}">Salin No. Rekening</button>
                    </div>
                @else
                    <div class="small text-danger mb-0">Nomor rekening Bank {{ $bank['nama'] }} belum diatur oleh admin. Silakan pilih bank atau metode pembayaran lain.</div>
                @endif
            </div>
        @endforeach
    </div>

    {{-- Panel QRIS --}}
    <div class="panel-metode mb-3 d-none" data-metode="qris" data-tersedia="{{ $paymentChannels['qris']['tersedia'] ? '1' : '0' }}">
        <div class="border rounded-3 p-3 bg-light text-center">
            @if ($paymentChannels['qris']['tersedia'])
                @if ($paymentChannels['qris']['merchant'] !== '')
                    <div class="fw-bold mb-2">{{ $paymentChannels['qris']['merchant'] }}</div>
                @endif
                <img src="{{ $paymentChannels['qris']['gambar_url'] }}" alt="QRIS Kenji Arena" class="img-fluid rounded border bg-white p-2 mb-2" style="max-width: 220px">
                <div class="small text-secondary">Scan QRIS di atas melalui aplikasi bank atau e-wallet Anda, lalu unggah bukti pembayarannya.</div>
            @else
                <div class="small text-danger mb-0">Kode QRIS belum diunggah oleh admin. Silakan pilih metode pembayaran lain.</div>
            @endif
        </div>
    </div>

    {{-- Panel E-Wallet --}}
    <div class="panel-metode mb-3 d-none" data-metode="ewallet">
        <label class="form-label" for="kanal_ewallet">Pilih E-Wallet Tujuan</label>
        <select id="kanal_ewallet" class="form-select mb-2 kanal-select">
            @foreach ($paymentChannels['ewallet'] as $kode => $ew)
                <option value="{{ $kode }}" @selected($metodeAktif === 'ewallet' && $kanalAktif === $kode)>
                    {{ $ew['nama'] }}{{ $ew['tersedia'] ? '' : ' (Belum diatur admin)' }}
                </option>
            @endforeach
        </select>
        @foreach ($paymentChannels['ewallet'] as $kode => $ew)
            <div class="border rounded-3 p-3 bg-light info-kanal d-none" data-kanal-group="ewallet" data-kanal="{{ $kode }}" data-tersedia="{{ $ew['tersedia'] ? '1' : '0' }}">
                @if ($ew['tersedia'])
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <div class="small text-secondary">Kirim ke {{ $ew['nama'] }}</div>
                            <div class="fs-5 fw-bold text-primary">{{ $ew['nomor'] }}</div>
                            <div class="small">a.n. <span class="fw-semibold">{{ $ew['atas_nama'] }}</span></div>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-primary btn-salin" data-salin="{{ $ew['nomor'] }}">Salin Nomor</button>
                    </div>
                @else
                    <div class="small text-danger mb-0">Akun {{ $ew['nama'] }} belum diatur oleh admin. Silakan pilih e-wallet atau metode pembayaran lain.</div>
                @endif
            </div>
        @endforeach
    </div>

    {{-- Panel Tunai di Kasir --}}
    <div class="panel-metode mb-3 d-none" data-metode="tunai" data-tersedia="{{ $paymentChannels['tunai']['aktif'] ? '1' : '0' }}">
        <div class="border rounded-3 p-3 bg-light">
            @if ($paymentChannels['tunai']['aktif'])
                <div class="fw-bold text-primary mb-1">Pembayaran Tunai Langsung di Kasir</div>
                <p class="small text-secondary mb-0">
                    {{ $paymentChannels['tunai']['catatan'] !== '' ? $paymentChannels['tunai']['catatan'] : $tunaiFallback }}
                </p>
            @else
                <div class="small text-danger mb-0">Pembayaran tunai di kasir sedang dinonaktifkan oleh admin.</div>
            @endif
        </div>
    </div>

    <input type="hidden" name="{{ $fieldKanal }}" id="input_kanal" value="{{ $kanalAktif }}">
</div>
