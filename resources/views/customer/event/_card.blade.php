<div class="event-card-modern">
    <div class="event-card-poster">
        @if ($ev->posterUrl())
            <img src="{{ $ev->posterUrl() }}" alt="Poster {{ $ev->judul }}">
        @else
            <div class="event-card-poster-fallback">
                <span class="hero-badge mb-2">{{ strtoupper($ev->kategori) }}</span>
                <div class="fw-bold fs-4 text-uppercase">{{ $ev->judul }}</div>
            </div>
        @endif
    </div>

    <div class="event-card-body">
        <h3 class="event-card-title text-uppercase">{{ $ev->judul }}</h3>

        <div class="event-meta-grid">
            <div class="event-meta-cell">
                <div class="event-meta-label">BIAYA</div>
                <div class="event-meta-value">
                    {{ $ev->biaya_daftar > 0 ? 'Rp '.number_format($ev->biaya_daftar, 0, ',', '.') : 'Gratis' }}
                </div>
            </div>
            <div class="event-meta-cell">
                <div class="event-meta-label">LOKASI</div>
                <div class="event-meta-value">{{ $ev->lokasi ?: $site->get('nama_brand', 'Kenji Arena') }}</div>
            </div>
            <div class="event-meta-cell">
                <div class="event-meta-label">KICK OFF</div>
                <div class="event-meta-value">{{ $ev->tanggal_mulai?->format('d M Y') ?? '-' }}</div>
            </div>
            <div class="event-meta-cell">
                <div class="event-meta-label">SLOT</div>
                <div class="event-meta-value">{{ $ev->kuota_tim }} TIM</div>
            </div>
        </div>

        <a href="{{ route('event.show', $ev) }}" class="btn-event-cta {{ $ev->bisaDidaftar() ? '' : 'closed' }}">
            {{ $ev->bisaDidaftar() ? 'Daftar Sekarang' : $ev->labelStatus() }}
        </a>
    </div>
</div>
