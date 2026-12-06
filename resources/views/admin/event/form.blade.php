@extends('layouts.admin')

@section('judul', $event->exists ? 'Edit Event: ' . $event->judul : 'Tambah Event Turnamen')
@section('subjudul', 'Atur judul, tanggal pelaksanaan, biaya, hadiah, kuota, dan deskripsi lengkap turnamen.')

@section('konten')
<div class="admin-card" style="max-width: 820px">
    <form method="POST"
          action="{{ $event->exists ? route('admin.event.update', $event) : route('admin.event.store') }}"
          enctype="multipart/form-data">
        @csrf
        @if ($event->exists) @method('PUT') @endif

        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label" for="judul">Nama / judul turnamen <span class="text-danger">*</span></label>
                <input type="text" id="judul" name="judul" class="form-control" value="{{ old('judul', $event->judul) }}" required maxlength="150" placeholder="Contoh: Kenji Arena Cup 2026">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="kategori">Kategori <span class="text-danger">*</span></label>
                <input type="text" id="kategori" name="kategori" class="form-control" value="{{ old('kategori', $event->kategori) }}" required maxlength="60" placeholder="Umum / Pelajar U-18">
            </div>

            <div class="col-md-4">
                <label class="form-label" for="tanggal_mulai">Tanggal mulai <span class="text-danger">*</span></label>
                <input type="date" id="tanggal_mulai" name="tanggal_mulai" class="form-control" value="{{ old('tanggal_mulai', $event->tanggal_mulai?->toDateString()) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="tanggal_selesai">Tanggal selesai (opsional)</label>
                <input type="date" id="tanggal_selesai" name="tanggal_selesai" class="form-control" value="{{ old('tanggal_selesai', $event->tanggal_selesai?->toDateString()) }}">
            </div>
            <div class="col-md-4">
                <label class="form-label" for="batas_daftar">Batas pendaftaran (opsional)</label>
                <input type="date" id="batas_daftar" name="batas_daftar" class="form-control" value="{{ old('batas_daftar', $event->batas_daftar?->toDateString()) }}">
            </div>

            <div class="col-md-4">
                <label class="form-label" for="biaya_daftar">Biaya pendaftaran (Rp) <span class="text-danger">*</span></label>
                <input type="number" id="biaya_daftar" name="biaya_daftar" class="form-control" min="0" value="{{ old('biaya_daftar', $event->biaya_daftar) }}" required>
                <div class="form-text">Isi 0 jika gratis.</div>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="kuota_tim">Kuota tim <span class="text-danger">*</span></label>
                <input type="number" id="kuota_tim" name="kuota_tim" class="form-control" min="2" max="512" value="{{ old('kuota_tim', $event->kuota_tim) }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="status">Status event <span class="text-danger">*</span></label>
                <select id="status" name="status" class="form-select" required>
                    <option value="buka" @selected(old('status', $event->status) === 'buka')>Pendaftaran Dibuka</option>
                    <option value="tutup" @selected(old('status', $event->status) === 'tutup')>Pendaftaran Ditutup</option>
                    <option value="selesai" @selected(old('status', $event->status) === 'selesai')>Selesai</option>
                    <option value="draf" @selected(old('status', $event->status) === 'draf')>Draf (disembunyikan)</option>
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label" for="total_hadiah">Total hadiah / penghargaan</label>
                <input type="text" id="total_hadiah" name="total_hadiah" class="form-control" value="{{ old('total_hadiah', $event->total_hadiah) }}" maxlength="150" placeholder="Contoh: Rp10.000.000 + Trofi & Medali">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="lokasi">Lokasi pelaksanaan</label>
                <input type="text" id="lokasi" name="lokasi" class="form-control" value="{{ old('lokasi', $event->lokasi) }}" maxlength="150" placeholder="Kosongkan untuk pakai nama venue utama">
            </div>

            <div class="col-12">
                <label class="form-label" for="deskripsi">Informasi lengkap turnamen</label>
                <textarea id="deskripsi" name="deskripsi" rows="4" class="form-control" maxlength="5000" placeholder="Tuliskan informasi umum, format pertandingan, rincian hadiah, jadwal technical meeting, dll.">{{ old('deskripsi', $event->deskripsi) }}</textarea>
            </div>

            <div class="col-12">
                <label class="form-label" for="aturan">Aturan &amp; peraturan turnamen</label>
                <textarea id="aturan" name="aturan" rows="5" class="form-control" maxlength="5000" placeholder="Tuliskan aturan peserta, batas pemain, ketentuan WO, perlengkapan wajib, dan tata tertib turnamen.">{{ old('aturan', $event->aturan) }}</textarea>
            </div>

            <div class="col-12">
                <label class="form-label" for="poster">Poster / banner event (JPG/PNG/WEBP, maks 4MB)</label>
                <div class="input-group">
                    <input type="file" id="poster" name="poster" class="form-control file-batal-input" data-clear-btn="clear_poster" accept="image/*">
                    <button type="button" id="clear_poster" class="btn btn-outline-danger d-none">Batalkan pilihan</button>
                </div>
                @if ($event->posterUrl())
                    <div class="mt-2 d-flex align-items-center gap-3 flex-wrap">
                        <img src="{{ $event->posterUrl() }}" alt="Poster saat ini" width="180" class="rounded border">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="hapus_poster" name="hapus_poster" value="1">
                            <label class="form-check-label text-danger small" for="hapus_poster">Hapus poster saat ini</label>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <div class="d-flex gap-2 mt-4">
            <button class="btn btn-success">Simpan Event</button>
            <a href="{{ route('admin.event.index') }}" class="btn btn-outline-secondary">Batal</a>
        </div>
    </form>
</div>
@endsection
