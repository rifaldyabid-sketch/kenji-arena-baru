@extends('layouts.admin')

@section('judul', 'Member')
@section('subjudul', 'Kelola keanggotaan member 1 bulan, konfirmasi pembayaran member, ubah jadwal, dan aktivasi ulang.')

@section('konten')
{{-- Bar Ringkasan & Tombol Aksi --}}
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="admin-stat h-100" style="border-top-color:#16a34a;">
            <div class="text-secondary small">Member Aktif</div>
            <div class="angka text-success">{{ number_format($memberStats['langganan_aktif'], 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="admin-stat h-100" style="border-top-color:#64748b;">
            <div class="text-secondary small">Member Tidak Aktif</div>
            <div class="angka text-secondary">{{ number_format($memberStats['langganan_nonaktif'], 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-12 col-md-6 d-flex flex-wrap align-items-center justify-content-md-end gap-2">
        <button type="button" class="btn btn-success btn-sm px-3" data-bs-toggle="modal" data-bs-target="#modalTambahMember">
            + Tambah Member (1 Bulan)
        </button>
        <form method="POST" action="{{ route('admin.langganan.sinkron') }}" class="d-inline">
            @csrf
            <button type="submit" class="btn btn-outline-primary btn-sm px-3">Cek Masa Aktif</button>
        </form>
    </div>
</div>

{{-- Tabel Utama Member (Simpel & Terpusat) --}}
<div class="admin-card">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h2 class="h5 fw-bold mb-0">Daftar Member &amp; Jadwal (1 Bulan)</h2>
        <div class="btn-group btn-group-sm" role="group">
            <a href="{{ route('admin.pelanggan.index') }}" class="btn {{ !$statusFilter ? 'btn-primary' : 'btn-outline-primary' }}">Semua</a>
            <a href="{{ route('admin.pelanggan.index', ['status_member' => 'aktif']) }}" class="btn {{ $statusFilter === 'aktif' ? 'btn-success' : 'btn-outline-success' }}">Aktif ({{ $memberStats['langganan_aktif'] }})</a>
            <a href="{{ route('admin.pelanggan.index', ['status_member' => 'nonaktif']) }}" class="btn {{ $statusFilter === 'nonaktif' ? 'btn-secondary' : 'btn-outline-secondary' }}">Tidak Aktif ({{ $memberStats['langganan_nonaktif'] }})</a>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table align-middle mb-0" style="font-size:.9rem;">
            <thead class="table-light">
                <tr>
                    <th>Member</th>
                    <th>Lapangan &amp; Jadwal</th>
                    <th>Masa Aktif (1 Bulan)</th>
                    <th>Pembayaran</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($langganan as $lg)
                    @php
                        $aktifSaatIni = $lg->isAktifSaatIni();
                        $sisaHari = $aktifSaatIni ? now()->startOfDay()->diffInDays($lg->berakhir, false) : null;
                        $firstBooking = $lg->bookings->first();
                        $bayar = $firstBooking?->pembayaran?->sortByDesc('id')->first();
                    @endphp
                    <tr>
                        <td>
                            <div class="fw-bold">{{ $lg->member->nama }}</div>
                            <div class="small text-secondary">{{ $lg->member->no_hp }} · <span class="text-primary fw-semibold">{{ $lg->kode }}</span></div>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $lg->lapangan->nama }}</div>
                            <div class="small text-secondary">Setiap {{ $lg->labelHari() }}, {{ \App\Support\Fmt::jam($lg->jam_mulai) }}–{{ \App\Support\Fmt::jam($lg->jam_selesai) }}</div>
                        </td>
                        <td class="small text-nowrap">
                            <div><strong>{{ $lg->mulai->format('d M Y') }}</strong> – <strong>{{ $lg->berakhir->format('d M Y') }}</strong></div>
                            @if ($aktifSaatIni && $sisaHari !== null)
                                <div class="text-success">Sisa {{ $sisaHari }} hari</div>
                            @elseif ($lg->isExpired())
                                <div class="text-danger">Masa aktif berakhir</div>
                            @endif
                        </td>
                        <td class="small">
                            <div class="fw-semibold text-nowrap">{{ \App\Support\Fmt::rupiah((int) $lg->total) }}</div>
                            @if ($bayar)
                                <div class="mt-1 d-flex align-items-center gap-1 flex-wrap">
                                    <span class="badge" style="{{ $bayar->badgeStatusStyle() }}">{{ $bayar->labelStatus() }}</span>
                                    @if ($bayar->buktiUrl())
                                        <a href="{{ $bayar->buktiUrl() }}" target="_blank" rel="noopener">Lihat bukti</a>
                                    @endif
                                </div>
                                @if ($bayar->status === 'menunggu')
                                    <div class="d-flex gap-1 flex-wrap mt-1">
                                        <form method="POST" action="{{ route('admin.pembayaran.verifikasi', $bayar) }}" class="d-inline">
                                            @csrf
                                            <input type="hidden" name="jenis" value="lunas">
                                            <input type="hidden" name="jumlah" value="{{ $bayar->jumlah }}">
                                            <button type="submit" class="btn btn-sm btn-success py-0 px-2" style="font-size:.75rem;">Konfirmasi Bayar</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.pembayaran.tolak', $bayar) }}" class="d-inline" onsubmit="return confirm('Tolak pembayaran member ini?')">
                                            @csrf
                                            <input type="hidden" name="catatan" value="Pembayaran member ditolak admin">
                                            <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-2" style="font-size:.75rem;">Tolak</button>
                                        </form>
                                    </div>
                                @endif
                            @else
                                <span class="badge bg-success mt-1">Aktif</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge {{ $aktifSaatIni ? 'bg-success' : 'bg-secondary' }}">{{ $lg->labelStatus() }}</span>
                        </td>
                        <td class="text-end text-nowrap">
                            @if ($aktifSaatIni)
                                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalUbahJadwal{{ $lg->id }}">
                                    Ubah Jadwal
                                </button>
                                <form method="POST" action="{{ route('admin.langganan.batal', $lg) }}" class="d-inline" onsubmit="return confirm('Nonaktifkan member ini? Jadwal mendatang akan kembali tersedia dan riwayat tetap disimpan.')">
                                    @csrf
                                    <button class="btn btn-sm btn-outline-danger">Nonaktifkan</button>
                                </form>
                            @else
                                <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#modalAktifkan{{ $lg->id }}">
                                    Aktifkan Kembali
                                </button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-secondary py-4">Belum ada data member.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Modal Tambah Member Baru (1 Bulan) --}}
<div class="modal fade" id="modalTambahMember" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('admin.pelanggan.store') }}" class="modal-content">
            @csrf
            <input type="hidden" name="status" value="aktif">
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Tambah Member Baru (1 Bulan)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="mnama">Nama Member</label>
                    <input type="text" id="mnama" name="nama" value="{{ old('nama') }}" class="form-control" required maxlength="100">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="mhp">Nomor HP / WhatsApp</label>
                    <input type="text" id="mhp" name="no_hp" value="{{ old('no_hp') }}" class="form-control" required maxlength="20">
                </div>
                <div class="col-12">
                    <label class="form-label" for="mlapangan">Lapangan</label>
                    <select id="mlapangan" name="lapangan_id" class="form-select" required>
                        @foreach ($lapangan as $lap)
                            <option value="{{ $lap->id }}" @selected((string) old('lapangan_id') === (string) $lap->id)>{{ $lap->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6">
                    <label class="form-label" for="mhari">Hari Rutin</label>
                    <select id="mhari" name="hari" class="form-select" required>
                        @foreach (\App\Services\MemberService::HARI as $idx => $namaHari)
                            <option value="{{ $idx }}" @selected((int) old('hari', 1) === $idx)>{{ $namaHari }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6">
                    <label class="form-label" for="mtglmulai">Tanggal Mulai</label>
                    <input type="date" id="mtglmulai" name="tanggal_mulai" value="{{ old('tanggal_mulai', now()->toDateString()) }}" min="{{ now()->toDateString() }}" class="form-control" required>
                </div>
                <div class="col-6">
                    <label class="form-label" for="mjammulai">Jam Mulai</label>
                    <select id="mjammulai" name="jam_mulai" class="form-select" required>
                        @for ($j = $jamBuka; $j < $jamTutup; $j++)
                            <option value="{{ $j }}" @selected((int) old('jam_mulai', max($jamBuka, 19)) === $j)>{{ sprintf('%02d:00', $j) }}</option>
                        @endfor
                    </select>
                </div>
                <div class="col-6">
                    <label class="form-label" for="mjamselesai">Jam Selesai</label>
                    <select id="mjamselesai" name="jam_selesai" class="form-select" required>
                        @for ($j = $jamBuka + 1; $j <= $jamTutup; $j++)
                            <option value="{{ $j }}" @selected((int) old('jam_selesai', min($jamTutup, max($jamBuka, 19) + 2)) === $j)>{{ sprintf('%02d:00', $j) }}</option>
                        @endfor
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success btn-sm">Simpan &amp; Kunci 1 Bulan</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal Ubah Jadwal & Modal Aktifkan Kembali --}}
@foreach ($langganan as $lg)
    @if ($lg->isAktifSaatIni())
        <div class="modal fade" id="modalUbahJadwal{{ $lg->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" action="{{ route('admin.langganan.ubah', $lg) }}" class="modal-content">
                    @csrf @method('PUT')
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Ubah Jadwal ({{ $lg->member->nama }})</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body row g-3">
                        <div class="col-12 small text-secondary">
                            Masa aktif tetap sampai <strong>{{ $lg->berakhir->format('d M Y') }}</strong>.
                        </div>
                        <div class="col-12">
                            <label class="form-label">Lapangan</label>
                            <select name="lapangan_id" class="form-select" required>
                                @foreach ($lapangan as $lap)
                                    <option value="{{ $lap->id }}" @selected($lg->lapangan_id === $lap->id)>{{ $lap->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Hari Rutin</label>
                            <select name="hari" class="form-select" required>
                                @foreach (\App\Services\MemberService::HARI as $idx => $namaHari)
                                    <option value="{{ $idx }}" @selected($lg->hari === $idx)>{{ $namaHari }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Jam Mulai</label>
                            <select name="jam_mulai" class="form-select" required>
                                @for ($j = $jamBuka; $j < $jamTutup; $j++)
                                    <option value="{{ $j }}" @selected($lg->jam_mulai === $j)>{{ sprintf('%02d:00', $j) }}</option>
                                @endfor
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Jam Selesai</label>
                            <select name="jam_selesai" class="form-select" required>
                                @for ($j = $jamBuka + 1; $j <= $jamTutup; $j++)
                                    <option value="{{ $j }}" @selected($lg->jam_selesai === $j)>{{ sprintf('%02d:00', $j) }}</option>
                                @endfor
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary btn-sm">Simpan Jadwal</button>
                    </div>
                </form>
            </div>
        </div>
    @else
        <div class="modal fade" id="modalAktifkan{{ $lg->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" action="{{ route('admin.langganan.aktifkan', $lg) }}" class="modal-content">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Aktifkan Kembali ({{ $lg->member->nama }})</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body row g-3">
                        <div class="col-12 small text-secondary">
                            Mengaktifkan periode <strong>1 bulan baru</strong> tanpa menghapus riwayat lama ({{ $lg->kode }}).
                        </div>
                        <div class="col-12">
                            <label class="form-label">Lapangan</label>
                            <select name="lapangan_id" class="form-select" required>
                                @foreach ($lapangan as $lap)
                                    <option value="{{ $lap->id }}" @selected($lg->lapangan_id === $lap->id)>{{ $lap->nama }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Hari Rutin</label>
                            <select name="hari" class="form-select" required>
                                @foreach (\App\Services\MemberService::HARI as $idx => $namaHari)
                                    <option value="{{ $idx }}" @selected($lg->hari === $idx)>{{ $namaHari }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Tanggal Mulai Baru</label>
                            <input type="date" name="tanggal_mulai" value="{{ now()->toDateString() }}" min="{{ now()->toDateString() }}" class="form-control" required>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Jam Mulai</label>
                            <select name="jam_mulai" class="form-select" required>
                                @for ($j = $jamBuka; $j < $jamTutup; $j++)
                                    <option value="{{ $j }}" @selected($lg->jam_mulai === $j)>{{ sprintf('%02d:00', $j) }}</option>
                                @endfor
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Jam Selesai</label>
                            <select name="jam_selesai" class="form-select" required>
                                @for ($j = $jamBuka + 1; $j <= $jamTutup; $j++)
                                    <option value="{{ $j }}" @selected($lg->jam_selesai === $j)>{{ sprintf('%02d:00', $j) }}</option>
                                @endfor
                            </select>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary btn-sm" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success btn-sm">Aktifkan 1 Bulan</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endforeach
@endsection
