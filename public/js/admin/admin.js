/* ==========================================================================
   WB Adventure - Admin Module Script
   Scope: resources/views/layouts/admin.blade.php & resources/views/admin/**
   ========================================================================== */

document.addEventListener('DOMContentLoaded', function () {
    initEquipmentPhotoPreview();
    initEquipmentTypeAutoSync();
    initAdminDeleteConfirmModal();
    initAdminProgressBars();
    initSettingsPayments();
    initSettingsLateFee();
});

/**
 * Otomatis menyesuaikan dropdown Tipe Transaksi (Sewa Harian vs Beli Putus)
 * saat Admin memilih kategori Logistik & Beli di modal Tambah Alat.
 */
function initEquipmentTypeAutoSync() {
    const addModal = document.getElementById('addEquipmentModal');
    if (!addModal) return;

    const categorySelect = addModal.querySelector('select[name="category_id"]');
    const typeSelect = addModal.querySelector('select[name="type"]');
    if (!categorySelect || !typeSelect) return;

    categorySelect.addEventListener('change', function () {
        const selectedOption = this.options[this.selectedIndex];
        const label = (selectedOption ? selectedOption.textContent : '').toLowerCase();
        const isSaleCategory = label.includes('beli') || label.includes('logistik');
        typeSelect.value = isSaleCategory ? 'jual' : 'sewa';
    });
}

/**
 * Mengatur toggle skema denda (persentase vs nominal) dan simulasi tarif di halaman Pengaturan.
 */
function initSettingsLateFee() {
    const tipeSelect = document.getElementById('dendaTipeSelect');
    const persenGroup = document.getElementById('dendaPersenGroup');
    const nominalGroup = document.getElementById('dendaNominalGroup');
    const persenInput = document.getElementById('dendaPersenInput');
    const nominalInput = document.getElementById('dendaNominalInput');
    const simText = document.getElementById('dendaSimulationText');

    if (!tipeSelect || !persenGroup || !nominalGroup) return;

    function syncLateFeeUI() {
        const isPersen = tipeSelect.value === 'persentase';
        persenGroup.classList.toggle('d-none', !isPersen);
        nominalGroup.classList.toggle('d-none', isPersen);

        if (persenInput) persenInput.required = isPersen;
        if (nominalInput) nominalInput.required = !isPersen;

        if (simText) {
            if (isPersen) {
                const pct = Math.max(0, parseInt(persenInput ? persenInput.value : 50, 10) || 0);
                const contoh = Math.round(50000 * (pct / 100));
                simText.textContent = `Simulasi: jika tarif sewa alat Rp 50.000/hari dan telat 1 hari, denda = Rp ${contoh.toLocaleString('id-ID')}.`;
            } else {
                const nom = Math.max(0, parseInt(nominalInput ? nominalInput.value : 15000, 10) || 0);
                simText.textContent = `Simulasi: setiap keterlambatan 1 hari dikenakan denda tetap Rp ${nom.toLocaleString('id-ID')}.`;
            }
        }
    }

    tipeSelect.addEventListener('change', syncLateFeeUI);
    if (persenInput) persenInput.addEventListener('input', syncLateFeeUI);
    if (nominalInput) nominalInput.addEventListener('input', syncLateFeeUI);

    syncLateFeeUI();
}

/**
 * Mengatur tambah/hapus baris rekening pembayaran & preview QRIS di halaman Pengaturan.
 */
function initSettingsPayments() {
    const listEl = document.getElementById('paymentAccountsList');
    const addBtn = document.getElementById('addAccountRowBtn');
    const tplEl = document.getElementById('accountRowTemplate');

    if (listEl && addBtn && tplEl) {
        function syncAccountIndices() {
            const rows = listEl.querySelectorAll('.account-row-card');
            rows.forEach((row, index) => {
                const badge = row.querySelector('.account-row-num');
                if (badge) badge.textContent = '#' + (index + 1);

                const bankInput = row.querySelector('.input-account-bank');
                const nomorInput = row.querySelector('.input-account-nomor');
                const atasNamaInput = row.querySelector('.input-account-atas-nama');
                const removeBtn = row.querySelector('.btn-remove-account');

                if (bankInput) bankInput.setAttribute('name', `accounts[${index}][bank]`);
                if (nomorInput) nomorInput.setAttribute('name', `accounts[${index}][nomor]`);
                if (atasNamaInput) atasNamaInput.setAttribute('name', `accounts[${index}][atas_nama]`);
                if (removeBtn) removeBtn.disabled = rows.length <= 1;
            });
        }

        addBtn.addEventListener('click', function () {
            const nextIndex = listEl.querySelectorAll('.account-row-card').length;
            const html = tplEl.innerHTML.replace(/__INDEX__/g, String(nextIndex));
            listEl.insertAdjacentHTML('beforeend', html);
            syncAccountIndices();
        });

        listEl.addEventListener('click', function (event) {
            const btn = event.target.closest('.btn-remove-account');
            if (!btn) return;
            const rows = listEl.querySelectorAll('.account-row-card');
            if (rows.length <= 1) return;

            const card = btn.closest('.account-row-card');
            if (card) {
                card.remove();
                syncAccountIndices();
            }
        });

        syncAccountIndices();
    }

    const qrisInput = document.getElementById('qrisImageInput');
    const qrisImg = document.getElementById('qrisPreviewImg');
    const qrisEmpty = document.getElementById('qrisPreviewEmpty');
    const hapusQrisCheck = document.getElementById('hapusQrisCheck');

    if (qrisInput && qrisImg && qrisEmpty) {
        qrisInput.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (!file || !file.type.startsWith('image/')) return;

            const reader = new FileReader();
            reader.onload = function (ev) {
                qrisImg.src = ev.target.result;
                qrisImg.classList.remove('d-none');
                qrisEmpty.classList.add('d-none');
                if (hapusQrisCheck) hapusQrisCheck.checked = false;
            };
            reader.readAsDataURL(file);
        });
    }

    // Jika validasi HTML5 memblokir field di tab yang tersembunyi, otomatis buka tab-nya
    const settingsForm = document.getElementById('adminSettingsForm');
    if (settingsForm && typeof bootstrap !== 'undefined') {
        settingsForm.addEventListener('invalid', function (event) {
            const invalidEl = event.target;
            const pane = invalidEl ? invalidEl.closest('.tab-pane') : null;
            if (pane && !pane.classList.contains('active') && pane.id) {
                const tabBtn = document.querySelector(`[data-bs-target="#${pane.id}"]`);
                if (tabBtn) {
                    bootstrap.Tab.getOrCreateInstance(tabBtn).show();
                }
            }
        }, true);
    }
}

/**
 * Mengatur lebar progress bar dari atribut data-width tanpa inline style di Blade.
 */
function initAdminProgressBars() {
    document.querySelectorAll('.js-progress-bar[data-width]').forEach((bar) => {
        const width = Math.max(0, Math.min(100, parseInt(bar.dataset.width, 10) || 0));
        bar.style.width = width + '%';
    });
}

/**
 * Mengisi action form & nama item pada modal konfirmasi hapus Admin.
 */
function initAdminDeleteConfirmModal() {
    const deleteModal = document.getElementById('adminConfirmDeleteModal');
    if (!deleteModal) return;

    deleteModal.addEventListener('show.bs.modal', function (event) {
        const trigger = event.relatedTarget;
        if (!trigger) return;

        const form = document.getElementById('adminDeleteForm');
        const labelEl = document.getElementById('adminDeleteItemLabel');

        if (form && trigger.dataset.action) {
            form.setAttribute('action', trigger.dataset.action);
        }
        if (labelEl) {
            labelEl.textContent = trigger.dataset.label || 'item ini';
        }
    });
}

/**
 * Menampilkan preview gambar secara langsung saat admin memilih file foto
 * pada form tambah/edit alat (baik halaman terpisah maupun di dalam modal).
 */
function initEquipmentPhotoPreview() {
    const fileInputs = document.querySelectorAll('input[type="file"][name="photo"]');
    if (!fileInputs.length) return;

    fileInputs.forEach((input) => {
        const container = input.parentElement;
        let previewImg = container ? container.querySelector('img') : null;

        if (previewImg && !previewImg.dataset.originalSrc) {
            previewImg.dataset.originalSrc = previewImg.getAttribute('src') || '';
        }

        input.addEventListener('change', function () {
            const file = this.files && this.files[0];

            if (!file) {
                if (previewImg) {
                    const originalSrc = previewImg.dataset.originalSrc || '';
                    if (originalSrc) {
                        previewImg.src = originalSrc;
                    } else {
                        previewImg.classList.add('d-none');
                        previewImg.removeAttribute('src');
                    }
                }
                return;
            }

            if (!file.type.startsWith('image/')) {
                return;
            }

            if (!previewImg) {
                previewImg = document.createElement('img');
                previewImg.alt = 'Preview foto alat';
                previewImg.className = 'rounded-3 border equipment-preview-thumb mt-2 d-block';
                input.insertAdjacentElement('afterend', previewImg);
            }

            const reader = new FileReader();
            reader.onload = function (event) {
                previewImg.src = event.target.result;
                previewImg.classList.remove('d-none');
            };
            reader.readAsDataURL(file);
        });
    });
}
