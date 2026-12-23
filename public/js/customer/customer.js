/* ==========================================================================
   WB Adventure - Customer Module Script
   Scope: resources/views/layouts/customer.blade.php & resources/views/customer/**
   Fitur:
   - Kalkulasi durasi sewa 24 jam penuh (timezone lokal WIB, bebas bug UTC)
   - Sinkronisasi keranjang AJAX (+ / - qty) dan pembaruan batas kembali real-time
   - Filter status & pencarian pada halaman Pesanan Saya
   - Helper detail booking (salin rekening, preview foto, modal edit/hapus bukti bayar)
   - Kalkulasi estimasi dan stepper unit pada halaman Edit Pesanan
   ========================================================================== */

document.addEventListener('DOMContentLoaded', function () {
    initCustomerBookingActions();
    initCustomerCartPage();
    initCustomerEditBookingPage();
    initCustomerDashboardFilters();
    initBookingDetailHelpers();
});

const WB_MONTH_SHORT = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

/**
 * Memformat objek Date menjadi string YYYY-MM-DD menggunakan zona waktu lokal (WIB),
 * menghindari pergeseran tanggal akibat konversi UTC.
 */
function formatLocalDate(dateObj) {
    const yyyy = dateObj.getFullYear();
    const mm = String(dateObj.getMonth() + 1).padStart(2, '0');
    const dd = String(dateObj.getDate()).padStart(2, '0');
    return `${yyyy}-${mm}-${dd}`;
}

/**
 * Memastikan input tanggal kembali minimal H+1 dari tanggal ambil secara lokal (tanpa UTC shift).
 */
function syncMinReturnDate(startEl, endEl) {
    if (!startEl || !endEl || !startEl.value) return;
    const parts = startEl.value.split('-').map(Number);
    if (parts.length !== 3) return;
    const nextDay = new Date(parts[0], parts[1] - 1, parts[2] + 1);
    const minReturn = formatLocalDate(nextDay);
    endEl.min = minReturn;
    if (endEl.value && endEl.value < minReturn) {
        endEl.value = minReturn;
    }
}

/**
 * Menghitung jumlah blok 24 jam penuh antara tanggal ambil & tanggal kembali dengan jam pengambilan yang sama.
 */
function calculate24HourBlocks(startDateStr, endDateStr, timeStr) {
    if (!startDateStr || !endDateStr) return { days: 1, deadline: null };
    const jam = timeStr || '09:00';
    const [sy, sm, sd] = startDateStr.split('-').map(Number);
    const [ey, em, ed] = endDateStr.split('-').map(Number);
    const [hh, ii] = jam.split(':').map(Number);

    const startDt = new Date(sy, sm - 1, sd, hh || 0, ii || 0, 0);
    const endDt = new Date(ey, em - 1, ed, hh || 0, ii || 0, 0);
    const diffHours = (endDt.getTime() - startDt.getTime()) / (1000 * 60 * 60);
    const days = Math.max(1, Math.ceil(diffHours / 24));
    const deadline = new Date(startDt.getTime() + days * 24 * 60 * 60 * 1000);

    return { days, deadline };
}

/**
 * Membentuk teks informasi batas waktu pengembalian 24 jam penuh.
 */
function formatDeadlineInfo(days, deadline) {
    if (!deadline || Number.isNaN(deadline.getTime())) {
        return 'Hitungan 1 hari = 24 jam penuh sejak jam pengambilan.';
    }
    const dd = String(deadline.getDate()).padStart(2, '0');
    const mon = WB_MONTH_SHORT[deadline.getMonth()];
    const yyyy = deadline.getFullYear();
    const hh = String(deadline.getHours()).padStart(2, '0');
    const ii = String(deadline.getMinutes()).padStart(2, '0');

    return `1 hari = 24 jam penuh. Durasi ${days} hari (${days * 24} jam) — batas kembali: ${dd} ${mon} ${yyyy} pukul ${hh}:${ii} WIB.`;
}

/**
 * Mengatur modal pembatalan pesanan (Belum Bayar) dan pengajuan batal (Menunggu Cek Kasir / Siap Diambil).
 */
function initCustomerBookingActions() {
    const cancelModal = document.getElementById('cancelPendingModal');
    if (cancelModal) {
        cancelModal.addEventListener('show.bs.modal', function (event) {
            const trigger = event.relatedTarget;
            if (!trigger) return;

            const form = document.getElementById('cancelPendingForm');
            const codeEl = document.getElementById('cancelPendingCode');

            if (form && trigger.dataset.action) {
                form.setAttribute('action', trigger.dataset.action);
            }
            if (codeEl && trigger.dataset.code) {
                codeEl.textContent = trigger.dataset.code;
            }
        });
    }

    const requestModal = document.getElementById('requestCancelModal');
    if (requestModal) {
        const form = document.getElementById('requestCancelForm');
        const codeEl = document.getElementById('requestCancelCode');
        const reasonInput = document.getElementById('requestCancelReason');
        const waBtn = document.getElementById('requestCancelWaBtn');
        let activeWaBase = '';
        let activeCode = '';

        function updateWaHref() {
            if (!waBtn || !activeWaBase) return;
            const reason = reasonInput ? reasonInput.value.trim() : '';
            const message =
                'Halo Admin/Kasir WB Adventure, saya ingin mengajukan pembatalan pesanan.\n' +
                'Kode Booking: ' + activeCode +
                (reason ? '\nAlasan: ' + reason : '');
            waBtn.setAttribute('href', activeWaBase + '?text=' + encodeURIComponent(message));
        }

        requestModal.addEventListener('show.bs.modal', function (event) {
            const trigger = event.relatedTarget;
            if (!trigger) return;

            activeCode = trigger.dataset.code || '';
            activeWaBase = trigger.dataset.waBase || 'https://wa.me/6282151986621';

            if (form && trigger.dataset.action) {
                form.setAttribute('action', trigger.dataset.action);
            }
            if (codeEl) {
                codeEl.textContent = activeCode;
            }
            if (reasonInput) {
                reasonInput.value = '';
            }
            updateWaHref();
        });

        if (reasonInput) {
            reasonInput.addEventListener('input', updateWaHref);
        }
    }
}

/**
 * Mengatur kalkulasi durasi 24 jam penuh, subtotal item, dan sinkronisasi qty di halaman /booking.
 */
function initCustomerCartPage() {
    const container = document.getElementById('cart-page-container');
    if (!container) return;

    const syncUrl = container.dataset.syncUrl || '';
    const csrfToken = container.dataset.csrfToken || '';
    const tglSewaEl = document.getElementById('tgl_sewa');
    const tglKembaliEl = document.getElementById('tgl_kembali');
    const jamSewaEl = document.getElementById('jam_sewa');
    const infoBatasEl = document.getElementById('info-batas-kembali');
    const totalEl = document.getElementById('total-harga');
    const labelDurasi = document.getElementById('label-durasi');
    const barisItems = document.querySelectorAll('.baris-keranjang');
    const stockAlert = document.getElementById('cart-stock-alert');
    let stockAlertTimer = null;

    function showCartStockAlert(message) {
        if (!stockAlert) return;
        const textEl = stockAlert.querySelector('.stock-alert-text');
        if (textEl) textEl.textContent = message;
        stockAlert.classList.remove('d-none');
        if (stockAlertTimer) clearTimeout(stockAlertTimer);
        stockAlertTimer = setTimeout(() => stockAlert.classList.add('d-none'), 4000);
    }

    function hitungKeranjang() {
        syncMinReturnDate(tglSewaEl, tglKembaliEl);

        let durasi = 1;
        if (tglSewaEl && tglKembaliEl && tglSewaEl.value && tglKembaliEl.value) {
            const jamAmbil = (jamSewaEl && jamSewaEl.value) ? jamSewaEl.value : '09:00';
            const calc = calculate24HourBlocks(tglSewaEl.value, tglKembaliEl.value, jamAmbil);
            durasi = calc.days;
            if (infoBatasEl) {
                infoBatasEl.textContent = formatDeadlineInfo(calc.days, calc.deadline);
            }
        }

        if (labelDurasi) {
            labelDurasi.textContent = `${durasi} hari (${durasi * 24} jam)`;
        }

        let grandTotal = 0;

        barisItems.forEach((baris) => {
            if (baris.classList.contains('d-none')) return;
            const harga = parseInt(baris.dataset.harga, 10) || 0;
            const tipe = (baris.dataset.tipe || 'sewa').toLowerCase();
            const qty = Math.max(1, parseInt(baris.dataset.qty, 10) || 1);

            const subtotal = tipe === 'sewa' ? harga * qty * durasi : harga * qty;
            baris.querySelector('.subtotal-baris').textContent = 'Rp' + subtotal.toLocaleString('id-ID');
            grandTotal += subtotal;
        });

        if (totalEl) {
            totalEl.textContent = 'Rp' + grandTotal.toLocaleString('id-ID');
        }
    }

    async function syncQty(baris, newQty) {
        const parsedStok = parseInt(baris.dataset.stok, 10);
        const stok = Number.isNaN(parsedStok) ? 0 : parsedStok;
        const currentQty = parseInt(baris.dataset.qty, 10) || 1;
        const alat = baris.dataset.alat || 'Produk';

        if (newQty > stok) {
            showCartStockAlert(
                stok > 0
                    ? `Stok ${alat} hanya tersedia ${stok} unit.`
                    : `Stok ${alat} saat ini sedang habis.`
            );
            return;
        }

        const qty = Math.max(0, Math.min(stok, newQty));
        baris.dataset.qty = qty;
        baris.querySelector('.qty-value').textContent = qty;

        if (qty === 0) {
            baris.classList.add('d-none');
        }

        hitungKeranjang();

        if (!syncUrl) return;

        const res = await fetch(syncUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                Accept: 'application/json',
            },
            body: JSON.stringify({
                key: baris.dataset.key,
                alat: alat,
                harga: parseInt(baris.dataset.harga, 10),
                tipe: baris.dataset.tipe,
                foto: baris.dataset.foto,
                qty: qty,
            }),
        });

        const data = await res.json().catch(() => ({}));
        if (!res.ok) {
            const revertQty = typeof data.available_stock === 'number'
                ? Math.min(currentQty, data.available_stock)
                : currentQty;
            baris.dataset.qty = revertQty;
            baris.querySelector('.qty-value').textContent = revertQty;
            baris.classList.toggle('d-none', revertQty === 0);
            hitungKeranjang();
            if (data.message) {
                showCartStockAlert(data.message);
            }
        }
    }

    barisItems.forEach((baris) => {
        baris.querySelector('.btn-qty-plus').addEventListener('click', () => {
            syncQty(baris, (parseInt(baris.dataset.qty, 10) || 1) + 1);
        });
        baris.querySelector('.btn-qty-minus').addEventListener('click', () => {
            syncQty(baris, (parseInt(baris.dataset.qty, 10) || 1) - 1);
        });
    });

    if (tglSewaEl) tglSewaEl.addEventListener('change', hitungKeranjang);
    if (tglKembaliEl) tglKembaliEl.addEventListener('change', hitungKeranjang);
    if (jamSewaEl) {
        jamSewaEl.addEventListener('change', hitungKeranjang);
        jamSewaEl.addEventListener('input', hitungKeranjang);
    }

    hitungKeranjang();
}

/**
 * Mengatur filter status dan pencarian pada halaman Pesanan Saya (/dashboard).
 */
function initCustomerDashboardFilters() {
    const filterContainer = document.getElementById('booking-status-filters');
    const searchInput = document.getElementById('booking-search-input');
    const rows = document.querySelectorAll('.booking-history-row');
    const emptyRow = document.getElementById('booking-empty-filter-row');

    if (!filterContainer && !searchInput) return;
    if (!rows.length) return;

    let activeStatus = 'all';

    function applyBookingFilter() {
        const keyword = (searchInput ? searchInput.value : '').trim().toLowerCase();
        let visibleCount = 0;

        rows.forEach((row) => {
            const group = row.dataset.statusGroup || '';
            const text = row.dataset.search || '';
            const statusMatch = activeStatus === 'all' || group === activeStatus;
            const searchMatch = keyword === '' || text.includes(keyword);
            const show = statusMatch && searchMatch;

            row.classList.toggle('d-none', !show);
            if (show) visibleCount++;
        });

        if (emptyRow) {
            emptyRow.classList.toggle('d-none', visibleCount > 0);
        }
    }

    if (filterContainer) {
        const buttons = filterContainer.querySelectorAll('.btn-booking-filter');
        buttons.forEach((btn) => {
            btn.addEventListener('click', function () {
                activeStatus = this.dataset.status || 'all';
                buttons.forEach((b) => b.classList.toggle('active', b === this));
                applyBookingFilter();
            });
        });
    }

    if (searchInput) {
        searchInput.addEventListener('input', applyBookingFilter);
    }
}

/**
 * Mengatur tombol salin rekening, pratinjau foto bukti transfer, dan modal edit/hapus bukti bayar.
 */
function initBookingDetailHelpers() {
    document.querySelectorAll('.btn-copy-text').forEach((btn) => {
        btn.addEventListener('click', async function () {
            const text = this.dataset.copyText || '';
            if (!text) return;

            const labelEl = this.querySelector('.copy-label');
            const originalText = labelEl ? labelEl.textContent : '';

            try {
                await navigator.clipboard.writeText(text);
                if (labelEl) {
                    labelEl.textContent = 'Tersalin!';
                    setTimeout(() => {
                        labelEl.textContent = originalText;
                    }, 1800);
                }
            } catch (e) {
                // Fallback senyap jika clipboard dibatasi browser
            }
        });
    });

    const proofInput = document.getElementById('paymentProofInput');
    const previewWrap = document.getElementById('paymentProofPreviewWrap');
    const previewImg = document.getElementById('paymentProofPreview');

    if (proofInput && previewWrap && previewImg) {
        proofInput.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (!file || !file.type.startsWith('image/')) {
                previewWrap.classList.add('d-none');
                previewImg.removeAttribute('src');
                return;
            }

            const reader = new FileReader();
            reader.onload = function (ev) {
                previewImg.setAttribute('src', ev.target.result);
                previewWrap.classList.remove('d-none');
            };
            reader.readAsDataURL(file);
        });
    }

    const editPayModal = document.getElementById('editPaymentModal');
    if (editPayModal) {
        editPayModal.addEventListener('show.bs.modal', function (event) {
            const trigger = event.relatedTarget;
            if (!trigger) return;

            const form = document.getElementById('editPaymentForm');
            const amountInput = document.getElementById('editPaymentAmount');
            const noteInput = document.getElementById('editPaymentNote');

            if (form && trigger.dataset.action) {
                form.setAttribute('action', trigger.dataset.action);
            }
            if (amountInput) {
                amountInput.value = trigger.dataset.amount || '';
                if (trigger.dataset.max) {
                    amountInput.setAttribute('max', trigger.dataset.max);
                }
            }
            if (noteInput) {
                noteInput.value = trigger.dataset.note || '';
            }
        });
    }

    const proofLightboxModal = document.getElementById('customerProofLightboxModal');
    if (proofLightboxModal) {
        proofLightboxModal.addEventListener('show.bs.modal', function (event) {
            const trigger = event.relatedTarget;
            const img = document.getElementById('customerProofLightboxImg');
            if (img && trigger && trigger.dataset.proofSrc) {
                img.setAttribute('src', trigger.dataset.proofSrc);
            }
        });
    }

    const deletePayModal = document.getElementById('deletePaymentModal');
    if (deletePayModal) {
        deletePayModal.addEventListener('show.bs.modal', function (event) {
            const trigger = event.relatedTarget;
            if (!trigger) return;

            const form = document.getElementById('deletePaymentForm');
            const amountEl = document.getElementById('deletePaymentAmount');

            if (form && trigger.dataset.action) {
                form.setAttribute('action', trigger.dataset.action);
            }
            if (amountEl) {
                amountEl.textContent = trigger.dataset.amount || '-';
            }
        });
    }
}

/**
 * Mengatur kalkulasi durasi 24 jam, stepper qty, dan estimasi total pada halaman Edit Pesanan (/booking/{id}/edit).
 */
function initCustomerEditBookingPage() {
    const editForm = document.getElementById('customerEditBookingForm');
    if (!editForm) return;

    const startInput = editForm.querySelector('input[name="tanggal_sewa"]');
    const endInput = editForm.querySelector('input[name="tanggal_kembali"]');
    const jamInput = document.getElementById('editJamSewa');
    const infoBatasEl = document.getElementById('edit-info-batas-kembali');
    const qtyInputs = editForm.querySelectorAll('.edit-booking-qty');
    const daysEl = document.getElementById('editSummaryDays');
    const totalEl = document.getElementById('editSummaryTotal');
    const dpEl = document.getElementById('editSummaryMinDp');
    const dpPercent = Number(editForm.dataset.dpPercent || 50);

    function formatRupiah(angka) {
        return 'Rp' + Number(angka || 0).toLocaleString('id-ID');
    }

    function recalcEditSummary() {
        syncMinReturnDate(startInput, endInput);

        let days = 1;
        if (startInput && endInput && startInput.value && endInput.value) {
            const jam = (jamInput && jamInput.value) ? jamInput.value : '09:00';
            const calc = calculate24HourBlocks(startInput.value, endInput.value, jam);
            days = calc.days;
            if (infoBatasEl) {
                infoBatasEl.textContent = formatDeadlineInfo(calc.days, calc.deadline);
            }
        }

        let rentalDailyTotal = 0;
        let saleTotal = 0;

        qtyInputs.forEach((input) => {
            const qty = Math.max(0, parseInt(input.value || '0', 10));
            const price = Number(input.dataset.price || 0);
            const itemType = (input.dataset.type || 'sewa').toLowerCase();
            const card = input.closest('.edit-item-card');

            if (card) {
                card.classList.toggle('is-selected', qty > 0);
            }

            if (itemType === 'jual') {
                saleTotal += qty * price;
            } else {
                rentalDailyTotal += qty * price;
            }
        });

        const total = (rentalDailyTotal * days) + saleTotal;
        const minDp = Math.ceil((total * dpPercent) / 100);

        if (daysEl) daysEl.textContent = `${days} hari (${days * 24} jam)`;
        if (totalEl) totalEl.textContent = formatRupiah(total);
        if (dpEl) dpEl.textContent = formatRupiah(minDp);
    }

    // Stepper tombol - dan + pada setiap kartu item
    editForm.querySelectorAll('.edit-item-card').forEach((card) => {
        const input = card.querySelector('.edit-booking-qty');
        const minusBtn = card.querySelector('.btn-edit-qty-minus');
        const plusBtn = card.querySelector('.btn-edit-qty-plus');
        if (!input) return;

        const maxStock = parseInt(input.getAttribute('max') || '20', 10);

        if (minusBtn) {
            minusBtn.addEventListener('click', () => {
                const next = Math.max(0, (parseInt(input.value || '0', 10) || 0) - 1);
                input.value = next;
                recalcEditSummary();
            });
        }
        if (plusBtn) {
            plusBtn.addEventListener('click', () => {
                const next = Math.min(maxStock, (parseInt(input.value || '0', 10) || 0) + 1);
                input.value = next;
                recalcEditSummary();
            });
        }
    });

    if (startInput) startInput.addEventListener('change', recalcEditSummary);
    if (endInput) endInput.addEventListener('change', recalcEditSummary);
    if (jamInput) {
        jamInput.addEventListener('change', recalcEditSummary);
        jamInput.addEventListener('input', recalcEditSummary);
    }
    qtyInputs.forEach((input) => input.addEventListener('input', recalcEditSummary));

    recalcEditSummary();
}
