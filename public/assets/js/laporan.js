// Cetak otomatis bila laporan dibuka dengan ?cetak=1 (dari iframe tersembunyi
// di aplikasi). Setelah dialog cetak ditutup, iframe dihapus dari halaman induk.
(function () {
    'use strict';
    if (document.body.dataset.cetak !== '1') return;

    window.addEventListener('load', function () {
        window.focus();
        setTimeout(function () { window.print(); }, 300);
    });

    window.addEventListener('afterprint', function () {
        try {
            var f = window.frameElement;
            if (f && f.parentNode) f.parentNode.removeChild(f);
        } catch (e) { /* dibuka di tab sendiri: biarkan */ }
    });
})();
