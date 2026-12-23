@extends('layouts.admin')

@section('title', 'Pengaturan Sistem - WB Adventure')
@section('page-title', 'Pengaturan Operasional & Pembayaran')

@section('content')
@php
    $displayAccounts = old('accounts', $accounts);
    if (empty($displayAccounts)) {
        $displayAccounts = [['bank' => '', 'nomor' => '', 'atas_nama' => '']];
    }
    $qrisUrl   = !empty($qris['image']) ? asset('storage/' . ltrim($qris['image'], '/')) : null;
    $dendaTipe = old('denda_tipe', $settings['denda_tipe']);

    $activeTab = 'identitas';
    if ($errors->hasAny(['denda_tipe', 'denda_persen', 'denda_telat_per_hari', 'dp_minimal_persen', 'syarat_jaminan'])) {
        $activeTab = 'aturan';
    } elseif ($errors->hasAny(['accounts', 'accounts.*', 'qris_label', 'qris_image'])) {
        $activeTab = 'pembayaran';
    }
@endphp

<form id="adminSettingsForm" action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')

    {{-- Navigasi 3 Tab Sejajar & Simetris --}}
    <ul class="nav nav-pills nav-fill admin-settings-tabs gap-2 mb-4" id="settingsTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ $activeTab === 'identitas' ? 'active' : '' }}"
                    id="tab-identitas-btn"
                    data-bs-toggle="pill"
                    data-bs-target="#pane-identitas"
                    type="button"
                    role="tab">
                <i class="bi bi-shop me-1"></i> Identitas &amp; Kontak
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ $activeTab === 'aturan' ? 'active' : '' }}"
                    id="tab-aturan-btn"
                    data-bs-toggle="pill"
                    data-bs-target="#pane-aturan"
                    type="button"
                    role="tab">
                <i class="bi bi-shield-check me-1"></i> Aturan Sewa &amp; Denda
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link {{ $activeTab === 'pembayaran' ? 'active' : '' }}"
                    id="tab-pembayaran-btn"
                    data-bs-toggle="pill"
                    data-bs-target="#pane-pembayaran"
                    type="button"
                    role="tab">
                <i class="bi bi-credit-card-2-front me-1"></i> Rekening &amp; QRIS
            </button>
        </li>
    </ul>

    <div class="crud-section-divider"><span>Form Pengaturan (Update)</span></div>

    <div class="tab-content" id="settingsTabsContent">
        {{-- TAB 1: IDENTITAS & KONTAK --}}
        <div class="tab-pane fade {{ $activeTab === 'identitas' ? 'show active' : '' }}" id="pane-identitas" role="tabpanel">
            <div class="card-clean p-4">
                <div class="admin-card-header">
                    <div>
                        <h6 class="fw-bold text-dark mb-1">Identitas &amp; Kontak Basecamp</h6>
                        <small class="text-muted">Dipakai di halaman beranda, footer, dan tombol WhatsApp pelanggan.</small>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label setting-label">Nama Usaha</label>
                        <input type="text" name="nama_toko" class="form-control" value="{{ old('nama_toko', $settings['nama_toko']) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label setting-label">WhatsApp Admin (Awali 62)</label>
                        <input type="text" name="no_wa" class="form-control" value="{{ old('no_wa', $settings['no_wa']) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label setting-label">Jam Operasional</label>
                        <input type="text" name="jam_operasional" class="form-control" value="{{ old('jam_operasional', $settings['jam_operasional']) }}" required>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label setting-label">Alamat Basecamp</label>
                        <input type="text" name="alamat_basecamp" class="form-control" value="{{ old('alamat_basecamp', $settings['alamat_basecamp']) }}" required>
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB 2: ATURAN SEWA & DENDA --}}
        <div class="tab-pane fade {{ $activeTab === 'aturan' ? 'show active' : '' }}" id="pane-aturan" role="tabpanel">
            <div class="card-clean p-4">
                <div class="admin-card-header">
                    <div>
                        <h6 class="fw-bold text-dark mb-1">Aturan Sewa, DP &amp; Denda</h6>
                        <small class="text-muted">Ketentuan minimal DP pembayaran, syarat jaminan, dan hitungan denda telat.</small>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label setting-label">Skema Denda Telat</label>
                        <select id="dendaTipeSelect" name="denda_tipe" class="form-select" required>
                            <option value="persentase" {{ $dendaTipe === 'persentase' ? 'selected' : '' }}>Persentase dari Tarif Harian (%)</option>
                            <option value="nominal" {{ $dendaTipe === 'nominal' ? 'selected' : '' }}>Nominal Tetap / Hari (Rp)</option>
                        </select>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Minimal DP (%)</label>
                        <input type="number" name="dp_minimal_persen" class="form-control" value="{{ old('dp_minimal_persen', $settings['dp_minimal_persen']) }}" min="10" max="100" required>
                    </div>

                    <div class="col-md-6">
                        <div id="dendaPersenGroup" class="{{ $dendaTipe === 'persentase' ? '' : 'd-none' }}">
                            <label class="form-label small fw-semibold">Persentase Denda per Hari Terlambat</label>
                            <div class="input-group">
                                <input type="number" id="dendaPersenInput" name="denda_persen" class="form-control"
                                       value="{{ old('denda_persen', $settings['denda_persen']) }}" min="1" max="500">
                                <span class="input-group-text">% / hari</span>
                            </div>
                        </div>

                        <div id="dendaNominalGroup" class="{{ $dendaTipe === 'nominal' ? '' : 'd-none' }}">
                            <label class="form-label small fw-semibold">Tarif Denda Tetap per Hari</label>
                            <div class="input-group">
                                <span class="input-group-text">Rp</span>
                                <input type="number" id="dendaNominalInput" name="denda_telat_per_hari" class="form-control"
                                       value="{{ old('denda_telat_per_hari', $settings['denda_telat_per_hari']) }}" min="0">
                                <span class="input-group-text">/ hari</span>
                            </div>
                        </div>

                        <div id="dendaSimulationText" class="form-text fs-xs text-wb-green fw-medium mt-1"></div>
                        <div class="form-text fs-xs text-muted">
                            Toleransi: pengembalian di tanggal kembali yang sama tidak kena denda; denda dihitung jika lewat hari.
                        </div>
                    </div>

                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Syarat Jaminan Ambil Alat</label>
                        <input type="text" name="syarat_jaminan" class="form-control" value="{{ old('syarat_jaminan', $settings['syarat_jaminan']) }}" required>
                        <div class="form-text fs-xs text-muted">Ditampilkan pada halaman checkout dan ketentuan sewa pelanggan.</div>
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB 3: REKENING & QRIS --}}
        <div class="tab-pane fade {{ $activeTab === 'pembayaran' ? 'show active' : '' }}" id="pane-pembayaran" role="tabpanel">
            <div class="card-clean p-4">
                <div class="row g-4">
                    {{-- Kiri: Daftar Rekening --}}
                    <div class="col-lg-7 admin-settings-divider-lg">
                        <div class="admin-toolbar">
                            <div>
                                <h6 class="fw-bold text-dark mb-0">Rekening Bank &amp; E-Wallet</h6>
                                <small class="text-muted">Pisahkan masing-masing rekening agar jelas bagi pelanggan.</small>
                            </div>
                            <button type="button" id="addAccountRowBtn" class="btn btn-sm btn-outline-wb admin-btn-outline-pill">
                                <i class="bi bi-plus-lg me-1"></i> Tambah Rekening
                            </button>
                        </div>

                        <div id="paymentAccountsList" class="d-flex flex-column gap-3">
                            @foreach ($displayAccounts as $idx => $acc)
                                <div class="account-row-card p-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="badge bg-wb-green-soft account-row-num">#{{ $idx + 1 }}</span>
                                        <button type="button"
                                                class="btn btn-sm btn-outline-danger admin-btn-remove-acc btn-remove-account"
                                                {{ count($displayAccounts) <= 1 ? 'disabled' : '' }}>
                                            <i class="bi bi-trash me-1"></i> Hapus
                                        </button>
                                    </div>
                                    <div class="row g-2">
                                        <div class="col-md-4">
                                            <label class="form-label setting-sub-label">Bank / E-Wallet</label>
                                            <input type="text"
                                                   name="accounts[{{ $idx }}][bank]"
                                                   class="form-control form-control-sm input-account-bank"
                                                   value="{{ $acc['bank'] ?? '' }}"
                                                   placeholder="Contoh: BCA / SeaBank"
                                                   required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label setting-sub-label">Nomor Rekening / HP</label>
                                            <input type="text"
                                                   name="accounts[{{ $idx }}][nomor]"
                                                   class="form-control form-control-sm input-account-nomor"
                                                   value="{{ $acc['nomor'] ?? '' }}"
                                                   placeholder="1234567890"
                                                   required>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label setting-sub-label">Atas Nama</label>
                                            <input type="text"
                                                   name="accounts[{{ $idx }}][atas_nama]"
                                                   class="form-control form-control-sm input-account-atas-nama"
                                                   value="{{ $acc['atas_nama'] ?? '' }}"
                                                   placeholder="WB Adventure Subang"
                                                   required>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>

                    {{-- Kanan: QRIS --}}
                    <div class="col-lg-5 admin-settings-right-lg">
                        <div class="mb-3">
                            <h6 class="fw-bold text-dark mb-0">Pembayaran QRIS</h6>
                            <small class="text-muted">Unggah kode QRIS resmi WB Adventure (opsional).</small>
                        </div>

                        <div class="d-flex justify-content-center mb-3">
                            <div class="qris-preview-box qris-preview-box-sm">
                                <img id="qrisPreviewImg"
                                     src="{{ $qrisUrl ?? '' }}"
                                     alt="Preview QRIS WB Adventure"
                                     class="qris-preview-img {{ $qrisUrl ? '' : 'd-none' }}">
                                <div id="qrisPreviewEmpty" class="text-center text-muted fs-xs px-2 {{ $qrisUrl ? 'd-none' : '' }}">
                                    <i class="bi bi-qr-code fs-2 d-block mb-1"></i>
                                    Belum ada QRIS
                                </div>
                            </div>
                        </div>

                        <div class="mb-2">
                            <label class="form-label small fw-semibold mb-1">Label / Keterangan QRIS</label>
                            <input type="text"
                                   name="qris_label"
                                   class="form-control form-control-sm"
                                   value="{{ old('qris_label', $qris['label']) }}"
                                   placeholder="Contoh: QRIS WB Adventure">
                        </div>

                        <div class="mb-2">
                            <label class="form-label small fw-semibold mb-1">Upload Gambar QRIS (JPG/PNG/WEBP)</label>
                            <input type="file" id="qrisImageInput" name="qris_image" class="form-control form-control-sm" accept="image/*">
                            <div class="form-text fs-xs">Maksimal 2 MB.</div>
                        </div>

                        @if ($qrisUrl)
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="hapus_qris" value="1" id="hapusQrisCheck">
                                <label class="form-check-label small text-danger" for="hapusQrisCheck">
                                    Hapus gambar QRIS saat ini
                                </label>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-4 d-flex justify-content-end">
        <button type="submit" class="btn btn-wb admin-btn-save-pill">
            <i class="bi bi-save me-1"></i> Simpan Semua Pengaturan
        </button>
    </div>
</form>

<template id="accountRowTemplate">
    <div class="account-row-card p-3">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <span class="badge bg-wb-green-soft account-row-num">#__INDEX__</span>
            <button type="button" class="btn btn-sm btn-outline-danger admin-btn-remove-acc btn-remove-account">
                <i class="bi bi-trash me-1"></i> Hapus
            </button>
        </div>
        <div class="row g-2">
            <div class="col-md-4">
                <label class="form-label fs-xs fw-semibold text-muted mb-1">Bank / E-Wallet</label>
                <input type="text"
                       name="accounts[__INDEX__][bank]"
                       class="form-control form-control-sm input-account-bank"
                       placeholder="Contoh: SeaBank / BRI / DANA"
                       required>
            </div>
            <div class="col-md-4">
                <label class="form-label fs-xs fw-semibold text-muted mb-1">Nomor Rekening / HP</label>
                <input type="text"
                       name="accounts[__INDEX__][nomor]"
                       class="form-control form-control-sm input-account-nomor"
                       placeholder="901234567890"
                       required>
            </div>
            <div class="col-md-4">
                <label class="form-label fs-xs fw-semibold text-muted mb-1">Atas Nama</label>
                <input type="text"
                       name="accounts[__INDEX__][atas_nama]"
                       class="form-control form-control-sm input-account-atas-nama"
                       placeholder="WB Adventure Subang"
                       required>
            </div>
        </div>
    </div>
</template>
@endsection
