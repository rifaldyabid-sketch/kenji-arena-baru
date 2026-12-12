@extends('layouts.admin')

@section('judul', 'Pengaturan Website')
@section('subjudul', 'Teks, jam operasional, dan kontak di website pelanggan.')

@section('konten')
<form method="POST" action="{{ route('admin.pengaturan.update') }}" class="admin-card" style="max-width: 860px" enctype="multipart/form-data">
    @csrf @method('PUT')
    <div class="row g-3">
        <div class="col-12">
            <label class="form-label" for="background">Background hero (gambar, JPG/PNG, maks 5MB)</label>
            @if (! empty($pengaturan['background_hero']))
                <div class="mb-2">
                    <img src="{{ \App\Support\Fmt::mediaUrl($pengaturan['background_hero']) }}" alt="" style="width:260px;height:110px;object-fit:cover" class="rounded border">
                </div>
                <div class="form-check mb-2">
                    <input class="form-check-input" type="checkbox" id="hapus_background" name="hapus_background" value="1">
                    <label class="form-check-label" for="hapus_background">Hapus background sekarang (kembali ke warna gelap)</label>
                </div>
            @endif
            <div class="input-group">
                <input type="file" id="background" name="background" class="form-control file-batal-input" accept="image/*" data-clear-btn="btn_batal_background">
                <button type="button" id="btn_batal_background" class="btn btn-outline-secondary d-none btn-clear-file" data-target="background">Batalkan pilihan</button>
            </div>
            <div class="small text-secondary mt-1">Mengganti background akan menghapus gambar lama. Gambar tampil di belakang bagian hero beranda.</div>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="nama_brand">Nama brand</label>
            <input type="text" id="nama_brand" name="nama_brand" class="form-control" value="{{ old('nama_brand', $pengaturan['nama_brand'] ?? '') }}" required>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="tagline">Tagline (badge di hero)</label>
            <input type="text" id="tagline" name="tagline" class="form-control" value="{{ old('tagline', $pengaturan['tagline'] ?? '') }}">
        </div>
        <div class="col-12">
            <label class="form-label" for="promo_teks">Teks promo (bar atas)</label>
            <input type="text" id="promo_teks" name="promo_teks" class="form-control" value="{{ old('promo_teks', $pengaturan['promo_teks'] ?? '') }}">
        </div>
        <div class="col-12">
            <label class="form-label" for="deskripsi_hero">Deskripsi hero</label>
            <textarea id="deskripsi_hero" name="deskripsi_hero" class="form-control" rows="2">{{ old('deskripsi_hero', $pengaturan['deskripsi_hero'] ?? '') }}</textarea>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="jam_buka">Jam buka (0-23)</label>
            <input type="number" id="jam_buka" name="jam_buka" class="form-control" min="0" max="23" value="{{ old('jam_buka', $pengaturan['jam_buka'] ?? 8) }}" required>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="jam_tutup">Jam tutup (1-24)</label>
            <input type="number" id="jam_tutup" name="jam_tutup" class="form-control" min="1" max="24" value="{{ old('jam_tutup', $pengaturan['jam_tutup'] ?? 24) }}" required>
        </div>
        @php
            $waPengaturanTesUrl = \App\Support\Fmt::whatsappUrl(
                old('telepon', $pengaturan['telepon'] ?? ''),
                'Halo Admin '.($pengaturan['nama_brand'] ?? 'Kenji Arena').', ini pesan tes tombol Hubungi Admin.'
            );
            $waPengaturanLink = \App\Support\Fmt::whatsappUrl(old('telepon', $pengaturan['telepon'] ?? ''));
        @endphp
        <div class="col-md-6">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <label class="form-label mb-0" for="telepon">Telepon / WhatsApp Admin (Hubungi Admin)</label>
                @if ($waPengaturanTesUrl)
                    <span class="badge bg-success">WhatsApp Aktif</span>
                @endif
            </div>
            <div class="input-group">
                <input type="text" id="telepon" name="telepon" class="form-control" value="{{ old('telepon', $pengaturan['telepon'] ?? '') }}" placeholder="Contoh: 082268693899">
                @if ($waPengaturanTesUrl)
                    <a href="{{ $waPengaturanTesUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-success">Tes Buka WA</a>
                @endif
            </div>
            <div class="small text-secondary mt-1">
                Digunakan otomatis untuk tombol <strong>Hubungi Admin</strong> langsung ke WhatsApp.
                @if ($waPengaturanLink)
                    <br>Tautan aktif: <a href="{{ $waPengaturanTesUrl }}" target="_blank" rel="noopener noreferrer" class="fw-semibold text-success text-decoration-none">{{ $waPengaturanLink }}</a>
                @endif
            </div>
        </div>
        <div class="col-12">
            <label class="form-label" for="alamat">Alamat (bagian Lokasi)</label>
            <input type="text" id="alamat" name="alamat" class="form-control" value="{{ old('alamat', $pengaturan['alamat'] ?? '') }}">
        </div>
        <div class="col-12">
            <label class="form-label" for="fasilitas">Fasilitas (satu baris satu fasilitas)</label>
            <textarea id="fasilitas" name="fasilitas" class="form-control" rows="6">{{ old('fasilitas', $pengaturan['fasilitas'] ?? '') }}</textarea>
        </div>
        <div class="col-12">
            <label class="form-label" for="peraturan">Peraturan Lapangan (satu baris satu aturan)</label>
            <textarea id="peraturan" name="peraturan" class="form-control" rows="6" placeholder="Tulis satu aturan per baris, contoh:&#10;Wajib menggunakan sepatu futsal.&#10;Dilarang merokok di area lapangan.">{{ old('peraturan', $pengaturan['peraturan'] ?? '') }}</textarea>
            <div class="small text-secondary mt-1">Aturan yang diisi di sini otomatis tampil di bagian <strong>Peraturan Lapangan</strong> pada Beranda dan halaman Booking.</div>
        </div>

        <hr class="my-3">
        <div class="col-12">
            <h2 class="h5 fw-bold mb-1">Pengaturan Metode Pembayaran</h2>
            <p class="small text-secondary mb-0">Isi rekening, QRIS, dan akun e-wallet asli. Hanya metode yang diisi yang akan tampil ke pelanggan.</p>
        </div>

        @include('admin.pembayaran._pengaturan-fields')

        <div class="col-12">
            <button class="btn btn-success">Simpan pengaturan</button>
        </div>
    </div>
</form>
@endsection
