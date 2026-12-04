<script>
if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
  document.documentElement.classList.add('motion-ok', 'title-ok');
  // Bila Motion gagal dimuat (offline), tampilkan konten apa adanya
  setTimeout(function () {
    var h = document.documentElement;
    if (!h.classList.contains('motion-ready')) h.classList.add('motion-late');
    if (!h.classList.contains('title-ready')) h.classList.add('title-late');
  }, 2500);
}
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Barlow+Semi+Condensed:wght@500;600;700&family=Public+Sans:wght@400;500;600&display=swap" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="<?= e(asset('assets/css/style.css')) ?>" rel="stylesheet">
