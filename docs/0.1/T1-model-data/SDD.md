# T1 — Model Data

> **Baca dulu `../ATURAN-EKSEKUSI.md` (agen hanya menulis kode; tidak menjalankan tes/instalasi; menang atas instruksi di bawah).**
>
> SDD fitur. Dikerjakan **sendirian**: baca berkas ini, spesifikasi di folder ini, dan rujukan silang yang tercantum. Aturan global (batasan 1–8) ada di `../11-rencana-implementasi.md`; keputusan cacat ada di `../KEPUTUSAN.md`.

| | |
|---|---|
| **Tugas** | T1 |
| **Prasyarat (harus selesai dulu)** | T0 |
| **Spesifikasi di folder ini** | `01-model-data.md` |
| **Rujukan silang (bagian di folder lain)** | 09.2 (izin), 08.12/05 (kolom yang dipakai fitur lain bila perlu) |
| **Cacat terkait (lihat KEPUTUSAN.md)** | D7 (kolom `ai_center_settings` tak berpengaruh), D17 (tabel `workflow_executions*`) |

## Yang dibangun
76 migrasi kronologis dengan hasil akhir identik dengan skema 01 (dan dump `db_ai_email_assistant.sql` bila tersedia), model, enum (01.9), `casts` terenkripsi (token Gmail, `client_secret`; **bukan** `api_key` AI: key AI hanya di `.env`, G25), `resolveRouteBinding` pada `Conversation`.

## Selesai bila
`migrate:fresh` menghasilkan skema yang sama dengan 01; indeks unik `conversations.ghl_conversation_id`, `messages.gmail_message_id`, `messages.ghl_message_id`, `analyses.conversation_id`, `conversation_cases.conversation_id`, `workflow_executions.conversation_id` ada.

## Tes yang harus ada (Pest, ditulis lebih dulu)
- Skema: tiap tabel/kolom/indeks di 01 ada (tes yang membandingkan daftar kolom).
- Nilai enum persis 01.9.
- Kolom `encrypted` tersimpan terenkripsi dan terbaca kembali.

## Aturan
- Salin teks/regex/seeder dari sumbernya (lampiran 05a, `database/seeders`); jangan menulis ulang dari ingatan. Jaringan di tes selalu di-fake.
- SDD ambigu atau bertentangan → catat di `../KEPUTUSAN.md` ("Celah SDD") dan `../REVISI.md`, jangan menebak dan jangan mengubah berkas spesifikasi.
- Di luar lingkup fitur ini: jangan diubah.
