# T4 — Integrasi Gmail

> **Baca dulu `../ATURAN-EKSEKUSI.md` (agen hanya menulis kode; tidak menjalankan tes/instalasi; menang atas instruksi di bawah).**
>
> SDD fitur. Dikerjakan **sendirian**: baca berkas ini, spesifikasi di folder ini, dan rujukan silang yang tercantum. Aturan global (batasan 1–8) ada di `../11-rencana-implementasi.md`; keputusan cacat ada di `../KEPUTUSAN.md`.

| | |
|---|---|
| **Tugas** | T4 |
| **Prasyarat (harus selesai dulu)** | T0, T1 |
| **Spesifikasi di folder ini** | `02-gmail-integration.md` |
| **Rujukan silang (bagian di folder lain)** | 01.2 (tabel Gmail), 09.3 (otorisasi akun), 10.3 (jadwal 30 s) |
| **Cacat terkait (lihat KEPUTUSAN.md)** | D18 (event `MessageReceived` tanpa listener) |

## Yang dibangun
OAuth + konfigurasi DB-menang atas env (02.1–02.2), `GmailApiService`, parser, repository, `GmailSyncService` + `SyncGmailAccountJob` + jadwal 30 s (02.3–02.6), inbox Gmail + lampiran + kirim (02.7).

## Selesai bila
kriteria 02.8 lolos.

## Tes yang harus ada (Pest, ditulis lebih dulu)
- `gmail_settings` mengalahkan `config/gmail.php`.
- Sinkronisasi inkremental tanpa duplikasi (`messages.gmail_message_id` unik).
- Lampiran: pengguna lain → 403.
- Semua panggilan Gmail di-`Http::fake`.

## Aturan
- Salin teks/regex/seeder dari sumbernya (lampiran 05a, `database/seeders`); jangan menulis ulang dari ingatan. Jaringan di tes selalu di-fake.
- SDD ambigu atau bertentangan → catat di `../KEPUTUSAN.md` ("Celah SDD") dan `../REVISI.md`, jangan menebak dan jangan mengubah berkas spesifikasi.
- Di luar lingkup fitur ini: jangan diubah.
