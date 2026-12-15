@php
    $jumlahItem  = count($keranjang);
    $adaItemSewa = collect($keranjang)->contains(fn ($item) => !in_array($item['tipe'] ?? 'sewa', ['jual', 'beli'], true));
    $totalAwal   = collect($keranjang)->sum(fn ($item) => $item['harga'] * $item['qty']);
@endphp

<div class="card-header bg-white border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
    <h6 class="fw-bold mb-0 text-dark">
        Alat & Item Dipilih (<span id="jumlah-jenis-item">{{ $jumlahItem }}</span> jenis)
    </h6>
    @if ($jumlahItem > 0)
        <a href="{{ route('home') }}#katalog" class="btn btn-sm btn-outline-wb rounded-pill px-3">
            + Pilih Alat Lain
        </a>
    @endif
</div>

<div class="card-body p-0">
    @if (empty($keranjang))
        <div class="text-center py-5 px-4">
            <h6 class="fw-semibold text-dark mb-1">Keranjang masih kosong</h6>
            <p class="text-muted small mb-3">Pilih alat yang ingin disewa atau dibeli dari katalog.</p>
            <a href="{{ route('home') }}#katalog" class="btn btn-wb btn-sm rounded-pill px-4">
                Buka Katalog Alat
            </a>
        </div>
    @else
        {{-- Pertahankan tabel/daftar item keranjang yang sudah ada di sini --}}
    @endif
</div>

@if ($adaItemSewa)
    <div class="row g-2 mb-3">
        <div class="col-6">
            <label class="form-label small fw-semibold text-dark">Tanggal Ambil</label>
            <input type="date" id="tgl_sewa" name="tanggal_sewa" class="form-control"
                   value="{{ old('tanggal_sewa', date('Y-m-d')) }}" min="{{ date('Y-m-d') }}" required>
        </div>
        <div class="col-6">
            <label class="form-label small fw-semibold text-dark">Tanggal Kembali</label>
            <input type="date" id="tgl_kembali" name="tanggal_kembali" class="form-control"
                   value="{{ old('tanggal_kembali', date('Y-m-d', strtotime('+1 day'))) }}" min="{{ date('Y-m-d') }}" required>
        </div>
    </div>

    <div class="mb-3">
        <label class="form-label small fw-semibold text-dark">Janji Jam Pengambilan</label>
        <input type="time" id="jam_sewa" name="jam_sewa" class="form-control"
               value="{{ old('jam_sewa', '09:00') }}" required>
        <div class="form-text fs-xs">Dihitung per 24 jam penuh sejak waktu pengambilan.</div>
    </div>

    <div class="mb-3">
        <label class="form-label small fw-semibold text-dark">Jaminan Saat Pengambilan</label>
        <select name="jaminan" class="form-select" required>
            <option value="KTP Asli" {{ old('jaminan') === 'KTP Asli' ? 'selected' : '' }}>KTP Asli</option>
            <option value="SIM Asli" {{ old('jaminan') === 'SIM Asli' ? 'selected' : '' }}>SIM Asli</option>
            <option value="KTM / Kartu Pelajar Asli" {{ old('jaminan') === 'KTM / Kartu Pelajar Asli' ? 'selected' : '' }}>KTM / Kartu Pelajar Asli</option>
        </select>
    </div>
@endif

<script>
document.addEventListener('DOMContentLoaded', function () {
    const tglSewaEl    = document.getElementById('tgl_sewa');
    const tglKembaliEl = document.getElementById('tgl_kembali');
    const jamSewaEl    = document.getElementById('jam_sewa');
    const labelDurasi  = document.getElementById('label-durasi');
    const totalEstEl   = document.getElementById('total-estimasi') || document.getElementById('estimasi-total');

    function hitungHari24Jam() {
        if (!tglSewaEl || !tglKembaliEl) return 1;
        const tglAmbil   = tglSewaEl.value;
        const tglKembali = tglKembaliEl.value;
        const jamAmbil   = (jamSewaEl && jamSewaEl.value) ? jamSewaEl.value : '09:00';

        if (!tglAmbil || !tglKembali) return 1;

        const start = new Date(`${tglAmbil}T${jamAmbil}:00`);
        // Diasumsikan waktu kembali di jam yang sama pada tanggal kembali (1 blok = 24 jam)
        const end   = new Date(`${tglKembali}T${jamAmbil}:00`);

        if (isNaN(start.getTime()) || isNaN(end.getTime())) return 1;

        const selisihJam = (end.getTime() - start.getTime()) / (1000 * 60 * 60);
        if (selisihJam <= 0) return 1;

        return Math.max(1, Math.ceil(selisihJam / 24));
    }

    function perbaruiRingkasan() {
        const hari = hitungHari24Jam();
        if (labelDurasi) {
            labelDurasi.textContent = `${hari} hari (${hari * 24} jam)`;
        }

        let total = 0;
        document.querySelectorAll('.baris-keranjang').forEach((row) => {
            const harga = parseFloat(row.dataset.harga || 0);
            const qtyEl = row.querySelector('.input-qty, input[name*="qty"]');
            const qty   = qtyEl ? Math.max(1, parseInt(qtyEl.value || 1, 10)) : 1;
            const tipe  = (row.dataset.tipe || 'sewa').toLowerCase();
            const isBeli = tipe === 'jual' || tipe === 'beli';

            total += isBeli ? (harga * qty) : (harga * qty * hari);
        });

        if (totalEstEl) {
            totalEstEl.textContent = 'Rp ' + total.toLocaleString('id-ID');
        }
    }

    [tglSewaEl, tglKembaliEl, jamSewaEl].forEach((el) => {
        if (el) {
            el.addEventListener('change', perbaruiRingkasan);
            el.addEventListener('input', perbaruiRingkasan);
        }
    });

    document.addEventListener('change', function (e) {
        if (e.target && e.target.matches('.input-qty, input[name*="qty"]')) {
            perbaruiRingkasan();
        }
    });

    perbaruiRingkasan();
});
</script>