# Design Plan — Staff Views Redesign (Kasir, Kasir Makanan, Check-in, Admin)

Status: SEBAGIAN DIEKSEKUSI LANGSUNG (overcase by user — "terapkan").

## Implemented (2026-12-07)
- [x] Finding #1 — 274 token `uppercase`/`tracking-widest|wider|wide|[0.2em]` dihapus dari 18 file staff view (pos, checkin, admin, layouts/admin). Eyebrow ALL-CAPS hilang, heading membawa hierarki.
- [x] Radius diseragamkan — 86 instance `rounded-2xl`/`rounded-3xl` → `rounded-xl` di seluruh staff view.
- [x] Verifikasi: 0 token tersisa, Blade compile OK, 168/168 test pass (PaymentPageTest diupdate ke heading baru), Pint clean.
- [x] Copy Telegram job diperbaiki ("receives notification" → Bahasa Indonesia).

## Remaining → SEMUA DIEKSEKUSI (2026-12-07, sesi lanjutan)
- [x] Finding #2 — emoji ikon fungsional → inline SVG:
  - Komponen baru `resources/views/components/sidebar-icon.blade.php` (@switch 10 pattern → SVG heroicons, tanpa `{!! !!}`)
  - `layouts/admin`: sidebar icon, Situs/Keluar, shortcut palette, heading notif
  - `pos/index`: riwayat/keluar/search/notif/Selesai/Ambil/Metode/Bayar/Jadwal/Cetak/Bagikan/success
  - `admin/verification`: Lihat Bukti, Verifikasi/Tolak, spinner
  - `admin/dashboard`: quick links Verifikasi/Reservasi/Laporan
  - `admin/users`: Password/Edit/Hapus (trash SVG), heading & tombol simpan/reset
  - `admin/products`: header chip, hint & tombol simpan
  - `checkin`: bottomnav (camera/ticket/clock SVG), scanner hasil sukses/gagal (check/x SVG), Ganti Kamera, tiket Cetak/Bagikan/success
  - Emoji DIPERTAHANKAN hanya sebagai badge konten: ikon kategori produk, tipe unit, metode bayar (💵📱🏦), mascot 🤖, ilustrasi empty-state, sapaan 👋🌿
- [x] Finding #3 — checkin responsive: area scan `min-h-56 sm:min-h-72 lg:min-h-80`; tombol Validasi & Ganti Kamera `min-h-[44px]`; pos/riwayat & checkin/riwayat sudah punya pola card mobile (`.rtable` / `md:hidden`) ✅; tombol Bayar Tiket sudah py-3.5 ✅; sticky tombol pos py-3 (≥44px)
- [x] Motion pass — `.card-hover-lift` & `.button-hover-grow` hover transform dihapus dari `resources/css/app.css`; hover-translate/scale dekoratif di quick links & shortcut chips dihapus; `→` di tombol "Rincian & Bayar" dihapus
- [x] Admin dashboard — pulse "live" sudah ada ("Sistem aktif" badge, lime ping) — dipertahankan sebagai satu elemen berkesan
- [x] Bug fix styling: typo class invalid `font-boldst` (30×), `text-teal-300st` (2×), `text-[10px]st`, `mt-1st`, `px-4st` (padding banner maintenance hilang) — semua diperbaiki
- [x] `npm run build` (app.css berubah), view cache di-rebuild, 168/168 test pass

## Ronde 2 — Public views (2026-12-07)
- [x] **home.blade.php**: 6 query DB inline → `PageController::home()` (stat unit/package/reservation/visitor/product, menu 4 kategori, gallery). Route `Route::view('/')` → `Route::get('/', [PageController::class, 'home'])`.
- [x] **Bug fix**: grid Souvenir & UMKM di homepage tak terjangkau (hanya 2 tab) → tab 🎁 Souvenir & 🏪 UMKM ditambahkan, semua hitungan tab dinamis dari DB, `flex-wrap` untuk mobile.
- [x] Eyebrow ALL-CAPS dihapus: home (2), status-search (3), login (2), layouts/app (3).
- [x] Radius 2xl/3xl → xl: home (42), checkout (6), status-search (4), login (1).
- [x] Motion pass: hover:-translate-y dihapus — home (21), status-search (3), login (1), layouts/app (2).
- [x] **checkout.blade.php**: 4 inline `onclick` → `addEventListener` (tab-unit, tab-tiket, midtrans-pay-btn, data-copy) — sesuai aturan "view tanpa inline JS handler".
- [x] Inspeksi: product-card, unit-card, action-buttons, form-input-group, maintenance, chatbot — bersih (chatbot bubble rounded-2xl dipertahankan, bentuk bubble chat disengaja).
- [x] Verifikasi: semua compiled views `php -l` valid, 168/168 test pass, GET / → 200.

## Ronde 3 — better-ui polish + konsistensi konten (2026-12-07)
- [x] Emoji fungsional → SVG: admin/logs (download, trash), activity (trash), reports (download, printer, search), payments (card chip), maintenance admin (wrench/check-circle state SVG, eye preview link, tombol emoji dihapus, `→` trailing dihapus).
- [x] Typo class: `text-xsst` (maintenance), `rounded--xl` ×4 (pos/index).
- [x] `app.css`: shim `@media (forced-colors: active)` ring→transparent border; `-webkit-tap-highlight-color: transparent`; `:hover` custom dibungkus `@media (hover: hover)`.
- [x] `overscroll-contain` di 11 overlay/modal/panel scrollable.
- [x] Outline gambar konten (`outline-black/10` inset): home unit/gallery, pos produk, checkout kartu.
- [x] **Konsistensi tabel**: 11 thead rows disatukan → `text-xs font-semibold text-gray-500`; `th` font-bold→font-semibold dalam blok `<thead>`; `tabular-nums` di 14 sel/span uang (reports, pos/riwayat tfoot, checkin/riwayat tfoot, pos/index harga/total/struk); dashboard leaderboard + `overflow-x-auto`.
- [x] **Konsistensi form**: konvensi radius proporsional ukuran — kontrol standar (py≥2.5) `rounded-xl` (checkout 13 input di-upgrade), kontrol compact filter (py≤2) tetap `rounded-lg`.
- [x] Verifikasi: compiled views valid, 168/168 pass, build CSS OK.

## Ronde 4 — modern-web-guidance compliance (2026-12-07)
- [x] `autofill-sign-in-form`: login — `autocomplete="username"` + `spellcheck="false"` (email), `label for`/`id` diasosiasikan, **toggle show/hide password** (eye SVG), emoji banner error → alert SVG, emoji submit dihapus. Forgot-password link TIDAK ditambahkan (route reset belum ada — tidak mengarang fitur).
- [x] Checkout: `autocomplete` di 5 input (name/name/tel/tel/email).
- [x] `platform-controls-dismiss-dialog`: Esc dismiss di 11 modal Alpine (pos checkout/schedule/receipt; admin products/units ×3/users ×2/reservations detail/verification proof) via `@keydown.escape.window`.
- [x] `responsive-table`: `tabindex="0" role="region" aria-label` di 10 wrapper tabel scrollable (keyboard-scrollable); pola `.rtable` sudah sesuai label-injection + `thead display:none` mandatory.
- [x] `prevent-page-scroll-under-modal-dialog`: overscroll-contain (ronde sebelumnya) dipertahankan sebagai progressive enhancement; TANPA body overflow lock (guide melarang — layout shift).
- [x] Verifikasi: compiled views valid, 168/168 pass.

## Ronde 5 — audit mobile 390px (adaptasi skill desktop-to-mobile, 2026-12-07)
- [x] Touch targets: POS keypad angka `py-2`→`py-3` (≥44px, 13 tombol), quick amount + toolbar chips (Uang Pas/Reset/Kalkulator) `py-2`→`py-2.5`.
- [x] Forms: tinggi field checkout (14 input) & login (2 input) `py-2.5`→`py-3` (~48px sesuai guidance 48–56px).
- [x] Section padding: home 2 section gradient seragam `py-16` → `py-12 sm:py-16` (reduksi mobile); hero & CTA lain sudah responsif.
- [x] Nav 390px: public bottom nav 3 tab = navItems desktop ✓; checkin bottom nav ✓; admin drawer hamburger ✓; pos header compact ✓.
- [x] Tabel mobile: semua punya fallback (rtable / md:hidden cards / overflow-x-auto+region) ✓.
- [x] Overflow: 0 width tetap >350px; grid-cols-3/4 tersisa semuanya intentional (bottom nav, keypad, chip statistik non-interaktif) ✓.
- [x] Verifikasi: compiled views valid, 168/168 pass.
- Flags human review (tanpa browser): chip sekunder <44px di toolbar kasir; body text `text-sm` (14px) konvensi existing; render 390px nyata belum diverifikasi visual.

## Ronde 6 — Sistem ikon premium terpadu (2026-12-07)
- [x] Komponen baru `resources/views/components/icon.blade.php` — 65 ikon outline (Heroicons v2 + Lucide untuk gap: utensils/coffee/gift/shirt/store/tent/building/mountain/trophy/bot/paperclip/inbox), viewBox 24, stroke 2, `currentColor`, `aria-hidden`.
- [x] 310 emoji → ikon: ~285 via Blade markup (`<x-icon>`), ~25 via JS map → SVG string + `x-html` (emojiFor→iconFor pos, categoryEmoji→categoryIcon products, typeIcon units/riwayat, itemIcon, methodChipLabel emoji dihapus, statusEmoji→statusIcon, medalIcon, paymentMethods icons, filter tabs home).
- [x] Helper JS per komponen: `svgIcon()`/`filterIcon()`/`typeIcon()`/`categoryIcon()`/`itemIcon()`/`medalIcon()` — satu gaya, currentColor.
- [x] Bug fix: tag `<p>` stat home tanpa `>` penutup (sisa Ronde 2); typo `font-boldst` di status-search; emoji alert() checkout dibersihkan; `→` trailing layouts/admin.
- [x] Motion: `group-hover:scale-110`/`hover:-translate-y-2` dekoratif dihapus (feature cards, contact boxes, header pos, unit cards).
- [x] Sisa 20 emoji = konten, bukan ikon: persona copy bot (👋😊😖🫣👀🎉🎊💪⚙🤖), glyph ✓✕, penutup struk (🌿 🏕️).
- [x] Verifikasi: 50 nama ikon terpakai ⊆ 65 terdefinisi; compiled views valid; 168/168 test pass.

## Scope
Permukaan: POS kasir (`resources/views/pos/index.blade.php`), kasir makanan (file sama, flag `foodOnly`),
POS riwayat (`resources/views/pos/riwayat.blade.php`), check-in scanner/tiket/riwayat
(`resources/views/checkin/*.blade.php`), admin (`resources/views/admin/*.blade.php` via `layouts/admin`).

## Design tokens (satu sistem untuk seluruh permukaan staff)

Color:
- ink: #0f172a (heading)
- body: #475569
- surface: #ffffff (card) di atas page #f8fafc
- hairline: #e2e8f0
- action-primary: #059669 (emerald-600) — aksi utama semua view
- accent-fnb: #d97706 (amber-600) — KASIR MAKANAN saja (distinct, disengaja)
- scanner-bg: #042f2e (teal-950), scanner-accent: #2dd4bf (teal-400) — check-in dark theme (disengaja)
- success #16a34a · warning #d97706 · danger #dc2626

Type:
- Satu family: system sans (Roboto via app.css). Tidak ada display face terpisah.
- Heading: weight 800, tracking-tight. Section: 700. Body: 400/500. Meta: 12px sentence-case slate-500.
- Skala: 28 / 22 / 18 / 15 / 13 / 12 px.
- Prose ≤ 70ch. Angka data: tabular-nums, satu warna aksen, tanpa gradient text.

Radius (seragam, berhenti mencampur):
- card: rounded-xl
- input / button: rounded-lg
- pill / badge: rounded-full

Motion:
- Hanya transisi yang menjawab aksi user (buka/tutup panel, konfirmasi, expand).
- Hapus hover-translate / hover-scale dekoratif pada setiap card.
- Satu elemen berkesan: pulse "live" emerald pada KPI admin dashboard. Sisanya tenang.

Icons:
- Ikon fungsional (nav, aksi, status): inline SVG (heroicons-outline), stroke 1.5–2, ukuran 16/20/24.
- Emoji: hanya untuk badge konten dekoratif (mis. tipe unit), bukan untuk nav/aksi/status.

## Per-view changes

### 1. POS kasir + kasir makanan (`pos/index.blade.php`)
- Hapus eyebrow ALL-CAPS (`text-[9–11px] uppercase tracking-*`); ganti jadi label section 13px sentence-case slate-500 bila perlu.
- Seragamkan radius card produk ke rounded-xl; input/tombol rounded-lg.
- Mobile: keranjang jadi sticky bottom bar (total + tombol bayar); katalog single-column di <sm.
- Target sentuh ≥44px pada tombol produk & aksi keranjang.
- Ganti emoji ikon fungsional (riwayat, notif, calc, uang pas) dengan inline SVG; emoji tipe produk boleh tetap sebagai badge.
- Pertahankan aksen: hijau/lime untuk kasir utama, amber untuk kasir makanan (sudah ada, jangan dihapus).

### 2. POS riwayat (`pos/riwayat.blade.php`)
- Hapus/ turunkan ALL-CAPS pada thead & label total; header tabel sentence-case 12px slate-500.
- Mobile: tabel → card list (sudah sebagian; lengkapi agar tidak overflow horizontal).
- Angka total/harga: tabular-nums, satu warna aksen.

### 3. Check-in scanner (`checkin/scanner.blade.php`)
- Pertahankan dark teal (disengaja, low-light).
- Phone sempit (<sm): stat grid single-column; area scan dominan (min-height lebih besar).
- Tablet (md+): area scan membesar, stat 4 kolom.
- Target sentuh ≥44px pada tombol scan/manual.
- Ganti emoji status (✅/⛔) dengan inline SVG success/danger agar konsisten & accessible.

### 4. Check-in tiket (`checkin/tiket.blade.php`)
- Phone-first single column; sticky total bar di bawah.
- Hapus eyebrow ALL-CAPS.
- Item keranjang sebagai card full-width di mobile.

### 5. Check-in riwayat (`checkin/riwayat.blade.php`)
- Mobile: card list, bukan tabel horizontal.
- Hapus eyebrow ALL-CAPS.

### 6. Admin (`admin/*.blade.php`, `layouts/admin`)
- Hapus eyebrow ALL-CAPS di semua halaman admin.
- Seragamkan radius card ke rounded-xl.
- KPI dashboard: satu aksen emerald + pulse live; tanpa gradient text pada angka.
- Tabel: sticky header (sudah), zebra opsional, angka tabular-nums.
- Ganti emoji ikon fungsional (menu, aksi) dengan inline SVG; emoji boleh untuk ikon modul dekoratif.

## Acceptance criteria
- Tidak ada `uppercase tracking-widest|tracking-[0.` pada heading staff view.
- Radius card seragam (rounded-xl); input/button rounded-lg.
- Semua view staff single-column readable di 360px tanpa horizontal scroll.
- Target sentuh ≥44px pada kontrol utama.
- Ikon fungsional = inline SVG; emoji hanya badge konten.
- Aksen distinct kasir makanan (amber) dan scanner (dark teal) dipertahankan.

## Out of scope
- Logika bisnis, API, routing, database.
- Tema publik (home/checkout) — sudah ditangani terpisah.
