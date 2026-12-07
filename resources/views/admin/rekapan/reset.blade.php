@extends('layouts.admin')

@section('judul', 'Reset Arsip Rekapan')
@section('subjudul', 'Bersihkan atau reset arsip rekapan pemesanan berdasarkan periode tertentu atau seluruh arsip')

@section('konten')
<div class="alert alert-warning border-warning d-flex align-items-start gap-2 mb-4">
    <div class="fw-bold">Perhatian:</div>
    <div>
        Tindakan reset akan <strong>menghapus permanen</strong> data booking beserta riwayat pembayaran terkait sesuai kriteria yang dipilih.
        Disarankan untuk melakukan <strong>Export Excel / PDF</strong> di halaman
        <a href="{{ route('admin.rekapan.index') }}" class="alert-link">Rekapan Pemesanan</a> terlebih dahulu sebagai cadangan.
    </div>
</div>

{{-- Ringkasan Arsip Saat Ini --}}
<div class="row row-cols-2 row-cols-md-3 row-cols-xl-6 g-3 mb-4">
    <div class="col">
        <div class="admin-stat h-100" style="border-top-color:#1e6fe8;">
            <div class="text-secondary small">Total Arsip Booking</div>
            <div class="angka">{{ number_format($stats['total_booking'], 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col">
        <div class="admin-stat h-100" style="border-top-color:#f59e0b;">
            <div class="text-secondary small">Menunggu</div>
            <div class="angka text-warning">{{ number_format($stats['menunggu'], 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col">
        <div class="admin-stat h-100" style="border-top-color:#0d6efd;">
            <div class="text-secondary small">Dikonfirmasi</div>
            <div class="angka text-primary">{{ number_format($stats['dikonfirmasi'], 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col">
        <div class="admin-stat h-100" style="border-top-color:#16a34a;">
            <div class="text-secondary small">Selesai</div>
            <div class="angka text-success">{{ number_format($stats['selesai'], 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col">
        <div class="admin-stat h-100" style="border-top-color:#dc2626;">
            <div class="text-secondary small">Dibatalkan</div>
            <div class="angka text-danger">{{ number_format($stats['dibatalkan'], 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col">
        <div class="admin-stat h-100" style="border-top-color:#64748b;">
            <div class="text-secondary small">Data Pembayaran</div>
            <div class="angka">{{ number_format($stats['total_pembayaran'], 0, ',', '.') }}</div>
        </div>
    </div>
</div>

{{-- Form Reset Arsip --}}
<form method="POST" action="{{ route('admin.rekapan.reset.execute') }}" class="admin-card" id="form-reset-arsip">
    @csrf
    <h2 class="h6 fw-bold mb-3">Pengaturan Reset Arsip</h2>

    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label small fw-semibold">Cakupan Reset</label>
            <div class="d-flex flex-column gap-2">
                <label class="border rounded p-3 d-flex align-items-start gap-2 bg-light" style="cursor:pointer;">
                    <input class="form-check-input mt-1" type="radio" name="cakupan" value="periode" @checked(old('cakupan', 'periode') === 'periode')>
                    <span>
                        <span class="d-block fw-bold text-dark">Reset Berdasarkan Periode</span>
                        <span class="d-block small text-secondary">Hanya menghapus arsip booking pada bulan/tahun, status, atau arena yang dipilih.</span>
                    </span>
                </label>
                <label class="border border-danger-subtle rounded p-3 d-flex align-items-start gap-2 bg-danger-subtle bg-opacity-10" style="cursor:pointer;">
                    <input class="form-check-input mt-1" type="radio" name="cakupan" value="semua" @checked(old('cakupan') === 'semua')>
                    <span>
                        <span class="d-block fw-bold text-danger">Reset Seluruh Arsip Rekapan</span>
                        <span class="d-block small text-secondary">Menghapus seluruh data booking dan pembayaran pada semua periode.</span>
                    </span>
                </label>
            </div>
        </div>

        <div class="col-md-6">
            <div id="panel-filter-periode" class="row g-3">
                <div class="col-sm-6">
                    <label for="reset-bulan" class="form-label small fw-semibold mb-1">Bulan</label>
                    <select id="reset-bulan" name="bulan" class="form-select form-select-sm">
                        <option value="">Semua Bulan di Tahun Terpilih</option>
                        @foreach ($bulanList as $num => $nama)
                            <option value="{{ $num }}" @selected((int) old('bulan', $bulanAktif) === $num)>{{ $nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6">
                    <label for="reset-tahun" class="form-label small fw-semibold mb-1">Tahun</label>
                    <select id="reset-tahun" name="tahun" class="form-select form-select-sm">
                        @foreach ($years as $y)
                            <option value="{{ $y }}" @selected((int) old('tahun', $tahunAktif) === $y)>{{ $y }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="row g-3 mt-1">
                <div class="col-sm-6">
                    <label for="reset-status" class="form-label small fw-semibold mb-1">Status yang Direset</label>
                    <select id="reset-status" name="status" class="form-select form-select-sm">
                        <option value="semua" @selected(old('status', 'semua') === 'semua')>Semua Status</option>
                        <option value="selesai_batal" @selected(old('status') === 'selesai_batal')>Hanya Selesai &amp; Dibatalkan (Disarankan)</option>
                        <option value="selesai" @selected(old('status') === 'selesai')>Hanya Selesai</option>
                        <option value="ditolak" @selected(old('status') === 'ditolak')>Hanya Dibatalkan / Ditolak</option>
                        <option value="menunggu" @selected(old('status') === 'menunggu')>Hanya Menunggu Konfirmasi</option>
                        <option value="dikonfirmasi" @selected(old('status') === 'dikonfirmasi')>Hanya Dikonfirmasi</option>
                    </select>
                </div>
                <div class="col-sm-6">
                    <label for="reset-arena" class="form-label small fw-semibold mb-1">Arena</label>
                    <select id="reset-arena" name="lapangan_id" class="form-select form-select-sm">
                        <option value="">Semua Arena</option>
                        @foreach ($arenas as $arena)
                            <option value="{{ $arena->id }}" @selected((string) old('lapangan_id') === (string) $arena->id)>{{ $arena->nama }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    </div>

    <hr class="my-4">

    <div class="row g-3 align-items-end">
        <div class="col-md-4">
            <label for="konfirmasi-teks" class="form-label small fw-semibold mb-1">Ketik kata <code class="text-danger">RESET</code> untuk konfirmasi</label>
            <input id="konfirmasi-teks" type="text" name="konfirmasi_teks" value="{{ old('konfirmasi_teks') }}" class="form-control form-control-sm" placeholder="Ketik RESET" autocomplete="off" required>
        </div>
        <div class="col-md-4">
            <label for="password-admin" class="form-label small fw-semibold mb-1">Password Admin Anda</label>
            <input id="password-admin" type="password" name="password_admin" class="form-control form-control-sm" placeholder="Masukkan password admin" autocomplete="current-password" required>
        </div>
        <div class="col-md-4 d-flex gap-2">
            <button type="submit" class="btn btn-danger btn-sm px-4 flex-grow-1" onclick="return confirm('Yakin ingin mereset arsip rekapan sesuai pengaturan ini? Tindakan ini tidak dapat dibatalkan.');">
                Reset Arsip Sekarang
            </button>
            <a href="{{ route('admin.rekapan.index') }}" class="btn btn-outline-secondary btn-sm px-3">Kembali</a>
        </div>
    </div>
</form>
@endsection

@push('skrip')
<script>
(function () {
    const panelPeriode = document.getElementById('panel-filter-periode');
    const radios = document.querySelectorAll('input[name="cakupan"]');
    function syncVisibility() {
        const selected = document.querySelector('input[name="cakupan"]:checked');
        if (!panelPeriode || !selected) return;
        const isPeriode = selected.value === 'periode';
        panelPeriode.style.opacity = isPeriode ? '1' : '0.45';
        panelPeriode.querySelectorAll('select').forEach(function (el) {
            el.disabled = !isPeriode;
        });
    }
    radios.forEach(function (r) { r.addEventListener('change', syncVisibility); });
    syncVisibility();
})();
</script>
@endpush
