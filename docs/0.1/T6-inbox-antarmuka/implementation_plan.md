# T6 — Rencana Implementasi (implementation_plan)

## Keadaan awal (diaudit statis, belum dijalankan)

| Komponen | Berkas di repo | Status |
|---|---|---|
| Controller | `InboxController`, `InboxImageProxyController` (`image-proxy`, `attachment`), `Concerns/AuthorizesConversationAccess`, `PreventJsonResponseCaching` | ada |
| Layanan | `app/Services/Inbox/{GhlInboxListService,InboxConversationService,EmailBodyRenderer}.php`, `ConversationThreadFormatter` | ada |
| View | `resources/views/inbox/*` (`index`, `components/{thread,thread-messages,message-bubble,...}`) | ada |
| JS | `public/js/inbox-{navigation,polling,selection,row-star,tabs,time,copy,escalation}.js` | ada |
| CSS | `public/css/app.css` (bagian inbox) | ada |
| Config | `config/inbox.php` (`stream`, `stream_seconds`, `stream_tick_seconds`) | ada |
| Tes | `tests/Feature/Inbox/{InboxPageTest,InboxSearchTest,ImageProxyTest,EmailBodyRendererTest,ConversationThreadFormatterTest,CompactNumberTest}.php` | ada |
| Tahap 2 | composer balasan manual, `table-filter.js` | **belum dibangun** (menunggu keputusan; V66) |

## Keputusan yang mengikat (dari eksekusi)

- **Daftar = GHL, bukan database lokal.** Urutan, unread, dan `starred` mengikuti GHL; unread = `unreadCount>0` dan arah pesan terakhir bukan `outbound`. Filter lokal (Starred, Recent, Waiting, Closed) masih membaca anchor.
- **Tidak ada cron job**; pembaruan lewat SSE `GET /inbox/stream` dengan cadangan polling (V58). SSE tidak tersedia di `php artisan serve` (`cli-server`): atribut `data-stream-url` tidak dikeluarkan dan halaman memakai polling. GHL tidak mendorong data; webhook/WebSocket belum dibangun (butuh persetujuan dependensi).
- **Thread dimuat bertahap** (V42, V57): 8 entri terbaru + profil terpisah (`GET /inbox/{id}/profile`), pesan lama saat menggulir ke atas dengan skeleton.
- **Keamanan body email**: render lewat `EmailBodyRenderer` (tanpa script/iframe/handler), gambar lewat proxy bertanda tangan; host internal ditolak; Bearer GHL hanya ke host `ghl.base_url`.
- Tanpa huruf tebal di halaman (V29); Conversations satu panel per layar < 1200 px.
- Dashboard/Reports dihapus (V76). Toolbar AI dan Generate dibatalkan (V66). Modal eskalasi membuka T7/T8.
- Hasil `PUT` read/star ke GHL belum terbukti diterima.

## Urutan langkah

1. Audit sidebar kiri/kolom daftar (08.3, V14–V37): tab, urutan, aksi massal, baris (tugas 1).
2. Audit thread, panel kanan, pembaruan langsung, pemuatan bertahap (tugas 2).
3. Audit keamanan: body email, image proxy, lampiran (tugas 3).
4. Audit modal eskalasi dan otorisasi (tugas 4).
5. Tes dan laporan (tugas 5–6). Tahap 2 hanya bila pemilik memintanya.

## Risiko

| Risiko | Mitigasi |
|---|---|
| Daftar tidak sinkron dengan GHL | diagnosis `ghl:list-report`; pemilik membandingkan dengan UI GHL |
| SSE menahan satu proses PHP | server multi-worker (Laragon/XAMPP/nginx+FPM); fallback polling otomatis |
| Layout mengganggu pesan yang sedang dibuka saat "Muat lebih banyak" | append saja, tanpa reload; dedupe per `data-conversation-id` |
| JS tak teruji Pest | pemeriksaan manual oleh pemilik |
