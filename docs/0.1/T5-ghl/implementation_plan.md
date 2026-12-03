# T5 — Rencana Implementasi (implementation_plan)

## Keadaan awal (diaudit statis, belum dijalankan)

| Komponen | Berkas di repo | Status |
|---|---|---|
| Klien | `app/Services/Ghl/GoHighLevelApiService.php` | ada |
| Parser dan DTO | `GhlParserService`, `app/DataTransferObjects/{ParsedGhlConversationData,ParsedGhlMessageData,ParsedGhlContactData,GhlConversationListItem}.php` | ada |
| Thread | `GhlThreadLoader` (kursor `lastMessageId`, 50×100) | ada |
| Anchor | `GhlConversationAnchorService` (+ `syncReadFromLiveData`) | ada |
| Kirim | `GhlSendService` | ada |
| Pembayaran | `GhlPaymentService` (+ rantai receipt) | ada |
| Config | `config/ghl.php` | ada |
| Perintah diagnostik | `ghl:list-report`, `ghl:thread-report` | ada |
| Tes | `tests/Feature/Ghl/*` (8 berkas) | ada |

## Keputusan yang mengikat (dari eksekusi)

- **GHL dibaca live dan tidak dicerminkan ke DB**; hanya anchor percakapan lokal (batasan global 3).
- Versi API per keluarga: `GHL_API_VERSION=2021-07-28`, `GHL_CONVERSATIONS_API_VERSION=2021-04-15` (D12 diperbaiki: default kode = `.env.example`).
- Setelah T6 dipakai ke GHL sungguhan (V50–V55): `sortBy`/`sort` selalu dikirim; kursor `lastMessageDate`; waktu daftar = `lastMessageDate`; `starred` dan `lastMessageDirection` dibaca; **status baca ditentukan GHL** (dibalas = terbaca; membuka percakapan tidak menandai terbaca; anchor disinkronkan dari GHL); lampiran berupa objek terbaca; pool email per 10 id dengan pengambilan ulang tunggal; email gagal → placeholder di inbox; `PUT /conversations/{id}` membawa `starred` dan `unreadCount` (**belum terbukti diterima GHL**).
- Nomor receipt hanya dari rantai `receiptId` → preview; `chargeSnapshot.receipt_number`/`receipt_url` tak pernah dipakai; transaksi `pending` disembunyikan (D15 reproduksi: prefiks `REC`).
- Retry: 500 ya; 400/401/403/404/422 dan koneksi tidak; 429 menunggu `Retry-After` 1–10 s. Log hanya fingerprint key.

## Urutan langkah

1. Audit konfigurasi dan klien (tugas 1), parser dan DTO (tugas 2).
2. Audit thread loader dan paginasi (tugas 3), anchor (tugas 4).
3. Audit pembayaran/receipt (tugas 5), pengiriman (tugas 6).
4. Tes dan laporan (tugas 7–8).

## Risiko

| Risiko | Mitigasi |
|---|---|
| Perilaku API GHL berubah / tidak terdokumentasi | semua jalur di tes memakai `Http::fake`; diagnosis lewat `ghl:list-report` dan `ghl:thread-report` oleh pemilik |
| `PUT` read/star ditolak GHL | belum terbukti; lapor ke pemilik, jangan ditebak |
| Key GHL bocor | hanya fingerprint di log; tes mengosongkan kredensial (T0) |
