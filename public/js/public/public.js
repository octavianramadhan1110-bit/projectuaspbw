/* ==========================================================================
   WB Adventure - Public & Auth Module Script
   Scope: resources/views/layouts/public.blade.php, public/**, Auth/**
   ========================================================================== */

document.addEventListener('DOMContentLoaded', function () {
    initPublicNavbarScroll();
    initAuthPasswordToggle();
    initHomeCatalog();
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
