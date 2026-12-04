// Judul muncul per kata memakai GSAP + ScrollTrigger.
// Dimuat setelah gsap.min.js dan ScrollTrigger.min.js (lihat includes/footer.php).
(function () {
  var root = document.documentElement;
  var reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
  // Bila GSAP gagal dimuat atau pengguna memilih kurangi gerakan, judul tampil apa adanya
  if (reduce || !window.gsap || !window.ScrollTrigger) { return; }
  gsap.registerPlugin(ScrollTrigger);

  // Harus sama dengan aturan "visibility:hidden" di style.css
  var TITLES = '.head h1, .page > h3, h2.sec, .auth-headline, .auth-box h1, .auth-box h2';
  var HERO = '.head h1, .page > h3, .auth-headline, .auth-box h1, .auth-box h2';

  // Pecah teks judul jadi kata, tiap kata dibungkus topeng supaya bisa "naik" dari bawah
  function splitWords(el) {
    var label = el.textContent.replace(/\s+/g, ' ').trim();
    var words = [];
    Array.prototype.slice.call(el.childNodes).forEach(function (node) {
      if (node.nodeType !== 3) { return; }
      var frag = document.createDocumentFragment();
      node.textContent.split(/(\s+)/).forEach(function (part) {
        if (!part) { return; }
        if (/^\s+$/.test(part)) { frag.appendChild(document.createTextNode(' ')); return; }
        var mask = document.createElement('span');
        mask.className = 'w';
        mask.setAttribute('aria-hidden', 'true');
        var inner = document.createElement('span');
        inner.className = 'wi';
        inner.textContent = part;
        mask.appendChild(inner);
        frag.appendChild(mask);
        words.push(inner);
      });
      el.replaceChild(frag, node);
    });
    el.setAttribute('aria-label', label); // pembaca layar tetap membaca judul utuh
    return words;
  }

  document.querySelectorAll(TITLES).forEach(function (el) {
    var words = splitWords(el);
    if (!words.length) { return; }
    gsap.set(words, { yPercent: 115 });
    ScrollTrigger.create({
      trigger: el,
      start: 'top 90%',
      once: true,
      onEnter: function () {
        gsap.to(words, {
          yPercent: 0,
          duration: 0.85,
          ease: 'power4.out',
          stagger: 0.07,
          delay: el.matches(HERO) ? 0.15 : 0
        });
      }
    });
  });

  // Tombol dan lencana di sebelah judul halaman menyusul setelah judul
  var sisi = document.querySelectorAll('.head > :not(h1)');
  if (sisi.length) { gsap.from(sisi, { opacity: 0, y: 14, duration: 0.5, delay: 0.55, stagger: 0.08, ease: 'power2.out' }); }

  // Semua judul sudah siap: buka sembunyian (CSS) tanpa kedip
  root.classList.add('title-ready');
  ScrollTrigger.refresh();
})();
