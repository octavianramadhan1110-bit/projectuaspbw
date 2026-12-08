/* ==========================================================================
   WB Adventure - Public Module Script
   Scope: resources/views/layouts/public.blade.php & resources/views/public/**
   ========================================================================== */

document.addEventListener('DOMContentLoaded', function () {
    initPublicNavbarScroll();
    initHomeCatalog();
});

/**
 * Mengatur smooth scroll ke section dan menutup menu navbar mobile otomatis.
 */
function initPublicNavbarScroll() {
    const navbar = document.querySelector('.navbar-wb');
    const navCollapse = document.getElementById('navMenu');

    function scrollToSection(hash, smooth = true) {
        if (!hash || hash === '#') return false;
        const target = document.querySelector(hash);
        if (!target) return false;

        if (navCollapse && navCollapse.classList.contains('show') && typeof bootstrap !== 'undefined') {
            bootstrap.Collapse.getOrCreateInstance(navCollapse).hide();
        }

        const navHeight = navbar ? navbar.getBoundingClientRect().height : 0;
        // Masuk +16px ke dalam padding putih section agar celah judul pas dan bagian atas tidak bocor
        const extraTrim = hash === '#beranda' ? 0 : 16;
        const targetTop = target.getBoundingClientRect().top + window.scrollY - navHeight + extraTrim;

        window.scrollTo({
            top: Math.max(0, targetTop),
            behavior: smooth ? 'smooth' : 'auto',
        });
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
        setTimeout(() => scrollToSection(window.location.hash, false), 80);
    }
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
