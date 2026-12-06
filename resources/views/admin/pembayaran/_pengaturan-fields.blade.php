{{-- Transfer Bank --}}
<div class="col-12">
    <div class="fw-semibold mb-2">Transfer Bank</div>
    <div class="row g-2">
        @foreach (\App\Support\PaymentConfig::BANK_KANAL as $kode => $nama)
            <div class="col-md-6">
                <div class="border rounded p-3">
                    <div class="fw-bold small mb-2">Bank {{ $nama }}</div>
                    <div class="mb-2">
                        <label class="form-label small mb-1" for="bank_{{ $kode }}_rekening">Nomor rekening</label>
                        <input type="text" id="bank_{{ $kode }}_rekening" name="bank_{{ $kode }}_rekening" class="form-control form-control-sm" value="{{ old("bank_{$kode}_rekening", $pengaturan["bank_{$kode}_rekening"] ?? '') }}" placeholder="Kosongkan jika belum dipakai">
                    </div>
                    <div>
                        <label class="form-label small mb-1" for="bank_{{ $kode }}_atas_nama">Atas nama</label>
                        <input type="text" id="bank_{{ $kode }}_atas_nama" name="bank_{{ $kode }}_atas_nama" class="form-control form-control-sm" value="{{ old("bank_{$kode}_atas_nama", $pengaturan["bank_{$kode}_atas_nama"] ?? '') }}" placeholder="Nama pemilik rekening">
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>

{{-- QRIS --}}
<div class="col-12">
    <div class="fw-semibold mb-2">QRIS</div>
    <div class="border rounded p-3">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label small mb-1" for="qris_nama_merchant">Nama merchant QRIS</label>
                <input type="text" id="qris_nama_merchant" name="qris_nama_merchant" class="form-control form-control-sm" value="{{ old('qris_nama_merchant', $pengaturan['qris_nama_merchant'] ?? '') }}" placeholder="Contoh: Kenji Arena Sport">
            </div>
            <div class="col-md-6">
                <label class="form-label small mb-1" for="qris_gambar">Gambar kode QRIS (JPG/PNG, maks 4MB)</label>
                <div class="input-group input-group-sm">
                    <input type="file" id="qris_gambar" name="qris_gambar" class="form-control form-control-sm file-batal-input" accept="image/jpeg,image/png" data-clear-btn="btn_batal_qris">
                    <button type="button" id="btn_batal_qris" class="btn btn-outline-secondary d-none btn-clear-file" data-target="qris_gambar">Batal</button>
                </div>
            </div>
            @if (! empty($pengaturan['qris_gambar']))
                <div class="col-12 d-flex align-items-center gap-3 flex-wrap">
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($pengaturan['qris_gambar']) }}" alt="QRIS" style="width:120px;height:120px;object-fit:contain" class="rounded border bg-white p-1">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="hapus_qris" name="hapus_qris" value="1">
                        <label class="form-check-label small" for="hapus_qris">Hapus gambar QRIS saat ini</label>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- E-Wallet --}}
<div class="col-12">
    <div class="fw-semibold mb-2">E-Wallet</div>
    <div class="row g-2">
        @foreach (\App\Support\PaymentConfig::EWALLET_KANAL as $kode => $nama)
            <div class="col-md-4">
                <div class="border rounded p-3">
                    <div class="fw-bold small mb-2">{{ $nama }}</div>
                    <div class="mb-2">
                        <label class="form-label small mb-1" for="ewallet_{{ $kode }}_nomor">Nomor HP / akun</label>
                        <input type="text" id="ewallet_{{ $kode }}_nomor" name="ewallet_{{ $kode }}_nomor" class="form-control form-control-sm" value="{{ old("ewallet_{$kode}_nomor", $pengaturan["ewallet_{$kode}_nomor"] ?? '') }}" placeholder="Kosongkan jika belum dipakai">
                    </div>
                    <div>
                        <label class="form-label small mb-1" for="ewallet_{{ $kode }}_atas_nama">Atas nama</label>
                        <input type="text" id="ewallet_{{ $kode }}_atas_nama" name="ewallet_{{ $kode }}_atas_nama" class="form-control form-control-sm" value="{{ old("ewallet_{$kode}_atas_nama", $pengaturan["ewallet_{$kode}_atas_nama"] ?? '') }}" placeholder="Nama akun">
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>

{{-- Tunai di Kasir --}}
<div class="col-12">
    <div class="fw-semibold mb-2">Pembayaran Tunai di Kasir</div>
    <div class="border rounded p-3">
        <div class="form-check mb-2">
            <input class="form-check-input" type="checkbox" id="tunai_aktif" name="tunai_aktif" value="1" @checked(old('tunai_aktif', $pengaturan['tunai_aktif'] ?? '1') == '1')>
            <label class="form-check-label" for="tunai_aktif">Aktifkan pembayaran tunai langsung di kasir</label>
        </div>
        <label class="form-label small mb-1" for="tunai_catatan">Instruksi bayar di kasir (opsional)</label>
        <input type="text" id="tunai_catatan" name="tunai_catatan" class="form-control form-control-sm" value="{{ old('tunai_catatan', $pengaturan['tunai_catatan'] ?? '') }}" placeholder="Contoh: Tunjukkan kode booking ke meja kasir sebelum jam main dimulai.">
    </div>
</div>
