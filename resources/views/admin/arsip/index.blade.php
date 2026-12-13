@extends('layouts.admin')

@section('judul', 'Arsip Laporan Pendapatan')
@section('subjudul', 'Penyimpanan arsip laporan pendapatan bulanan yang terpisah untuk setiap lapangan Kenji Arena.')

@section('konten')
{{-- Tab Pemisah Arsip Per Lapangan --}}
<div class="admin-card mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
        <div>
            <h2 class="h6 fw-bold mb-1">Pilih Arsip Lapangan</h2>
            <div class="small text-secondary">
                @if ($isSuperAdmin)
                    Setiap lapangan memiliki arsip terpisah sehingga data pendapatan tidak pernah tercampur.
                @else
                    Anda login sebagai <strong>{{ auth()->user()->labelRole() }}</strong> — hanya menampilkan arsip lapangan yang ditugaskan kepada Anda.
                @endif
            </div>
        </div>
        @if ($selectedLapangan)
            <button type="button" class="btn btn-primary fw-semibold" data-bs-toggle="modal" data-bs-target="#modalBuatArsip">
                + Arsipkan Laporan
            </button>
        @endif
    </div>

    <div class="d-flex flex-wrap gap-2">
        @foreach ($lapanganList as $idx => $lap)
            @php
                $isActiveLap = $selectedLapanganId === $lap->id;
                $arsipCount = (int) ($countsByLapangan[$lap->id] ?? 0);
            @endphp
            <a href="{{ route('admin.arsip.index', array_filter(['lapangan_id' => $lap->id, 'tahun' => $filterTahun, 'bulan' => $filterBulan])) }}"
               class="btn {{ $isActiveLap ? 'btn-dark text-warning border-warning' : 'btn-outline-secondary' }} d-flex align-items-center gap-2 fw-semibold">
                <span>Arsip {{ $lap->nama }}</span>
                <span class="badge rounded-pill {{ $isActiveLap ? 'bg-warning text-dark' : 'bg-secondary' }}">{{ $arsipCount }}</span>
            </a>
        @endforeach
    </div>
</div>

@if ($selectedLapangan)
    {{-- Filter Tahun & Bulan + Download Arsip Periode --}}
    <div class="admin-card mb-4">
        <div class="row g-3 align-items-end justify-content-between">
            <div class="col-lg-7">
                <form method="GET" action="{{ route('admin.arsip.index') }}" class="row g-2 align-items-end">
                    <input type="hidden" name="lapangan_id" value="{{ $selectedLapangan->id }}">
                    <div class="col-sm-4">
                        <label for="filter-tahun" class="form-label small fw-semibold mb-1">Filter Tahun</label>
                        <select id="filter-tahun" name="tahun" class="form-select form-select-sm">
                            <option value="">Semua Tahun</option>
                            @foreach ($years as $y)
                                <option value="{{ $y }}" @selected($filterTahun === $y)>{{ $y }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-4">
                        <label for="filter-bulan" class="form-label small fw-semibold mb-1">Filter Bulan</label>
                        <select id="filter-bulan" name="bulan" class="form-select form-select-sm">
                            <option value="">Semua Bulan</option>
                            @foreach ($bulanList as $num => $nama)
                                <option value="{{ $num }}" @selected($filterBulan === $num)>{{ $nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-4 d-flex gap-2">
                        <button type="submit" class="btn btn-sm btn-primary">Cari Arsip</button>
                        @if ($filterTahun || $filterBulan)
                            <a href="{{ route('admin.arsip.index', ['lapangan_id' => $selectedLapangan->id]) }}" class="btn btn-sm btn-outline-secondary">Reset</a>
                        @endif
                    </div>
                </form>
            </div>

            <div class="col-lg-5">
                <div class="d-flex flex-wrap justify-content-lg-end gap-2">
                    @php
                        $dlTahun = $filterTahun ?? $defaultTahun;
                    @endphp
                    <a href="{{ route('admin.arsip.download-period', array_filter(['lapangan_id' => $selectedLapangan->id, 'tahun' => $dlTahun, 'bulan' => $filterBulan, 'format' => 'pdf'])) }}"
                       class="btn btn-sm btn-danger">
                        Download Arsip {{ $dlTahun }} (PDF)
                    </a>
                    <a href="{{ route('admin.arsip.download-period', array_filter(['lapangan_id' => $selectedLapangan->id, 'tahun' => $dlTahun, 'bulan' => $filterBulan, 'format' => 'excel'])) }}"
                       class="btn btn-sm btn-success">
                        Download Arsip {{ $dlTahun }} (Excel)
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- Pengelompokan Arsip Berdasarkan Tahun -> Bulan --}}
    @forelse ($groupedByYear as $tahun => $items)
        @php
            $totalDiterimaTahun = (int) $items->sum('total_pembayaran_diterima');
            $totalBookingTahun = (int) $items->sum('total_booking');
        @endphp
        <div class="admin-card mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-3 mb-3 border-bottom">
                <div>
                    <span class="badge bg-dark text-warning me-2">TAHUN {{ $tahun }}</span>
                    <span class="fw-bold">{{ $selectedLapangan->nama }}</span>
                    <span class="text-secondary small ms-2">({{ $items->count() }} arsip bulanan)</span>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2 small">
                    <span class="badge bg-light text-dark border">Total Booking: {{ number_format($totalBookingTahun, 0, ',', '.') }}</span>
                    <span class="badge bg-success-subtle text-success border border-success-subtle">Diterima: {{ \App\Support\Fmt::rupiah($totalDiterimaTahun) }}</span>
                    <a href="{{ route('admin.arsip.download-period', ['lapangan_id' => $selectedLapangan->id, 'tahun' => $tahun, 'format' => 'pdf']) }}" class="btn btn-xs btn-outline-danger py-0 px-2 small">PDF {{ $tahun }}</a>
                    <a href="{{ route('admin.arsip.download-period', ['lapangan_id' => $selectedLapangan->id, 'tahun' => $tahun, 'format' => 'excel']) }}" class="btn btn-xs btn-outline-success py-0 px-2 small">Excel {{ $tahun }}</a>
                </div>
            </div>

            <div class="row g-3">
                @foreach ($items as $arsip)
                    <div class="col-md-6 col-xl-4">
                        <div class="border rounded-3 p-3 h-100 d-flex flex-column justify-content-between bg-white shadow-sm">
                            <div>
                                <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                    <div>
                                        <div class="fw-bold fs-6">{{ $arsip->namaBulan() }} {{ $arsip->tahun }}</div>
                                        <div class="small text-secondary">{{ $arsip->lapangan_nama }}</div>
                                    </div>
                                    <div class="text-end">
                                        @if ($arsip->isLocked())
                                            <span class="badge bg-success">DISAHKAN</span>
                                        @else
                                            <span class="badge bg-warning text-dark">DRAFT</span>
                                        @endif
                                        @if ($arsip->is_auto)
                                            <div class="small text-secondary mt-1" style="font-size:.7rem;">Otomatis</div>
                                        @endif
                                    </div>
                                </div>

                                <div class="row g-2 small mb-3">
                                    <div class="col-6">
                                        <div class="p-2 rounded bg-light">
                                            <div class="text-secondary" style="font-size:.72rem;">Pembayaran Diterima</div>
                                            <div class="fw-bold text-success">{{ \App\Support\Fmt::rupiah($arsip->total_pembayaran_diterima) }}</div>
                                        </div>
                                    </div>
                                    <div class="col-6">
                                        <div class="p-2 rounded bg-light">
                                            <div class="text-secondary" style="font-size:.72rem;">Sisa Tagihan</div>
                                            <div class="fw-bold text-warning">{{ \App\Support\Fmt::rupiah($arsip->sisa_tagihan) }}</div>
                                        </div>
                                    </div>
                                    <div class="col-4 text-center">
                                        <div class="border rounded py-1">
                                            <div class="fw-bold">{{ $arsip->total_booking }}</div>
                                            <div class="text-secondary" style="font-size:.68rem;">Total</div>
                                        </div>
                                    </div>
                                    <div class="col-4 text-center">
                                        <div class="border rounded py-1">
                                            <div class="fw-bold text-success">{{ $arsip->booking_berhasil }}</div>
                                            <div class="text-secondary" style="font-size:.68rem;">Berhasil</div>
                                        </div>
                                    </div>
                                    <div class="col-4 text-center">
                                        <div class="border rounded py-1">
                                            <div class="fw-bold text-danger">{{ $arsip->booking_dibatalkan }}</div>
                                            <div class="text-secondary" style="font-size:.68rem;">Batal</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div>
                                <div class="small text-secondary mb-2" style="font-size:.74rem;">
                                    Diarsipkan: {{ $arsip->created_at?->format('d M Y H:i') }} • {{ $arsip->archived_by_name ?: 'Admin' }}
                                </div>
                                <div class="d-flex flex-wrap gap-1">
                                    <a href="{{ route('admin.arsip.show', $arsip) }}" class="btn btn-sm btn-primary flex-grow-1">Buka Arsip</a>
                                    <a href="{{ route('admin.arsip.pdf', $arsip) }}" class="btn btn-sm btn-outline-danger" title="Download PDF">PDF</a>
                                    <a href="{{ route('admin.arsip.excel', $arsip) }}" class="btn btn-sm btn-outline-success" title="Export Excel">Excel</a>
                                    <a href="{{ route('admin.arsip.cetak', $arsip) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-dark" title="Cetak">Cetak</a>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @empty
        <div class="admin-card text-center py-5">
            <h3 class="h5 fw-bold mb-2">Belum Ada Arsip untuk {{ $selectedLapangan->nama }}</h3>
            <p class="text-secondary mb-3">
                Klik tombol <strong>+ Arsipkan Laporan</strong> di atas untuk menyimpan arsip bulan berjalan atau bulan sebelumnya.
                Sistem juga otomatis mengarsipkan bulan sebelumnya setiap tanggal 1 pukul 00:15 WIB.
            </p>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#modalBuatArsip">
                + Arsipkan Laporan Sekarang
            </button>
        </div>
    @endforelse
@endif

{{-- Modal Arsipkan Laporan --}}
@if ($selectedLapangan)
<div class="modal fade" id="modalBuatArsip" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="POST" action="{{ route('admin.arsip.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold mb-0">Arsipkan Laporan Pendapatan</h5>
                    <div class="small text-secondary">Data transaksi akan disimpan sebagai snapshot terpisah per lapangan & periode.</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="arsip-lapangan" class="form-label fw-semibold">Lapangan</label>
                    <select id="arsip-lapangan" name="lapangan_id" class="form-select" required>
                        @foreach ($lapanganList as $lap)
                            <option value="{{ $lap->id }}" @selected($lap->id === $selectedLapangan->id)>{{ $lap->nama }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label for="arsip-bulan" class="form-label fw-semibold">Bulan</label>
                        <select id="arsip-bulan" name="bulan" class="form-select" required>
                            @foreach ($bulanList as $num => $nama)
                                <option value="{{ $num }}" @selected($num === $defaultBulan)>{{ $nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6">
                        <label for="arsip-tahun" class="form-label fw-semibold">Tahun</label>
                        <select id="arsip-tahun" name="tahun" class="form-select" required>
                            @foreach ($years as $y)
                                <option value="{{ $y }}" @selected($y === $defaultTahun)>{{ $y }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="mb-2">
                    <label for="arsip-catatan" class="form-label fw-semibold">Catatan (Opsional)</label>
                    <textarea id="arsip-catatan" name="catatan" rows="2" class="form-control" maxlength="500" placeholder="Misal: Tutup buku bulan berjalan"></textarea>
                </div>
                <div class="alert alert-info py-2 px-3 small mb-0">
                    Transaksi asli tidak dihapus. Jika periode & lapangan yang sama sudah pernah diarsipkan, sistem otomatis mencegah arsip ganda.
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary fw-semibold">Simpan Arsip</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
