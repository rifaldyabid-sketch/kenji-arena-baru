@extends('layouts.admin')

@section('judul', 'Jadwal & Tutup Lapangan')
@section('subjudul', 'Jadwal yang "ditutup" tidak bisa dipesan pelanggan.')

@section('konten')
<form method="GET" action="{{ route('admin.jadwal.index') }}" class="admin-card mb-4 d-flex flex-wrap gap-3 align-items-end">
    <div>
        <label class="form-label" for="tanggal">Tanggal</label>
        <input type="date" id="tanggal" name="tanggal" class="form-control" value="{{ $tanggal }}">
    </div>
    <button class="btn btn-outline-primary">Tampilkan</button>
</form>

<div class="admin-card mb-4">
    <h2 class="h5 fw-bold mb-3">Tambah jadwal / tutup lapangan</h2>
    <form method="POST" action="{{ route('admin.jadwal.store') }}" class="row g-3">
        @csrf
        <div class="col-md-3">
            <label class="form-label" for="lapangan_id">Lapangan</label>
            <select id="lapangan_id" name="lapangan_id" class="form-select" required>
                @foreach ($lapangan as $l)
                    <option value="{{ $l->id }}">{{ $l->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label" for="tgl">Tanggal</label>
            <input type="date" id="tgl" name="tanggal" class="form-control" value="{{ $tanggal }}" required>
        </div>
        <div class="col-md-2">
            <label class="form-label" for="jm">Jam mulai (0-23)</label>
            <input type="number" id="jm" name="jam_mulai" class="form-control" min="0" max="23" value="8" required>
        </div>
        <div class="col-md-2">
            <label class="form-label" for="js">Jam selesai (1-24)</label>
            <input type="number" id="js" name="jam_selesai" class="form-control" min="1" max="24" value="9" required>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="st">Status</label>
            <select id="st" name="status" class="form-select" required>
                <option value="ditutup">Tutup (tidak bisa dipesan)</option>
                <option value="tersedia">Tersedia (jadwal khusus)</option>
            </select>
        </div>
        <div class="col-md-8">
            <label class="form-label" for="ket">Keterangan</label>
            <input type="text" id="ket" name="keterangan" class="form-control" maxlength="150" placeholder="Contoh: perbaikan lantai, turnamen">
        </div>
        <div class="col-md-4 d-flex align-items-end">
            <button class="btn btn-success w-100">Simpan jadwal</button>
        </div>
    </form>
</div>

<div class="admin-card">
    <h2 class="h5 fw-bold mb-3">Jadwal tanggal {{ \Carbon\Carbon::parse($tanggal)->format('d M Y') }}</h2>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Lapangan</th><th>Jam</th><th>Status</th><th>Keterangan</th><th class="text-end">Aksi</th></tr></thead>
            <tbody>
                @forelse ($jadwal as $j)
                    <tr>
                        <td>{{ $j->lapangan->nama }}</td>
                        <td>{{ \App\Support\Fmt::jam($j->jam_mulai) }} – {{ \App\Support\Fmt::jam($j->jam_selesai) }}</td>
                        <td><span class="badge {{ $j->status === 'ditutup' ? 'bg-secondary' : 'bg-success' }}">{{ ucfirst($j->status) }}</span></td>
                        <td class="small text-secondary">{{ $j->keterangan }}</td>
                        <td class="text-end">
                            <form method="POST" action="{{ route('admin.jadwal.destroy', $j) }}" onsubmit="return confirm('Hapus jadwal ini?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-secondary">Belum ada jadwal khusus di tanggal ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
