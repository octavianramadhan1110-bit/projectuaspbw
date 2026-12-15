@extends('layouts.kasir')

@section('title', 'Pengembalian & Denda - WB Adventure')
@section('page-title', 'Pengembalian Alat & Hitung Denda')

@php
    $dendaTipe      = $operational['denda_tipe'] ?? 'persentase';
    $tarifPersen    = (int) ($operational['denda_persen'] ?? 50);
    $tarifNominal   = (int) ($operational['denda_telat_per_hari'] ?? 15000);
    $unpaidRentals  = $activeRentals->where('remaining_sewa', '>', 0);
@endphp

@section('content')
@if ($unpaidRentals->isNotEmpty())
    <div class="alert alert-warning border-0 shadow-sm rounded-3 small d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <i class="bi bi-exclamation-triangle-fill text-wb-orange me-2"></i>
            <strong>Perhatian Belum Lunas:</strong> Terdapat <strong>{{ $unpaidRentals->count() }}</strong> sewa berjalan dengan sisa tagihan belum lunas (total <strong>Rp {{ number_format($unpaidRentals->sum('remaining_sewa'), 0, ',', '.') }}</strong>). Pastikan pelunasan Cash / Transfer dicatat saat pengembalian.
        </div>
    </div>
@endif

<div class="card-clean p-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4 pb-3 border-bottom">
        <div>
            <h6 class="fw-bold text-dark mb-0">Daftar Sewa Sedang Berjalan</h6>
            <small class="text-muted">
                @if ($dendaTipe === 'persentase')
                    Acuan denda otomatis: <strong>{{ $tarifPersen }}%</strong> tarif harian per blok 24 jam lewat batas kembali.
                @else
                    Acuan denda otomatis: <strong>Rp {{ number_format($tarifNominal, 0, ',', '.') }}</strong> per blok 24 jam lewat batas kembali.
                @endif
            </small>
        </div>
        <a href="{{ route('kasir.transactions.index', ['status' => 'ongoing']) }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
            Filter di Semua Transaksi
        </a>
    </div>

    <div class="table-responsive">
        <table class="table align-middle table-hover mb-0">
            <thead class="table-light">
                <tr class="small text-muted">
                    <th>Kode</th>
                    <th>Pelanggan</th>
                    <th>Jadwal Kembali</th>
                    <th>Total / Sisa Sewa</th>
                    <th>Status Ketepatan</th>
                    <th>Saran Denda Telat</th>
                    <th class="text-end">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($activeRentals as $item)
                    <tr>
                        <td class="fw-semibold small text-nowrap">{{ $item->code }}</td>
                        <td>
                            <div class="fw-semibold small text-dark">{{ $item->customer_name }}</div>
                            <div class="text-muted fs-xs">{{ $item->customer_phone ?: '-' }}</div>
                        </td>
                        <td class="small text-nowrap">
                            <div>{{ \Carbon\Carbon::parse($item->end_date)->format('d M Y') }}</div>
                            <span class="text-muted fs-xs">Mulai {{ \Carbon\Carbon::parse($item->start_date)->format('d M Y') }} ({{ $item->total_days }} hr)</span>
                        </td>
                        <td class="small text-nowrap">
                            <div class="fw-semibold">Rp {{ number_format($item->total_price, 0, ',', '.') }}</div>
                            @if (($item->remaining_sewa ?? 0) > 0)
                                <span class="text-wb-orange fs-xs fw-semibold">Sisa: Rp {{ number_format($item->remaining_sewa, 0, ',', '.') }}</span>
                            @else
                                <span class="text-wb-green fs-xs fw-semibold">Lunas Sewa</span>
                            @endif
                        </td>
                        <td class="text-nowrap">
                            @if ($item->late_days > 0)
                                <span class="badge bg-danger-subtle text-danger-emphasis">
                                    Telat {{ $item->late_days }} hr
                                </span>
                            @else
                                <span class="badge bg-success-subtle text-success-emphasis">
                                    Tepat Waktu
                                </span>
                            @endif
                        </td>
                        <td class="fw-semibold small text-nowrap {{ $item->auto_late_fee > 0 ? 'text-danger' : 'text-muted' }}">
                            Rp {{ number_format($item->auto_late_fee, 0, ',', '.') }}
                        </td>
                        <td class="text-end text-nowrap">
                            <div class="d-inline-flex gap-2">
                                @if (!empty($item->wa_url))
                                    <a href="{{ $item->wa_url }}" target="_blank" rel="noopener"
                                       class="btn btn-sm btn-outline-success rounded-pill px-2" title="Ingatkan via WhatsApp">
                                        <i class="bi bi-whatsapp"></i>
                                    </a>
                                @endif
                                <a href="{{ route('kasir.transactions.show', $item->id) }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                                    Detail
                                </a>
                                <button type="button"
                                        class="btn btn-sm btn-wb rounded-pill px-3"
                                        data-bs-toggle="modal"
                                        data-bs-target="#kasirReturnModal"
                                        data-action="{{ route('kasir.transactions.return', $item->id) }}"
                                        data-code="{{ $item->code }}"
                                        data-customer="{{ $item->customer_name }}"
                                        data-late-days="{{ $item->late_days }}"
                                        data-late-fee="{{ $item->auto_late_fee }}"
                                        data-remaining-sewa="{{ $item->remaining_sewa ?? 0 }}">
                                    <i class="bi bi-box-arrow-in-down me-1"></i> Terima Kembali
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted small py-5">
                            Tidak ada peralatan yang sedang disewa saat ini.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

{{-- Modal Proses Pengembalian --}}
<div class="modal fade" id="kasirReturnModal" tabindex="-1" aria-labelledby="kasirReturnModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="kasirReturnForm" action="#" method="POST" class="modal-content border-0 shadow rounded-4">
            @csrf
            <div class="modal-header border-bottom">
                <h6 class="modal-title fw-bold text-dark" id="kasirReturnModalLabel">Konfirmasi Pengembalian Alat</h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div id="returnModalUnpaidAlert" class="alert alert-warning py-2 px-3 small mb-3 d-none">
                    <i class="bi bi-exclamation-triangle-fill me-1"></i>
                    <span id="returnModalUnpaidText">Tagihan belum lunas.</span>
                </div>

                <div class="p-3 rounded-3 bg-light border mb-3">
                    <div class="fs-xs text-muted">Transaksi</div>
                    <div class="fw-bold small text-dark"><span id="returnModalCode">-</span> &mdash; <span id="returnModalCustomer">-</span></div>
                    <div id="returnModalLateInfo" class="small text-danger mt-1">-</div>
                    <div id="returnModalSisaInfo" class="small text-wb-orange fw-semibold mt-1">Sisa sewa: Rp 0</div>
                </div>

                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label for="returnDendaTelatInput" class="form-label small fw-semibold">Denda Telat (Rp)</label>
                        <input type="number" name="denda_telat" id="returnDendaTelatInput" min="0" value="0" class="form-control form-control-sm">
                    </div>
                    <div class="col-6">
                        <label for="returnDendaRusakInput" class="form-label small fw-semibold">Denda Rusak (Rp)</label>
                        <input type="number" name="denda_rusak" id="returnDendaRusakInput" min="0" value="0" class="form-control form-control-sm">
                    </div>
                </div>

                <div class="row g-2 mb-2">
                    <div class="col-6">
                        <label for="returnPelunasanInput" class="form-label small fw-semibold">Pelunasan Diterima (Rp)</label>
                        <input type="number" name="pelunasan_amount" id="returnPelunasanInput" min="0" value="0" class="form-control form-control-sm">
                    </div>
                    <div class="col-6">
                        <label for="returnPayMethodInput" class="form-label small fw-semibold">Metode Pelunasan</label>
                        <select name="pelunasan_method" id="returnPayMethodInput" class="form-select form-select-sm">
                            <option value="Cash (Tunai)">Cash (Tunai)</option>
                            <option value="Transfer / QRIS">Transfer / QRIS</option>
                        </select>
                    </div>
                </div>
                <div class="fs-xs text-muted mb-2">
                    Total tagihan (Sisa Sewa + Denda): <strong id="returnModalTotalTagihan">Rp 0</strong>
                </div>

                <div class="mb-0">
                    <label for="returnCatatanInput" class="form-label small fw-semibold">Catatan Kondisi Alat &amp; Jaminan</label>
                    <textarea name="catatan_kondisi" id="returnCatatanInput" rows="2" class="form-control form-control-sm"
                              placeholder="Misal: alat lengkap & bersih, KTP sudah dikembalikan"></textarea>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light btn-sm rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-wb btn-sm rounded-pill px-3 fw-semibold">
                    <i class="bi bi-check-circle me-1"></i> Selesaikan Pengembalian
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
