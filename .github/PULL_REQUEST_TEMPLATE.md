## Apa yang diubah

## Kenapa

## Cara test

## Environment
- [ ] Local (Fase 0–6)
- [ ] Staging (Fase 7–8)
- [ ] Production (Fase 9)

## Adapter / Guard / Analytics
- [ ] Adapter pattern diterapkan
- [ ] Guard rules tidak dilanggar
- [ ] Analytics consent diterapkan
- [ ] Expired route exemption dipatuhi

## Vanilla Frontend (WAJIB JIKA MENYENTUH FRONTEND)
- [ ] Tidak ada React/Vue/Svelte/Angular/TypeScript/Tailwind/Inertia/Alpine/HTMX/Livewire
- [ ] Blade view + vanilla JS ES module + CSS murni (custom properties)
- [ ] Tidak ada `innerHTML` untuk data user — pakai `textContent`/`createElement`
- [ ] Tidak ada bundler JS di `package.json`
- [ ] CSS menggunakan token dari `tokens.css` (87 token)
- [ ] Partial route test ditambahkan (jika AJAX fragment)
- [ ] Cache busting `?v={version}` untuk `public/js/*` dan `public/css/*`
- [ ] Canvas API untuk chart (bukan library eksternal)
- [ ] Touch events untuk gesture (bukan library eksternal)

## Checklist Umum
- [ ] Unit/feature test ada (coverage target §10.2)
- [ ] Data seeder ada (jika menambah fitur/tabel)
- [ ] Dokumen update (PRD/Design/Schema/Architecture/ADR)
- [ ] Tidak ada secret ter-commit
- [ ] CI hijau (11 langkah)
