(function (window, document) {
    'use strict';

    const SVG_NS = 'http://www.w3.org/2000/svg';

    function csrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function updateBadge(badgeEl, count) {
        if (!badgeEl) return;
        const num = Number(count || 0);
        badgeEl.textContent = num > 99 ? '99+' : String(num);
        badgeEl.classList.toggle('d-none', num <= 0);
    }

    function isSafeSameOriginUrl(url) {
        if (!url || typeof url !== 'string') return false;
        if (url.startsWith('/')) return true;
        try {
            const parsed = new URL(url, window.location.origin);
            return parsed.origin === window.location.origin;
        } catch (_) {
            return false;
        }
    }

    function appendMultilineText(container, text) {
        const lines = String(text || '').split(/\r?\n/);
        lines.forEach(function (line, idx) {
            container.appendChild(document.createTextNode(line));
            if (idx < lines.length - 1) {
                container.appendChild(document.createElement('br'));
            }
        });
    }

    function extractFirstError(data, fallback) {
        if (data && data.errors) {
            const first = Object.values(data.errors).flat()[0];
            if (first) return first;
        }
        return (data && data.message) || fallback;
    }

    function makeSvg(viewBox, width, height, pathD, fill, stroke) {
        const svg = document.createElementNS(SVG_NS, 'svg');
        svg.setAttribute('viewBox', viewBox);
        svg.setAttribute('width', String(width));
        svg.setAttribute('height', String(height));
        svg.setAttribute('aria-hidden', 'true');
        const path = document.createElementNS(SVG_NS, 'path');
        path.setAttribute('d', pathD);
        if (fill) path.setAttribute('fill', fill);
        if (stroke) {
            path.setAttribute('stroke', stroke);
            path.setAttribute('stroke-width', '2');
            path.setAttribute('stroke-linecap', 'round');
            path.setAttribute('stroke-linejoin', 'round');
        }
        svg.appendChild(path);
        return svg;
    }

    function createDoubleTickSvg() {
        return makeSvg(
            '0 0 16 11',
            16,
            11,
            'M11.071.653a.457.457 0 0 0-.304-.102.493.493 0 0 0-.381.178l-6.19 7.636-2.405-2.272a.463.463 0 0 0-.336-.146.47.47 0 0 0-.343.146l-.311.31a.445.445 0 0 0-.14.337c0 .136.047.25.14.343l2.996 2.996a.724.724 0 0 0 .501.203.697.697 0 0 0 .546-.266l6.646-8.417a.497.497 0 0 0 .108-.299.441.441 0 0 0-.19-.374l-.337-.273zm3.621 0a.457.457 0 0 0-.304-.102.493.493 0 0 0-.381.178l-6.19 7.636-1.2-1.134-.64.79 1.547 1.546a.724.724 0 0 0 .501.203.697.697 0 0 0 .546-.266l6.646-8.417a.497.497 0 0 0 .108-.299.441.441 0 0 0-.19-.374l-.443-.361z',
            'currentColor',
            null
        );
    }

    function createChevronSvg() {
        return makeSvg('0 0 18 18', 15, 15, 'M5 7l4 4 4-4', 'none', 'currentColor');
    }

    function createDeletedSvg() {
        return makeSvg(
            '0 0 16 16',
            14,
            14,
            'M8 1.5a6.5 6.5 0 1 0 0 13 6.5 6.5 0 0 0 0-13zm0 1.3a5.2 5.2 0 0 1 4.1 8.4L4.8 3.9A5.17 5.17 0 0 1 8 2.8zm0 10.4a5.2 5.2 0 0 1-4.1-8.4l7.3 7.3A5.17 5.17 0 0 1 8 13.2z',
            'currentColor',
            null
        );
    }

    function initKenjiChat(config) {
        const listEl = document.getElementById(config.messagesElId);
        const formEl = document.getElementById(config.formElId);
        const inputEl = document.getElementById(config.inputElId);
        const sendBtn = document.getElementById(config.sendBtnElId);
        const emptyEl = config.emptyElId ? document.getElementById(config.emptyElId) : null;
        const errorEl = config.errorElId ? document.getElementById(config.errorElId) : null;
        const fileInput = config.fileInputElId ? document.getElementById(config.fileInputElId) : null;
        const filePreview = config.filePreviewElId ? document.getElementById(config.filePreviewElId) : null;
        const bookingSelect = config.bookingSelectElId ? document.getElementById(config.bookingSelectElId) : null;
        const charCounter = config.charCounterElId ? document.getElementById(config.charCounterElId) : null;
        const scrollBtn = config.scrollBtnElId ? document.getElementById(config.scrollBtnElId) : null;
        const plusBtn = config.plusBtnElId ? document.getElementById(config.plusBtnElId) : null;
        const plusMenu = config.plusMenuElId ? document.getElementById(config.plusMenuElId) : null;
        const navBadge = document.getElementById('nav-chat-badge');

        if (!listEl) return;

        let lastId = Number(config.lastId || 0);
        let threadVersion = Number(config.threadVersion || 0);
        let otherLastReadId = Number(config.otherLastReadId || 0);
        let lastDateKey = '';
        let lastSenderRole = '';
        let sending = false;
        let polling = false;
        let activeEditId = null;
        const renderedIds = new Set();

        function closeAllMenus() {
            listEl.querySelectorAll('.chat-context-menu').forEach(function (m) { m.remove(); });
            listEl.querySelectorAll('.chat-menu-trigger[aria-expanded="true"]').forEach(function (b) {
                b.setAttribute('aria-expanded', 'false');
            });
            if (plusMenu && !plusMenu.classList.contains('d-none')) {
                plusMenu.classList.add('d-none');
                if (plusBtn) plusBtn.setAttribute('aria-expanded', 'false');
            }
        }

        document.addEventListener('click', function (e) {
            if (!e.target.closest('.chat-bubble') && !e.target.closest('.chat-context-menu') && !e.target.closest('.chat-plus-wrap')) {
                closeAllMenus();
            }
        });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                closeAllMenus();
            }
        });

        if (plusBtn && plusMenu) {
            plusBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                const isClosed = plusMenu.classList.contains('d-none');
                closeAllMenus();
                if (isClosed) {
                    plusMenu.classList.remove('d-none');
                    plusBtn.setAttribute('aria-expanded', 'true');
                }
            });
            plusMenu.addEventListener('click', function () {
                plusMenu.classList.add('d-none');
                plusBtn.setAttribute('aria-expanded', 'false');
            });
        }

        function isNearBottom() {
            return listEl.scrollHeight - listEl.scrollTop - listEl.clientHeight < 90;
        }

        function scrollToBottom(smooth) {
            listEl.scrollTo({
                top: listEl.scrollHeight,
                behavior: smooth ? 'smooth' : 'auto'
            });
            if (scrollBtn) scrollBtn.classList.add('d-none');
        }

        function autoResizeTextarea(ta) {
            if (!ta) return;
            ta.style.height = 'auto';
            ta.style.height = Math.min(ta.scrollHeight, 120) + 'px';
        }

        function showError(msg) {
            if (!errorEl) return;
            errorEl.textContent = msg;
            errorEl.classList.remove('d-none');
        }

        function hideError() {
            if (!errorEl) return;
            errorEl.textContent = '';
            errorEl.classList.add('d-none');
        }

        function applyReadReceipts(readUpToId) {
            otherLastReadId = Math.max(otherLastReadId, Number(readUpToId || 0));
            listEl.querySelectorAll('.chat-tick[data-msg-id]').forEach(function (el) {
                const msgId = Number(el.dataset.msgId || 0);
                if (msgId <= otherLastReadId) {
                    el.classList.add('read');
                    el.setAttribute('title', 'Dibaca');
                    el.setAttribute('aria-label', 'Dibaca');
                }
            });
        }

        function openDeleteModal(row, msg) {
            closeAllMenus();
            const backdrop = document.createElement('div');
            backdrop.className = 'chat-modal-backdrop';
            backdrop.setAttribute('role', 'dialog');
            backdrop.setAttribute('aria-modal', 'true');

            const card = document.createElement('div');
            card.className = 'chat-modal-card';

            const title = document.createElement('div');
            title.className = 'fw-bold fs-6 text-dark mb-2';
            title.textContent = 'Hapus pesan?';

            const desc = document.createElement('div');
            desc.className = 'small text-secondary mb-3';
            desc.textContent = 'Pesan akan dihapus untuk Anda dan lawan bicara di percakapan ini.';

            const actions = document.createElement('div');
            actions.className = 'd-flex justify-content-end gap-2';

            const cancelBtn = document.createElement('button');
            cancelBtn.type = 'button';
            cancelBtn.className = 'btn btn-sm btn-light rounded-pill px-3';
            cancelBtn.textContent = 'Batal';

            const confirmBtn = document.createElement('button');
            confirmBtn.type = 'button';
            confirmBtn.className = 'btn btn-sm btn-danger rounded-pill px-3';
            confirmBtn.textContent = 'Hapus pesan';

            function closeModal() {
                backdrop.remove();
            }

            cancelBtn.addEventListener('click', closeModal);
            backdrop.addEventListener('click', function (e) {
                if (e.target === backdrop) closeModal();
            });

            confirmBtn.addEventListener('click', async function () {
                if (!isSafeSameOriginUrl(msg.delete_url)) return;
                hideError();
                confirmBtn.disabled = true;
                cancelBtn.disabled = true;
                confirmBtn.textContent = 'Menghapus...';

                try {
                    const res = await fetch(msg.delete_url, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken(),
                            'X-Requested-With': 'XMLHttpRequest'
                        }
                    });
                    const data = await res.json().catch(function () { return {}; });
                    if (!res.ok) {
                        showError(extractFirstError(data, 'Gagal menghapus pesan.'));
                        closeModal();
                        return;
                    }
                    if (activeEditId === Number(msg.id)) {
                        activeEditId = null;
                    }
                    if (data.message) {
                        populateMessageRow(row, data.message);
                    }
                    const unreadValue = data.unread_count !== undefined ? data.unread_count : data.total_unread;
                    if (unreadValue !== undefined) {
                        updateBadge(navBadge, unreadValue);
                    }
                    if (typeof config.onAfterMutate === 'function') {
                        config.onAfterMutate(data);
                    }
                    closeModal();
                } catch (_) {
                    showError('Koneksi bermasalah saat menghapus pesan.');
                    closeModal();
                }
            });

            actions.appendChild(cancelBtn);
            actions.appendChild(confirmBtn);
            card.appendChild(title);
            card.appendChild(desc);
            card.appendChild(actions);
            backdrop.appendChild(card);
            document.body.appendChild(backdrop);
        }

        function openInlineEdit(row, msg) {
            closeAllMenus();
            const bubble = row.querySelector('.chat-bubble');
            if (!bubble) return;
            activeEditId = Number(msg.id);

            const form = document.createElement('form');
            form.className = 'chat-edit-form';

            const ta = document.createElement('textarea');
            ta.className = 'form-control form-control-sm';
            ta.rows = 2;
            ta.maxLength = 2000;
            ta.value = msg.isi || '';

            const actions = document.createElement('div');
            actions.className = 'd-flex justify-content-end gap-2 mt-2';

            const cancelBtn = document.createElement('button');
            cancelBtn.type = 'button';
            cancelBtn.className = 'btn btn-sm btn-light rounded-pill px-3';
            cancelBtn.textContent = 'Batal';
            cancelBtn.addEventListener('click', function () {
                activeEditId = null;
                populateMessageRow(row, msg);
            });

            const saveBtn = document.createElement('button');
            saveBtn.type = 'submit';
            saveBtn.className = 'btn btn-sm rounded-pill px-3 text-white';
            saveBtn.style.background = '#00a884';
            saveBtn.textContent = 'Simpan';

            actions.appendChild(cancelBtn);
            actions.appendChild(saveBtn);
            form.appendChild(ta);
            form.appendChild(actions);

            ta.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
                    e.preventDefault();
                    form.requestSubmit();
                } else if (e.key === 'Escape') {
                    e.preventDefault();
                    cancelBtn.click();
                }
            });

            form.addEventListener('submit', async function (e) {
                e.preventDefault();
                if (!isSafeSameOriginUrl(msg.edit_url)) return;

                const newText = ta.value.trim();
                if (!newText && !msg.lampiran) {
                    showError('Isi pesan tidak boleh kosong.');
                    return;
                }

                hideError();
                saveBtn.disabled = true;
                saveBtn.textContent = 'Menyimpan...';

                try {
                    const res = await fetch(msg.edit_url, {
                        method: 'PATCH',
                        headers: {
                            'Accept': 'application/json',
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken(),
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: JSON.stringify({ isi: ta.value })
                    });
                    const data = await res.json().catch(function () { return {}; });
                    if (!res.ok) {
                        showError(extractFirstError(data, 'Gagal mengubah pesan.'));
                        saveBtn.disabled = false;
                        saveBtn.textContent = 'Simpan';
                        return;
                    }
                    activeEditId = null;
                    if (data.message) {
                        populateMessageRow(row, data.message);
                    }
                    if (typeof config.onAfterMutate === 'function') {
                        config.onAfterMutate(data);
                    }
                } catch (_) {
                    showError('Koneksi bermasalah saat menyimpan editan.');
                    saveBtn.disabled = false;
                    saveBtn.textContent = 'Simpan';
                }
            });

            bubble.innerHTML = '';
            bubble.classList.remove('has-menu');
            bubble.appendChild(form);
            ta.focus();
            ta.setSelectionRange(ta.value.length, ta.value.length);
        }

        function openContextMenu(row, bubble, triggerBtn, msg) {
            const alreadyOpen = triggerBtn.getAttribute('aria-expanded') === 'true';
            closeAllMenus();
            if (alreadyOpen) return;

            const menu = document.createElement('div');
            menu.className = 'chat-context-menu';
            menu.setAttribute('role', 'menu');

            const btnRect = triggerBtn.getBoundingClientRect();
            const listRect = listEl.getBoundingClientRect();
            if (listRect.bottom - btnRect.bottom < 105) {
                menu.classList.add('open-up');
            }

            if (msg.can_edit && msg.edit_url) {
                const editItem = document.createElement('button');
                editItem.type = 'button';
                editItem.className = 'chat-context-item';
                editItem.appendChild(makeSvg('0 0 24 24', 15, 15, 'M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z', 'none', 'currentColor'));
                const txt = document.createElement('span');
                txt.textContent = 'Edit pesan';
                editItem.appendChild(txt);
                editItem.addEventListener('click', function (e) {
                    e.stopPropagation();
                    openInlineEdit(row, msg);
                });
                menu.appendChild(editItem);
            }

            if (msg.can_delete && msg.delete_url) {
                const delItem = document.createElement('button');
                delItem.type = 'button';
                delItem.className = 'chat-context-item danger';
                delItem.appendChild(makeSvg('0 0 24 24', 15, 15, 'M3 6h18M8 6V4h8v2m-9 0v14a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2V6', 'none', 'currentColor'));
                const txt = document.createElement('span');
                txt.textContent = 'Hapus pesan';
                delItem.appendChild(txt);
                delItem.addEventListener('click', function (e) {
                    e.stopPropagation();
                    openDeleteModal(row, msg);
                });
                menu.appendChild(delItem);
            }

            triggerBtn.setAttribute('aria-expanded', 'true');
            bubble.appendChild(menu);
        }

        function populateMessageRow(row, msg, hasTail) {
            const preserveTail = typeof hasTail === 'boolean' ? hasTail : row.classList.contains('has-tail');
            row.innerHTML = '';
            row.className = 'chat-row ' + (msg.is_mine ? 'mine' : 'theirs') + (preserveTail ? ' has-tail' : '');
            row.dataset.msgId = String(msg.id);

            const hasMenu = !msg.is_deleted && ((msg.can_edit && msg.edit_url) || (msg.can_delete && msg.delete_url));
            const bubble = document.createElement('div');
            bubble.className = 'chat-bubble' + (msg.is_deleted ? ' deleted' : '') + (hasMenu ? ' has-menu' : '');

            if (hasMenu) {
                const triggerBtn = document.createElement('button');
                triggerBtn.type = 'button';
                triggerBtn.className = 'chat-menu-trigger';
                triggerBtn.setAttribute('aria-label', 'Opsi pesan');
                triggerBtn.setAttribute('aria-expanded', 'false');
                triggerBtn.appendChild(createChevronSvg());
                triggerBtn.addEventListener('click', function (e) {
                    e.stopPropagation();
                    openContextMenu(row, bubble, triggerBtn, msg);
                });
                bubble.appendChild(triggerBtn);
            }

            if (!msg.is_mine && preserveTail && !msg.is_deleted) {
                const senderIn = document.createElement('div');
                senderIn.className = 'chat-sender-in';
                senderIn.textContent = msg.sender_role === 'admin'
                    ? 'Admin ' + (msg.sender_name || '')
                    : (msg.sender_name || 'Pelanggan');
                bubble.appendChild(senderIn);
            }

            if (msg.is_deleted) {
                const delWrap = document.createElement('span');
                delWrap.className = 'chat-deleted-inline';
                delWrap.appendChild(createDeletedSvg());
                const deletedText = document.createElement('span');
                deletedText.textContent = 'Pesan ini telah dihapus';
                delWrap.appendChild(deletedText);
                bubble.appendChild(delWrap);
            } else {
                if (msg.booking && msg.booking.kode) {
                    const card = document.createElement('a');
                    card.className = 'chat-booking-card';
                    card.href = isSafeSameOriginUrl(msg.booking.url) ? msg.booking.url : '#';

                    const top = document.createElement('div');
                    top.className = 'd-flex justify-content-between align-items-center gap-2 fw-bold';
                    const codeSpan = document.createElement('span');
                    codeSpan.textContent = 'Booking ' + msg.booking.kode;
                    const statusSpan = document.createElement('span');
                    statusSpan.className = 'badge bg-success';
                    statusSpan.textContent = msg.booking.status || '';
                    top.appendChild(codeSpan);
                    top.appendChild(statusSpan);

                    const sub = document.createElement('div');
                    sub.className = 'text-secondary mt-1';
                    sub.textContent = (msg.booking.lapangan || '') + ' • ' + (msg.booking.tanggal || '') + ' (' + (msg.booking.jam || '') + ')';

                    card.appendChild(top);
                    card.appendChild(sub);
                    bubble.appendChild(card);
                }

                if (msg.lampiran && isSafeSameOriginUrl(msg.lampiran.url)) {
                    if (msg.lampiran.is_image) {
                        const link = document.createElement('a');
                        link.href = msg.lampiran.url;
                        link.target = '_blank';
                        link.rel = 'noopener noreferrer';

                        const img = document.createElement('img');
                        img.src = msg.lampiran.url;
                        img.alt = msg.lampiran.nama || 'Lampiran gambar';
                        img.className = 'chat-attachment-img';
                        link.appendChild(img);
                        bubble.appendChild(link);
                    } else {
                        const fileLink = document.createElement('a');
                        fileLink.href = msg.lampiran.url;
                        fileLink.target = '_blank';
                        fileLink.rel = 'noopener noreferrer';
                        fileLink.className = 'chat-attachment-file';
                        fileLink.textContent = 'Lampiran: ' + (msg.lampiran.nama || 'Berkas');
                        bubble.appendChild(fileLink);
                    }
                }

                if (msg.isi) {
                    const textEl = document.createElement('span');
                    appendMultilineText(textEl, msg.isi);
                    bubble.appendChild(textEl);
                }
            }

            const meta = document.createElement('span');
            meta.className = 'chat-bubble-meta';

            if (msg.is_edited) {
                const editedEl = document.createElement('span');
                editedEl.textContent = 'Diedit';
                meta.appendChild(editedEl);
            }

            const timeEl = document.createElement('span');
            timeEl.textContent = msg.waktu || '';
            meta.appendChild(timeEl);

            if (msg.is_mine && !msg.is_deleted) {
                const isRead = Boolean(msg.dibaca) || Number(msg.id) <= otherLastReadId;
                const tick = document.createElement('span');
                tick.className = 'chat-tick' + (isRead ? ' read' : '');
                tick.dataset.msgId = String(msg.id);
                tick.setAttribute('title', isRead ? 'Dibaca' : 'Terkirim');
                tick.setAttribute('aria-label', isRead ? 'Dibaca' : 'Terkirim');
                tick.appendChild(createDoubleTickSvg());
                meta.appendChild(tick);
            }

            bubble.appendChild(meta);
            row.appendChild(bubble);
        }

        function updateMessageNode(msg) {
            const id = Number(msg.id);
            if (activeEditId === id && !msg.is_deleted) return;
            const existing = listEl.querySelector('.chat-row[data-msg-id="' + id + '"]');
            if (existing) {
                populateMessageRow(existing, msg);
            }
        }

        function appendMessages(messages, forceScroll) {
            if (!Array.isArray(messages) || messages.length === 0) return;

            const shouldScroll = forceScroll || isNearBottom();
            let added = false;

            messages.forEach(function (msg) {
                const id = Number(msg.id);
                if (renderedIds.has(id)) {
                    updateMessageNode(msg);
                    return;
                }
                renderedIds.add(id);

                if (emptyEl) emptyEl.classList.add('d-none');

                let newDateGroup = false;
                if (msg.tanggal_key && msg.tanggal_key !== lastDateKey) {
                    lastDateKey = msg.tanggal_key;
                    newDateGroup = true;
                    const div = document.createElement('div');
                    div.className = 'chat-date-divider';
                    const pill = document.createElement('span');
                    pill.textContent = msg.tanggal || msg.tanggal_key;
                    div.appendChild(pill);
                    listEl.appendChild(div);
                }

                const senderKey = msg.is_mine ? 'mine' : 'theirs';
                const hasTail = newDateGroup || senderKey !== lastSenderRole;
                lastSenderRole = senderKey;

                const row = document.createElement('div');
                populateMessageRow(row, msg, hasTail);
                listEl.appendChild(row);
                if (id > lastId) lastId = id;
                added = true;
            });

            if (added) {
                if (shouldScroll) {
                    scrollToBottom(false);
                } else if (scrollBtn) {
                    scrollBtn.classList.remove('d-none');
                }
            }
        }

        if (Array.isArray(config.initialMessages) && config.initialMessages.length > 0) {
            appendMessages(config.initialMessages, true);
        }
        applyReadReceipts(otherLastReadId);
        scrollToBottom(false);

        if (scrollBtn) {
            listEl.addEventListener('scroll', function () {
                if (isNearBottom()) {
                    scrollBtn.classList.add('d-none');
                }
            });
            scrollBtn.addEventListener('click', function () {
                scrollToBottom(true);
            });
        }

        function refreshFilePreview() {
            if (!fileInput || !filePreview) return;
            filePreview.innerHTML = '';
            if (!fileInput.files || fileInput.files.length === 0) {
                filePreview.classList.add('d-none');
                return;
            }
            const file = fileInput.files[0];
            filePreview.classList.remove('d-none');
            const label = document.createElement('span');
            label.className = 'small fw-semibold text-primary';
            label.textContent = 'Lampiran: ' + file.name;

            const clearBtn = document.createElement('button');
            clearBtn.type = 'button';
            clearBtn.className = 'btn btn-sm btn-outline-danger py-0 px-2';
            clearBtn.textContent = 'Batalkan';
            clearBtn.addEventListener('click', function () {
                fileInput.value = '';
                refreshFilePreview();
            });

            filePreview.appendChild(label);
            filePreview.appendChild(clearBtn);
        }

        if (fileInput) {
            fileInput.addEventListener('change', refreshFilePreview);
        }

        if (inputEl) {
            const syncInputUi = function () {
                autoResizeTextarea(inputEl);
                if (charCounter) {
                    const len = inputEl.value.length;
                    charCounter.textContent = String(len) + '/2000';
                    charCounter.classList.toggle('d-none', len < 1500);
                }
            };
            inputEl.addEventListener('input', syncInputUi);
            syncInputUi();
        }

        if (inputEl && formEl) {
            inputEl.addEventListener('keydown', function (e) {
                if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) {
                    e.preventDefault();
                    formEl.requestSubmit();
                }
            });
        }

        if (formEl && config.sendUrl) {
            formEl.addEventListener('submit', async function (e) {
                e.preventDefault();
                if (sending) return;

                const text = inputEl ? inputEl.value.trim() : '';
                const hasFile = fileInput && fileInput.files && fileInput.files.length > 0;
                if (!text && !hasFile) {
                    showError('Ketik pesan atau pilih lampiran terlebih dahulu.');
                    return;
                }

                hideError();
                sending = true;
                if (sendBtn) {
                    sendBtn.disabled = true;
                }

                try {
                    const body = new FormData(formEl);
                    const res = await fetch(config.sendUrl, {
                        method: 'POST',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrfToken(),
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: body
                    });

                    const data = await res.json().catch(function () { return {}; });
                    if (!res.ok) {
                        showError(extractFirstError(data, 'Gagal mengirim pesan. Coba lagi.'));
                        return;
                    }

                    if (data.message) {
                        appendMessages([data.message], true);
                    }
                    if (inputEl) {
                        inputEl.value = '';
                        inputEl.dispatchEvent(new Event('input'));
                        inputEl.focus();
                    }
                    if (fileInput) {
                        fileInput.value = '';
                        refreshFilePreview();
                    }
                    if (bookingSelect) {
                        bookingSelect.value = '';
                    }
                    if (typeof config.onAfterSend === 'function') {
                        config.onAfterSend(data);
                    }
                } catch (_) {
                    showError('Koneksi bermasalah. Periksa internet lalu coba lagi.');
                } finally {
                    sending = false;
                    if (sendBtn) {
                        sendBtn.disabled = false;
                    }
                }
            });
        }

        async function pollMessages() {
            if (!config.pollUrl || polling || document.hidden) return;
            polling = true;
            try {
                const separator = config.pollUrl.indexOf('?') === -1 ? '?' : '&';
                const url = config.pollUrl
                    + separator
                    + 'after_id=' + encodeURIComponent(lastId)
                    + '&thread_version=' + encodeURIComponent(threadVersion)
                    + '&mark_read=1';
                const res = await fetch(url, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                });
                if (!res.ok) return;
                const data = await res.json();
                if (Array.isArray(data.messages) && data.messages.length > 0) {
                    appendMessages(data.messages, false);
                }
                if (Array.isArray(data.updates) && data.updates.length > 0) {
                    data.updates.forEach(updateMessageNode);
                }
                if (data.thread_version !== undefined) {
                    threadVersion = Number(data.thread_version || 0);
                }
                if (data.other_last_read_id !== undefined) {
                    applyReadReceipts(data.other_last_read_id);
                }
                const unreadValue = data.unread_count !== undefined ? data.unread_count : data.total_unread;
                if (unreadValue !== undefined) {
                    updateBadge(navBadge, unreadValue);
                }
                if (typeof config.onPollData === 'function') {
                    config.onPollData(data);
                }
            } catch (_) {
                // Abaikan error sementara agar polling tetap berjalan pada siklus berikutnya.
            } finally {
                polling = false;
            }
        }

        const intervalMs = Number(config.intervalMs || 3000);
        if (config.pollUrl) {
            setInterval(pollMessages, intervalMs);
            document.addEventListener('visibilitychange', function () {
                if (!document.hidden) {
                    pollMessages();
                }
            });
        }

        return {
            pollNow: pollMessages,
            updateNavBadge: function (count) { updateBadge(navBadge, count); }
        };
    }

    window.KenjiChat = {
        init: initKenjiChat,
        updateBadge: updateBadge,
        isSafeSameOriginUrl: isSafeSameOriginUrl
    };
})(window, document);
