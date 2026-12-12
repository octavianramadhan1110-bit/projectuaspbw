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

    // 2. Pintasan Periode Cepat pada Halaman Laporan
    const reportForm = document.getElementById('ownerReportFilterForm');
    const periodModeInput = document.getElementById('period_mode');
    const startDateInput = document.getElementById('start_date');
    const endDateInput = document.getElementById('end_date');

    document.querySelectorAll('[data-report-preset]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (!reportForm || !periodModeInput) {
                return;
            }
            const preset = btn.dataset.reportPreset || 'range';
            if (preset === 'all') {
                periodModeInput.value = 'all';
            } else {
                periodModeInput.value = 'range';
                if (startDateInput && btn.dataset.start) {
                    startDateInput.value = btn.dataset.start;
                }
                if (endDateInput && btn.dataset.end) {
                    endDateInput.value = btn.dataset.end;
                }
            }
            reportForm.submit();
        });
    });

    if (startDateInput && periodModeInput) {
        startDateInput.addEventListener('change', function () {
            periodModeInput.value = 'range';
        });
    }
    if (endDateInput && periodModeInput) {
        endDateInput.addEventListener('change', function () {
            periodModeInput.value = 'range';
        });
    }

    // 3. Navigasi Tab Bagian pada Halaman Laporan
    const txSection = document.getElementById('sectionReportTransactions');
    const stockSection = document.getElementById('sectionReportStock');

    document.querySelectorAll('[data-report-tab]').forEach(function (tabBtn) {
        tabBtn.addEventListener('click', function () {
            document.querySelectorAll('[data-report-tab]').forEach(b => b.classList.remove('active'));
            tabBtn.classList.add('active');

            const target = tabBtn.dataset.reportTab || 'all';
            if (txSection) {
                txSection.classList.toggle('d-none', target === 'stock');
            }
            if (stockSection) {
                stockSection.classList.toggle('d-none', target === 'transactions');
            }
        });
    });

    // 4. Pencarian Cepat Baris Transaksi & Stok
    const searchInput = document.getElementById('ownerReportSearch');
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const keyword = searchInput.value.trim().toLowerCase();
            document.querySelectorAll('[data-report-row], [data-stock-row]').forEach(function (row) {
                const haystack = (row.dataset.search || '').toLowerCase();
                row.classList.toggle('d-none', keyword !== '' && !haystack.includes(keyword));
            });
        });
    }

    if (typeof Chart === 'undefined') {
        return;
    }

    Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";

    // 5. Mini Sparklines pada 4 Kartu KPI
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

    // 6. Grafik Utama: Ringkasan Pertumbuhan (Pendapatan vs Transaksi)
    const overviewCanvas = document.getElementById('ownerOverviewChart');
    if (overviewCanvas && overviewCanvas.dataset.chartSeries) {
        let seriesConfig = null;
        try {
            seriesConfig = JSON.parse(overviewCanvas.dataset.chartSeries);
        } catch (e) {
            seriesConfig = null;
        }

        if (seriesConfig && seriesConfig.ranges) {
            let activeMetric = 'revenue';
            let activeRange = '7d';

            const ctx = overviewCanvas.getContext('2d');
            const makeGradient = function (isRevenue) {
                const g = ctx.createLinearGradient(0, 0, 0, 240);
                if (isRevenue) {
                    g.addColorStop(0, 'rgba(242, 101, 34, 0.25)');
                    g.addColorStop(1, 'rgba(242, 101, 34, 0.0)');
                } else {
                    g.addColorStop(0, 'rgba(27, 67, 50, 0.22)');
                    g.addColorStop(1, 'rgba(27, 67, 50, 0.0)');
                }
                return g;
            };

            const getDatasetState = function () {
                const rangeData = seriesConfig.ranges[activeRange] || { labels: [], revenue: [], orders: [] };
                const isRevenue = activeMetric === 'revenue';
                return {
                    labels: rangeData.labels,
                    values: isRevenue ? rangeData.revenue : rangeData.orders,
                    label: isRevenue ? (seriesConfig.revenueLabel || 'Pendapatan (Rp)') : 'Jumlah Transaksi',
                    color: isRevenue ? '#F26522' : '#1B4332',
                    gradient: makeGradient(isRevenue)
                };
            };

            const initial = getDatasetState();
            const overviewChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: initial.labels,
                    datasets: [{
                        label: initial.label,
                        data: initial.values,
                        borderColor: initial.color,
                        backgroundColor: initial.gradient,
                        borderWidth: 2.5,
                        fill: true,
                        tension: 0.4,
                        pointRadius: 3,
                        pointHoverRadius: 6,
                        pointBackgroundColor: initial.color,
                        pointBorderColor: '#FFFFFF',
                        pointBorderWidth: 2
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    interaction: {
                        mode: 'index',
                        intersect: false
                    },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#15291B',
                            titleColor: '#E5E7EB',
                            bodyColor: '#FFFFFF',
                            padding: 10,
                            cornerRadius: 10,
                            displayColors: false,
                            callbacks: {
                                label: function (context) {
                                    const val = Number(context.parsed.y || 0);
                                    if (activeMetric === 'revenue') {
                                        return 'Rp ' + val.toLocaleString('id-ID');
                                    }
                                    return val.toLocaleString('id-ID') + ' Transaksi';
                                }
                            }
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: { color: '#6B7280', font: { size: 11 } }
                        },
                        y: {
                            beginAtZero: true,
                            border: { display: false },
                            grid: { color: '#F3F4F6' },
                            ticks: {
                                color: '#6B7280',
                                font: { size: 11 },
                                callback: function (value) {
                                    if (activeMetric === 'revenue') {
                                        if (value >= 1000000) return 'Rp ' + (value / 1000000).toFixed(1) + 'jt';
                                        if (value >= 1000) return 'Rp ' + Math.round(value / 1000) + 'rb';
                                        return 'Rp ' + value;
                                    }
                                    return Number.isInteger(value) ? value : '';
                                }
                            }
                        }
                    }
                }
            });

            const syncChart = function () {
                const state = getDatasetState();
                overviewChart.data.labels = state.labels;
                overviewChart.data.datasets[0].label = state.label;
                overviewChart.data.datasets[0].data = state.values;
                overviewChart.data.datasets[0].borderColor = state.color;
                overviewChart.data.datasets[0].backgroundColor = state.gradient;
                overviewChart.data.datasets[0].pointBackgroundColor = state.color;
                overviewChart.update();
            };

            document.querySelectorAll('[data-chart-metric]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    document.querySelectorAll('[data-chart-metric]').forEach(b => b.classList.remove('active'));
                    btn.classList.add('active');
                    activeMetric = btn.dataset.chartMetric || 'revenue';
                    syncChart();
                });
            });

            const rangeSelect = document.getElementById('ownerChartRange');
            if (rangeSelect) {
                rangeSelect.addEventListener('change', function () {
                    activeRange = rangeSelect.value || '7d';
                    syncChart();
                });
            }
        }
    }

    // 7. Donut Chart Sewa per Kategori
    const categoryCanvas = document.getElementById('ownerCategoryChart');
    if (categoryCanvas && categoryCanvas.dataset.categorySeries) {
        let catData = null;
        try {
            catData = JSON.parse(categoryCanvas.dataset.categorySeries);
        } catch (e) {
            catData = null;
        }

        if (catData && Array.isArray(catData.items) && catData.items.length > 0) {
            const palette = ['#F26522', '#1B4332', '#F59E0B', '#2D6A4F', '#94A3B8'];

            new Chart(categoryCanvas.getContext('2d'), {
                type: 'doughnut',
                data: {
                    labels: catData.items.map(i => i.name),
                    datasets: [{
                        data: catData.items.map(i => i.units),
                        backgroundColor: catData.items.map((_, idx) => palette[idx % palette.length]),
                        borderWidth: 2,
                        borderColor: '#FFFFFF',
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '72%',
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#15291B',
                            padding: 9,
                            cornerRadius: 8,
                            callbacks: {
                                label: function (context) {
                                    const item = catData.items[context.dataIndex];
                                    return ' ' + item.name + ': ' + item.units + ' unit (' + item.percent + '%)';
                                }
                            }
                        }
                    }
                }
            });
        }
    }
});