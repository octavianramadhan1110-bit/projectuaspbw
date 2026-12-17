/* ==========================================================================
 * WB Adventure - Kasir Module Script
 * Scope: resources/views/layouts/kasir.blade.php & resources/views/kasir/**
 * Fitur:
 * - Kalkulasi otomatis durasi sewa, subtotal (sewa vs beli putus), dan minimal DP
 * - Toggle pelanggan terdaftar vs walk-in pada form booking manual
 * - Kalkulasi otomatis pelunasan akhir (sisa sewa + denda telat + denda rusak)
 * - Trigger cetak struk thermal 58mm/80mm
 * ========================================================================== */
document.addEventListener('DOMContentLoaded', () => {
    const formatRupiah = (angka) => {
        return 'Rp ' + Number(angka || 0).toLocaleString('id-ID');
    };

    const initKasirSummaryCalculator = (form) => {
        if (!form) return;

        const startDateInput = form.querySelector('input[name="start_date"]');
        const endDateInput = form.querySelector('input[name="end_date"]');
        const jaminanInput = form.querySelector('input[name="jaminan"]');
        const qtyInputs = form.querySelectorAll('.kasir-qty-input');
        const summaryDays = document.getElementById('kasirSummaryDays');
        const summaryTotal = document.getElementById('kasirSummaryTotal');
        const summaryMinDp = document.getElementById('kasirSummaryMinDp');
        const dpPercent = Number(form.dataset.dpPercent || 50);

        const recalcSummary = () => {
            let days = 1;
            if (startDateInput?.value && endDateInput?.value) {
                const [sy, sm, sd] = startDateInput.value.split('-').map(Number);
                const [ey, em, ed] = endDateInput.value.split('-').map(Number);
                const start = new Date(sy, sm - 1, sd, 0, 0, 0);
                const end = new Date(ey, em - 1, ed, 0, 0, 0);
                const diffHours = (end.getTime() - start.getTime()) / (1000 * 60 * 60);
                days = Math.max(1, Math.ceil(diffHours / 24));
            }

            let rentalDailyTotal = 0;
            let saleOnlyTotal = 0;
            let hasRentalSelected = false;
            let hasSaleSelected = false;

            qtyInputs.forEach((input) => {
                const qty = Math.max(0, parseInt(input.value || '0', 10));
                if (qty <= 0) return;

                const price = Number(input.dataset.price || 0);
                const itemType = (input.dataset.type || 'sewa').toLowerCase();

                if (itemType === 'jual') {
                    saleOnlyTotal += qty * price;
                    hasSaleSelected = true;
                } else {
                    rentalDailyTotal += qty * price;
                    hasRentalSelected = true;
                }
            });

            const grandTotal = (rentalDailyTotal * days) + saleOnlyTotal;
            const minDp = Math.round((grandTotal * dpPercent) / 100);

            if (summaryDays) {
                summaryDays.textContent = (!hasRentalSelected && hasSaleSelected)
                    ? 'Beli Putus (1x bayar)'
                    : days + ' hari';
            }
            if (jaminanInput) {
                jaminanInput.required = hasRentalSelected || !hasSaleSelected;
            }
            if (summaryTotal) summaryTotal.textContent = formatRupiah(grandTotal);
            if (summaryMinDp) summaryMinDp.textContent = formatRupiah(minDp);
        };

        startDateInput?.addEventListener('change', recalcSummary);
        endDateInput?.addEventListener('change', recalcSummary);
        qtyInputs.forEach((input) => input.addEventListener('input', recalcSummary));

        recalcSummary();
    };

    // Form Tambah Booking Manual Kasir
    const createForm = document.getElementById('kasirCreateBookingForm');
    if (createForm) {
        const modeRadios = createForm.querySelectorAll('input[name="customer_mode"]');
        const existingBox = document.getElementById('existingCustomerBox');
        const walkinBox = document.getElementById('walkinCustomerBox');
        const userSelect = document.getElementById('customerSelect');
        const walkinName = document.getElementById('walkinName');
        const walkinPhone = document.getElementById('walkinPhone');

        const syncCustomerMode = () => {
            const checked = createForm.querySelector('input[name="customer_mode"]:checked');
            const isWalkin = checked && checked.value === 'walkin';

            if (existingBox && walkinBox) {
                existingBox.classList.toggle('d-none', isWalkin);
                walkinBox.classList.toggle('d-none', !isWalkin);
            }
            if (userSelect) userSelect.required = !isWalkin;
            if (walkinName) walkinName.required = isWalkin;
            if (walkinPhone) walkinPhone.required = isWalkin;
        };

        modeRadios.forEach((radio) => radio.addEventListener('change', syncCustomerMode));
        syncCustomerMode();

        // Tampilkan & aktifkan pilihan metode pembayaran hanya jika nominal counter > 0
        const paidAmountInput = document.getElementById('paidAmountInput');
        const paymentMethodGroup = document.getElementById('paymentMethodGroup');
        const paymentMethodSelect = document.getElementById('paymentMethodSelect');
        if (paidAmountInput && paymentMethodGroup && paymentMethodSelect) {
            const syncPaymentMethod = () => {
                const hasPayment = Number(paidAmountInput.value || 0) > 0;
                paymentMethodGroup.classList.toggle('d-none', !hasPayment);
                paymentMethodSelect.disabled = !hasPayment;
            };
            paidAmountInput.addEventListener('input', syncPaymentMethod);
            paidAmountInput.addEventListener('change', syncPaymentMethod);
            syncPaymentMethod();
        }

        initKasirSummaryCalculator(createForm);
    }

    // Form Edit / Revisi Transaksi Kasir
    const editForm = document.getElementById('kasirEditBookingForm');
    if (editForm) {
        initKasirSummaryCalculator(editForm);
    }

    // Form Serah Terima Alat (toggle input nominal custom saat pelunasan)
    const handoverForm = document.getElementById('kasirHandoverForm');
    if (handoverForm) {
        const payRadios = handoverForm.querySelectorAll('input[name="payment_mode"]');
        const customWrap = document.getElementById('customPelunasanWrap');
        const syncCustomWrap = () => {
            const checked = handoverForm.querySelector('input[name="payment_mode"]:checked');
            if (customWrap) {
                customWrap.classList.toggle('d-none', !(checked && checked.value === 'custom'));
            }
        };
        payRadios.forEach((r) => r.addEventListener('change', syncCustomWrap));
        syncCustomWrap();
    }

    // Helper Hitung Otomatis Total Pelunasan (Sisa Sewa + Denda Telat + Denda Rusak)
    const bindReturnTotals = ({ lateInput, damageInput, payInput, totalLabel, getBaseRemaining }) => {
        const update = () => {
            const base = Math.max(0, Number(getBaseRemaining() || 0));
            const late = Math.max(0, Number(lateInput?.value || 0));
            const dmg = Math.max(0, Number(damageInput?.value || 0));
            const grand = base + late + dmg;

            if (totalLabel) totalLabel.textContent = formatRupiah(grand);
            if (payInput) payInput.value = grand;
        };

        lateInput?.addEventListener('input', update);
        damageInput?.addEventListener('input', update);
        return update;
    };

    // Form Pengembalian di Detail Transaksi
    const showReturnForm = document.getElementById('kasirShowReturnForm');
    if (showReturnForm) {
        bindReturnTotals({
            lateInput: document.getElementById('dendaTelatShow'),
            damageInput: document.getElementById('dendaRusakShow'),
            payInput: document.getElementById('pelunasanReturnShow'),
            totalLabel: document.getElementById('totalTagihanReturnShow'),
            getBaseRemaining: () => showReturnForm.dataset.remainingSewa || 0,
        })();
    }

    // Modal Proses Pengembalian & Denda
    const returnModal = document.getElementById('kasirReturnModal');
    if (returnModal) {
        let modalRemainingSewa = 0;
        const lateFeeInput = document.getElementById('returnDendaTelatInput');
        const damageFeeInput = document.getElementById('returnDendaRusakInput');
        const payInput = document.getElementById('returnPelunasanInput');
        const totalTagihanEl = document.getElementById('returnModalTotalTagihan');
        const unpaidAlertEl = document.getElementById('returnModalUnpaidAlert');
        const unpaidTextEl = document.getElementById('returnModalUnpaidText');

        const syncModalTotal = bindReturnTotals({
            lateInput: lateFeeInput,
            damageInput: damageFeeInput,
            payInput: payInput,
            totalLabel: totalTagihanEl,
            getBaseRemaining: () => modalRemainingSewa,
        });

        returnModal.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            if (!trigger) return;

            const form = document.getElementById('kasirReturnForm');
            const codeEl = document.getElementById('returnModalCode');
            const customerEl = document.getElementById('returnModalCustomer');
            const lateInfoEl = document.getElementById('returnModalLateInfo');
            const sisaInfoEl = document.getElementById('returnModalSisaInfo');

            if (form) form.action = trigger.dataset.action || '#';
            if (codeEl) codeEl.textContent = trigger.dataset.code || '-';
            if (customerEl) customerEl.textContent = trigger.dataset.customer || '-';

            const lateDays = Number(trigger.dataset.lateDays || 0);
            const lateFee = Number(trigger.dataset.lateFee || 0);
            modalRemainingSewa = Number(trigger.dataset.remainingSewa || 0);

            if (unpaidAlertEl) {
                unpaidAlertEl.classList.toggle('d-none', modalRemainingSewa <= 0);
            }
            if (unpaidTextEl && modalRemainingSewa > 0) {
                unpaidTextEl.textContent = `Tagihan sewa belum lunas (${formatRupiah(modalRemainingSewa)}). Pilih metode pelunasan Cash atau Transfer di bawah.`;
            }

            if (lateInfoEl) {
                lateInfoEl.textContent = lateDays > 0
                    ? `Terlambat ${lateDays} hari (otomatis: ${formatRupiah(lateFee)})`
                    : 'Tepat waktu (0 hari terlambat)';
            }
            if (sisaInfoEl) {
                sisaInfoEl.textContent = modalRemainingSewa > 0
                    ? `Sisa sewa belum lunas: ${formatRupiah(modalRemainingSewa)}`
                    : 'Biaya sewa sudah lunas';
            }
            if (lateFeeInput) lateFeeInput.value = lateFee;
            if (damageFeeInput) damageFeeInput.value = 0;
            syncModalTotal();
        });
    }

    // Modal Lightbox Bukti Pembayaran Kasir
    const kasirProofModal = document.getElementById('kasirProofLightboxModal');
    if (kasirProofModal) {
        kasirProofModal.addEventListener('show.bs.modal', (event) => {
            const trigger = event.relatedTarget;
            const img = document.getElementById('kasirProofLightboxImg');
            if (img && trigger?.dataset?.proofSrc) {
                img.setAttribute('src', trigger.dataset.proofSrc);
            }
        });
    }

    // Cetak Struk
    document.querySelectorAll('[data-print-receipt]').forEach((btn) => {
        btn.addEventListener('click', () => window.print());
    });
});
