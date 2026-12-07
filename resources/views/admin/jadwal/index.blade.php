@extends('layouts.admin')

@section('judul', 'Jadwal & Ketersediaan Lapangan')
@section('subjudul', 'Atur slot jam menjadi Tersedia atau Tidak Tersedia, atau reset seluruh jadwal pada tanggal tertentu.')

@section('konten')
{{-- Bar Aksi Reset Cepat untuk Tanggal Terpilih --}}
<div class="admin-card mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <div class="small text-secondary">Tanggal dipilih</div>
            <div class="h5 fw-bold mb-0">{{ \Carbon\Carbon::parse($tanggal)->translatedFormat('l, d F Y') }}</div>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <form method="POST" action="{{ route('admin.jadwal.reset') }}" onsubmit="return confirm('Buka kembali semua jam yang ditutup pada tanggal ini menjadi Tersedia?')">
                @csrf
                <input type="hidden" name="tanggal" value="{{ $tanggal }}">
                <input type="hidden" name="mode" value="reset_tutup">
                <button type="submit" class="btn btn-sm btn-outline-success">Buka Semua Penutupan</button>
            </form>
            <form method="POST" action="{{ route('admin.jadwal.reset') }}" onsubmit="return confirm('Reset semua jadwal tanggal ini (termasuk melepas booking reguler aktif) menjadi Tersedia?')">
                @csrf
                <input type="hidden" name="tanggal" value="{{ $tanggal }}">
                <input type="hidden" name="mode" value="reset_semua">
                <button type="submit" class="btn btn-sm btn-warning">Reset Jadwal Tanggal Ini</button>
            </form>
            <form method="POST" action="{{ route('admin.jadwal.reset') }}" onsubmit="return confirm('Tutup lapangan seharian (semua jam menjadi Tidak Tersedia) pada tanggal ini?')">
                @csrf
                <input type="hidden" name="tanggal" value="{{ $tanggal }}">
                <input type="hidden" name="mode" value="tutup_seharian">
                <button type="submit" class="btn btn-sm btn-outline-danger">Tutup Seharian</button>
            </form>
        </div>
    </div>
</div>

{{-- Kalender + Kontrol 1-Klik Per Jam --}}
<div class="row g-4 align-items-start mb-4">
    <div class="col-lg-4">
        <div class="admin-card">
            <h2 class="h6 fw-bold mb-3">Kalender Jadwal</h2>
            @include('partials._kalender-jadwal', [
                'selectedDate' => $tanggal,
                'targetRoute' => route('admin.jadwal.index'),
                'theme' => 'light',
            ])
        </div>
    </div>

    <div class="col-lg-8">
        <div class="admin-card">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                <div>
                    <h2 class="h6 fw-bold mb-0">Kontrol Slot Per Jam (1-Klik)</h2>
                    <div class="small text-secondary">Klik tombol pada jam tertentu untuk langsung mengubah status Tersedia / Tidak Tersedia.</div>
                </div>
                <div class="d-flex gap-2 small">
                    <span class="slot slot-tersedia">Tersedia</span>
                    <span class="slot slot-dipesan">Tidak Tersedia</span>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table align-middle mb-0" style="font-size:.88rem;">
                    <thead class="table-light">
                        <tr>
                            <th>Jam</th>
                            @foreach ($lapangan as $l)
                                <th>{{ $l->nama }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @for ($jam = $jamBuka; $jam < $jamTutup; $jam++)
                            <tr>
                                <td class="fw-semibold text-nowrap">{{ \App\Support\Fmt::jam($jam) }} – {{ \App\Support\Fmt::jam($jam + 1) }}</td>
                                @foreach ($lapangan as $l)
                                    @php
                                        $st = $grid[$l->id][$jam] ?? 'tersedia';
                                    @endphp
                                    <td>
                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            <span class="slot slot-{{ $st }}">{{ \App\Services\BookingService::labelSlot($st) }}</span>
                                            @if ($st === 'tersedia')
                                                <form method="POST" action="{{ route('admin.jadwal.toggle') }}" class="d-inline">
                                                    @csrf
                                                    <input type="hidden" name="lapangan_id" value="{{ $l->id }}">
                                                    <input type="hidden" name="tanggal" value="{{ $tanggal }}">
                                                    <input type="hidden" name="jam" value="{{ $jam }}">
                                                    <input type="hidden" name="aksi" value="tidak_tersedia">
                                                    <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" style="font-size:.74rem;">Tutup</button>
                                                </form>
                                            @else
                                                <form method="POST" action="{{ route('admin.jadwal.toggle') }}" class="d-inline" @if ($st === 'dipesan') onsubmit="return confirm('Slot ini sedang dipesan. Yakin reset menjadi Tersedia?')" @endif>
                                                    @csrf
                                                    <input type="hidden" name="lapangan_id" value="{{ $l->id }}">
                                                    <input type="hidden" name="tanggal" value="{{ $tanggal }}">
                                                    <input type="hidden" name="jam" value="{{ $jam }}">
                                                    <input type="hidden" name="aksi" value="tersedia">
                                                    <button type="submit" class="btn btn-sm btn-outline-success py-0 px-2" style="font-size:.74rem;">Buat Tersedia</button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                @endforeach
                            </tr>
                        @endfor
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Form Tambah Penutupan Rentang Jam --}}
<div class="admin-card mb-4">
    <h2 class="h6 fw-bold mb-3">Tutup Rentang Jam Sekaligus</h2>
    <form method="POST" action="{{ route('admin.jadwal.store') }}" class="row g-3">
        @csrf
        <div class="col-md-3">
            <label class="form-label" for="lapangan_id">Lapangan</label>
            <select id="lapangan_id" name="lapangan_id" class="form-select form-select-sm" required>
                @foreach ($lapangan as $l)
                    <option value="{{ $l->id }}">{{ $l->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label" for="tgl">Tanggal</label>
            <input type="date" id="tgl" name="tanggal" class="form-control form-control-sm" value="{{ $tanggal }}" required>
        </div>
        <div class="col-md-2">
            <label class="form-label" for="jm">Jam mulai</label>
            <select id="jm" name="jam_mulai" class="form-select form-select-sm" required>
                @for ($j = $jamBuka; $j < $jamTutup; $j++)
                    <option value="{{ $j }}">{{ sprintf('%02d:00', $j) }}</option>
                @endfor
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label" for="js">Jam selesai</label>
            <select id="js" name="jam_selesai" class="form-select form-select-sm" required>
                @for ($j = $jamBuka + 1; $j <= $jamTutup; $j++)
                    <option value="{{ $j }}">{{ sprintf('%02d:00', $j) }}</option>
                @endfor
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label" for="st">Status</label>
            <select id="st" name="status" class="form-select form-select-sm" required>
                <option value="ditutup">Tidak Tersedia (Ditutup)</option>
                <option value="tersedia">Tersedia (Jadwal khusus)</option>
            </select>
        </div>
        <div class="col-md-8">
            <label class="form-label" for="ket">Keterangan</label>
            <input type="text" id="ket" name="keterangan" class="form-control form-control-sm" maxlength="150" placeholder="Contoh: perbaikan lapangan, turnamen">
        </div>
        <div class="col-md-4 d-flex align-items-end">
            <button class="btn btn-success btn-sm w-100">Simpan Jadwal</button>
        </div>
    </form>
</div>

{{-- Riwayat Jadwal Khusus / Penutupan Tanggal Ini --}}
<div class="admin-card">
    <h2 class="h6 fw-bold mb-3">Daftar Penutupan Tanggal {{ \Carbon\Carbon::parse($tanggal)->format('d M Y') }}</h2>
    <div class="table-responsive">
        <table class="table align-middle mb-0" style="font-size:.88rem;">
            <thead class="table-light">
                <tr><th>Lapangan</th><th>Jam</th><th>Status</th><th>Keterangan</th><th class="text-end">Aksi</th></tr>
            </thead>
            <tbody>
                @forelse ($jadwal as $j)
                    <tr>
                        <td>{{ $j->lapangan->nama }}</td>
                        <td>{{ \App\Support\Fmt::jam($j->jam_mulai) }} – {{ \App\Support\Fmt::jam($j->jam_selesai) }}</td>
                        <td><span class="badge {{ $j->status === 'ditutup' ? 'bg-danger' : 'bg-success' }}">{{ $j->status === 'ditutup' ? 'Tidak Tersedia' : 'Tersedia' }}</span></td>
                        <td class="small text-secondary">{{ $j->keterangan }}</td>
                        <td class="text-end">
                            <form method="POST" action="{{ route('admin.jadwal.destroy', $j) }}" onsubmit="return confirm('Hapus penutupan jadwal ini agar kembali Tersedia?')">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Hapus</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-secondary">Belum ada penutupan jadwal pada tanggal ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
