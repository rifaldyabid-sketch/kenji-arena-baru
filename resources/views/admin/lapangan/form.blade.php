@extends('layouts.admin')

@section('judul', $lapangan->exists ? 'Edit Lapangan' : 'Tambah Lapangan')

@section('konten')
<div class="admin-card" style="max-width: 760px">
    <form method="POST"
          action="{{ $lapangan->exists ? route('admin.lapangan.update', $lapangan) : route('admin.lapangan.store') }}"
          enctype="multipart/form-data">
        @csrf
        @if ($lapangan->exists) @method('PUT') @endif

        <div class="row g-3">
            <div class="col-12">
                <label class="form-label" for="nama">Nama lapangan</label>
                <input type="text" id="nama" name="nama" class="form-control" value="{{ old('nama', $lapangan->nama) }}" required maxlength="100">
            </div>
            <div class="col-12">
                <label class="form-label" for="alamat">Alamat lapangan</label>
                <input type="text" id="alamat" name="alamat" class="form-control" value="{{ old('alamat', $lapangan->alamat) }}" maxlength="255" placeholder="Contoh: Jl. Sudirman No. 12, Bengkalis">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="tarif_per_jam">Tarif Pagi–Sore / jam (Rp)</label>
                <input type="number" id="tarif_per_jam" name="tarif_per_jam" class="form-control" min="0" value="{{ old('tarif_per_jam', $lapangan->exists ? $lapangan->tarif_per_jam : \App\Models\Setting::get('tarif_pagi_sore', 100000)) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="tarif_malam">Tarif Malam / jam (Rp)</label>
                <input type="number" id="tarif_malam" name="tarif_malam" class="form-control" min="0" value="{{ old('tarif_malam', $lapangan->exists ? $lapangan->tarifMalam() : \App\Models\Setting::get('tarif_malam', 150000)) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="jam_pergantian_tarif">Jam Pergantian Tarif</label>
                <select id="jam_pergantian_tarif" name="jam_pergantian_tarif" class="form-select" required>
                    @php $batasVal = (int) old('jam_pergantian_tarif', $lapangan->exists ? $lapangan->jamPergantianTarif() : \App\Services\BookingService::jamPergantian()); @endphp
                    @for ($j = 1; $j <= 23; $j++)
                        <option value="{{ $j }}" @selected($batasVal === $j)>{{ \App\Support\Fmt::jam($j) }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="status">Status</label>
                <select id="status" name="status" class="form-select" required>
                    <option value="aktif" @selected(old('status', $lapangan->status) === 'aktif')>Aktif (tampil di website)</option>
                    <option value="nonaktif" @selected(old('status', $lapangan->status) === 'nonaktif')>Nonaktif (disembunyikan)</option>
                </select>
            </div>
            <div class="col-12">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="segera_hadir" name="segera_hadir" value="1" @checked(old('segera_hadir', $lapangan->segera_hadir))>
                    <label class="form-check-label" for="segera_hadir">
                        <strong>Segera hadir</strong>: tampil di bagian "Segera Hadir" di website, tetapi belum bisa dipesan
                    </label>
                </div>
            </div>
            <div class="col-12">
                <label class="form-label" for="foto">Foto lapangan (JPG/PNG, maks 3MB)</label>
                <input type="file" id="foto" name="foto" class="form-control" accept="image/*">
                @if ($lapangan->fotoUrl())
                    <div class="mt-2"><img src="{{ $lapangan->fotoUrl() }}" alt="" width="160" class="rounded"></div>
                    <div class="small text-secondary">Kosongkan jika tidak ingin mengganti foto.</div>
                @endif
            </div>
        </div>

        <div class="d-flex gap-2 mt-4">
            <button class="btn btn-success">Simpan</button>
            <a href="{{ route('admin.lapangan.index') }}" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
</div>
@endsection
