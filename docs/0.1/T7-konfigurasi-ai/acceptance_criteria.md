# T7 — Kriteria Penerimaan (acceptance_criteria)

> Dijalankan **pemilik**. Agen hanya menulis kode dan tes dan melapor "ditulis, belum dijalankan" (lihat `../execution_with_superpowers.md`). Tahap selesai bila semua butir lolos.

## A. Selesai bila

1. Setiap variabel di `.env.example` dibaca `config/ai.php` dan defaultnya sama; tidak ada variabel `AI_*` lain.
2. Dengan `AI_PROVIDER=gemini`, `AI_API_KEY` terisi, dan `AI_MODEL=gemini-flash-latest`, request memakai adapter Gemini, model itu, dan key dari `AI_API_KEY` (header `x-goog-api-key`); mengganti `AI_PROVIDER` tidak mengubah variabel key yang dibaca.
3. `AI_API_KEY` kosong → galat menyebut `AI_API_KEY`; provider tak dikenal → `invalidProvider()`; `AI_MAX_TOKENS=500` → 2048 terkirim.
4. `ai:check` tidak pernah mencetak key (juga saat galat); exit code sesuai.
5. Mengeklik template di modal eskalasi menampilkan alasan dan detail masalah dari **seluruh** percakapan (semua halaman GHL), bukan hanya pesan yang tampil di thread.
6. Semua baris tabel respons endpoint di atas terpenuhi; AI tidak dipanggil untuk template nonaktif, percakapan kosong, atau pengguna tanpa izin.
7. Tidak ada tabel/rute/halaman pengaturan AI; key tidak muncul di HTML, log, atau respons.


## C. Tes Pest yang harus ada (ditulis lebih dulu)

- Konfigurasi: pemetaan `.env.example` ↔ `config/ai.php`; adapter per `AI_PROVIDER`; satu `AI_API_KEY` dipakai semua provider; galat kosong/nonaktif/tak dikenal; lantai token (`AiConfigurationServiceTest`, `AiClientServiceTest`).
- `AiCheckCommandTest`: sukses, key kosong (menyebut `AI_API_KEY`), galat penyedia; keluaran tidak memuat nilai key.
- `EscalationSummaryTest`: seluruh percakapan, nama, dan `ai_instructions` masuk prompt; empat bidang hasil; terjemahan kosong jatuh ke Inggris; jawaban tanpa alasan/detail → 502; AI belum dikonfigurasi → 503 menyebut `AI_API_KEY`; percakapan tanpa pesan → 422 tanpa panggilan AI; template nonaktif/tak dikenal → 404, tanpa field → 422; tanpa izin `manage escalations` → 403.
- `InboxPageTest`: modal berisi tombol (`data-escalation-key`, `data-escalation-url`) per template aktif; kosong → "Belum ada eskalasi yang dikonfigurasi."; ikon/modal tersembunyi tanpa izin.


## Bukti selesai (diisi pemilik)

| Butir | Hasil | Tanggal |
|---|---|---|
| A | (diisi pemilik) | |
| C | (diisi pemilik) | |
