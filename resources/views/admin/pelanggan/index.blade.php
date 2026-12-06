@extends('layouts.admin')

@section('judul', 'Pelanggan & Member')
@section('subjudul', 'Kelola status member dan saldo deposit. Setiap perubahan saldo dicatat.')

@section('konten')
<div class="row g-4">
    {{-- Tambah member --}}
    <div class="col-xl-4">
        <div class="admin-card h-100">
            <h2 class="h5 fw-bold mb-3">Tambah member</h2>
            <form method="POST" action="{{ route('admin.pelanggan.store') }}" class="row g-2">
                @csrf
                <div class="col-12">
                    <label class="form-label" for="mnama">Nama</label>
                    <input type="text" id="mnama" name="nama" class="form-control" required maxlength="100">
                </div>
                <div class="col-12">
                    <label class="form-label" for="mhp">Nomor HP</label>
                    <input type="text" id="mhp" name="no_hp" class="form-control" required maxlength="20">
                </div>
                <div class="col-12">
                    <label class="form-label" for="mstatus">Status</label>
                    <select id="mstatus" name="status" class="form-select">
                        <option value="aktif">Aktif</option>
                        <option value="nonaktif">Nonaktif</option>
                    </select>
                </div>
                <div class="col-12"><button class="btn btn-success w-100">Simpan member</button></div>
            </form>
        </div>
    </div>

    {{-- Daftar member --}}
    <div class="col-xl-8">
        <div class="admin-card">
            <h2 class="h5 fw-bold mb-3">Member &amp; deposit</h2>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead><tr><th>Member</th><th>Status</th><th>Saldo</th><th>Deposit</th></tr></thead>
                    <tbody>
                        @forelse ($members as $m)
                            <tr>
                                <td>
                                    <form method="POST" action="{{ route('admin.pelanggan.update', $m) }}" class="d-flex gap-1 flex-wrap">
                                        @csrf @method('PUT')
                                        <input type="text" name="nama" value="{{ $m->nama }}" class="form-control form-control-sm" style="width:150px" required>
                                        <select name="status" class="form-select form-select-sm" style="width:110px">
                                            <option value="aktif" @selected($m->status === 'aktif')>Aktif</option>
                                            <option value="nonaktif" @selected($m->status === 'nonaktif')>Nonaktif</option>
                                        </select>
                                        <button class="btn btn-sm btn-outline-primary">Simpan</button>
                                    </form>
                                    <div class="small text-secondary mt-1">{{ $m->no_hp }} · {{ $m->deposits_count }} transaksi</div>
                                </td>
                                <td><span class="badge {{ $m->status === 'aktif' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($m->status) }}</span></td>
                                <td class="fw-semibold text-nowrap">{{ \App\Support\Fmt::rupiah($m->saldo_deposit) }}</td>
                                <td>
                                    <form method="POST" action="{{ route('admin.pelanggan.deposit', $m) }}" class="d-flex gap-1 flex-wrap">
                                        @csrf
                                        <select name="jenis" class="form-select form-select-sm" style="width:100px">
                                            <option value="tambah">Tambah</option>
                                            <option value="pakai">Pakai</option>
                                        </select>
                                        <input type="number" name="jumlah" class="form-control form-control-sm" style="width:110px" min="1" placeholder="Rp" required>
                                        <input type="text" name="keterangan" class="form-control form-control-sm" style="width:150px" placeholder="Keterangan" maxlength="150">
                                        <button class="btn btn-sm btn-success">Catat</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-secondary">Belum ada member.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Pelanggan dari riwayat booking --}}
<div class="admin-card mt-4">
    <h2 class="h5 fw-bold mb-3">Pelanggan dari riwayat booking</h2>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Nama</th><th>Nomor HP</th><th>Total booking</th><th>Terakhir main</th></tr></thead>
            <tbody>
                @forelse ($pelanggan as $p)
                    <tr>
                        <td class="fw-semibold">{{ $p->nama_pelanggan }}</td>
                        <td>{{ $p->no_hp }}</td>
                        <td>{{ $p->total_booking }}</td>
                        <td>{{ \Carbon\Carbon::parse($p->terakhir)->format('d M Y') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-secondary">Belum ada pelanggan.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Langganan member --}}
<div class="admin-card mt-4">
    <h2 class="h5 fw-bold mb-3">Langganan member (1 bulan)</h2>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Kode</th><th>Member</th><th>Lapangan &amp; jadwal</th><th>Periode</th><th>Total</th><th>Status</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
                @forelse ($langganan as $lg)
                    <tr>
                        <td class="fw-semibold">{{ $lg->kode }}</td>
                        <td>{{ $lg->member->nama }}<div class="small text-secondary">{{ $lg->member->no_hp }}</div></td>
                        <td>
                            {{ $lg->lapangan->nama }}
                            <div class="small text-secondary">Setiap {{ $lg->labelHari() }}, {{ \App\Support\Fmt::jam($lg->jam_mulai) }}–{{ \App\Support\Fmt::jam($lg->jam_selesai) }}</div>
                        </td>
                        <td class="small">{{ $lg->mulai->format('d M Y') }} – {{ $lg->berakhir->format('d M Y') }}</td>
                        <td>{{ \App\Support\Fmt::rupiah($lg->total) }}</td>
                        <td><span class="badge {{ $lg->status === 'aktif' ? 'bg-success' : 'bg-secondary' }}">{{ ucfirst($lg->status) }}</span></td>
                        <td class="text-end">
                            @if ($lg->status === 'aktif')
                                <form method="POST" action="{{ route('admin.langganan.batal', $lg) }}" onsubmit="return confirm('Batalkan langganan ini? Sesi yang akan datang akan dilepas.')">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-danger">Batalkan</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-secondary">Belum ada langganan member.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
