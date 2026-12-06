@extends('layouts.admin')

@section('judul', 'Kelola Pemesanan')
@section('subjudul', 'Konfirmasi, tolak dengan alasan, atau tandai selesai.')

@section('konten')
<form method="GET" action="{{ route('admin.pemesanan.index') }}" class="admin-card mb-4 d-flex flex-wrap gap-3 align-items-end">
    <div>
        <label class="form-label" for="status">Status</label>
        <select id="status" name="status" class="form-select">
            <option value="">Semua</option>
            @foreach (['menunggu', 'dikonfirmasi', 'ditolak', 'selesai'] as $s)
                <option value="{{ $s }}" @selected(request('status') === $s)>{{ ucfirst($s) }}</option>
            @endforeach
        </select>
    </div>
    <div>
        <label class="form-label" for="tanggal">Tanggal main</label>
        <input type="date" id="tanggal" name="tanggal" class="form-control" value="{{ request('tanggal') }}">
    </div>
    <button class="btn btn-outline-primary">Filter</button>
</form>

<div class="admin-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr><th>Kode</th><th>Pelanggan</th><th>Lapangan &amp; jadwal</th><th>Total</th><th>Bayar</th><th>Status</th><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody>
                @forelse ($bookings as $b)
                    <tr>
                        <td class="fw-semibold">{{ $b->kode }}</td>
                        <td>{{ $b->nama_pelanggan }}<div class="small text-secondary">{{ $b->no_hp }}</div></td>
                        <td>
                            {{ $b->lapangan->nama }}
                            <div class="small text-secondary">{{ $b->tanggal->format('d M Y') }}, {{ \App\Support\Fmt::jam($b->jam_mulai) }}–{{ \App\Support\Fmt::jam($b->jam_selesai) }}</div>
                        </td>
                        <td>{{ \App\Support\Fmt::rupiah($b->total) }}</td>
                        <td class="text-uppercase small">{{ $b->statusBayar() }}</td>
                        <td>
                            <span class="badge bg-secondary text-uppercase">{{ $b->status }}</span>
                            @if ($b->catatan_admin)
                                <div class="small text-secondary mt-1">{{ $b->catatan_admin }}</div>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            @if ($b->status === 'menunggu')
                                <form method="POST" action="{{ route('admin.pemesanan.konfirmasi', $b) }}" class="d-inline">
                                    @csrf
                                    <button class="btn btn-sm btn-success">Konfirmasi</button>
                                </form>
                            @endif
                            @if (in_array($b->status, ['menunggu', 'dikonfirmasi']))
                                <form method="POST" action="{{ route('admin.pemesanan.tolak', $b) }}" class="d-inline-flex gap-1 mt-1" onsubmit="return confirm('Tolak booking ini?')">
                                    @csrf
                                    <input type="text" name="catatan_admin" class="form-control form-control-sm" placeholder="Alasan" required style="width:140px">
                                    <button class="btn btn-sm btn-outline-danger">Tolak</button>
                                </form>
                            @endif
                            @if ($b->status === 'dikonfirmasi')
                                <form method="POST" action="{{ route('admin.pemesanan.selesai', $b) }}" class="d-inline">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-primary">Selesai</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-secondary">Belum ada pemesanan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-3">{{ $bookings->links() }}</div>
</div>
@endsection
