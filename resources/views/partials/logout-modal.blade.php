@auth
<div class="modal fade" id="logoutConfirmModal" tabindex="-1" aria-labelledby="logoutConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-sm">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-bottom">
                <h6 class="modal-title fw-bold text-dark" id="logoutConfirmModalLabel">
                    <i class="bi bi-box-arrow-right text-danger me-2"></i>Konfirmasi Logout
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body py-3">
                <p class="mb-1 fw-semibold text-dark small">Apakah Anda yakin ingin keluar dari akun?</p>
                <p class="mb-0 text-muted fs-xs">Anda perlu masuk kembali untuk melanjutkan transaksi atau mengakses panel akun.</p>
            </div>
            <div class="modal-footer border-top pt-2">
                <button type="button" class="btn btn-light btn-sm rounded-3 px-3" data-bs-dismiss="modal">
                    Batal
                </button>
                <form action="{{ route('logout') }}" method="POST" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-danger btn-sm rounded-3 px-3 fw-semibold">
                        Ya, Logout
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endauth
