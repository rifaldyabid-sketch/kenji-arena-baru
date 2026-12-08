@extends('layouts.admin')

@section('judul', 'Chat Pelanggan (WhatsApp)')
@section('subjudul', 'Atur nomor WhatsApp Admin yang terhubung langsung dengan tombol Hubungi Admin di halaman pelanggan.')

@section('konten')
@php
    $waAdminTesUrl = \App\Support\Fmt::whatsappUrl(
        $whatsappAdmin ?? '',
        'Halo Admin '.$site->get('nama_brand', 'Kenji Arena').', ini pesan tes tombol Hubungi Admin.'
    );
@endphp

<div class="admin-card" style="max-width: 760px;">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h2 class="h5 fw-bold mb-1">Nomor WhatsApp Admin</h2>
            <div class="small text-secondary">
                Pelanggan yang mengklik <strong>Hubungi Admin</strong> akan langsung diarahkan ke chat WhatsApp nomor di bawah ini.
            </div>
        </div>
        @if ($waAdminTesUrl)
            <span class="badge bg-success">WhatsApp Aktif</span>
        @else
            <span class="badge bg-secondary">Belum Diatur</span>
        @endif
    </div>

    <form method="POST" action="{{ route('admin.chat.whatsapp.update') }}" class="row g-3 align-items-end">
        @csrf
        @method('PUT')
        <div class="col-md-7">
            <label for="whatsapp_admin_telepon" class="form-label fw-semibold">
                Nomor WhatsApp Admin
            </label>
            <input type="text"
                   id="whatsapp_admin_telepon"
                   name="telepon"
                   class="form-control"
                   value="{{ old('telepon', $whatsappAdmin ?? '') }}"
                   placeholder="Contoh: 082268693899 atau 6282268693899"
                   maxlength="30">
            <div class="form-text text-secondary">
                Format <code>08...</code> atau <code>628...</code> akan otomatis diubah menjadi tautan <code>wa.me</code>.
            </div>
        </div>
        <div class="col-md-5 d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-success">Simpan No. WA</button>
            @if ($waAdminTesUrl)
                <a href="{{ $waAdminTesUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-outline-success">
                    Tes Buka WA
                </a>
            @endif
        </div>
    </form>

    @if ($waAdminTesUrl)
        <div class="mt-4 pt-3 border-top small text-secondary">
            Tautan WhatsApp aktif:
            <a href="{{ $waAdminTesUrl }}" target="_blank" rel="noopener noreferrer" class="fw-semibold text-success text-decoration-none">
                {{ \App\Support\Fmt::whatsappUrl($whatsappAdmin ?? '') }}
            </a>
        </div>
    @endif
</div>
@endsection
