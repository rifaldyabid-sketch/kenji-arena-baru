@extends('layouts.panel')

@section('judul', 'Chat Admin')
@section('subjudul', 'Tanyakan jadwal lapangan, konfirmasi pembayaran, atau kendala booking langsung kepada admin.')

@section('konten')
<div class="admin-card chat-shell">
    {{-- Header Percakapan --}}
    <div class="chat-header d-flex justify-content-between align-items-center flex-wrap gap-2">
        <div class="d-flex align-items-center gap-3">
            <div class="chat-avatar">KA</div>
            <div>
                <div class="fw-bold">Admin {{ $site->get('nama_brand', 'Kenji Arena') }}</div>
                <div class="small text-secondary">Layanan Pelanggan &bull; Diperbarui otomatis</div>
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            @php
                $waDirectUrl = \App\Support\Fmt::whatsappUrl(
                    $site->get('telepon'),
                    'Halo Admin '.$site->get('nama_brand', 'Kenji Arena').', saya ingin bertanya mengenai booking lapangan.'
                );
            @endphp
            @if ($waDirectUrl)
                <a href="{{ $waDirectUrl }}" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-success">Hubungi via WhatsApp</a>
            @endif
            <a href="{{ route('user.bookingan') }}" class="btn btn-sm btn-outline-primary">Bookingan Saya</a>
        </div>
    </div>

    {{-- Daftar Pesan --}}
    <div class="chat-messages-wrap">
        <div id="chat-messages" class="chat-messages">
            <div id="chat-empty" class="text-center text-secondary my-auto py-5 {{ count($initialMessages) > 0 ? 'd-none' : '' }}">
                <div class="fw-semibold mb-1">Belum ada percakapan</div>
                <div class="small">Kirim pesan di bawah untuk terhubung dengan Admin {{ $site->get('nama_brand', 'Kenji Arena') }}.</div>
            </div>
        </div>
        <button type="button" id="chat-scroll-btn" class="btn btn-sm btn-primary chat-scroll-btn d-none">
            Pesan baru &darr;
        </button>
    </div>

    {{-- Form Kirim Pesan --}}
    <div class="chat-composer">
        <div id="chat-error" class="alert alert-danger py-2 px-3 small mb-2 d-none" role="alert"></div>
        <div id="chat-file-preview" class="d-none align-items-center justify-content-between gap-2 bg-light border rounded px-3 py-2 mb-2"></div>

        <form id="chat-form" method="POST" action="{{ route('user.chat.store') }}" enctype="multipart/form-data">
            @csrf

            @if ($bookings->isNotEmpty())
                <div id="chat-booking-wrap" class="mb-2 p-2 bg-white border rounded-3 d-none">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label for="chat-booking-id" class="form-label small fw-semibold mb-0">Tautkan booking (opsional)</label>
                        <button type="button" id="chat-booking-hide" class="btn btn-sm btn-link text-secondary p-0 text-decoration-none">Sembunyikan</button>
                    </div>
                    <select id="chat-booking-id" name="booking_id" class="form-select form-select-sm">
                        <option value="">-- Tidak menautkan booking --</option>
                        @foreach ($bookings as $b)
                            <option value="{{ $b->id }}">
                                {{ $b->kode }} &mdash; {{ $b->lapangan->nama }} ({{ $b->tanggal->format('d M Y') }}, {{ \App\Support\Fmt::jam($b->jam_mulai) }}) &bull; {{ strtoupper($b->status) }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            <input type="file" id="chat-lampiran" name="lampiran" accept=".jpg,.jpeg,.png,.webp,.pdf" class="d-none">

            <div class="d-flex align-items-end gap-2">
                <div class="chat-plus-wrap">
                    <button type="button" id="chat-plus-btn" class="chat-plus-btn" aria-label="Lampiran dan tautan" aria-expanded="false" title="Lampirkan file atau booking">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true">
                            <line x1="12" y1="5" x2="12" y2="19"/>
                            <line x1="5" y1="12" x2="19" y2="12"/>
                        </svg>
                    </button>
                    <div id="chat-plus-menu" class="chat-plus-menu d-none" role="menu">
                        <label for="chat-lampiran" class="chat-context-item mb-0" role="menuitem">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="3" width="18" height="18" rx="2"/>
                                <circle cx="8.5" cy="8.5" r="1.5"/>
                                <polyline points="21 15 16 10 5 21"/>
                            </svg>
                            <span>Foto / Dokumen (PDF)</span>
                        </label>
                        @if ($bookings->isNotEmpty())
                            <button type="button" id="chat-booking-toggle" class="chat-context-item" role="menuitem">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <rect x="3" y="4" width="18" height="18" rx="2"/>
                                    <line x1="16" y1="2" x2="16" y2="6"/>
                                    <line x1="8" y1="2" x2="8" y2="6"/>
                                    <line x1="3" y1="10" x2="21" y2="10"/>
                                </svg>
                                <span>Tautkan Booking</span>
                            </button>
                        @endif
                    </div>
                </div>

                <textarea
                    id="chat-input"
                    name="isi"
                    rows="1"
                    maxlength="2000"
                    class="form-control chat-input-pill flex-grow-1"
                    placeholder="Ketik pesan"></textarea>

                <button type="submit" id="chat-send-btn" class="chat-send-circle" aria-label="Kirim pesan" title="Kirim">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/>
                    </svg>
                </button>
            </div>
            <div class="text-end mt-1">
                <span id="chat-char-counter" class="small text-secondary d-none">0/2000</span>
            </div>
        </form>
    </div>
</div>
@endsection

@push('skrip')
<script src="{{ asset('js/chat.js') }}?v={{ filemtime(public_path('js/chat.js')) }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const bookingWrap = document.getElementById('chat-booking-wrap');
    const bookingSelect = document.getElementById('chat-booking-id');
    const bookingToggle = document.getElementById('chat-booking-toggle');
    const bookingHide = document.getElementById('chat-booking-hide');

    function setBookingVisible(show) {
        if (!bookingWrap) return;
        bookingWrap.classList.toggle('d-none', !show);
        if (!show && bookingSelect) {
            bookingSelect.value = '';
        }
        if (show && bookingSelect) {
            bookingSelect.focus();
        }
    }

    if (bookingToggle && bookingWrap) {
        bookingToggle.addEventListener('click', function () {
            setBookingVisible(bookingWrap.classList.contains('d-none'));
        });
    }
    if (bookingHide) {
        bookingHide.addEventListener('click', function () {
            setBookingVisible(false);
        });
    }

    window.KenjiChat.init({
        messagesElId: 'chat-messages',
        formElId: 'chat-form',
        inputElId: 'chat-input',
        sendBtnElId: 'chat-send-btn',
        emptyElId: 'chat-empty',
        errorElId: 'chat-error',
        fileInputElId: 'chat-lampiran',
        filePreviewElId: 'chat-file-preview',
        bookingSelectElId: 'chat-booking-id',
        charCounterElId: 'chat-char-counter',
        scrollBtnElId: 'chat-scroll-btn',
        plusBtnElId: 'chat-plus-btn',
        plusMenuElId: 'chat-plus-menu',
        initialMessages: @json($initialMessages),
        lastId: {{ (int) $lastId }},
        threadVersion: {{ (int) $threadVersion }},
        otherLastReadId: {{ (int) $otherLastReadId }},
        pollUrl: @json(route('user.chat.messages')),
        sendUrl: @json(route('user.chat.store')),
        intervalMs: 3000,
        onAfterSend: function () {
            setBookingVisible(false);
        }
    });
});
</script>
@endpush
