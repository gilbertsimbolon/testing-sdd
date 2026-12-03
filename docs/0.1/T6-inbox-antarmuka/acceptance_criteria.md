# T6 — Kriteria Penerimaan (acceptance_criteria)

> Dijalankan **pemilik**. Agen hanya menulis kode dan tes dan melapor "ditulis, belum dijalankan" (lihat `../execution_with_superpowers.md`). Tahap selesai bila semua butir lolos.

## A. Selesai bila

kriteria 08.12 butir 1, 2, 4, 5, 6, 10–19 lolos pada tahap 1 (butir 10–14 = kolom daftar, V31–V37; butir 15–19 = thread, panel kanan, dan ikon eskalasi, V42–V65; butir 3 composer di tahap 2; butir 7 dihapus (V70); butir 8–9 di T4).


## B. Kriteria rinci


1. Memilih percakapan di daftar memuat thread tanpa reload penuh (JSON `thread_html` + `ai_panel_html`) dan tanpa memanggil `conversations/search` GHL.
2. Dengan tab tersembunyi tidak ada polling/stream; dengan tab terlihat, pembaruan datang lewat SSE (V58) atau, bila SSE tidak tersedia, polling daftar tiap 7 s dan thread tiap 5 s, tanpa permintaan tumpang-tindih.
3. Mengetik di composer menyimpan draf otomatis 2,5 s setelah jeda; Generate tidak menimpa subjek yang diedit manual.
4. Body email berisi `<script>`, `<iframe>`, `onerror=`, `javascript:` tidak mengeksekusi apa pun dan tidak muncul sebagai teks kode.
5. `GET /inbox/image-proxy?url=http://169.254.169.254/…` (dengan atau tanpa tanda tangan valid) tidak pernah menghasilkan respons dari host internal; tanda tangan salah → PNG 1×1.
6. Bearer GHL tidak pernah dikirim ke host selain host `ghl.base_url`.
8–9. (dipindah ke T4: menu sidebar per izin, front-end tanpa template, dan responsif; lihat `../T4-kerangka-antarmuka/spec.md` 02.9.)
10. (V31) Tombol urutkan mengirim `sortBy`/`sort` ke GHL sesuai pilihan dan tidak mengirim apa pun untuk pilihan default; hanya tab All dan Unread yang diurutkan (tombol `disabled` di tab lain); `sort` terbawa di tab, filter, pencarian, "Muat lebih banyak", dan polling.
11. (V33) Memilih baris mengubah "Select all" menjadi "N selected" dengan menu Actions (lima butir, ikon di kiri teks). Mark as read/unread dan Add/Remove star hanya menyetel flag itu; Delete selalu meminta konfirmasi, menghapus di GHL lalu anchor lokal; kegagalan GHL membiarkan percakapan utuh di kedua sisi dan dihitung `failed`; tanpa izin `inbox` → 403 dan tidak ada permintaan ke GHL.
12. (V32–V37) Baris percakapan menampilkan dua inisial, ikon amplop hanya untuk email, badge persegi membulat, cuplikan terpotong "…", dan bintang di bawah badge. Bintang dapat diklik tanpa membuka percakapan, berubah menjadi spinner selama menyimpan, kembali ke keadaan semula disertai toast bila gagal, dan di tab Starred barisnya hilang tanpa reload saat bintang dilepas.
13. (V35) Pindah tab/filter/urutkan menampilkan skeleton lalu mengganti daftar tanpa reload; polling tidak menyelipkan baris dari tab sebelumnya; gagal → muat halaman biasa.
14. (V34) Filter lokal (Starred dkk.) menampilkan nama dari data anchor atau kontak GHL, bukan "Tanpa nama", walau respons `GET /conversations/{id}` tidak memuat kontak.

**Lampiran = tombol "Lihat di GHL" disabled (V63):** bila sebuah pesan memiliki lampiran (URL `http(s)`), `message-bubble.blade.php` hanya menampilkan satu `<button type="button" class="btn btn-sm btn-outline-secondary" disabled>` berisi ikon `bx-paperclip` dan teks "Lihat di GHL" di dalam `.message-bubble-attachments`. Tidak ada gambar, nama berkas, tautan, atau unduhan. Rute `inbox.image-proxy` dan `/inbox/attachment` tetap ada tetapi tidak dipakai bubble.

**Kriteria penerimaan tambahan (V42–V65):**
15. (V42, V57) Membuka percakapan hanya memuat 8 entri terbaru dan placeholder profil; profil diambil terpisah lewat `GET /inbox/{id}/profile`; pesan lama dimuat saat menggulir ke atas dengan skeleton dan posisi gulir terjaga; tidak ada galat batas waktu 30 detik.
16. (V58) `GET /inbox/stream` mengirim event `list`/`messages`/`reconnect`; tanpa `EventSource`, `data-stream-url`, atau setelah 3 kegagalan beruntun, polling lama berjalan; di `cli-server` atribut stream tidak dikeluarkan.
17. (V63) Pesan berlampiran hanya menampilkan satu tombol `Lihat di GHL` yang `disabled`; tidak ada gambar, nama berkas, tautan, atau unduhan di thread.
18. (V64) Panel kanan hanya berisi tab Kontak dan Pembayaran; setiap nilai (`.copyable[data-copy]`) menyalin teksnya saat diklik (`inbox-copy.js`); jumlah memakai simbol mata uang (`$49`, `Rp`, dst.).
19. (V65, V67) Header thread menampilkan ikon Eskalasi hanya bagi pengguna ber-izin `manage escalations`; klik membuka modal `#threadEscalationModal` berisi satu tombol per template `Escalation` yang `enabled` (klik = ringkasan AI seluruh percakapan, T7), atau "Belum ada eskalasi yang dikonfigurasi." bila kosong; tidak ada dropdown; template nonaktif tidak tampil.

## C. Tes Pest yang harus ada (ditulis lebih dulu)

- Kontrak AJAX `GET /inbox` (`thread_html` + `ai_panel_html`) tanpa memanggil `conversations/search`.
- Body email berisi `<script>`, `<iframe>`, `onerror=`, `javascript:` tidak mengeksekusi apa pun.
- Image proxy menolak host internal (`169.254.169.254`) dan tanda tangan salah → PNG 1×1; Bearer GHL hanya ke host `ghl.base_url`.
- Percakapan GHL dapat dibuka semua pengguna ber-izin `inbox`; tanpa izin → 403.


## Bukti selesai (diisi pemilik)

| Butir | Hasil | Tanggal |
|---|---|---|
| A | (diisi pemilik) | |
| B | (diisi pemilik) | |
| C | (diisi pemilik) | |
