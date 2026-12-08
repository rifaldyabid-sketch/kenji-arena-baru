@php
    $fieldMetode = $fieldMetode ?? 'metode';
    $fieldKanal = $fieldKanal ?? 'kanal';
    $metodeAktif = $metodeAktif ?? null;
    $kanalAktif = $kanalAktif ?? null;
    $tunaiFallback = $tunaiFallback ?? 'Kirim konfirmasi di bawah ini, lalu lakukan pembayaran langsung di meja kasir Kenji Arena.';

    $bankTersedia = array_filter($paymentChannels['transfer_bank'] ?? [], fn ($b) => ! empty($b['tersedia']));
    $qrisTersedia = ! empty($paymentChannels['qris']['tersedia']);
    $ewalletTersedia = array_filter($paymentChannels['ewallet'] ?? [], fn ($e) => ! empty($e['tersedia']));
    $tunaiAktif = ! empty($paymentChannels['tunai']['aktif']);

    $metodeTersedia = [];
    if (! empty($bankTersedia)) {
        $metodeTersedia['transfer_bank'] = \App\Support\PaymentConfig::METODE['transfer_bank'];
    }
    if ($qrisTersedia) {
        $metodeTersedia['qris'] = \App\Support\PaymentConfig::METODE['qris'];
    }
    if (! empty($ewalletTersedia)) {
        $metodeTersedia['ewallet'] = \App\Support\PaymentConfig::METODE['ewallet'];
    }
    if ($tunaiAktif) {
        $metodeTersedia['tunai'] = \App\Support\PaymentConfig::METODE['tunai'];
    }

    if (! $metodeAktif || ! array_key_exists($metodeAktif, $metodeTersedia)) {
        $metodeAktif = array_key_first($metodeTersedia);
    }

    $jumlahMetode = count($metodeTersedia);
    $colClass = match ($jumlahMetode) {
        1 => 'col-12',
        2 => 'col-6',
        3 => 'col-6 col-md-4',
        default => 'col-6 col-md-3',
    };
@endphp

<div class="payment-selector-root" data-field-metode="{{ $fieldMetode }}">
    @if (empty($metodeTersedia))
        <div class="alert alert-warning mb-3">
            Belum ada metode pembayaran yang diaktifkan oleh admin untuk lapangan ini. Silakan hubungi admin Kenji Arena.
        </div>
    @else
        {{-- Pilihan Metode Utama (hanya metode yang sudah diatur/aktif) --}}
        <div class="mb-3">
            <label class="form-label">Metode Pembayaran</label>
            <div class="row g-2">
                @foreach ($metodeTersedia as $kodeMetode => $labelMetode)
                    <div class="{{ $colClass }}">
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

        {{-- Panel Transfer Bank (hanya bank yang sudah diisi rekeningnya) --}}
        @if (! empty($bankTersedia))
            <div class="panel-metode mb-3 {{ $metodeAktif === 'transfer_bank' ? '' : 'd-none' }}" data-metode="transfer_bank">
                @if (count($bankTersedia) > 1)
                    <label class="form-label" for="kanal_bank">Pilih Bank Tujuan</label>
                @endif
                <select id="kanal_bank" class="form-select mb-2 kanal-select {{ count($bankTersedia) <= 1 ? 'd-none' : '' }}">
                    @foreach ($bankTersedia as $kode => $bank)
                        <option value="{{ $kode }}" @selected($metodeAktif === 'transfer_bank' && $kanalAktif === $kode)>
                            Bank {{ $bank['nama'] }}
                        </option>
                    @endforeach
                </select>
                @foreach ($bankTersedia as $kode => $bank)
                    <div class="border rounded-3 p-3 bg-light info-kanal d-none" data-kanal-group="transfer_bank" data-kanal="{{ $kode }}" data-tersedia="1">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <div class="small text-secondary">Transfer ke Bank {{ $bank['nama'] }}</div>
                                <div class="fs-5 fw-bold text-primary">{{ $bank['rekening'] }}</div>
                                <div class="small">a.n. <span class="fw-semibold">{{ $bank['atas_nama'] }}</span></div>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-primary btn-salin" data-salin="{{ $bank['rekening'] }}">Salin No. Rekening</button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Panel QRIS --}}
        @if ($qrisTersedia)
            <div class="panel-metode mb-3 {{ $metodeAktif === 'qris' ? '' : 'd-none' }}" data-metode="qris" data-tersedia="1">
                <div class="border rounded-3 p-3 bg-light text-center">
                    @if ($paymentChannels['qris']['merchant'] !== '')
                        <div class="fw-bold mb-2">{{ $paymentChannels['qris']['merchant'] }}</div>
                    @endif
                    <img src="{{ $paymentChannels['qris']['gambar_url'] }}" alt="QRIS Kenji Arena" class="img-fluid rounded border bg-white p-2 mb-2" style="max-width: 220px">
                    <div class="small text-secondary">Scan QRIS di atas melalui aplikasi bank atau e-wallet Anda, lalu unggah bukti pembayarannya.</div>
                </div>
            </div>
        @endif

        {{-- Panel E-Wallet (hanya e-wallet yang sudah diisi nomornya) --}}
        @if (! empty($ewalletTersedia))
            <div class="panel-metode mb-3 {{ $metodeAktif === 'ewallet' ? '' : 'd-none' }}" data-metode="ewallet">
                @if (count($ewalletTersedia) > 1)
                    <label class="form-label" for="kanal_ewallet">Pilih E-Wallet Tujuan</label>
                @endif
                <select id="kanal_ewallet" class="form-select mb-2 kanal-select {{ count($ewalletTersedia) <= 1 ? 'd-none' : '' }}">
                    @foreach ($ewalletTersedia as $kode => $ew)
                        <option value="{{ $kode }}" @selected($metodeAktif === 'ewallet' && $kanalAktif === $kode)>
                            {{ $ew['nama'] }}
                        </option>
                    @endforeach
                </select>
                @foreach ($ewalletTersedia as $kode => $ew)
                    <div class="border rounded-3 p-3 bg-light info-kanal d-none" data-kanal-group="ewallet" data-kanal="{{ $kode }}" data-tersedia="1">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                            <div>
                                <div class="small text-secondary">Kirim ke {{ $ew['nama'] }}</div>
                                <div class="fs-5 fw-bold text-primary">{{ $ew['nomor'] }}</div>
                                <div class="small">a.n. <span class="fw-semibold">{{ $ew['atas_nama'] }}</span></div>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-primary btn-salin" data-salin="{{ $ew['nomor'] }}">Salin Nomor</button>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- Panel Tunai di Kasir --}}
        @if ($tunaiAktif)
            <div class="panel-metode mb-3 {{ $metodeAktif === 'tunai' ? '' : 'd-none' }}" data-metode="tunai" data-tersedia="1">
                <div class="border rounded-3 p-3 bg-light">
                    <div class="fw-bold text-primary mb-1">Pembayaran Tunai Langsung di Kasir</div>
                    <p class="small text-secondary mb-0">
                        {{ $paymentChannels['tunai']['catatan'] !== '' ? $paymentChannels['tunai']['catatan'] : $tunaiFallback }}
                    </p>
                </div>
            </div>
        @endif
    @endif

    <input type="hidden" name="{{ $fieldKanal }}" id="input_kanal" value="{{ $kanalAktif }}">
</div>
