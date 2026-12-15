/* ==========================================================================
   WB Adventure - Public Module Script
   Scope: resources/views/layouts/public.blade.php & resources/views/public/**
   ========================================================================== */

document.addEventListener('DOMContentLoaded', function () {
    initPublicNavbarScroll();
    initAuthPasswordToggle();
    initHomeCatalog();
    initCustomerBookingActions();
    initCustomerCartPage();
    initCustomerEditBookingPage();
    initCustomerDashboardFilters();
    initBookingDetailHelpers();
});

/**
 * Mengatur tombol lihat/sembunyikan password pada halaman login dan register.
 */
function initAuthPasswordToggle() {
    document.querySelectorAll('.btn-toggle-password').forEach((btn) => {
        btn.addEventListener('click', function () {
            const inputGroup = this.closest('.input-group');
            const input = inputGroup ? inputGroup.querySelector('input[type="password"], input[type="text"]') : null;
            const icon = this.querySelector('i');
            if (!input) return;

            const isPassword = input.type === 'password';
            input.type = isPassword ? 'text' : 'password';

            if (icon) {
                icon.classList.toggle('bi-eye', !isPassword);
                icon.classList.toggle('bi-eye-slash', isPassword);
            }
        });
    });
}

/**
 * Mengatur smooth scroll ke section dan menutup menu navbar mobile otomatis.
 */
function initPublicNavbarScroll() {
    const navbar = document.querySelector('.navbar-wb');
    const navCollapse = document.getElementById('navMenu');

    function syncNavbarHeight() {
        if (!navbar) return 0;
        const height = Math.round(navbar.getBoundingClientRect().height);
        document.documentElement.style.setProperty('--navbar-height', `${height}px`);
        return height;
    }

    syncNavbarHeight();
    window.addEventListener('resize', syncNavbarHeight);

    function scrollToSection(hash, smooth = true) {
        if (!hash || hash === '#') return false;
        const target = document.querySelector(hash);
        if (!target) return false;

        const doScroll = () => {
            const navHeight = syncNavbarHeight();
            const targetTop = hash === '#beranda'
                ? 0
                : Math.round(target.getBoundingClientRect().top + window.scrollY - navHeight);

            window.scrollTo({
                top: Math.max(0, targetTop),
                behavior: smooth ? 'smooth' : 'auto',
            });
        };

        if (navCollapse && navCollapse.classList.contains('show') && typeof bootstrap !== 'undefined') {
            bootstrap.Collapse.getOrCreateInstance(navCollapse).hide();
            setTimeout(doScroll, 220);
        } else {
            doScroll();
        }
        return true;
    }

    document.querySelectorAll('a[href^="#"], a[href*="/#"]').forEach((link) => {
        link.addEventListener('click', function (e) {
            const url = new URL(this.href, window.location.origin);
            if (url.pathname === window.location.pathname && url.hash) {
                if (scrollToSection(url.hash, true)) {
                    e.preventDefault();
                    history.pushState(null, '', url.hash);
                }
            }
        });
    });

    if (window.location.hash) {
        setTimeout(() => scrollToSection(window.location.hash, false), 100);
    }

    // Shadow halus saat scroll & highlight menu navbar aktif (scroll-spy)
    const navLinks = Array.from(document.querySelectorAll('.navbar-wb .nav-link[data-nav-section]'));
    const observedSections = navLinks
        .map((link) => {
            const id = link.getAttribute('data-nav-section');
            const el = id ? document.getElementById(id) : null;
            return el ? { id, el, link } : null;
        })
        .filter(Boolean);

    function updateNavbarState() {
        if (navbar) {
            navbar.classList.toggle('is-scrolled', window.scrollY > 12);
        }

        if (!observedSections.length) return;

        const navHeight = syncNavbarHeight();
        const scrollMarker = window.scrollY + navHeight + 80;
        let currentId = observedSections[0].id;

        observedSections.forEach(({ id, el }) => {
            if (el.offsetTop <= scrollMarker) {
                currentId = id;
            }
        });

        // Jika sudah mencapai paling bawah halaman, aktifkan section terakhir (Kontak)
        if (window.innerHeight + window.scrollY >= document.documentElement.scrollHeight - 24) {
            currentId = observedSections[observedSections.length - 1].id;
        }

        navLinks.forEach((link) => {
            link.classList.toggle('active', link.getAttribute('data-nav-section') === currentId);
        });
    }

    updateNavbarState();
    window.addEventListener('scroll', updateNavbarState, { passive: true });
}

/**
 * Mengatur filter kategori katalog dan kontrol keranjang AJAX [ - ] qty [ + ].
 */
function initHomeCatalog() {
    const katalogSection = document.getElementById('katalog');
    if (!katalogSection) return;

    const isLoggedIn = katalogSection.dataset.loggedIn === '1';
    const limitGuest = 8;

    const filterButtons = document.querySelectorAll('#filter-katalog .btn-filter');
    const categoryLinks = document.querySelectorAll('.pilih-kategori');
    const items = document.querySelectorAll('.item-katalog');
    const emptyState = document.getElementById('katalog-empty-state');
    const resetEmptyBtn = document.getElementById('katalog-reset-filter');

    function applyFilter(kategori) {
        let tampil = 0;

        items.forEach((item) => {
            const itemKat = item.getAttribute('data-kategori');
            const cocok = kategori === 'all' || itemKat === kategori;

            if (cocok) {
                if (kategori === 'all' && !isLoggedIn && tampil >= limitGuest) {
                    item.classList.add('d-none');
                } else {
                    item.classList.remove('d-none');
                    tampil++;
                }
            } else {
                item.classList.add('d-none');
            }
        });

        filterButtons.forEach((btn) => {
            btn.classList.toggle('active', btn.getAttribute('data-filter') === kategori);
        });

        if (emptyState) {
            emptyState.classList.toggle('d-none', tampil > 0);
        }
    }

    if (resetEmptyBtn) {
        resetEmptyBtn.addEventListener('click', function () {
            applyFilter('all');
        });
    }

    filterButtons.forEach((btn) => {
        btn.addEventListener('click', function () {
            applyFilter(this.getAttribute('data-filter'));
        });
    });

    categoryLinks.forEach((link) => {
        link.addEventListener('click', function () {
            applyFilter(this.getAttribute('data-target'));
        });
    });

    if (items.length) {
        applyFilter('all');
    }

    // --- AJAX Keranjang [ - ] qty [ + ] tanpa reload ---
    const syncUrl = katalogSection.dataset.syncUrl || '';
    const csrfToken = katalogSection.dataset.csrfToken || '';
    const cartControls = document.querySelectorAll('.cart-control');

    if (!syncUrl || !cartControls.length) return;

    const floatBar = document.getElementById('floating-cart-bar');
    const floatCount = document.getElementById('float-cart-count');
    const floatTotal = document.getElementById('float-cart-total');
    const headerCount = document.getElementById('header-cart-count');

    async function updateCart(control, newQty) {
        const stok = parseInt(control.dataset.stok, 10) || 20;
        const qty = Math.max(0, Math.min(stok, newQty));

        control.dataset.qty = qty;
        control.querySelector('.qty-display').textContent = qty;
        control.querySelector('.btn-add-first').classList.toggle('d-none', qty > 0);
        control.querySelector('.qty-stepper').classList.toggle('d-none', qty === 0);

        const res = await fetch(syncUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                Accept: 'application/json',
            },
            body: JSON.stringify({
                key: control.dataset.key,
                alat: control.dataset.alat,
                harga: parseInt(control.dataset.harga, 10),
                tipe: control.dataset.tipe,
                foto: control.dataset.foto,
                qty: qty,
            }),
        });

        if (res.ok) {
            const data = await res.json();
            if (headerCount) headerCount.textContent = data.total_item;
            if (floatCount) floatCount.textContent = data.total_item;
            if (floatTotal) floatTotal.textContent = 'Rp ' + data.total_harga.toLocaleString('id-ID');
            if (floatBar) floatBar.classList.toggle('d-none', data.total_item === 0);
        }
    }

    cartControls.forEach((control) => {
        control.querySelector('.btn-add-first').addEventListener('click', () => {
            updateCart(control, 1);
        });
        control.querySelector('.btn-plus').addEventListener('click', () => {
            updateCart(control, (parseInt(control.dataset.qty, 10) || 0) + 1);
        });
        control.querySelector('.btn-minus').addEventListener('click', () => {
            updateCart(control, (parseInt(control.dataset.qty, 10) || 0) - 1);
        });
    });
}

/**
 * Mengatur modal pembatalan pesanan (pending) dan pengajuan batal / kontak Admin (confirmed).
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
                'Halo Admin/Kasir WB Adventure, saya ingin mengajukan pembatalan & refund pesanan.\n' +
                'Kode Booking: ' + activeCode +
                (reason ? '\nAlasan: ' + reason : '');
            waBtn.setAttribute('href', activeWaBase + '?text=' + encodeURIComponent(message));
        }

        requestModal.addEventListener('show.bs.modal', function (event) {
            const trigger = event.relatedTarget;
            if (!trigger) return;

            activeCode = trigger.dataset.code || '';
            activeWaBase = trigger.dataset.waBase || 'https://wa.me/6281234567890';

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
 * Mengatur kalkulasi durasi berbasis blok 24 jam penuh, subtotal item (sewa vs beli putus),
 * pembaruan batas waktu pengembalian secara real-time, serta sinkronisasi qty keranjang.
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

    const namaBulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    /**
     * Memastikan tanggal kembali minimal H+1 dari tanggal ambil agar durasi minimal 1 blok 24 jam.
     */
    function sinkronBatasTanggal() {
        if (!tglSewaEl || !tglKembaliEl || !tglSewaEl.value) return;
        const ambil = new Date(tglSewaEl.value + 'T00:00:00');
        ambil.setDate(ambil.getDate() + 1);
        const yyyy = ambil.getFullYear();
        const mm = String(ambil.getMonth() + 1).padStart(2, '0');
        const dd = String(ambil.getDate()).padStart(2, '0');
        const minKembali = `${yyyy}-${mm}-${dd}`;
        tglKembaliEl.min = minKembali;
        if (tglKembaliEl.value < minKembali) {
            tglKembaliEl.value = minKembali;
        }
    }

    /**
     * Menghitung durasi sewa per blok 24 jam penuh, info batas kembali, dan subtotal keranjang.
     */
    function hitungKeranjang() {
        sinkronBatasTanggal();

        let durasi = 1;
        const jamAmbil = (jamSewaEl && jamSewaEl.value) ? jamSewaEl.value : '09:00';

        if (tglSewaEl && tglKembaliEl && tglSewaEl.value && tglKembaliEl.value) {
            const startDt = new Date(`${tglSewaEl.value}T${jamAmbil}:00`);
            const endDt = new Date(`${tglKembaliEl.value}T${jamAmbil}:00`);
            const selisihJam = (endDt - startDt) / (1000 * 60 * 60);
            durasi = Math.max(1, Math.ceil(selisihJam / 24));

            if (infoBatasEl && !Number.isNaN(startDt.getTime())) {
                const batasKembali = new Date(startDt.getTime() + durasi * 24 * 60 * 60 * 1000);
                const tglText = `${String(batasKembali.getDate()).padStart(2, '0')} ${namaBulan[batasKembali.getMonth()]} ${batasKembali.getFullYear()}`;
                const jamText = `${String(batasKembali.getHours()).padStart(2, '0')}:${String(batasKembali.getMinutes()).padStart(2, '0')}`;
                infoBatasEl.textContent = `Hitungan 1 hari = 24 jam penuh. Durasi ${durasi} hari (${durasi * 24} jam) — batas kembali: ${tglText} pukul ${jamText} WIB.`;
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

            // Item sewa dikali durasi hari (24 jam/hari), item beli putus dibayar sekali
            const subtotal = tipe === 'sewa' ? harga * qty * durasi : harga * qty;
            baris.querySelector('.subtotal-baris').textContent = 'Rp ' + subtotal.toLocaleString('id-ID');
            grandTotal += subtotal;
        });

        if (totalEl) {
            totalEl.textContent = 'Rp ' + grandTotal.toLocaleString('id-ID');
        }
    }

    async function syncQty(baris, newQty) {
        const qty = Math.max(0, Math.min(20, newQty));
        baris.dataset.qty = qty;
        baris.querySelector('.qty-value').textContent = qty;

        if (qty === 0) {
            baris.classList.add('d-none');
        }

        hitungKeranjang();

        if (!syncUrl) return;

        await fetch(syncUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                Accept: 'application/json',
            },
            body: JSON.stringify({
                key: baris.dataset.key,
                alat: baris.dataset.alat,
                harga: parseInt(baris.dataset.harga, 10),
                tipe: baris.dataset.tipe,
                foto: baris.dataset.foto,
                qty: qty,
            }),
        });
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
 * Mengatur filter pill status dan pencarian kode booking pada Riwayat Sewa pelanggan.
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
 * Mengatur tombol salin rekening dan preview gambar bukti pembayaran di halaman detail booking.
 */
function initBookingDetailHelpers() {
    const copyButtons = document.querySelectorAll('.btn-copy-text');
    copyButtons.forEach((btn) => {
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
                // Fallback senyap jika browser membatasi clipboard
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

    const transferPane = document.getElementById('transferPaymentPane');
    const cashPane = document.getElementById('cashPaymentPane');
    const btnTransfer = document.getElementById('btnChooseTransfer');
    const btnCash = document.getElementById('btnChooseCash');
    const paymentPanel = document.getElementById('customerPaymentPanel');

    if (transferPane && cashPane && btnTransfer && btnCash) {
        function switchPayTab(mode, shouldScroll = false) {
            const isCash = mode === 'cash';
            transferPane.classList.toggle('d-none', isCash);
            cashPane.classList.toggle('d-none', !isCash);

            btnTransfer.classList.toggle('btn-wb', !isCash);
            btnTransfer.classList.toggle('btn-outline-wb', isCash);
            btnCash.classList.toggle('btn-wb', isCash);
            btnCash.classList.toggle('btn-outline-wb', !isCash);

            if (shouldScroll && paymentPanel) {
                paymentPanel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        }

        document.querySelectorAll('[data-select-pay-tab]').forEach((el) => {
            el.addEventListener('click', function () {
                const target = this.dataset.selectPayTab || 'transfer';
                const fromAlert = !this.closest('#customerPaymentPanel');
                switchPayTab(target, fromAlert);
            });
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
 * Menghitung estimasi durasi, total sewa/beli, dan minimal DP pada halaman Edit Pesanan pelanggan.
 */
function initCustomerEditBookingPage() {
    const editForm = document.getElementById('customerEditBookingForm');
    if (!editForm) return;

    const startInput = editForm.querySelector('input[name="tanggal_sewa"]');
    const endInput = editForm.querySelector('input[name="tanggal_kembali"]');
    const qtyInputs = editForm.querySelectorAll('.edit-booking-qty');
    const daysEl = document.getElementById('editSummaryDays');
    const totalEl = document.getElementById('editSummaryTotal');
    const dpEl = document.getElementById('editSummaryMinDp');
    const dpPercent = Number(editForm.dataset.dpPercent || 50);

    function formatRupiah(angka) {
        return 'Rp ' + Number(angka || 0).toLocaleString('id-ID');
    }

    function recalcEditSummary() {
        let days = 1;
        if (startInput && endInput && startInput.value && endInput.value) {
            const start = new Date(startInput.value + 'T00:00:00');
            const end = new Date(endInput.value + 'T00:00:00');
            const diff = Math.round((end - start) / 86400000);
            days = Math.max(1, diff > 0 ? diff : 1);
        }

        let rentalDailyTotal = 0;
        let saleTotal = 0;

        qtyInputs.forEach((input) => {
            const qty = Math.max(0, parseInt(input.value || '0', 10));
            const price = Number(input.dataset.price || 0);
            const itemType = (input.dataset.type || 'sewa').toLowerCase();

            if (itemType === 'jual') {
                saleTotal += qty * price;
            } else {
                rentalDailyTotal += qty * price;
            }
        });

        const total = (rentalDailyTotal * days) + saleTotal;
        const minDp = Math.ceil((total * dpPercent) / 100);

        if (daysEl) daysEl.textContent = days + ' hari';
        if (totalEl) totalEl.textContent = formatRupiah(total);
        if (dpEl) dpEl.textContent = formatRupiah(minDp);
    }

    if (startInput) startInput.addEventListener('change', recalcEditSummary);
    if (endInput) endInput.addEventListener('change', recalcEditSummary);
    qtyInputs.forEach((input) => input.addEventListener('input', recalcEditSummary));

    recalcEditSummary();
}
