(function (window, document) {
    'use strict';

    window.initKenjiPaymentSelector = function (options) {
        const form = document.getElementById(options.formId);
        if (!form) return;

        const fieldMetode = options.fieldMetode || 'metode';
        const radios = form.querySelectorAll('input[name="' + fieldMetode + '"]');
        const panels = form.querySelectorAll('.panel-metode');
        const bankSelect = document.getElementById('kanal_bank');
        const ewalletSelect = document.getElementById('kanal_ewallet');
        const inputKanal = document.getElementById('input_kanal');
        const grupBukti = options.grupBuktiId ? document.getElementById(options.grupBuktiId) : null;
        const inputBukti = options.inputBuktiId ? document.getElementById(options.inputBuktiId) : null;
        const btnSubmit = options.submitBtnId ? document.getElementById(options.submitBtnId) : null;

        function updateMetode() {
            const selected = form.querySelector('input[name="' + fieldMetode + '"]:checked');
            if (!selected) {
                if (grupBukti) grupBukti.classList.add('d-none');
                if (inputBukti) inputBukti.required = false;
                if (btnSubmit) btnSubmit.disabled = true;
                return;
            }
            const metode = selected.value;

            panels.forEach(function (p) {
                p.classList.toggle('d-none', p.dataset.metode !== metode);
            });

            form.querySelectorAll('.info-kanal').forEach(function (el) {
                el.classList.add('d-none');
            });

            let tersedia = false;

            if (metode === 'transfer_bank' && bankSelect) {
                if (inputKanal) inputKanal.value = bankSelect.value;
                const target = form.querySelector('.info-kanal[data-kanal-group="transfer_bank"][data-kanal="' + bankSelect.value + '"]');
                if (target) {
                    target.classList.remove('d-none');
                    tersedia = target.dataset.tersedia === '1';
                }
            } else if (metode === 'ewallet' && ewalletSelect) {
                if (inputKanal) inputKanal.value = ewalletSelect.value;
                const target = form.querySelector('.info-kanal[data-kanal-group="ewallet"][data-kanal="' + ewalletSelect.value + '"]');
                if (target) {
                    target.classList.remove('d-none');
                    tersedia = target.dataset.tersedia === '1';
                }
            } else if (metode === 'qris') {
                if (inputKanal) inputKanal.value = 'qris';
                const panel = form.querySelector('.panel-metode[data-metode="qris"]');
                tersedia = panel ? panel.dataset.tersedia === '1' : false;
            } else {
                if (inputKanal) inputKanal.value = 'kasir';
                const panel = form.querySelector('.panel-metode[data-metode="tunai"]');
                tersedia = panel ? panel.dataset.tersedia === '1' : false;
            }

            const isTunai = metode === 'tunai';
            if (grupBukti) grupBukti.classList.toggle('d-none', isTunai);
            if (inputBukti) inputBukti.required = Boolean(options.requireProofForNonTunai) && !isTunai;
            if (btnSubmit) {
                btnSubmit.disabled = !tersedia;
                if (options.nonTunaiSubmitLabel && options.tunaiSubmitLabel) {
                    btnSubmit.textContent = isTunai ? options.tunaiSubmitLabel : options.nonTunaiSubmitLabel;
                }
            }
        }

        radios.forEach(function (r) { r.addEventListener('change', updateMetode); });
        if (bankSelect) bankSelect.addEventListener('change', updateMetode);
        if (ewalletSelect) ewalletSelect.addEventListener('change', updateMetode);

        form.querySelectorAll('.btn-salin').forEach(function (btn) {
            btn.addEventListener('click', function () {
                const teks = btn.dataset.salin;
                if (navigator.clipboard && teks) {
                    navigator.clipboard.writeText(teks).then(function () {
                        const asli = btn.textContent;
                        btn.textContent = 'Tersalin!';
                        setTimeout(function () { btn.textContent = asli; }, 1500);
                    });
                }
            });
        });

        updateMetode();
    };
})(window, document);
