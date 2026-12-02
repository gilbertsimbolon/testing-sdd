# T9 — Eskalasi

> **Baca dulu `../ATURAN-EKSEKUSI.md` (agen hanya menulis kode; tidak menjalankan tes/instalasi; menang atas instruksi di bawah).**
>
> SDD fitur. Dikerjakan **sendirian**: baca berkas ini, spesifikasi di folder ini, dan rujukan silang yang tercantum. Aturan global (batasan 1–8) ada di `../11-rencana-implementasi.md`; keputusan cacat ada di `../KEPUTUSAN.md`.

| | |
|---|---|
| **Tugas** | T9 |
| **Prasyarat (harus selesai dulu)** | T3 (V66: T7 lama dibatalkan; eskalasi hanya dibuat manual oleh agen, tanpa rekomendasi AI) |
| **Spesifikasi di folder ini** | `07-escalation.md` |
| **Rujukan silang (bagian di folder lain)** | 08.10 (UI Escalations, di folder T6), 03.7 (receipt), 09.3 (otorisasi kasus) |
| **Cacat terkait (lihat KEPUTUSAN.md)** | D3 (dua UI edit), D4 (DELETE kasus oleh agent), D8 (tanpa indeks unik), D15 (prefiks REC) |

## Yang dibangun
`Escalation` (tipe; dua jalur UI), `EscalationSetting`, `EscalationAiService`, `EscalationConfirmationService`, `EscalationCaseService`, `EscalationCaseController`, enum eskalasi, `UnfinishedEscalationExists`, view `escalations/*`, email ke customer.

## Selesai bila
kriteria 07.6 lolos, termasuk uji konkurensi dua konfirmasi bersamaan pada MySQL.

## Tes yang harus ada (Pest, ditulis lebih dulu)
- `escalate-dynamic` tidak membuat `escalation_cases` (07.6 #1).
- Konfirmasi kedua ke tim sama → 409 (07.6 #3).
- Kasus dibuat hanya lewat tombol "Sudah di eskalasi"; AI tidak pernah menandai `escalated`.

## Aturan
- Salin teks/regex/seeder dari sumbernya (`database/seeders`); jangan menulis ulang dari ingatan. Jaringan di tes selalu di-fake.
- SDD ambigu atau bertentangan → catat di `../KEPUTUSAN.md` ("Celah SDD") dan `../REVISI.md`, jangan menebak dan jangan mengubah berkas spesifikasi.
- Di luar lingkup fitur ini: jangan diubah.
