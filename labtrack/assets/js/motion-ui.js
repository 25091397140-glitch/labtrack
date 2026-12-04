// Animasi LabTrack memakai Motion (motion.dev), versi dikunci supaya hasilnya konsisten.
import { animate, inView, stagger, hover, press } from "https://cdn.jsdelivr.net/npm/motion@14.11.1/+esm";

const root = document.documentElement;
const reduce = matchMedia("(prefers-reduced-motion: reduce)").matches;

if (!reduce) {
  root.classList.add("motion-ready");

  const INK = "#13222E";
  const spring = { type: "spring", duration: 0.7, bounce: 0 };

  // Daftar elemen yang muncul dengan animasi masuk. Harus sama dengan aturan "opacity:0" di style.css.
  const REVEAL = [
    ".page > :is(.ticket,.board,.empty,.alert,.card,.table-responsive)",
    ".page :is(.card,.table-responsive):not(.card .card, .card .table-responsive)",
    ".strip > div",
    ".shelf > .item",
  ].join(",");

  const done = new WeakSet();
  const urutan = (el) => {
    const saudara = [...el.parentElement.children].filter((n) => n.matches(REVEAL));
    return Math.min(saudara.indexOf(el), 6);
  };

  inView(REVEAL, (el) => {
    if (done.has(el)) return;
    done.add(el);
    animate(el, { opacity: [0, 1], y: [24, 0] }, { ...spring, delay: urutan(el) * 0.07 })
      .then(() => { el.style.transform = ""; });
  });

  // Sidebar masuk dari kiri, satu per satu
  animate(".side nav a", { opacity: [0, 1], x: [-14, 0] }, { delay: stagger(0.04), duration: 0.35, ease: "easeOut" })
    .then(() => document.querySelectorAll(".side nav a").forEach((a) => (a.style.transform = "")));

  // Halaman login dan daftar
  animate(
    ".auth-aside > :is(.brand,.auth-lead,.auth-note), .auth-box > :not(h1,h2)",
    { opacity: [0, 1], y: [22, 0] },
    { delay: stagger(0.07), ...spring }
  );
  animate(
    ".asset-tag",
    { opacity: [0, 1], boxShadow: ["0px 0px 0px #FFC72C", "6px 6px 0px #FFC72C"] },
    { delay: 0.35, duration: 0.5, ease: "easeOut" }
  );

  // ---------- hover dan tekan ----------
  const bayang = (px, warna) => `${px}px ${px}px 0px ${warna}`;

  // Tombol: terangkat saat hover, menekan saat diklik
  const TOMBOL = ".btn:not(.btn-link):not(:disabled):not(.disabled)";
  hover(TOMBOL, (el) => {
    const w = getComputedStyle(el).borderTopColor;
    animate(el, { x: -2, y: -2, boxShadow: [bayang(0, w), bayang(3, w)] }, { duration: 0.15 });
    return () => animate(el, { x: 0, y: 0, boxShadow: [bayang(3, w), bayang(0, w)] }, { duration: 0.2 });
  });
  press(TOMBOL, (el) => {
    animate(el, { scale: 0.96 }, { duration: 0.1 });
    return () => animate(el, { scale: 1 }, { type: "spring", duration: 0.35, bounce: 0.4 });
  });

  // Tiket permintaan dan kartu statistik: terangkat dengan bayangan keras
  hover(".ticket, .card.text-center", (el) => {
    animate(el, { y: -4, boxShadow: [bayang(0, INK), bayang(6, INK)] }, { duration: 0.2 });
    return () => animate(el, { y: 0, boxShadow: [bayang(6, INK), bayang(0, INK)] }, { duration: 0.25 });
  });

  // Baris rak alat: disorot kuning tipis, nama alat bergeser
  hover(".shelf > .item", (el) => {
    const judul = el.querySelector("h3");
    animate(el, { backgroundColor: ["rgba(255,199,44,0)", "rgba(255,199,44,0.18)"] }, { duration: 0.18 });
    if (judul) animate(judul, { x: 6 }, { type: "spring", duration: 0.4, bounce: 0.3 });
    return () => {
      animate(el, { backgroundColor: ["rgba(255,199,44,0.18)", "rgba(255,199,44,0)"] }, { duration: 0.25 });
      if (judul) animate(judul, { x: 0 }, { duration: 0.25 });
    };
  });

  // Angka di strip statistik membesar sedikit
  document.querySelectorAll(".strip .num").forEach((n) => (n.style.transformOrigin = "left bottom"));
  hover(".strip > div", (el) => {
    const n = el.querySelector(".num");
    if (n) animate(n, { scale: 1.1 }, { type: "spring", duration: 0.4, bounce: 0.35 });
    return () => { if (n) animate(n, { scale: 1 }, { duration: 0.25 }); };
  });

  // Daftar kecil di papan peminjam, chip kode unit, dan menu sidebar
  hover(".board li", (el) => {
    animate(el, { x: 6 }, { type: "spring", duration: 0.35, bounce: 0.3 });
    return () => animate(el, { x: 0 }, { duration: 0.2 });
  });
  hover(".chip", (el) => {
    animate(el, { y: -3 }, { type: "spring", duration: 0.3, bounce: 0.5 });
    return () => animate(el, { y: 0 }, { duration: 0.2 });
  });
  hover(".side nav a:not(.active)", (el) => {
    animate(el, { x: 5 }, { duration: 0.15 });
    return () => animate(el, { x: 0 }, { duration: 0.2 });
  });
}
