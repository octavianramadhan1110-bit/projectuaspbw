/* ==========================================================================
   WB Adventure - Owner Module Scripts
   Scope: resources/views/layouts/owner.blade.php & resources/views/owner/**
   ========================================================================== */

document.addEventListener('DOMContentLoaded', function () {
    // 1. Tombol Cetak Laporan
    document.querySelectorAll('[data-owner-print]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            window.print();
        });
    });

    // 2. Progress Bar Kesiapan Stok (tanpa inline style di Blade)
    document.querySelectorAll('[data-progress]').forEach(function (bar) {
        const value = Math.max(0, Math.min(100, Number(bar.dataset.progress || 0)));
        bar.style.width = value + '%';
    });

    // 3. Auto-submit Dropdown Periode/Status pada Dashboard & Laporan Owner
    ['ownerDashboardFilterForm', 'ownerReportFilterForm'].forEach(function (formId) {
        const form = document.getElementById(formId);
        if (!form) {
            return;
        }
        form.querySelectorAll('[data-owner-auto-submit]').forEach(function (select) {
            select.addEventListener('change', function () {
                form.submit();
            });
        });
    });

    // 4. Navigasi Tab Utama (Laporan Transaksi vs Audit Stok & Aset)
    const txSection = document.getElementById('sectionReportTransactions');
    const stockSection = document.getElementById('sectionReportStock');
    const statusSelect = document.getElementById('ownerStatusSelect');

    document.querySelectorAll('[data-report-tab]').forEach(function (tabBtn) {
        tabBtn.addEventListener('click', function () {
            document.querySelectorAll('[data-report-tab]').forEach(b => b.classList.remove('active'));
            tabBtn.classList.add('active');

            const target = tabBtn.dataset.reportTab || 'transactions';
            if (txSection) {
                txSection.classList.toggle('d-none', target !== 'transactions');
            }
            if (stockSection) {
                stockSection.classList.toggle('d-none', target !== 'stock');
            }
            if (statusSelect) {
                statusSelect.classList.toggle('d-none', target === 'stock');
            }
        });
    });

    // 5. Filter Cepat Status Stok (Semua, Menipis, Sedang Disewa, Belum Disewa)
    let activeStockTag = 'all';
    const searchInput = document.getElementById('ownerReportSearch');

    const applyTableFilters = function () {
        const keyword = searchInput ? searchInput.value.trim().toLowerCase() : '';

        document.querySelectorAll('[data-report-row]').forEach(function (row) {
            const haystack = (row.dataset.search || '').toLowerCase();
            row.classList.toggle('d-none', keyword !== '' && !haystack.includes(keyword));
        });

        document.querySelectorAll('[data-stock-row]').forEach(function (row) {
            const haystack = (row.dataset.search || '').toLowerCase();
            const tags = (row.dataset.tags || '').split(' ');
            const matchSearch = keyword === '' || haystack.includes(keyword);
            const matchTag = activeStockTag === 'all' || tags.includes(activeStockTag);
            row.classList.toggle('d-none', !(matchSearch && matchTag));
        });
    };

    document.querySelectorAll('[data-stock-filter]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('[data-stock-filter]').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            activeStockTag = btn.dataset.stockFilter || 'all';
            applyTableFilters();
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', applyTableFilters);
    }

    // 6. Modal Detail Transaksi (Aman dengan textContent)
    document.querySelectorAll('[data-booking-detail]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            let payload = null;
            try {
                payload = JSON.parse(btn.dataset.bookingDetail || 'null');
            } catch (e) {
                payload = null;
            }
            if (!payload) {
                return;
            }

            const setText = function (id, val) {
                const el = document.getElementById(id);
                if (el) el.textContent = val || '-';
            };

            setText('detailModalCode', payload.code);
            setText('detailModalCustomer', payload.customer);
            setText('detailModalPhone', payload.phone);
            setText('detailModalStatus', payload.status_label);
            setText('detailModalSchedule', payload.schedule);
            setText('detailModalRental', payload.rental_total);
            setText('detailModalPenaltyTotal', payload.penalty_total);
            setText('detailModalPaid', payload.valid_paid);
            setText('detailModalGrand', payload.grand_total);

            // Tampilkan status Sisa Tagihan: sembunyikan jika dibatalkan, amber jika > 0, hijau jika lunas
            const unpaidWrap = document.getElementById('detailModalUnpaidWrap');
            const unpaidEl = document.getElementById('detailModalUnpaid');
            if (unpaidWrap && unpaidEl) {
                if (payload.is_cancelled) {
                    unpaidWrap.classList.add('d-none');
                } else {
                    unpaidWrap.classList.remove('d-none');
                    const unpaidAmount = Number(payload.unpaid_amount || 0);
                    unpaidEl.classList.remove('text-wb-orange', 'text-success');
                    if (unpaidAmount > 0) {
                        unpaidEl.textContent = payload.unpaid_due || 'Rp 0';
                        unpaidEl.classList.add('text-wb-orange');
                    } else {
                        unpaidEl.textContent = 'Rp 0 (Lunas)';
                        unpaidEl.classList.add('text-success');
                    }
                }
            }

            const itemsWrap = document.getElementById('detailModalItems');
            if (itemsWrap) {
                itemsWrap.replaceChildren();
                if (Array.isArray(payload.items) && payload.items.length > 0) {
                    payload.items.forEach(function (it) {
                        const row = document.createElement('div');
                        row.className = 'd-flex justify-content-between py-1';
                        const left = document.createElement('span');
                        left.textContent = it.name + ' (' + it.qty + 'x @ ' + it.rate + ')';
                        const right = document.createElement('strong');
                        right.textContent = it.subtotal;
                        row.append(left, right);
                        itemsWrap.appendChild(row);
                    });
                } else {
                    itemsWrap.textContent = 'Tidak ada item.';
                }
            }

            const penWrap = document.getElementById('detailModalPenaltiesWrap');
            const penBox = document.getElementById('detailModalPenalties');
            if (penWrap && penBox) {
                penBox.replaceChildren();
                if (Array.isArray(payload.penalties) && payload.penalties.length > 0) {
                    penWrap.classList.remove('d-none');
                    payload.penalties.forEach(function (p) {
                        const row = document.createElement('div');
                        row.className = 'd-flex justify-content-between py-1';
                        const left = document.createElement('span');
                        left.textContent = p.type + ': ' + p.note;
                        const right = document.createElement('strong');
                        right.textContent = p.amount;
                        row.append(left, right);
                        penBox.appendChild(row);
                    });
                } else {
                    penWrap.classList.add('d-none');
                }
            }
        });
    });

    // 7. Switcher Tab Performa Alat (Terlaris vs Belum Disewa)
    const perfTerlaris = document.getElementById('ownerPerfTerlaris');
    const perfIdle = document.getElementById('ownerPerfIdle');
    document.querySelectorAll('[data-perf-tab]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('[data-perf-tab]').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            const target = btn.dataset.perfTab || 'terlaris';
            if (perfTerlaris) perfTerlaris.classList.toggle('d-none', target !== 'terlaris');
            if (perfIdle) perfIdle.classList.toggle('d-none', target !== 'idle');
        });
    });

    if (typeof Chart === 'undefined') {
        return;
    }

    Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";

    // 7b. Mini Sparklines (jika dipakai)
    document.querySelectorAll('canvas[data-sparkline]').forEach(function (canvas) {
        let values = [];
        try {
            values = JSON.parse(canvas.dataset.sparkline || '[]');
        } catch (e) {
            values = [];
        }

        if (!Array.isArray(values) || values.length === 0) {
            return;
        }

        const strokeColor = canvas.dataset.sparklineColor || '#F26522';
        const ctx = canvas.getContext('2d');
        const gradient = ctx.createLinearGradient(0, 0, 0, 30);
        gradient.addColorStop(0, strokeColor === '#F26522' ? 'rgba(242, 101, 34, 0.28)' : 'rgba(27, 67, 50, 0.22)');
        gradient.addColorStop(1, 'rgba(255, 255, 255, 0)');

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: values.map((_, idx) => idx + 1),
                datasets: [{
                    data: values,
                    borderColor: strokeColor,
                    borderWidth: 2,
                    backgroundColor: gradient,
                    fill: true,
                    tension: 0.42,
                    pointRadius: 0,
                    pointHoverRadius: 0
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: { enabled: false }
                },
                scales: {
                    x: { display: false },
                    y: { display: false, beginAtZero: true }
                }
            }
        });
    });

    // 8. Grafik Tren Omzet Masuk (Harian / Bulanan / Tahunan)
    const trendCanvas = document.getElementById('ownerTrendChart');
    if (trendCanvas && trendCanvas.dataset.trendSeries) {
        let trendData = null;
        try {
            trendData = JSON.parse(trendCanvas.dataset.trendSeries);
        } catch (e) {
            trendData = null;
        }

        if (trendData && Array.isArray(trendData.labels)) {
            const ctx = trendCanvas.getContext('2d');
            const mode = trendData.mode || 'daily';
            const tooltipLabels = Array.isArray(trendData.tooltipLabels) ? trendData.tooltipLabels : trendData.labels;
            const ordersData = Array.isArray(trendData.orders) ? trendData.orders : [];
            const maxBarThickness = mode === 'daily' ? 16 : (mode === 'monthly' ? 28 : 48);

            new Chart(ctx, {
                type: 'bar',
                data: {
                    labels: trendData.labels,
                    datasets: [
                        {
                            label: 'Omzet Masuk (Rp)',
                            data: trendData.revenue || [],
                            backgroundColor: 'rgba(27, 67, 50, 0.88)',
                            hoverBackgroundColor: '#143326',
                            borderRadius: mode === 'daily' ? 4 : 6,
                            maxBarThickness: maxBarThickness
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#15291B',
                            titleColor: '#E5E7EB',
                            bodyColor: '#FFFFFF',
                            padding: 10,
                            cornerRadius: 8,
                            displayColors: false,
                            callbacks: {
                                title: function (items) {
                                    if (!items || !items.length) return '';
                                    const idx = items[0].dataIndex;
                                    return tooltipLabels[idx] || items[0].label;
                                },
                                label: function (context) {
                                    const val = Number(context.parsed.y || 0);
                                    const ord = Number(ordersData[context.dataIndex] || 0);
                                    return [
                                        'Omzet: Rp ' + val.toLocaleString('id-ID'),
                                        'Transaksi: ' + ord + ' booking'
                                    ];
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: {
                                color: '#64748b',
                                font: { size: 11 },
                                maxRotation: 0,
                                autoSkip: mode === 'daily',
                                maxTicksLimit: mode === 'daily' ? 16 : 12
                            }
                        },
                        y: {
                            beginAtZero: true,
                            border: { display: false },
                            grid: { color: '#F1F5F9' },
                            ticks: {
                                color: '#64748b',
                                font: { size: 11 },
                                callback: function (value) {
                                    if (value >= 1000000) return 'Rp ' + (value / 1000000).toFixed(1) + 'jt';
                                    if (value >= 1000) return 'Rp ' + Math.round(value / 1000) + 'rb';
                                    return 'Rp ' + value;
                                }
                            }
                        }
                    }
                }
            });
        }
    }

    // 9. Donut Chart Kontribusi Nilai Sewa (Rp) per Kategori
    const catRevCanvas = document.getElementById('ownerCategoryRevenueChart');
    if (catRevCanvas && catRevCanvas.dataset.categoryRevenue) {
        let catRev = null;
        try {
            catRev = JSON.parse(catRevCanvas.dataset.categoryRevenue);
        } catch (e) {
            catRev = null;
        }

        if (catRev && Array.isArray(catRev.items) && catRev.items.length > 0) {
            const palette = ['#1B4332', '#2563EB', '#D97706', '#7C3AED', '#0D9488', '#64748B'];

            new Chart(catRevCanvas.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: catRev.items.map(i => i.name),
                    datasets: [{
                        data: catRev.items.map(i => i.revenue),
                        backgroundColor: catRev.items.map((_, idx) => palette[idx % palette.length]),
                        borderWidth: 2,
                        borderColor: '#FFFFFF',
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '70%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#15291B',
                            padding: 9,
                            cornerRadius: 8,
                            callbacks: {
                                label: function (context) {
                                    const item = catRev.items[context.dataIndex];
                                    return ' ' + item.name + ': Rp ' + Number(item.revenue || 0).toLocaleString('id-ID') + ' (' + item.percent + '%)';
                                }
                            }
                        }
                    }
                }
            });
        }
    }
});
