@php
    $selectedDate = $selectedDate ?? now()->toDateString();
    $targetRoute = $targetRoute ?? route('jadwal.publik');
    $theme = $theme ?? 'dark';
    $calId = $calId ?? 'kenji-cal-'.uniqid();
@endphp

<div class="kenji-calendar {{ $theme === 'light' ? 'kenji-calendar-light' : '' }}"
     id="{{ $calId }}"
     data-selected="{{ $selectedDate }}"
     data-today="{{ now()->toDateString() }}"
     data-route="{{ $targetRoute }}">
    <div class="kenji-cal-header">
        <button type="button" class="kenji-cal-nav" data-dir="-1" aria-label="Bulan sebelumnya">&lsaquo;</button>
        <div class="kenji-cal-title"></div>
        <button type="button" class="kenji-cal-nav" data-dir="1" aria-label="Bulan berikutnya">&rsaquo;</button>
    </div>

    <div class="kenji-cal-weekdays">
        <span>Sen</span><span>Sel</span><span>Rab</span><span>Kam</span><span>Jum</span><span>Sab</span><span>Min</span>
    </div>

    <div class="kenji-cal-days"></div>

    <div class="kenji-cal-footer">
        <span class="small kenji-cal-selected-label"></span>
        <button type="button" class="btn btn-sm kenji-cal-today-btn">Hari Ini</button>
    </div>
</div>

@once
    @push('skrip')
    <script>
    (function () {
        const BULAN = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];

        function pad(n) { return n < 10 ? '0' + n : String(n); }
        function toIso(y, m, d) { return y + '-' + pad(m + 1) + '-' + pad(d); }

        document.querySelectorAll('.kenji-calendar').forEach(function (root) {
            const selectedStr = root.dataset.selected || root.dataset.today;
            const todayStr = root.dataset.today;
            const routeBase = root.dataset.route;
            const parts = selectedStr.split('-').map(Number);

            let viewYear = parts[0] || new Date().getFullYear();
            let viewMonth = (parts[1] ? parts[1] - 1 : new Date().getMonth());

            const titleEl = root.querySelector('.kenji-cal-title');
            const daysEl = root.querySelector('.kenji-cal-days');
            const labelEl = root.querySelector('.kenji-cal-selected-label');
            const todayBtn = root.querySelector('.kenji-cal-today-btn');

            function goToDate(iso) {
                const url = new URL(routeBase, window.location.origin);
                url.searchParams.set('tanggal', iso);
                window.location.href = url.toString();
            }

            function render() {
                titleEl.textContent = BULAN[viewMonth] + ' ' + viewYear;

                const selParts = selectedStr.split('-').map(Number);
                if (labelEl && selParts.length === 3) {
                    labelEl.textContent = 'Dipilih: ' + selParts[2] + ' ' + BULAN[selParts[1] - 1] + ' ' + selParts[0];
                }

                const firstDay = new Date(viewYear, viewMonth, 1);
                // Senin = 0 .. Minggu = 6
                const startOffset = (firstDay.getDay() + 6) % 7;
                const daysInMonth = new Date(viewYear, viewMonth + 1, 0).getDate();
                const prevMonthDays = new Date(viewYear, viewMonth, 0).getDate();

                daysEl.innerHTML = '';

                // Hari bulan sebelumnya
                for (let i = startOffset - 1; i >= 0; i--) {
                    const dayNum = prevMonthDays - i;
                    const prevDate = new Date(viewYear, viewMonth - 1, dayNum);
                    const iso = toIso(prevDate.getFullYear(), prevDate.getMonth(), prevDate.getDate());
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'kenji-cal-day muted';
                    btn.textContent = String(dayNum);
                    btn.addEventListener('click', function () { goToDate(iso); });
                    daysEl.appendChild(btn);
                }

                // Hari bulan aktif
                for (let d = 1; d <= daysInMonth; d++) {
                    const iso = toIso(viewYear, viewMonth, d);
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'kenji-cal-day';
                    if (iso === todayStr) btn.classList.add('is-today');
                    if (iso === selectedStr) btn.classList.add('is-selected');
                    btn.textContent = String(d);
                    btn.addEventListener('click', function () { goToDate(iso); });
                    daysEl.appendChild(btn);
                }

                // Lengkapi baris terakhir (kelipatan 7)
                const totalCells = startOffset + daysInMonth;
                const remainder = totalCells % 7;
                if (remainder !== 0) {
                    for (let nextD = 1; nextD <= 7 - remainder; nextD++) {
                        const nextDate = new Date(viewYear, viewMonth + 1, nextD);
                        const iso = toIso(nextDate.getFullYear(), nextDate.getMonth(), nextDate.getDate());
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'kenji-cal-day muted';
                        btn.textContent = String(nextD);
                        btn.addEventListener('click', function () { goToDate(iso); });
                        daysEl.appendChild(btn);
                    }
                }
            }

            root.querySelectorAll('.kenji-cal-nav').forEach(function (navBtn) {
                navBtn.addEventListener('click', function () {
                    const dir = Number(navBtn.dataset.dir || 0);
                    viewMonth += dir;
                    if (viewMonth < 0) { viewMonth = 11; viewYear--; }
                    if (viewMonth > 11) { viewMonth = 0; viewYear++; }
                    render();
                });
            });

            if (todayBtn) {
                todayBtn.addEventListener('click', function () {
                    goToDate(todayStr);
                });
            }

            render();
        });
    })();
    </script>
    @endpush
@endonce
