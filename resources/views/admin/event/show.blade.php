@extends('layouts.admin')

@section('judul', 'Peserta Event: ' . $event->judul)
@section('subjudul', $event->kategori . ' • ' . $event->tanggalPelaksanaanLabel())

@section('konten')
<div class="admin-card mb-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
    <div class="small">
        <span class="badge {{ $event->status === 'buka' ? 'bg-success' : 'bg-secondary' }} me-2">{{ $event->labelStatus() }}</span>
        <strong>Kuota:</strong> {{ $event->jumlahTerdaftar() }} / {{ $event->kuota_tim }} tim &bull;
        <strong>Biaya:</strong> {{ $event->biaya_daftar > 0 ? \App\Support\Fmt::rupiah($event->biaya_daftar) : 'Gratis' }}
        @if ($event->total_hadiah)
            &bull; <strong>Hadiah:</strong> {{ $event->total_hadiah }}
        @endif
    </div>
    <div class="d-flex gap-2">
        <a href="{{ route('admin.event.edit', $event) }}" class="btn btn-sm btn-outline-primary">Edit Informasi Event</a>
        @if ($event->status !== 'draf')
            <a href="{{ route('event.show', $event) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary">Lihat di Website</a>
        @endif
        <a href="{{ route('admin.event.index') }}" class="btn btn-sm btn-outline-secondary">Kembali</a>
    </div>
</div>

<div class="admin-card">
    <h2 class="h5 fw-bold mb-3">Daftar Tim Pendaftar ({{ $registrations->count() }})</h2>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th>Kode</th>
                    <th>Nama Tim &amp; Catatan</th>
                    <th>Kapten &amp; Kontak</th>
                    <th>Bukti Bayar</th>
                    <th>Status</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($registrations as $r)
                    <tr>
                        <td class="fw-bold">{{ $r->kode }}</td>
                        <td>
                            <div class="fw-semibold">{{ $r->nama_tim }}</div>
                            @if ($r->catatan)
                                <div class="small text-secondary">{{ $r->catatan }}</div>
                            @endif
                        </td>
                        <td class="small">
                            <div class="fw-semibold">{{ $r->nama_kapten }}</div>
                            <div>{{ $r->no_hp }}</div>
                            @if ($r->email)
                                <div class="text-secondary">{{ $r->email }}</div>
                            @endif
                        </td>
                        <td>
                            @if ($r->labelMetodeBayar())
                                <div class="badge bg-light text-dark border mb-1">{{ $r->labelMetodeBayar() }}</div>
                            @endif
                            <div>
                                @if ($r->bukti_bayar)
                                    <a href="{{ route('admin.event.registration.proof', $r) }}" target="_blank" rel="noopener">Lihat bukti</a>
                                @elseif ($r->metode_bayar === 'tunai')
                                    <span class="small text-secondary">Bayar langsung di kasir</span>
                                @else
                                    <span class="small text-secondary">-</span>
                                @endif
                            </div>
                        </td>
                        <td>
                            <span class="badge {{ $r->status === 'diterima' ? 'bg-success' : ($r->status === 'ditolak' ? 'bg-danger' : 'bg-warning text-dark') }}">
                                {{ $r->labelStatus() }}
                            </span>
                            @if ($r->catatan_admin)
                                <div class="small text-secondary mt-1">{{ $r->catatan_admin }}</div>
                            @endif
                        </td>
                        <td class="text-end text-nowrap">
                            @if ($r->status !== 'diterima')
                                <form method="POST" action="{{ route('admin.event.registration.approve', [$event, $r]) }}" class="d-inline">
                                    @csrf
                                    <button class="btn btn-sm btn-success">Terima</button>
                                </form>
                            @endif
                            @if ($r->status !== 'ditolak')
                                <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#modalTolakReg{{ $r->id }}">
                                    Tolak
                                </button>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-secondary">Belum ada tim yang mendaftar pada event ini.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

@foreach ($registrations as $r)
    @if ($r->status !== 'ditolak')
        <div class="modal fade" id="modalTolakReg{{ $r->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <form method="POST" action="{{ route('admin.event.registration.reject', [$event, $r]) }}" class="modal-content">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold">Tolak Pendaftaran: {{ $r->nama_tim }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label" for="catatan_admin_{{ $r->id }}">Catatan alasan penolakan (opsional)</label>
                        <textarea id="catatan_admin_{{ $r->id }}" name="catatan_admin" rows="2" class="form-control" maxlength="300" placeholder="Mis. bukti transfer belum jelas atau kuota penuh">{{ $r->catatan_admin }}</textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                        <button class="btn btn-danger">Tolak Pendaftaran</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
@endforeach
@endsection
