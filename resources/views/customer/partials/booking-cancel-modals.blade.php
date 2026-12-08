{{-- MODAL KONFIRMASI BATALKAN PESANAN PENDING --}}
<div class="modal fade" id="cancelPendingModal" tabindex="-1" aria-labelledby="cancelPendingModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <form id="cancelPendingForm" method="POST" action="">
                @csrf
                <div class="modal-header border-bottom">
                    <h6 class="modal-title fw-bold text-dark" id="cancelPendingModalLabel">Batalkan Pesanan</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted mb-3">
                        Kamu yakin ingin membatalkan pesanan <strong class="text-wb-green" id="cancelPendingCode"></strong>?
                        Stok alat pada jadwal tersebut akan otomatis dilepas kembali.
                    </p>
                    <div class="mb-0">
                        <label for="cancelPendingReason" class="form-label small fw-semibold text-dark">Alasan Pembatalan (Opsional)</label>
                        <textarea id="cancelPendingReason" name="alasan" rows="2" class="form-control form-control-sm"
                                  placeholder="Contoh: Salah pilih tanggal atau berubah rencana"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light btn-sm rounded-pill px-3" data-bs-dismiss="modal">Kembali</button>
                    <button type="submit" class="btn btn-danger btn-sm rounded-pill px-3 fw-semibold">Ya, Batalkan Pesanan</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- MODAL AJUKAN BATAL / HUBUNGI ADMIN (CONFIRMED) --}}
<div class="modal fade" id="requestCancelModal" tabindex="-1" aria-labelledby="requestCancelModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <form id="requestCancelForm" method="POST" action="">
                @csrf
                <div class="modal-header border-bottom">
                    <h6 class="modal-title fw-bold text-dark" id="requestCancelModalLabel">Ajukan Pembatalan &amp; Refund</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning border-0 small mb-3">
                        Pesanan <strong id="requestCancelCode"></strong> sudah berstatus terkonfirmasi, sehingga pembatalan dan refund diproses resmi oleh Kasir/Admin.
                    </div>
                    <div class="mb-3">
                        <label for="requestCancelReason" class="form-label small fw-semibold text-dark">Alasan Pembatalan</label>
                        <textarea id="requestCancelReason" name="alasan" rows="3" class="form-control form-control-sm" required
                                  placeholder="Jelaskan alasan pembatalan untuk catatan Admin/Kasir..."></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top d-flex flex-wrap justify-content-between gap-2">
                    <a id="requestCancelWaBtn" href="#" target="_blank" rel="noopener"
                       class="btn btn-success btn-sm rounded-pill px-3 fw-semibold">
                        <i class="bi bi-whatsapp me-1"></i> Hubungi Admin via WA
                    </a>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-light btn-sm rounded-pill px-3" data-bs-dismiss="modal">Tutup</button>
                        <button type="submit" class="btn btn-wb btn-sm rounded-pill px-3 fw-semibold">Kirim Pengajuan</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
