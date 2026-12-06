@extends('layouts.panel')

@section('judul', $event->judul)
@section('subjudul', $event->kategori . ' • ' . $event->tanggalPelaksanaanLabel())

@section('konten')
<div class="mb-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
    <a href="{{ route('user.event.index') }}" class="btn btn-sm btn-outline-secondary">&larr; Kembali ke Daftar Event</a>
    <div class="d-flex align-items-center gap-2">
        <span class="badge {{ $event->bisaDidaftar() ? 'bg-success' : ($event->status === 'selesai' ? 'bg-secondary' : 'bg-warning text-dark') }} px-3 py-2">
            {{ $event->labelStatus() }}
        </span>
        @if ($event->bisaDidaftar())
            <a href="#form-daftar-turnamen" class="btn btn-sm btn-success">Daftar Sekarang &darr;</a>
        @endif
    </div>
</div>

{{-- Ringkasan Informasi Turnamen --}}
<div class="admin-card p-0 overflow-hidden mb-4">
    <div class="row g-0 align-items-center">
        @if ($event->posterUrl())
            <div class="col-md-4">
                <img src="{{ $event->posterUrl() }}" alt="Poster {{ $event->judul }}" class="w-100 h-100" style="min-height: 200px; max-height: 260px; object-fit: cover;">
            </div>
        @endif
        <div class="{{ $event->posterUrl() ? 'col-md-8' : 'col-12' }} p-4">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                <span class="badge bg-light text-dark border">{{ $event->kategori }}</span>
                <span class="small text-secondary">Terisi {{ $event->jumlahTerdaftar() }} / {{ $event->kuota_tim }} tim</span>
            </div>

            <div class="row g-2 mb-3">
                <div class="col-6 col-sm-3">
                    <div class="border rounded-3 p-2 bg-light h-100">
                        <div class="small text-secondary" style="font-size: .72rem;">BIAYA</div>
                        <div class="fw-bold text-primary small">
                            {{ $event->biaya_daftar > 0 ? \App\Support\Fmt::rupiah($event->biaya_daftar) : 'Gratis' }}
                        </div>
                    </div>
                </div>
                <div class="col-6 col-sm-3">
                    <div class="border rounded-3 p-2 bg-light h-100">
                        <div class="small text-secondary" style="font-size: .72rem;">LOKASI</div>
                        <div class="fw-bold small">{{ $event->lokasi ?: $site->get('nama_brand', 'Kenji Arena') }}</div>
                    </div>
                </div>
                <div class="col-6 col-sm-3">
                    <div class="border rounded-3 p-2 bg-light h-100">
                        <div class="small text-secondary" style="font-size: .72rem;">KICK OFF</div>
                        <div class="fw-bold small">{{ $event->tanggal_mulai?->format('d M Y') ?? '-' }}</div>
                    </div>
                </div>
                <div class="col-6 col-sm-3">
                    <div class="border rounded-3 p-2 bg-light h-100">
                        <div class="small text-secondary" style="font-size: .72rem;">SLOT</div>
                        <div class="fw-bold small">{{ $event->kuota_tim }} TIM (sisa {{ $event->sisaKuota() }})</div>
                    </div>
                </div>
            </div>

            @if ($event->total_hadiah || $event->batas_daftar)
                <div class="small text-secondary mb-2">
                    @if ($event->total_hadiah)
                        <span class="me-3"><strong class="text-dark">Total Hadiah:</strong> {{ $event->total_hadiah }}</span>
                    @endif
                    @if ($event->batas_daftar)
                        <span><strong class="text-dark">Batas Daftar:</strong> {{ $event->batas_daftar->format('d M Y') }}</span>
                    @endif
                </div>
            @endif

            @if ($event->deskripsi)
                <div class="small text-secondary" style="line-height: 1.6">{!! nl2br(e($event->deskripsi)) !!}</div>
            @endif
        </div>
    </div>
</div>

{{-- Kolom Utama: Regulasi & Daftar Tim + Form Pendaftaran --}}
<div class="row g-4 align-items-start">
    {{-- Kiri: Regulasi & Aturan Pertandingan + Info Pembayaran --}}
    <div class="col-lg-7">
        <div class="admin-card mb-4">
            <div class="d-flex align-items-center gap-3 pb-3 mb-3 border-bottom">
                <div class="event-icon-pill blue">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/>
                        <rect x="8" y="2" width="8" height="4" rx="1"/>
                        <line x1="8" y1="12" x2="16" y2="12"/>
                        <line x1="8" y1="16" x2="13" y2="16"/>
                    </svg>
                </div>
                <div>
                    <div class="fw-bold text-uppercase small" style="letter-spacing: .04em;">REGULASI &amp; ATURAN PERTANDINGAN</div>
                    <div class="small text-secondary">Seluruh peserta wajib memahami dan mengikuti peraturan yang telah ditetapkan panitia.</div>
                </div>
            </div>

            <div class="event-regulasi-body">
                @if ($event->aturan)
                    {!! nl2br(e($event->aturan)) !!}
                @else
                    <div class="fw-bold text-dark mb-1">A. Syarat Pendaftaran:</div>
                    <ul class="mb-3">
                        <li>Setiap tim diperbolehkan membawa nama tim atau klub/instansi resmi.</li>
                        <li>Pemain maksimal 12 (dua belas) orang dan 2 (dua) official tim.</li>
                        <li>Setiap tim wajib menyertakan identitas pemain yang sah saat daftar ulang.</li>
                        <li>Melengkapi data tim melalui formulir pendaftaran turnamen.</li>
                    </ul>

                    <div class="fw-bold text-dark mb-1">B. Aturan Pertandingan:</div>
                    <ul class="mb-3">
                        <li>Menggunakan sistem pertandingan sesuai arahan panitia saat technical meeting.</li>
                        <li>Tim wajib hadir di lapangan minimal 30 menit sebelum jadwal kick off.</li>
                        <li>Tim yang tidak hadir setelah 3 kali pemanggilan oleh panitia (toleransi maksimal 10 menit) dinyatakan kalah WO.</li>
                        <li>Pemain wajib mengenakan sepatu futsal, kaos kaki panjang, dan pelindung tulang kering (deker).</li>
                    </ul>

                    <div class="fw-bold text-dark mb-1">C. Sistem Hitungan Poin:</div>
                    <ul class="mb-0">
                        <li>Menang: 3 poin</li>
                        <li>Seri: 1 poin</li>
                        <li>Kalah: 0 poin</li>
                    </ul>
                @endif
            </div>
        </div>

        @if ($event->biaya_daftar > 0)
            <div class="admin-card">
                <h2 class="h6 fw-bold mb-1">Informasi Pembayaran Biaya Pendaftaran</h2>
                <p class="small text-secondary mb-0">
                    Biaya pendaftaran sebesar <strong class="text-primary">{{ \App\Support\Fmt::rupiah($event->biaya_daftar) }}</strong> per tim. Pilih metode pembayaran yang tersedia (Transfer Bank, QRIS, E-Wallet, atau Tunai di Kasir) langsung pada <strong>Form Pendaftaran Turnamen</strong> di samping.
                </p>
            </div>
        @endif
    </div>

    {{-- Kanan: Daftar Tim Terdaftar + Form Pendaftaran --}}
    <div class="col-lg-5">
        {{-- Kartu Daftar Tim --}}
        <div class="admin-card mb-4">
            <div class="d-flex align-items-center justify-content-between gap-2 pb-3 mb-2 border-bottom">
                <div class="d-flex align-items-center gap-3">
                    <div class="event-icon-pill green">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="h6 fw-bold mb-0 text-uppercase">DAFTAR TIM</h2>
                        <div class="small text-secondary">Tim yang telah terdaftar</div>
                    </div>
                </div>
                <span class="badge rounded-pill px-3 py-2" style="background: #e6f7ef; color: #059669; font-weight: 700;">
                    {{ $registeredTeams->count() }} Tim
                </span>
            </div>

            <div class="event-team-list">
                @forelse ($registeredTeams as $idx => $team)
                    <div class="event-team-row">
                        <div class="d-flex align-items-center gap-3 min-w-0">
                            <span class="event-team-num">{{ sprintf('%02d', $idx + 1) }}</span>
                            <div class="min-w-0">
                                <div class="fw-bold text-uppercase text-truncate">{{ $team->nama_tim }}</div>
                                <div class="small text-secondary">
                                    {{ $team->status === 'diterima' ? 'Terverifikasi panitia' : 'Menunggu verifikasi' }}
                                </div>
                            </div>
                        </div>
                        <span class="event-team-badge" aria-hidden="true">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                                <circle cx="9" cy="7" r="4"/>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                            </svg>
                        </span>
                    </div>
                @empty
                    <div class="py-4 text-center text-secondary small">
                        Belum ada tim yang terdaftar. Jadilah tim pertama yang mendaftar!
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Riwayat Pendaftaran Tim Milik Pengguna Ini --}}
        @if ($myRegistrations->isNotEmpty())
            <div class="admin-card mb-4">
                <h2 class="h6 fw-bold mb-3">Status Pendaftaran Tim Anda</h2>
                <div class="d-flex flex-column gap-2">
                    @foreach ($myRegistrations as $reg)
                        <div class="border rounded-3 p-3 bg-light">
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <strong>{{ $reg->nama_tim }}</strong>
                                <span class="badge {{ $reg->status === 'diterima' ? 'bg-success' : ($reg->status === 'ditolak' ? 'bg-danger' : 'bg-warning text-dark') }}">
                                    {{ $reg->labelStatus() }}
                                </span>
                            </div>
                            <div class="small text-secondary mt-1">Kode pendaftaran: <strong class="text-dark">{{ $reg->kode }}</strong></div>
                            @if ($reg->labelMetodeBayar())
                                <div class="small text-secondary">Metode: <strong class="text-dark">{{ $reg->labelMetodeBayar() }}</strong></div>
                            @endif
                            @if ($reg->catatan_admin)
                                <div class="small text-danger mt-1">Catatan admin: {{ $reg->catatan_admin }}</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        {{-- Form Pendaftaran Turnamen --}}
        <div class="admin-card" id="form-daftar-turnamen" style="border-top: 3px solid var(--hijau-2);">
            <h2 class="h5 fw-bold mb-1">Form Pendaftaran Turnamen</h2>
            <p class="small text-secondary mb-3">Isi data tim Anda di bawah ini untuk ikut serta dalam turnamen.</p>

            @if ($event->bisaDidaftar())
                <form method="POST" action="{{ route('event.register', $event) }}" enctype="multipart/form-data" id="form-pendaftaran-event">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="nama_tim">Nama tim <span class="text-danger">*</span></label>
                        <input type="text" id="nama_tim" name="nama_tim" class="form-control" value="{{ old('nama_tim') }}" required maxlength="100" placeholder="Contoh: Garuda Futsal FC">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="nama_kapten">Nama kapten / PJ <span class="text-danger">*</span></label>
                        <input type="text" id="nama_kapten" name="nama_kapten" class="form-control" value="{{ old('nama_kapten', auth()->user()?->name) }}" required maxlength="100">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="no_hp">No. WhatsApp <span class="text-danger">*</span></label>
                        <input type="text" id="no_hp" name="no_hp" class="form-control" value="{{ old('no_hp', auth()->user()?->phone) }}" required maxlength="20" placeholder="0812xxxxxxxx">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="email">Email (opsional)</label>
                        <input type="email" id="email" name="email" class="form-control" value="{{ old('email', auth()->user()?->email) }}" maxlength="255">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="catatan">Catatan tim (opsional)</label>
                        <textarea id="catatan" name="catatan" rows="2" class="form-control" maxlength="300" placeholder="Mis. jumlah pemain atau warna jersey">{{ old('catatan') }}</textarea>
                    </div>
                    @if ($event->biaya_daftar > 0)
                        @php
                            $firstBank = collect($paymentChannels['transfer_bank'])->firstWhere('tersedia', true);
                            $firstEwallet = collect($paymentChannels['ewallet'])->firstWhere('tersedia', true);
                            $defaultMetode = $firstBank ? 'transfer_bank'
                                : ($paymentChannels['qris']['tersedia'] ? 'qris'
                                : ($firstEwallet ? 'ewallet'
                                : ($paymentChannels['tunai']['aktif'] ? 'tunai' : 'transfer_bank')));
                            $defaultKanal = match ($defaultMetode) {
                                'transfer_bank' => $firstBank['kode'] ?? 'bca',
                                'ewallet' => $firstEwallet['kode'] ?? 'dana',
                                'qris' => 'qris',
                                default => 'kasir',
                            };
                            $metodeAktif = old('metode_bayar', $defaultMetode);
                            $kanalAktif = old('kanal_bayar', $defaultKanal);
                        @endphp

                        <div class="border rounded-3 p-3 bg-light mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="fw-bold small">Informasi Pembayaran Biaya Pendaftaran</span>
                                <span class="fw-bold text-primary">{{ \App\Support\Fmt::rupiah($event->biaya_daftar) }}</span>
                            </div>

                            @include('customer._metode-pembayaran', [
                                'paymentChannels' => $paymentChannels,
                                'fieldMetode' => 'metode_bayar',
                                'fieldKanal' => 'kanal_bayar',
                                'metodeAktif' => $metodeAktif,
                                'kanalAktif' => $kanalAktif,
                                'tunaiFallback' => 'Kirim pendaftaran ini, lalu lakukan pembayaran biaya pendaftaran secara tunai di kasir Kenji Arena.',
                            ])

                            <div id="grup-bukti-event">
                                <label class="form-label" for="bukti_bayar">Bukti pembayaran (JPG/PNG/WEBP/PDF, maks 4MB)</label>
                                <div class="input-group">
                                    <input type="file" id="bukti_bayar" name="bukti_bayar" class="form-control" accept=".jpg,.jpeg,.png,.webp,.pdf">
                                    <button type="button" id="btn-batal-bukti" class="btn btn-outline-danger d-none">Batalkan pilihan</button>
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="form-check mb-3">
                        <input class="form-check-input" type="checkbox" id="setuju_aturan" name="setuju_aturan" value="1" @checked(old('setuju_aturan')) required>
                        <label class="form-check-label small" for="setuju_aturan">
                            Saya telah membaca dan menyetujui regulasi serta aturan pertandingan.
                        </label>
                    </div>

                    <button type="submit" class="btn btn-success w-100" id="btn-submit-event">Daftar Turnamen Sekarang</button>
                </form>
            @else
                <div class="alert alert-secondary mb-0">
                    @if ($event->status === 'selesai')
                        Turnamen ini telah selesai dilaksanakan.
                    @elseif ($event->sisaKuota() <= 0)
                        Kuota tim untuk turnamen ini sudah penuh.
                    @else
                        Pendaftaran turnamen ini sedang ditutup.
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('skrip')
<script src="{{ asset('js/metode-pembayaran.js') }}?v={{ filemtime(public_path('js/metode-pembayaran.js')) }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const fileInput = document.getElementById('bukti_bayar');
    const clearBtn = document.getElementById('btn-batal-bukti');
    if (fileInput && clearBtn) {
        fileInput.addEventListener('change', function () {
            clearBtn.classList.toggle('d-none', !fileInput.files || fileInput.files.length === 0);
        });
        clearBtn.addEventListener('click', function () {
            fileInput.value = '';
            clearBtn.classList.add('d-none');
        });
    }

    if (typeof window.initKenjiPaymentSelector === 'function') {
        window.initKenjiPaymentSelector({
            formId: 'form-pendaftaran-event',
            fieldMetode: 'metode_bayar',
            grupBuktiId: 'grup-bukti-event',
            inputBuktiId: 'bukti_bayar',
            submitBtnId: 'btn-submit-event',
            requireProofForNonTunai: true,
            tunaiSubmitLabel: 'Daftar & Bayar di Kasir',
            nonTunaiSubmitLabel: 'Daftar Turnamen Sekarang'
        });
    }
});
</script>
@endpush
