# T5 — Integrasi GoHighLevel

> **Baca dulu `../ATURAN-EKSEKUSI.md` (agen hanya menulis kode; tidak menjalankan tes/instalasi; menang atas instruksi di bawah).**
>
> SDD fitur. Dikerjakan **sendirian**: baca berkas ini, spesifikasi di folder ini, dan rujukan silang yang tercantum. Aturan global (batasan 1–8) ada di `../11-rencana-implementasi.md`; keputusan cacat ada di `../KEPUTUSAN.md`.

| | |
|---|---|
| **Tugas** | T5 |
| **Prasyarat (harus selesai dulu)** | T0, T1 |
| **Spesifikasi di folder ini** | `03-ghl-integration.md` |
| **Rujukan silang (bagian di folder lain)** | 01.3 (percakapan/anchor), 08.7 (image proxy memakai host `ghl.base_url`) |
| **Cacat terkait (lihat KEPUTUSAN.md)** | D12 (versi API), D15 (prefiks REC) |

## Yang dibangun
`config/ghl.php` disamakan dengan `.env.example` (V12), `GoHighLevelApiService` (header, versi per keluarga, retry, pool), `GhlParserService`, DTO (`ParsedGhlConversationData`, `ParsedGhlMessageData`, `ParsedGhlContactData`, `GhlConversationListItem`), `GhlThreadLoader` (paginasi `lastMessageId`, batas 50×100), `GhlConversationAnchorService`, `GhlSendService` (per kanal), `GhlPaymentService` + rantai receipt (03.7). `ReplySubjectFormatter` versi minimal (dipakai subjek email; T7 boleh memperluas). GHL tidak dicerminkan ke DB kecuali anchor percakapan.

## Selesai bila
kriteria 03.9 lolos, terutama: transaksi `pending` tersembunyi; `failed` tanpa panggilan receipt; `receipt_display="REC67342"` untuk `succeeded`; `chargeSnapshot.receipt_number`/`receipt_url` tak pernah dipakai.

## Tes yang harus ada (Pest, ditulis lebih dulu)
- `receipt_display="REC67342"` untuk transaksi `succeeded` (03.9 #6); `pending` tidak tampil.
- Paginasi thread dan batas 50×100.
- Header/versi per keluarga API; semua dengan `Http::fake`.
- Konfigurasi: setiap variabel `GHL_*` di `.env.example` dibaca `config/ghl.php` dan defaultnya sama dengan nilai di `.env.example`.
- Retry (500 ya; 400/401/403/404/422 dan koneksi tidak; 429 menunggu `Retry-After` 1–10 s), kanal pengiriman (aktivitas jatuh ke kanal tersimpan; kanal tak dikenal tanpa provider id gagal jelas), dan anchor tidak menimpa status kerja agen.

## Aturan
- Salin teks/regex/seeder dari sumbernya (lampiran 05a, `database/seeders`); jangan menulis ulang dari ingatan. Jaringan di tes selalu di-fake.
- SDD ambigu atau bertentangan → catat di `../KEPUTUSAN.md` ("Celah SDD") dan revisi berkas SDD/spesifikasinya (aturan 3.10); jangan menebak.
- Di luar lingkup fitur ini: jangan diubah.

## Revisi sesudah T6 (V50–V55)
Spesifikasi 03 disesuaikan dengan apa yang terbukti saat T6 dipakai ke GHL sungguhan: parameter urutan pencarian selalu dikirim; kursor memakai `lastMessageDate`; waktu daftar = `lastMessageDate`; `starred` dan `lastMessageDirection` dibaca; status baca ditentukan GHL (dibalas = terbaca) dan anchor disinkronkan dari GHL; lampiran berupa objek terbaca; pool email per 10 id dengan pengambilan ulang tunggal; email gagal menjadi placeholder di inbox; `PUT /conversations/{id}` juga membawa `starred` (belum diuji). Tes terkait ada di `GhlParserServiceTest` dan `InboxPageTest`.
