# Audit UI — CMS Workbench (Panel Kelola Konten)

Tanggal: 2026-12-09 · Commit basis: `bb4cb88` · Scope: `@improve-ui cms`

## Design language

- **Audited surface**: CMS workbench — `resources/views/layouts/cms.blade.php` +
  `resources/views/cms/admin/{dashboard,articles/index,gallery/index}.blade.php`
  (routes `/cms`, `/cms/artikel`, `/cms/galeri`; role `admin,konten`).
  Halaman publik `/artikel` & `/galeri` = surface keluarga lain (di luar scope ini).
- **Design sources**: tanpa `DESIGN.md`. Guidance repo: `.agents/skills/frontend-design`
  (restraint, tipografi, anti-tell) & `.agents/skills/better-ui` ("detail yang sama
  dilakukan dua cara dalam proyek = finding"); audit presedent `design-plans/*.md`
  (govern surface publik, bukan workbench ini).
- **Documented decisions**: workbench redesigned pada `bb4cb88` (ledger statistik,
  manuscript sheet border-left emerald, judul Fraunces, dot status + label).
  Tidak ada keputusan terdokumentasi untuk*Kapitalisasi label status*.
- **Governing owners and consumers**: Tailwind v4 utilities; token font
  `--font-display`/`--font-sans` di `resources/css/app.css`; konvensi badge status
  uppercase app-wide: `admin/vouchers` (`AKTIF`/`NONAKTIF`), `admin/users` (`ADMIN`),
  `admin/packages` (`AKTIF`/`NONAKTIF`).
- **Explicit exceptions**: None documented.

## Findings

| # | Problem | Evidence | Proposed change | Scope | Confidence |
| --- | --- | --- | --- | --- | --- |
| 1 | Status artikel direpresentasikan **dua cara dalam satu workbench**: baris dasbor memakai dot + label sentence-case (`Terbit`/`Terjadwal`/`Draf`), tabel daftar artikel memakai dot + label kapital (`TERBIT`/`TERJADWAL`/`DRAF`); konvensi badge app-wide kapital (`AKTIF`, `ADMIN`). | `cms/admin/dashboard.blade.php:58-61` vs `cms/admin/articles/index.blade.php:96-99`; konvensi: `admin/vouchers/index.blade.php:149,155`; rule better-ui "same detail two ways = finding"; kedua view ter-render lewat route `cms.dashboard` & `cms.articles.index` (test 14/14 hijau). | Samakan workbench ke konvensi kapital dengan mempertahankan primitive dot redesign: label dasbor → `TERBIT`/`TERJADWAL`/`DRAF` (dot & warna tidak berubah). | `resources/views/cms/admin/dashboard.blade.php` (label status saja) | High |

## Improve first

**Finding 1** — satu detail (status artikel) tampil dua presentasi dalam surface yang
sama; koreksi trivial (tiga string di satu view) dan memulihkan konsistensi dengan
konvensi badge app-wide sekaligus mempertahankan bahasa redesign (dot + ledger).

## Candidates discarded (proof gate)

- Meta string pemisah `·` di dasbor (tell frontend-design) → konvensi proyek memakai
  `·` app-wide (homepage, admin cards) → counterevidence: deliberate convention.
- Tombol hapus galeri `opacity-0` sampai hover/focus → temuan usability tanpa rendered
  evidence → discard sesuai boundary.
- Kontras caption `text-stone-400` → temuan aksesibilitas, tidak diminta user → discard.
- Gaya active-state navbar CMS (underline) vs sidebar admin (background) → pemisahan
  chrome CMS adalah keputusan owner (terdokumentasi di commit) → deliberate.

## Status

No plan written yet — menunggu owner memilih finding yang diubah menjadi plan.