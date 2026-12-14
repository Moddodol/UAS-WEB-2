function formatRupiah(angka) {
    const nilai = Math.round(Number(angka) || 0);
    return 'Rp ' + nilai.toLocaleString('id-ID');
}

function initTransaksiKalkulator(containerSelector) {
    const root = document.querySelector(containerSelector);
    if (!root) return;

    const subtotal = parseFloat(root.dataset.subtotal || '0');
    const persenPajak = parseFloat(root.dataset.pajakPersen || '10');

    const inputDiskon = root.querySelector('[data-calc="diskon"]');
    const inputUangBayar = root.querySelector('[data-calc="uang-bayar"]');
    const selectMetode = root.querySelector('[data-calc="metode"]');
    const outPajak = root.querySelector('[data-calc-out="pajak"]');
    const outTotal = root.querySelector('[data-calc-out="total"]');
    const outKembalian = root.querySelector('[data-calc-out="kembalian"]');
    const hintBayar = root.querySelector('[data-calc-out="hint"]');
    const toggleBayarSekarang = root.querySelector('#bayarSekarangCheck');
    const boxPembayaran = root.querySelector('#boxPembayaranLangsung');

    function hitung() {
        const pajak = Math.round(subtotal * (persenPajak / 100));
        let diskon = Math.max(0, parseFloat(inputDiskon ? inputDiskon.value : '0') || 0);
        const sebelumDiskon = subtotal + pajak;
        if (diskon > sebelumDiskon) {
            diskon = sebelumDiskon;
        }
        const total = Math.max(0, Math.round(sebelumDiskon - diskon));

        if (outPajak) outPajak.textContent = formatRupiah(pajak);
        if (outTotal) outTotal.textContent = formatRupiah(total);

        const metode = selectMetode ? selectMetode.value : 'Tunai';
        if (metode === 'Non-Tunai' && inputUangBayar && (!inputUangBayar.value || parseFloat(inputUangBayar.value) === 0)) {
            inputUangBayar.value = total;
        }

        const uangBayar = Math.max(0, parseFloat(inputUangBayar ? inputUangBayar.value : '0') || 0);
        const kembalian = uangBayar - total;

        if (outKembalian) {
            if (kembalian >= 0) {
                outKembalian.textContent = formatRupiah(kembalian);
                outKembalian.classList.remove('text-danger');
                outKembalian.classList.add('text-success');
            } else {
                outKembalian.textContent = 'Kurang ' + formatRupiah(Math.abs(kembalian));
                outKembalian.classList.remove('text-success');
                outKembalian.classList.add('text-danger');
            }
        }

        if (hintBayar) {
            if (metode === 'Non-Tunai') {
                hintBayar.textContent = 'Untuk Non-Tunai (QRIS / Transfer / Debit), nominal bayar otomatis sesuai total atau isi manual.';
            } else {
                hintBayar.textContent = 'Masukkan jumlah uang tunai yang diterima dari pelanggan.';
            }
        }
    }

    if (inputDiskon) inputDiskon.addEventListener('input', hitung);
    if (inputUangBayar) inputUangBayar.addEventListener('input', hitung);
    if (selectMetode) {
        selectMetode.addEventListener('change', function () {
            if (this.value === 'Non-Tunai' && inputUangBayar) {
                const pajak = Math.round(subtotal * (persenPajak / 100));
                const diskon = Math.max(0, parseFloat(inputDiskon ? inputDiskon.value : '0') || 0);
                inputUangBayar.value = Math.max(0, Math.round(subtotal + pajak - diskon));
            }
            hitung();
        });
    }

    if (toggleBayarSekarang && boxPembayaran) {
        const syncToggle = () => {
            boxPembayaran.classList.toggle('d-none', !toggleBayarSekarang.checked);
            if (inputUangBayar) {
                inputUangBayar.required = toggleBayarSekarang.checked;
            }
        };
        toggleBayarSekarang.addEventListener('change', syncToggle);
        syncToggle();
    }

    root.querySelectorAll('[data-quick-cash]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!inputUangBayar) return;
            const pajak = Math.round(subtotal * (persenPajak / 100));
            const diskon = Math.max(0, parseFloat(inputDiskon ? inputDiskon.value : '0') || 0);
            const total = Math.max(0, Math.round(subtotal + pajak - diskon));
            const mode = this.dataset.quickCash;
            inputUangBayar.value = mode === 'exact' ? total : parseInt(mode, 10);
            hitung();
        });
    });

    hitung();
}

function initJenisPesananToggle() {
    const selectJenis = document.getElementById('jenisPesananSelect');
    const mejaInput = document.getElementById('nomorMejaInput');
    const mejaGroup = document.getElementById('nomorMejaGroup');
    if (!selectJenis || !mejaInput || !mejaGroup) return;

    function sync() {
        const isDineIn = selectJenis.value === 'dine_in';
        mejaInput.required = isDineIn;
        mejaGroup.style.opacity = isDineIn ? '1' : '0.7';
    }

    selectJenis.addEventListener('change', sync);
    sync();
}

function initImagePreview() {
    document.querySelectorAll('[data-preview-target]').forEach(function (input) {
        input.addEventListener('change', function () {
            const target = document.querySelector(this.dataset.previewTarget);
            if (!target) return;
            const file = this.files && this.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = function (e) {
                target.src = e.target.result;
                target.classList.remove('d-none');
            };
            reader.readAsDataURL(file);
        });
    });
}

document.addEventListener('DOMContentLoaded', function () {
    initTransaksiKalkulator('#kalkulatorTransaksi');
    initJenisPesananToggle();
    initImagePreview();
});
