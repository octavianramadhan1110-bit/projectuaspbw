<span class="wb-realtime-clock d-inline-flex align-items-center gap-1 px-2 py-1 rounded-pill border bg-light text-dark small fw-medium text-nowrap" title="Waktu Indonesia Barat (Asia/Jakarta)">
    <i class="bi bi-clock text-wb-green"></i>
    <span data-wb-clock>--:--:-- WIB</span>
</span>

@once
<script>
(function () {
    if (window.__wbRealtimeClockInit) return;
    window.__wbRealtimeClockInit = true;

    const formatter = new Intl.DateTimeFormat('id-ID', {
        timeZone: 'Asia/Jakarta',
        day: 'numeric',
        month: 'long',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
        hour12: false
    });

    function formatWibClock(now) {
        const parts = {};
        formatter.formatToParts(now).forEach((p) => {
            parts[p.type] = p.value;
        });
        const hh = parts.hour === '24' ? '00' : parts.hour;
        return `${parts.day} ${parts.month} ${parts.year}, ${hh}:${parts.minute}:${parts.second} WIB`;
    }

    function updateClocks() {
        const text = formatWibClock(new Date());
        document.querySelectorAll('[data-wb-clock]').forEach((el) => {
            el.textContent = text;
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', () => {
            updateClocks();
            setInterval(updateClocks, 1000);
        });
    } else {
        updateClocks();
        setInterval(updateClocks, 1000);
    }
})();
</script>
@endonce
