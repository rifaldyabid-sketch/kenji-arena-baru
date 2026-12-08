@extends('layouts.admin')

@section('judul', 'Peraturan Lapangan')
@section('subjudul', 'Masukkan dan kelola aturan yang berlaku di lapangan. Peraturan yang disimpan langsung tampil di halaman pelanggan.')

@section('konten')
@php
    $daftarAturan = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) old('peraturan', $peraturan)))));
@endphp

<div class="row g-4 align-items-start">
    <div class="col-lg-7">
        <form method="POST" action="{{ route('admin.peraturan.update') }}" class="admin-card">
            @csrf
            @method('PUT')
            <div class="mb-3">
                <label class="form-label fw-semibold" for="peraturan">Daftar Peraturan Lapangan</label>
                <textarea id="peraturan"
                          name="peraturan"
                          class="form-control"
                          rows="10"
                          placeholder="Tulis satu aturan per baris, contoh:&#10;Wajib menggunakan sepatu futsal (bukan sepatu pul besi).&#10;Dilarang merokok dan membawa minuman keras di area lapangan.&#10;Harap datang 10 menit sebelum jadwal main dimulai.&#10;Jaga kebersihan dan buang sampah pada tempatnya.">{{ old('peraturan', $peraturan) }}</textarea>
                <div class="form-text text-secondary mt-1">
                    Tulis <strong>satu baris untuk satu poin peraturan</strong>. Kosongkan jika belum ingin menampilkan bagian peraturan.
                </div>
            </div>
            <div class="d-flex justify-content-end">
                <button type="submit" class="btn btn-success px-4">Simpan Peraturan</button>
            </div>
        </form>
    </div>

    <div class="col-lg-5">
        <div class="admin-card">
            <h2 class="h6 fw-bold mb-3">Pratinjau Peraturan di Website</h2>
            @if (count($daftarAturan) > 0)
                <ol class="ps-3 mb-0 d-flex flex-column gap-2">
                    @foreach ($daftarAturan as $aturan)
                        <li class="small text-dark">{{ $aturan }}</li>
                    @endforeach
                </ol>
            @else
                <p class="small text-secondary mb-0">
                    Belum ada peraturan yang dimasukkan. Isi kolom di sebelah kiri lalu klik <strong>Simpan Peraturan</strong>.
                </p>
            @endif
        </div>
    </div>
</div>
@endsection
