# T8 — AI Center

> **Baca dulu `../ATURAN-EKSEKUSI.md` (agen hanya menulis kode; tidak menjalankan tes/instalasi; menang atas instruksi di bawah).**
>
> SDD fitur. Dikerjakan **sendirian**: baca berkas ini, spesifikasi di folder ini, dan rujukan silang yang tercantum. Aturan global (batasan 1–8) ada di `../11-rencana-implementasi.md`; keputusan cacat ada di `../KEPUTUSAN.md`.

| | |
|---|---|
| **Tugas** | T8 |
| **Prasyarat (harus selesai dulu)** | T7 |
| **Spesifikasi di folder ini** | `06-ai-center.md` |
| **Rujukan silang (bagian di folder lain)** | 01.4–01.6 (tabel), 04 (konfigurasi AI), 05a (teks yang dipakai pipeline) |
| **Cacat terkait (lihat KEPUTUSAN.md)** | D7, D13 (seeder AI Center tidak ikut `DatabaseSeeder`), D17 (workflow engine mati) |

## Yang dibangun
Controller + view KB, Reply Template, AI Instruction, Forbidden Action, Template Variable, Category, AI Logs (+ `SecretRedactor`), Workflow Builder + validasi + `workflow-editor.js`; seeder 06.10 (**salin isi dari berkas seeder**; teks instruksi refund dari migrasi `2026_08_18_000001_rework_refund_review_escalation_logic`).

## Selesai bila
kriteria 06.11 lolos.

## Tes yang harus ada (Pest, ditulis lebih dulu)
- agent 403 di `/ai-center/*` (09.6 #1).
- AI Logs menampilkan prompt/respons penuh; `SecretRedactor` menyamarkan rahasia.
- Seeder menghasilkan data bawaan 06.10.

## Aturan
- Salin teks/regex/seeder dari sumbernya (lampiran 05a, `database/seeders`); jangan menulis ulang dari ingatan. Jaringan di tes selalu di-fake.
- SDD ambigu atau bertentangan → catat di `../KEPUTUSAN.md` ("Celah SDD") dan `../REVISI.md`, jangan menebak dan jangan mengubah berkas spesifikasi.
- Di luar lingkup fitur ini: jangan diubah.
