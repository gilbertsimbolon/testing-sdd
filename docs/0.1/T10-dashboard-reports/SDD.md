# T10 — Dashboard dan Reports

> **Baca dulu `../ATURAN-EKSEKUSI.md` (agen hanya menulis kode; tidak menjalankan tes/instalasi; menang atas instruksi di bawah).**
>
> SDD fitur. Dikerjakan **sendirian**: baca berkas ini, spesifikasi di folder ini, dan rujukan silang yang tercantum. Aturan global (batasan 1–8) ada di `../11-rencana-implementasi.md`; keputusan cacat ada di `../KEPUTUSAN.md`.

| | |
|---|---|
| **Tugas** | T10 |
| **Prasyarat (harus selesai dulu)** | T9 (V66: T7/T8 lama dibatalkan; biaya AI 04.9 hanya terisi bila ada pemanggil AI) |
| **Spesifikasi di folder ini** | `08-dashboard-reports.md` |
| **Rujukan silang (bagian di folder lain)** | 02 (layout, di folder T4), 01.3–01.4 (tabel sumber agregat), 04.9 (biaya) |
| **Cacat terkait (lihat KEPUTUSAN.md)** | D16 (incoming/outgoing: sumber Gmail dihapus, V9/G28), D17 (paket dompdf/excel tanpa pemakai) |

## Yang dibangun
`DashboardStatsService`, `ResponseTimeCalculator`, `DashboardController`, `ReportsController::overview` (hanya baca) + view.

## Selesai bila
kriteria 08.12 butir 7 lolos (kartu bulanan identik di Dashboard dan Reports).

## Tes yang harus ada (Pest, ditulis lebih dulu)
- Angka kartu bulanan Dashboard = Reports (agregat SQL sama).
- `ResponseTimeCalculator`: pesan customer pertama → pesan agen pertama setelahnya; kosong → semua 0.

## Aturan
- Salin teks/regex/seeder dari sumbernya (`database/seeders`); jangan menulis ulang dari ingatan. Jaringan di tes selalu di-fake.
- SDD ambigu atau bertentangan → catat di `../KEPUTUSAN.md` ("Celah SDD") dan `../REVISI.md`, jangan menebak dan jangan mengubah berkas spesifikasi.
- Di luar lingkup fitur ini: jangan diubah.
