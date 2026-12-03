# T5 — Kriteria Penerimaan (acceptance_criteria)

> Dijalankan **pemilik**. Agen hanya menulis kode dan tes dan melapor "ditulis, belum dijalankan" (lihat `../execution_with_superpowers.md`). Tahap selesai bila semua butir lolos.

## A. Selesai bila

kriteria 03.9 lolos, terutama: transaksi `pending` tersembunyi; `failed` tanpa panggilan receipt; `receipt_display="REC67342"` untuk `succeeded`; `chargeSnapshot.receipt_number`/`receipt_url` tak pernah dipakai.


## B. Kriteria rinci


1. Dengan `GHL_API_KEY` dan `GHL_LOCATION_ID` terisi, `/inbox` menampilkan percakapan dari
   `GET /conversations/search` (limit 20) tanpa membuat baris `conversations` baru.
2. Membuka percakapan membuat/menyegarkan tepat satu anchor per `ghl_conversation_id`, tidak mengubah `status`/`is_starred` yang ada, dan menyinkronkan `is_read` dari status baca GHL (V54–V55; membuka percakapan tidak menandai terbaca).
3. Thread dengan >100 pesan dimuat penuh via `lastMessageId`; >5.000 pesan terpotong dengan log `warning`.
4. Entri `TYPE_EMAIL` dengan beberapa `meta.email.messageIds` menghasilkan satu pesan per id
   (id asli), dengan satu panggilan pool.
5. Arah pesan tidak dikenali → `direction=null`, tidak ditebak.
6. Transaksi `pending` tidak muncul; `failed` muncul tanpa receipt dan tanpa panggilan receipt;
   `succeeded` dengan receipt `{prefix:"REC", receiptNumber:67342}` menampilkan `receipt_display="REC67342"`.
7. Transaksi tanpa `receiptId` atau dengan preview gagal → `receipt_*` semuanya `null`,
   pembayaran tetap tampil.
8. `chargeSnapshot.receipt_number` dan `receipt_url` tidak pernah muncul sebagai nomor receipt.
9. Kirim balasan pada percakapan Email yang `lastMessageType`-nya `TYPE_ACTIVITY` tetap
   dikirim sebagai `type:'Email'` (jatuh ke kanal anchor).
10. Kirim ke kanal tak dikenal tanpa provider id → gagal dengan pesan Indonesia yang jelas, bukan HTTP 400 GHL.
11. Tidak ada rahasia di log: `api_key` tidak pernah muncul; hanya fingerprint.

## C. Tes Pest yang harus ada (ditulis lebih dulu)

- `receipt_display="REC67342"` untuk transaksi `succeeded` (03.9 #6); `pending` tidak tampil.
- Paginasi thread dan batas 50×100.
- Header/versi per keluarga API; semua dengan `Http::fake`.
- Konfigurasi: setiap variabel `GHL_*` di `.env.example` dibaca `config/ghl.php` dan defaultnya sama dengan nilai di `.env.example`.
- Retry (500 ya; 400/401/403/404/422 dan koneksi tidak; 429 menunggu `Retry-After` 1–10 s), kanal pengiriman (aktivitas jatuh ke kanal tersimpan; kanal tak dikenal tanpa provider id gagal jelas), dan anchor tidak menimpa status kerja agen.


## Bukti selesai (diisi pemilik)

| Butir | Hasil | Tanggal |
|---|---|---|
| A | (diisi pemilik) | |
| B | (diisi pemilik) | |
| C | (diisi pemilik) | |
