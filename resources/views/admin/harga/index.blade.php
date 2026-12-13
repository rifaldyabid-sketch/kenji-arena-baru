@extends('layouts.admin')

@section('judul', $isSuperAdmin ? 'Pengaturan Harga Sewa' : 'Daftar Harga Lapangan')
@section('subjudul', $isSuperAdmin ? 'Atur tarif sewa Pagi–Sore, tarif Malam, jam pergantian tarif, serta jam operasional Kenji Arena.' : 'Informasi tarif sewa resmi untuk lapangan yang menjadi tanggung jawab Anda.')

@section('konten')
@if (! $isSuperAdmin)
    <div class="alert alert-info py-2 px-3 small mb-4">
        <strong>Mode Lihat Saja:</strong> Anda hanya dapat melihat informasi harga lapangan yang menjadi tanggung jawab Anda. Perubahan tarif sewa hanya dapat dilakukan oleh <strong>Admin Utama (Super Admin)</strong>.
    </div>
@endif

{{-- Ringkasan Tarif Berlaku --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="admin-stat border-start border-4 border-primary">
            <div class="small text-secondary">Tarif Pagi – Sore</div>
            <div class="angka text-primary">{{ \App\Support\Fmt::rupiah($globalHarga['tarif_pagi_sore']) }}</div>
            <div class="small text-secondary">{{ \App\Support\Fmt::jam($globalHarga['jam_buka']) }}–{{ \App\Support\Fmt::jam($globalHarga['jam_pergantian_tarif']) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="admin-stat border-start border-4 border-dark">
            <div class="small text-secondary">Tarif Malam</div>
            <div class="angka">{{ \App\Support\Fmt::rupiah($globalHarga['tarif_malam']) }}</div>
            <div class="small text-secondary">{{ \App\Support\Fmt::jam($globalHarga['jam_pergantian_tarif']) }}–{{ \App\Support\Fmt::jam($globalHarga['jam_tutup']) }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="admin-stat border-start border-4 border-warning">
            <div class="small text-secondary">Jam Pergantian Tarif</div>
            <div class="angka">{{ \App\Support\Fmt::jam($globalHarga['jam_pergantian_tarif']) }}</div>
            <div class="small text-secondary">Mulai tarif malam</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="admin-stat border-start border-4 border-success">
            <div class="small text-secondary">Jam Operasional</div>
            <div class="angka text-success">{{ \App\Support\Fmt::jam($globalHarga['jam_buka']) }}–{{ \App\Support\Fmt::jam($globalHarga['jam_tutup']) }}</div>
            <div class="small text-secondary">Setiap hari</div>
        </div>
    </div>
</div>

{{-- Daftar Harga Per Lapangan --}}
<div class="admin-card mb-4">
    <h2 class="h5 fw-bold mb-3">Tarif Berlaku per Lapangan</h2>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Lapangan</th>
                    <th>Harga Pagi – Sore</th>
                    <th>Harga Malam</th>
                    <th>Jam Pergantian</th>
                    <th>Jam Operasional</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($lapanganList as $lap)
                    <tr>
                        <td class="fw-semibold">{{ $lap->nama }}</td>
                        <td>
                            <span class="fw-bold text-primary">{{ \App\Support\Fmt::rupiah($lap->tarifPagiSore()) }}</span>
                            <span class="small text-secondary">/ jam ({{ \App\Support\Fmt::jam($globalHarga['jam_buka']) }}–{{ \App\Support\Fmt::jam($lap->jamPergantianTarif()) }})</span>
                        </td>
                        <td>
                            <span class="fw-bold text-dark">{{ \App\Support\Fmt::rupiah($lap->tarifMalam()) }}</span>
                            <span class="small text-secondary">/ jam ({{ \App\Support\Fmt::jam($lap->jamPergantianTarif()) }}–{{ \App\Support\Fmt::jam($globalHarga['jam_tutup']) }})</span>
                        </td>
                        <td><span class="badge bg-warning text-dark">{{ \App\Support\Fmt::jam($lap->jamPergantianTarif()) }}</span></td>
                        <td class="text-nowrap">{{ \App\Support\Fmt::jam($globalHarga['jam_buka']) }} – {{ \App\Support\Fmt::jam($globalHarga['jam_tutup']) }}</td>
                        <td><span class="badge {{ $lap->status === 'aktif' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($lap->status) }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-secondary">Belum ada data lapangan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Form Pengaturan Harga (Hanya Admin Utama) --}}
@if ($isSuperAdmin)
<div class="admin-card mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h2 class="h5 fw-bold mb-0">Ubah Pengaturan Harga &amp; Jam Operasional</h2>
            <div class="small text-secondary">Perubahan tarif langsung berlaku untuk pemesanan baru. Transaksi lama tetap menyimpan harga saat booking dibuat.</div>
        </div>
    </div>

    <form method="POST" action="{{ route('admin.harga.update') }}" class="row g-3" id="form-pengaturan-harga">
        @csrf
        @method('PUT')

        <div class="col-md-4">
            <label class="form-label" for="target_lapangan_id">Terapkan ke Lapangan</label>
            <select id="target_lapangan_id" name="target_lapangan_id" class="form-select" required>
                <option value="semua"
                        data-pagi="{{ $globalHarga['tarif_pagi_sore'] }}"
                        data-malam="{{ $globalHarga['tarif_malam'] }}"
                        data-pergantian="{{ $globalHarga['jam_pergantian_tarif'] }}">
                    Semua Lapangan (Sekaligus)
                </option>
                @foreach ($lapanganList as $lap)
                    <option value="{{ $lap->id }}"
                            data-pagi="{{ $lap->tarifPagiSore() }}"
                            data-malam="{{ $lap->tarifMalam() }}"
                            data-pergantian="{{ $lap->jamPergantianTarif() }}"
                            @selected((string) old('target_lapangan_id') === (string) $lap->id)>
                        Khusus {{ $lap->nama }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="col-md-4">
            <label class="form-label" for="tarif_pagi_sore">Harga Pagi – Sore (Rp / jam)</label>
            <input type="number" id="tarif_pagi_sore" name="tarif_pagi_sore" class="form-control" min="0" step="1000" value="{{ old('tarif_pagi_sore', $globalHarga['tarif_pagi_sore']) }}" required>
        </div>

        <div class="col-md-4">
            <label class="form-label" for="tarif_malam">Harga Malam (Rp / jam)</label>
            <input type="number" id="tarif_malam" name="tarif_malam" class="form-control" min="0" step="1000" value="{{ old('tarif_malam', $globalHarga['tarif_malam']) }}" required>
        </div>

        <div class="col-md-4">
            <label class="form-label" for="jam_pergantian_tarif">Jam Pergantian Tarif (0–23)</label>
            <select id="jam_pergantian_tarif" name="jam_pergantian_tarif" class="form-select" required>
                @for ($j = 1; $j <= 23; $j++)
                    <option value="{{ $j }}" @selected((int) old('jam_pergantian_tarif', $globalHarga['jam_pergantian_tarif']) === $j)>{{ \App\Support\Fmt::jam($j) }}</option>
                @endfor
            </select>
        </div>

        <div class="col-md-4">
            <label class="form-label" for="jam_buka">Jam Buka Operasional</label>
            <select id="jam_buka" name="jam_buka" class="form-select" required>
                @for ($j = 0; $j <= 23; $j++)
                    <option value="{{ $j }}" @selected((int) old('jam_buka', $globalHarga['jam_buka']) === $j)>{{ \App\Support\Fmt::jam($j) }}</option>
                @endfor
            </select>
        </div>

        <div class="col-md-4">
            <label class="form-label" for="jam_tutup">Jam Tutup Operasional</label>
            <select id="jam_tutup" name="jam_tutup" class="form-select" required>
                @for ($j = 1; $j <= 24; $j++)
                    <option value="{{ $j }}" @selected((int) old('jam_tutup', $globalHarga['jam_tutup']) === $j)>{{ \App\Support\Fmt::jam($j) }}</option>
                @endfor
            </select>
        </div>

        <div class="col-md-9">
            <label class="form-label" for="catatan">Catatan Perubahan (Opsional)</label>
            <input type="text" id="catatan" name="catatan" class="form-control" maxlength="500" value="{{ old('catatan') }}" placeholder="Contoh: Penyesuaian tarif akhir tahun / turnamen">
        </div>

        <div class="col-md-3 d-flex align-items-end">
            <button type="submit" class="btn btn-primary w-100 fw-semibold">Simpan Perubahan Harga</button>
        </div>
    </form>
</div>
@endif

{{-- Riwayat Perubahan Harga --}}
<div class="admin-card">
    <h2 class="h5 fw-bold mb-3">Riwayat Perubahan Harga</h2>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Waktu</th>
                    <th>Admin</th>
                    <th>Target Lapangan</th>
                    <th>Pagi – Sore</th>
                    <th>Malam</th>
                    <th>Pergantian &amp; Jam Buka</th>
                    <th>Catatan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($logs as $log)
                    <tr>
                        <td class="text-nowrap small">
                            {{ $log->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                        </td>
                        <td class="fw-semibold">{{ $log->user_name }}</td>
                        <td><span class="badge bg-light text-primary border">{{ $log->lapangan_nama }}</span></td>
                        <td class="text-nowrap small">
                            <span class="text-secondary text-decoration-line-through">{{ \App\Support\Fmt::rupiah($log->tarif_pagi_lama) }}</span>
                            &rarr;
                            <strong class="text-primary">{{ \App\Support\Fmt::rupiah($log->tarif_pagi_baru) }}</strong>
                        </td>
                        <td class="text-nowrap small">
                            <span class="text-secondary text-decoration-line-through">{{ \App\Support\Fmt::rupiah($log->tarif_malam_lama) }}</span>
                            &rarr;
                            <strong class="text-dark">{{ \App\Support\Fmt::rupiah($log->tarif_malam_baru) }}</strong>
                        </td>
                        <td class="small text-nowrap">
                            <div>Pergantian: <strong>{{ \App\Support\Fmt::jam($log->jam_pergantian_baru) }}</strong></div>
                            <div class="text-secondary">Buka: {{ \App\Support\Fmt::jam($log->jam_buka_baru) }}–{{ \App\Support\Fmt::jam($log->jam_tutup_baru) }}</div>
                        </td>
                        <td class="small text-secondary">{{ $log->catatan ?: '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-secondary text-center py-3">Belum ada riwayat perubahan harga.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if ($logs->hasPages())
        <div class="mt-3">{{ $logs->links() }}</div>
    @endif
</div>
@endsection

@if ($isSuperAdmin)
@push('skrip')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const targetSelect = document.getElementById('target_lapangan_id');
    const pagiInput = document.getElementById('tarif_pagi_sore');
    const malamInput = document.getElementById('tarif_malam');
    const pergantianSelect = document.getElementById('jam_pergantian_tarif');

    if (targetSelect && pagiInput && malamInput && pergantianSelect) {
        targetSelect.addEventListener('change', function () {
            const opt = targetSelect.options[targetSelect.selectedIndex];
            if (!opt) return;
            if (opt.dataset.pagi !== undefined) pagiInput.value = opt.dataset.pagi;
            if (opt.dataset.malam !== undefined) malamInput.value = opt.dataset.malam;
            if (opt.dataset.pergantian !== undefined) pergantianSelect.value = opt.dataset.pergantian;
        });
    }
});
</script>
@endpush
@endif
