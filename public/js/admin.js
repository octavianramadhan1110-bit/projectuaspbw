/* ==========================================================================
   WB Adventure - Admin Module Script
   Scope: resources/views/layouts/admin.blade.php & resources/views/admin/**
   ========================================================================== */

document.addEventListener('DOMContentLoaded', function () {
    initEquipmentPhotoPreview();
});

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
