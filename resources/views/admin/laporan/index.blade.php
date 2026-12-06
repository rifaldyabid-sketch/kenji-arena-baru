@extends('layouts.admin')

@section('judul', 'Laporan Pendapatan')
@section('subjudul', 'Dihitung dari pembayaran yang sudah diverifikasi admin.')

@section('konten')
<form method="GET" action="{{ route('admin.laporan.index') }}" class="admin-card mb-4 d-flex gap-3 align-items-end">
    <div>
        <label class="form-label" for="bulan">Bulan</label>
        <input type="month" id="bulan" name="bulan" class="form-control" value="{{ $bulanDipilih }}">
    </div>
    <button class="btn btn-outline-primary">Tampilkan</button>
</form>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="admin-stat">
            <div class="small text-secondary">Pendapatan bulan {{ \Carbon\Carbon::createFromFormat('Y-m', $bulanDipilih)->format('M Y') }}</div>
            <div class="angka">{{ \App\Support\Fmt::rupiah($totalBulan) }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="admin-stat">
            <div class="small text-secondary">Booking selesai</div>
            <div class="angka">{{ $jumlahBooking['selesai'] ?? 0 }}</div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="admin-stat">
            <div class="small text-secondary">Booking dikonfirmasi / menunggu</div>
            <div class="angka">{{ ($jumlahBooking['dikonfirmasi'] ?? 0) }} / {{ ($jumlahBooking['menunggu'] ?? 0) }}</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="admin-card">
            <h2 class="h5 fw-bold mb-3">Pendapatan harian</h2>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Tanggal</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                        @forelse ($harian as $h)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($h->tanggal)->format('d M Y') }}</td>
                                <td class="text-end fw-semibold">{{ \App\Support\Fmt::rupiah($h->total) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="text-secondary">Belum ada pembayaran terverifikasi di bulan ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="admin-card">
            <h2 class="h5 fw-bold mb-3">Pendapatan bulanan (12 bulan terakhir)</h2>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Bulan</th><th class="text-end">Total</th></tr></thead>
                    <tbody>
                        @foreach ($bulanan as $b)
                            <tr>
                                <td>{{ $b['label'] }}</td>
                                <td class="text-end fw-semibold">{{ \App\Support\Fmt::rupiah($b['total']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
