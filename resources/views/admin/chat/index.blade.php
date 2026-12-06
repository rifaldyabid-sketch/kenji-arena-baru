@extends('layouts.admin')

@section('judul', 'Chat Pelanggan')
@section('subjudul', 'Balas pesan pelanggan secara langsung dan pantau booking terkait.')

@section('konten')
<div class="admin-card chat-shell">
    <div class="row g-0">
        {{-- Panel Kiri: Daftar Percakapan --}}
        <div class="col-lg-4 border-end d-flex flex-column bg-white">
            <div class="p-3 border-bottom">
                <div class="d-flex justify-content-between align-items-center mb-2 gap-2">
                    <div class="fw-bold">Daftar Percakapan</div>
                    @if ($pelangganTanpaThread->isNotEmpty())
                        <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#modalMulaiChat">
                            + Chat Baru
                        </button>
                    @endif
                </div>

                <form method="GET" action="{{ route('admin.chat.index') }}" class="d-flex gap-2 mb-2">
                    @if (request('status'))
                        <input type="hidden" name="status" value="{{ request('status') }}">
                    @endif
                    <input type="text" name="cari" class="form-control form-control-sm" value="{{ request('cari') }}" placeholder="Cari nama, email, atau HP">
                    <button class="btn btn-sm btn-outline-primary">Cari</button>
                </form>

                <div class="d-flex gap-1">
                    <a href="{{ route('admin.chat.index', array_filter(['cari' => request('cari')])) }}"
                       class="btn btn-sm {{ request('status') !== 'belum_dibaca' ? 'btn-primary' : 'btn-outline-secondary' }}">
                        Semua
                    </a>
                    <a href="{{ route('admin.chat.index', array_filter(['cari' => request('cari'), 'status' => 'belum_dibaca'])) }}"
                       class="btn btn-sm {{ request('status') === 'belum_dibaca' ? 'btn-primary' : 'btn-outline-secondary' }}">
                        Belum Dibaca
                    </a>
                </div>
            </div>

            <div id="admin-thread-list" class="chat-thread-list flex-grow-1">
                @forelse ($threads as $t)
                    <a href="{{ $t['url'] }}"
                       class="chat-thread-item {{ $activeThread && $activeThread->id === $t['id'] ? 'active' : '' }}"
                       data-thread-id="{{ $t['id'] }}">
                        <div class="chat-avatar">{{ $t['initials'] }}</div>
                        <div class="flex-grow-1 min-w-0">
                            <div class="d-flex justify-content-between align-items-center gap-2">
                                <span class="fw-bold text-truncate">{{ $t['name'] }}</span>
                                <span class="small text-secondary flex-shrink-0">{{ $t['time_label'] }}</span>
                            </div>
                            <div class="d-flex justify-content-between align-items-center gap-2 mt-1">
                                <span class="chat-thread-preview flex-grow-1">{{ $t['preview'] }}</span>
                                @if ($t['unread_count'] > 0)
                                    <span class="chat-unread-pill">{{ $t['unread_count'] }}</span>
                                @endif
                            </div>
                        </div>
                    </a>
                @empty
                    <div class="p-4 text-center text-secondary small">
                        Belum ada percakapan yang sesuai.
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Panel Kanan: Ruang Obrolan Aktif --}}
        <div class="col-lg-8 d-flex flex-column">
            @if ($activeThread)
                {{-- Header Pelanggan Aktif --}}
                <div class="chat-header">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div class="d-flex align-items-center gap-3">
                            <div class="chat-avatar">{{ \App\Services\ChatService::initials($activeThread->user->name ?? 'P') }}</div>
                            <div>
                                <div class="fw-bold">{{ $activeThread->user->name ?? 'Pelanggan' }}</div>
                                <div class="small text-secondary">
                                    {{ $activeThread->user->email ?? '-' }}
                                    &bull; WA: {{ $activeThread->user->phone ?: '-' }}
                                </div>
                            </div>
                        </div>
                        <span class="badge bg-light text-primary border">Aktif diperbarui</span>
                    </div>

                    @if ($activeCustomerBookings->isNotEmpty())
                        <div class="mt-2 pt-2 border-top d-flex align-items-center flex-wrap gap-1">
                            <span class="small text-secondary me-1">Booking terakhir:</span>
                            @foreach ($activeCustomerBookings as $b)
                                <a href="{{ route('admin.pemesanan.index', ['tanggal' => $b->tanggal->toDateString()]) }}"
                                   class="badge text-decoration-none bg-light text-dark border">
                                    {{ $b->kode }} &bull; {{ $b->tanggal->format('d M') }} ({{ strtoupper($b->status) }})
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>

                {{-- Isi Pesan --}}
                <div class="chat-messages-wrap flex-grow-1">
                    <div id="chat-messages" class="chat-messages">
                        <div id="chat-empty" class="text-center text-secondary my-auto py-5 {{ count($initialMessages) > 0 ? 'd-none' : '' }}">
                            <div class="fw-semibold mb-1">Belum ada pesan di percakapan ini</div>
                            <div class="small">Kirim pesan sapaan atau informasi ke pelanggan di bawah ini.</div>
                        </div>
                    </div>
                    <button type="button" id="chat-scroll-btn" class="btn btn-sm btn-primary chat-scroll-btn d-none">
                        Pesan baru &darr;
                    </button>
                </div>

                {{-- Form Balas Admin --}}
                <div class="chat-composer">
                    <div class="d-flex flex-wrap gap-1 mb-2">
                        <button type="button" class="btn btn-sm btn-light border rounded-pill py-0 px-2 quick-reply-btn"
                                data-text="Halo Kak, ada yang bisa kami bantu terkait jadwal atau booking di Kenji Arena?">
                            Sapaan
                        </button>
                        <button type="button" class="btn btn-sm btn-light border rounded-pill py-0 px-2 quick-reply-btn"
                                data-text="Pembayaran Anda sudah kami verifikasi dan booking telah dikonfirmasi. Sampai jumpa di lapangan!">
                            Konfirmasi Bayar
                        </button>
                        <button type="button" class="btn btn-sm btn-light border rounded-pill py-0 px-2 quick-reply-btn"
                                data-text="Silakan unggah bukti transfer melalui halaman Status & Bayar atau kirim langsung di chat ini ya Kak.">
                            Minta Bukti
                        </button>
                    </div>

                    <div id="chat-error" class="alert alert-danger py-2 px-3 small mb-2 d-none" role="alert"></div>
                    <div id="chat-file-preview" class="d-none align-items-center justify-content-between gap-2 bg-light border rounded px-3 py-2 mb-2"></div>

                    <form id="chat-form" method="POST" action="{{ route('admin.chat.store', $activeThread) }}" enctype="multipart/form-data">
                        @csrf
                        <input type="file" id="chat-lampiran" name="lampiran" accept=".jpg,.jpeg,.png,.webp,.pdf" class="d-none">

                        <div class="d-flex align-items-end gap-2">
                            <div class="chat-plus-wrap">
                                <button type="button" id="chat-plus-btn" class="chat-plus-btn" aria-label="Lampirkan file" aria-expanded="false" title="Lampirkan Gambar atau PDF">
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
                                </div>
                            </div>

                            <textarea
                                id="chat-input"
                                name="isi"
                                rows="1"
                                maxlength="2000"
                                class="form-control chat-input-pill flex-grow-1"
                                placeholder="Ketik balasan untuk {{ $activeThread->user->name ?? 'pelanggan' }}"></textarea>

                            <button type="submit" id="chat-send-btn" class="chat-send-circle" aria-label="Kirim balasan" title="Kirim">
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
            @else
                <div class="p-5 text-center my-auto text-secondary">
                    <h2 class="h5 fw-bold text-dark mb-2">Belum Ada Percakapan Dipilih</h2>
                    <p class="small mb-3">Saat pelanggan mengirim pesan, percakapan akan muncul di sebelah kiri secara otomatis.</p>
                    @if ($pelangganTanpaThread->isNotEmpty())
                        <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modalMulaiChat">
                            + Mulai Chat dengan Pelanggan
                        </button>
                    @endif
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Modal Mulai Chat Baru --}}
@if ($pelangganTanpaThread->isNotEmpty())
    <div class="modal fade" id="modalMulaiChat" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('admin.chat.start') }}" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title fw-bold">Mulai Chat dengan Pelanggan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label" for="mulai_user_id">Pilih akun pelanggan</label>
                    <select id="mulai_user_id" name="user_id" class="form-select" required>
                        <option value="">-- Pilih pelanggan --</option>
                        @foreach ($pelangganTanpaThread as $p)
                            <option value="{{ $p->id }}">{{ $p->name }} ({{ $p->phone ?: $p->email }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Batal</button>
                    <button class="btn btn-success">Buka Ruang Chat</button>
                </div>
            </form>
        </div>
    </div>
@endif
@endsection

@push('skrip')
<script src="{{ asset('js/chat.js') }}?v={{ filemtime(public_path('js/chat.js')) }}"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const threadListEl = document.getElementById('admin-thread-list');
    const navBadge = document.getElementById('nav-chat-badge');
    const activeThreadId = {{ (int) ($activeThread?->id ?? 0) }};
    const threadsUrl = @json(route('admin.chat.threads', array_filter(['cari' => request('cari'), 'status' => request('status')])));

    function renderThreadList(threads) {
        if (!threadListEl || !Array.isArray(threads)) return;
        threadListEl.innerHTML = '';

        if (threads.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'p-4 text-center text-secondary small';
            empty.textContent = 'Belum ada percakapan yang sesuai.';
            threadListEl.appendChild(empty);
            return;
        }

        threads.forEach(function (t) {
            const item = document.createElement('a');
            item.href = window.KenjiChat.isSafeSameOriginUrl(t.url) ? t.url : '#';
            item.className = 'chat-thread-item' + (Number(t.id) === activeThreadId ? ' active' : '');
            item.dataset.threadId = String(t.id);

            const avatar = document.createElement('div');
            avatar.className = 'chat-avatar';
            avatar.textContent = t.initials || 'P';

            const body = document.createElement('div');
            body.className = 'flex-grow-1 min-w-0';

            const top = document.createElement('div');
            top.className = 'd-flex justify-content-between align-items-center gap-2';
            const nameEl = document.createElement('span');
            nameEl.className = 'fw-bold text-truncate';
            nameEl.textContent = t.name || 'Pelanggan';
            const timeEl = document.createElement('span');
            timeEl.className = 'small text-secondary flex-shrink-0';
            timeEl.textContent = t.time_label || '';
            top.appendChild(nameEl);
            top.appendChild(timeEl);

            const bottom = document.createElement('div');
            bottom.className = 'd-flex justify-content-between align-items-center gap-2 mt-1';
            const prevEl = document.createElement('span');
            prevEl.className = 'chat-thread-preview flex-grow-1';
            prevEl.textContent = t.preview || '';
            bottom.appendChild(prevEl);

            if (Number(t.unread_count || 0) > 0) {
                const badge = document.createElement('span');
                badge.className = 'chat-unread-pill';
                badge.textContent = String(t.unread_count);
                bottom.appendChild(badge);
            }

            body.appendChild(top);
            body.appendChild(bottom);
            item.appendChild(avatar);
            item.appendChild(body);
            threadListEl.appendChild(item);
        });
    }

    let syncingThreads = false;
    async function syncThreads() {
        if (syncingThreads || document.hidden) return;
        syncingThreads = true;
        try {
            const res = await fetch(threadsUrl, {
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!res.ok) return;
            const data = await res.json();
            if (Array.isArray(data.threads)) {
                renderThreadList(data.threads);
            }
            if (data.total_unread !== undefined) {
                window.KenjiChat.updateBadge(navBadge, data.total_unread);
            }
        } catch (_) {
        } finally {
            syncingThreads = false;
        }
    }

    document.querySelectorAll('.quick-reply-btn').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const input = document.getElementById('chat-input');
            if (!input) return;
            input.value = btn.dataset.text || '';
            input.dispatchEvent(new Event('input'));
            input.focus();
        });
    });

    @if ($activeThread)
    window.KenjiChat.init({
        messagesElId: 'chat-messages',
        formElId: 'chat-form',
        inputElId: 'chat-input',
        sendBtnElId: 'chat-send-btn',
        emptyElId: 'chat-empty',
        errorElId: 'chat-error',
        fileInputElId: 'chat-lampiran',
        filePreviewElId: 'chat-file-preview',
        charCounterElId: 'chat-char-counter',
        scrollBtnElId: 'chat-scroll-btn',
        plusBtnElId: 'chat-plus-btn',
        plusMenuElId: 'chat-plus-menu',
        initialMessages: @json($initialMessages),
        lastId: {{ (int) $lastId }},
        threadVersion: {{ (int) $threadVersion }},
        otherLastReadId: {{ (int) $otherLastReadId }},
        pollUrl: @json(route('admin.chat.messages', $activeThread)),
        sendUrl: @json(route('admin.chat.store', $activeThread)),
        intervalMs: 3000,
        onAfterSend: function () {
            syncThreads();
        },
        onAfterMutate: function () {
            syncThreads();
        },
        onPollData: function (data) {
            if ((Array.isArray(data.messages) && data.messages.length > 0) || (Array.isArray(data.updates) && data.updates.length > 0)) {
                syncThreads();
            }
        }
    });
    @endif

    setInterval(syncThreads, 5000);
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden) syncThreads();
    });
});
</script>
@endpush
