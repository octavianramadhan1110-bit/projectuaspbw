@extends('layouts.kasir')

@section('title', 'Input Booking Manual - WB Adventure')
@section('page-title', 'Input Booking Manual (Counter / WA)')

@php
    $dpPersen = (int) ($operational['dp_minimal_persen'] ?? 50);
    $todayDate = now()->toDateString();
    $tomorrowDate = now()->addDay()->toDateString();
@endphp

@section('content')
<div class="mb-3">
    <a href="{{ route('kasir.transactions.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Daftar Transaksi
    </a>
</div>

<form id="kasirCreateBookingForm"
      action="{{ route('kasir.transactions.store') }}"
      method="POST"
      data-dp-percent="{{ $dpPersen }}">
    @csrf

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card-clean p-4 h-100">
                <div class="mb-3 pb-2 border-bottom">
                    <h6 class="fw-bold text-dark mb-0">Data Pelanggan &amp; Jadwal</h6>
                    <small class="text-muted">Pilih akun terdaftar atau buat catatan walk-in</small>
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Tipe Pelanggan</label>
                    <div class="d-flex gap-3">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="customer_mode" id="modeExisting" value="existing"
                                   {{ old('customer_mode', 'existing') === 'existing' ? 'checked' : '' }}>
                            <label class="form-check-label small" for="modeExisting">Pelanggan Terdaftar</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="customer_mode" id="modeWalkin" value="walkin"
                                   {{ old('customer_mode') === 'walkin' ? 'checked' : '' }}>
                            <label class="form-check-label small" for="modeWalkin">Walk-In / WhatsApp</label>
                        </div>
                    </div>
                </div>

                <div id="existingCustomerBox" class="mb-3">
                    <label for="customerSelect" class="form-label small fw-semibold">Pilih Akun Pelanggan</label>
                    <select name="user_id" id="customerSelect" class="form-select form-select-sm">
                        <option value="">-- Pilih Pelanggan --</option>
                        @foreach ($customers as $cust)
                            <option value="{{ $cust->id }}" {{ (string) old('user_id') === (string) $cust->id ? 'selected' : '' }}>
                                {{ $cust->name }} ({{ $cust->no_hp ?: $cust->email }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div id="walkinCustomerBox" class="d-none">
                    <div class="mb-3">
                        <label for="walkinName" class="form-label small fw-semibold">Nama Lengkap Pelanggan</label>
                        <input type="text" name="walkin_name" id="walkinName" value="{{ old('walkin_name') }}"
                               class="form-control form-control-sm" placeholder="Contoh: Budi Santoso">
                    </div>
                    <div class="mb-3">
                        <label for="walkinPhone" class="form-label small fw-semibold">Nomor HP / WhatsApp</label>
                        <input type="text" name="walkin_phone" id="walkinPhone" value="{{ old('walkin_phone') }}"
                               class="form-control form-control-sm" placeholder="081234567890">
                    </div>
                </div>

                <div class="crud-section-divider"><span>Jadwal Pengambilan (Create)</span></div>

                <div class="row g-3 mb-3">
                    <div class="col-md-6">
                        <label for="startDate" class="form-label small fw-semibold">Tanggal Ambil</label>
                        <input type="date" name="start_date" id="startDate"
                               value="{{ old('start_date', $todayDate) }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-md-6">
                        <label for="endDate" class="form-label small fw-semibold">Tanggal Kembali</label>
                        <input type="date" name="end_date" id="endDate"
                               value="{{ old('end_date', $tomorrowDate) }}" class="form-control form-control-sm" required>
                    </div>
                </div>

                {{-- Janji jam pengambilan untuk acuan hitungan 24 jam penuh --}}
                <div class="mb-3">
                    <label for="jamSewa" class="form-label small fw-semibold">Janji Jam Pengambilan</label>
                    <input type="time" name="jam_sewa" id="jamSewa"
                           value="{{ old('jam_sewa', '09:00') }}" class="form-control form-control-sm" required>
                    <small class="text-muted fs-xs">Acuan awal batas pengembalian berbasis 24 jam (diperbarui saat serah terima aktual).</small>
                </div>

                <div class="mb-3">
                    <label for="jaminanInput" class="form-label small fw-semibold">Jaminan Identitas (Alat Sewa)</label>
                    <input type="text" name="jaminan" id="jaminanInput"
                           value="{{ old('jaminan', $operational['syarat_jaminan'] ?? 'KTP Asli') }}"
                           class="form-control form-control-sm">
                </div>

                <div class="mb-3">
                    <label for="paidAmountInput" class="form-label small fw-semibold">Pembayaran Diterima di Counter (Rp)</label>
                    <input type="number" name="paid_amount" id="paidAmountInput" min="0"
                           value="{{ old('paid_amount', 0) }}" class="form-control form-control-sm">
                    <small class="text-muted fs-xs">Isi &gt; 0 jika pelanggan membayar langsung (otomatis berstatus terkonfirmasi).</small>
                </div>

                {{-- Pilihan metode pembayaran counter (aktif otomatis saat nominal > 0) --}}
                <div id="paymentMethodGroup" class="mb-3 {{ (int) old('paid_amount', 0) > 0 ? '' : 'd-none' }}">
                    <label for="paymentMethodSelect" class="form-label small fw-semibold">Metode Pembayaran</label>
                    <select name="payment_method" id="paymentMethodSelect" class="form-select form-select-sm">
                        <option value="cash" {{ old('payment_method', 'cash') === 'cash' ? 'selected' : '' }}>Cash / Tunai</option>
                        <option value="transfer" {{ old('payment_method') === 'transfer' ? 'selected' : '' }}>Transfer</option>
                    </select>
                </div>

                <div class="mb-3">
                    <label for="catatanInput" class="form-label small fw-semibold">Catatan Tambahan (Opsional)</label>
                    <textarea name="catatan" id="catatanInput" rows="2" class="form-control form-control-sm"
                              placeholder="Misal: titip frame cadangan, konfirmasi via WA">{{ old('catatan') }}</textarea>
                </div>

                <div class="p-3 rounded-3 bg-light border small">
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Durasi Sewa</span>
                        <strong id="kasirSummaryDays">1 hari</strong>
                    </div>
                    <div class="d-flex justify-content-between mb-1">
                        <span class="text-muted">Estimasi Total</span>
                        <strong id="kasirSummaryTotal" class="text-wb-green">Rp 0</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Minimal DP ({{ $dpPersen }}%)</span>
                        <strong id="kasirSummaryMinDp">Rp 0</strong>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card-clean p-4 h-100 d-flex flex-column">
                <div class="d-flex justify-content-between align-items-center mb-3 pb-2 border-bottom">
                    <div>
                        <h6 class="fw-bold text-dark mb-0">Pilih Perlengkapan &amp; Item</h6>
                        <small class="text-muted">Sisa stok dihitung otomatis dari booking aktif</small>
                    </div>
                    <span class="badge bg-wb-green-soft">Stok Real-Time</span>
                </div>

                <div class="table-responsive flex-grow-1">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr class="small text-muted">
                                <th>Nama Item</th>
                                <th>Kategori</th>
                                <th>Harga</th>
                                <th>Tersedia</th>
                                <th class="text-end">Jumlah</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($equipments as $eq)
                                @php $isSaleEq = ($eq->type ?? 'sewa') === 'jual'; @endphp
                                <tr>
                                    <td class="fw-semibold small text-dark">
                                        {{ $eq->name }}
                                        @if ($isSaleEq)
                                            <span class="badge kasir-sale-badge">Beli Putus</span>
                                        @endif
                                    </td>
                                    <td><span class="text-muted fs-xs">{{ $eq->category->name ?? '-' }}</span></td>
                                    <td class="small">
                                        Rp {{ number_format($eq->price_per_day, 0, ',', '.') }}
                                        <span class="text-muted fs-xs">/{{ $isSaleEq ? 'unit' : 'hr' }}</span>
                                    </td>
                                    <td>
                                        <span class="badge {{ $eq->available_stock > 0 ? 'bg-success-subtle text-success-emphasis' : 'bg-danger-subtle text-danger-emphasis' }}">
                                            {{ $eq->available_stock }} / {{ $eq->stock_total }}
                                        </span>
                                    </td>
                                    <td class="text-end">
                                        <input type="number"
                                               name="items[{{ $eq->id }}]"
                                               value="{{ old('items.' . $eq->id, 0) }}"
                                               min="0"
                                               max="{{ $eq->available_stock }}"
                                               data-price="{{ $eq->price_per_day }}"
                                               data-type="{{ $eq->type ?? 'sewa' }}"
                                               data-name="{{ $eq->name }}"
                                               class="form-control form-control-sm kasir-qty-input d-inline-block"
                                               {{ $eq->available_stock < 1 ? 'disabled' : '' }}>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="text-center text-muted small py-4">Belum ada alat aktif.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div class="mt-3 pt-3 border-top text-end">
                    <button type="submit" class="btn btn-wb rounded-pill px-4 fw-semibold">
                        <i class="bi bi-check2-circle me-1"></i> Simpan Transaksi Manual
                    </button>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection
