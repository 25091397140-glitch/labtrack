// Tombol "Unduh PDF" membuka jendela cetak. Di sana pilih "Simpan sebagai PDF".
(function () {
  document.querySelectorAll('[data-print]').forEach(function (b) {
    b.addEventListener('click', function () { window.print(); });
  });
  if (/[?&]cetak=1/.test(location.search)) {
    window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 400); });
  }
})();
