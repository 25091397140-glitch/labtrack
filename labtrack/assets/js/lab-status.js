// Saklar status lab (admin) dan penanda status lab (peminjam).
(function () {
  var apiUrl = document.body.getAttribute('data-lab-url');
  if (!apiUrl) { return; }

  var form = document.querySelector('[data-lab-form]');
  var sw = document.querySelector('[data-lab-switch]');
  var lamps = document.querySelectorAll('[data-lab-lamp]');
  var notes = document.querySelectorAll('[data-lab-note]');

  // Terapkan status ke semua penanda di halaman
  function render(buka, teks, sejak) {
    document.querySelectorAll('[data-lab-text]').forEach(function (el) { el.textContent = teks; });
    document.querySelectorAll('[data-lab-since]').forEach(function (el) { el.textContent = sejak || ''; });
    lamps.forEach(function (el) { el.classList.toggle('off', !buka); });
    notes.forEach(function (el) { el.hidden = buka; });
    if (sw) {
      sw.setAttribute('aria-checked', buka ? 'true' : 'false');
      form.querySelector('[data-lab-next]').value = buka ? 'tutup' : 'buka';
    }
  }

  function dariData(d) { render(d.buka, d.teks, d.sejak); }

  // Admin menekan saklar: geser dulu (terasa instan), simpan di belakang layar
  if (form && sw) {
    form.addEventListener('submit', function (ev) {
      ev.preventDefault();
      if (sw.getAttribute('aria-busy') === 'true') { return; }

      var sebelum = sw.getAttribute('aria-checked') === 'true';
      var data = new FormData(form);          // berisi token CSRF dan status tujuan
      sw.setAttribute('aria-busy', 'true');
      render(!sebelum, !sebelum ? 'Lab buka' : 'Lab tutup', 'menyimpan...');

      fetch(form.action, {
        method: 'POST',
        body: data,
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'fetch', 'Accept': 'application/json' }
      })
        .then(function (r) { return r.json().then(function (j) { return { ok: r.ok, j: j }; }); })
        .then(function (res) {
          if (!res.ok) { throw new Error(res.j.pesan || 'Gagal menyimpan'); }
          dariData(res.j);
        })
        .catch(function (err) {
          render(sebelum, sebelum ? 'Lab buka' : 'Lab tutup', 'gagal menyimpan');
          sw.title = err.message;
        })
        .then(function () { sw.removeAttribute('aria-busy'); });
    });
  }

  // Cek status terbaru tiap 20 detik, supaya peminjam melihat perubahan tanpa memuat ulang halaman
  setInterval(function () {
    if (document.hidden || (sw && sw.getAttribute('aria-busy') === 'true')) { return; }
    fetch(apiUrl, { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
      .then(function (r) { return r.ok ? r.json() : null; })
      .then(function (d) { if (d && d.ok) { dariData(d); } })
      .catch(function () {});
  }, 20000);
})();
