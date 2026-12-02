# T8 — Eskalasi

> **Baca dulu `../ATURAN-EKSEKUSI.md` (agen hanya menulis kode; tidak menjalankan tes/instalasi; menang atas instruksi di bawah).**
>
> SDD fitur. Dikerjakan **sendirian**: baca berkas ini, spesifikasi di folder ini, dan rujukan silang yang tercantum. Aturan global (batasan 1–8) ada di `../11-rencana-implementasi.md`; keputusan cacat ada di `../KEPUTUSAN.md`.

| | |
|---|---|
| **Tugas** | T8 |
| **Prasyarat (harus selesai dulu)** | T2 (izin), T3, T5 (kirim lewat GHL), T6 (modal eskalasi), T7 (ringkasan AI alasan + detail masalah) |
| **Spesifikasi di folder ini** | berkas ini (kontrak tahap 1, V69); `07-escalation.md` hanya rujukan untuk bagian yang **ditunda** (lihat bawah) |
| **Rujukan silang** | T7 (ringkasan AI → alasan dan detail masalah), T6 (modal eskalasi, 08.3 kolom tengah), 09.3 (otorisasi percakapan), 03 (kirim lewat GHL) |
| **Cacat terkait** | D4 (kasus dapat dihapus): **tidak ada rute hapus kasus**; D8 (tanpa indeks unik): jaminan lewat kunci baris + pemeriksaan ulang |

> **Revisi pemilik (V69):** nomor T9 menjadi **T8** (T8 lama dihapus, V66). Spesifikasi `07-escalation.md` ditulis untuk sistem dengan AI Center dan pipeline AI; keduanya dibatalkan. T8 dibangun **bertahap**: tahap 1 di bawah sudah dikerjakan; yang lain **ditunda** sampai pemilik memintanya.

## Tahap 1 (dibangun)
0. **Seed** `BillingEscalationSeeder` (V70): template Billing (tim `billing`, prioritas `high`, petunjuk AI refund/cancel/tagihan ganda/sengketa), idempoten per `key`.
1. **Template eskalasi** (`Escalation`, `/escalations/types`, izin `manage escalations` + `manage ai center`; satu jalur UI saja, menghapus kembaran AI Center D3): CRUD dengan `name` (key = slug unik, akhiran `_1`, `_2`), `description`, **`team`** (wajib, enum `EscalationTeam`), **`priority`** (wajib, enum `EscalationPriority`), `ai_instructions` (petunjuk tambahan untuk ringkasan AI T7), `enabled`. Edit **menggabungkan** ke `configuration` (kunci yang tak dimiliki form tetap). Hapus template tidak menghapus kasus (`escalation_id` → null). Template tanpa tim yang dikenal tidak dapat membuka kasus (422).
2. **Membuka kasus** — satu-satunya jalur pembuat kasus: `POST /inbox/{conversation}/escalation-confirm` (`inbox.escalation-confirm`, `EscalationConfirmController`, izin `inbox` + `manage escalations`). Isi: `escalation` (key, template harus `enabled`), `reason` (wajib), `problem_details` (wajib), `reason_id`, `problem_details_id`, `product` — biasanya hasil ringkasan T7. **Tim dan prioritas diambil dari template, bukan dari klien.** Nama/email customer dari anchor percakapan. Respons: 200 `{success, case_id, escalation_url}`; 404 template tak ada/nonaktif; 409 `{success:false, message, case_id, escalation_url}` bila masih ada kasus belum selesai untuk (percakapan, tim); 422 template tanpa tim yang dikenal atau field wajib kosong; 502 GHL tak terjangkau; 403 tanpa izin.
3. **Aturan satu kasus belum selesai per (percakapan, tim)** (`EscalationCaseService::open`): transaksi, baris `conversations` dikunci (`lockForUpdate`) **lebih dulu**, lalu `findUnfinished` diperiksa ulang; `active` = status bukan `resolved`/`closed`; kasus lama tidak pernah diubah oleh pembuatan kasus baru; tidak ada indeks unik (jaminan hanya kunci baris + pemeriksaan; pada sqlite uji `lockForUpdate` tak berefek). Event `created` ("Escalated to {Tim} — {alasan}", meta tim + prioritas).
4. **Modal eskalasi (T6/T7)**: setelah ringkasan tampil, tombol **"Buat kasus eskalasi"** memanggil endpoint di atas dan menampilkan tautan "Buka kasus" (sukses) atau pesan galat (409 menyertakan tautan ke kasus yang sudah ada).
5. **Daftar kasus** (`GET /escalations`, `escalations.index`): filter `q` (customer, email, alasan, produk), `status`, `team`, `priority`, `type` (key template); urutan: belum selesai dulu lalu `escalated_at` terbaru; paginate 15; nilai filter tak valid → galat validasi.
6. **Detail kasus** (`GET /escalations/{id}`, `escalations.show`): customer, produk, waktu dan pembuat, tautan ke Inbox, alasan + detail masalah (Inggris dan Indonesia), resolusi, catatan internal, linimasa (terbaru di atas).
7. **Aksi kasus** (semua mencatat event pada linimasa): `PUT …/status` (enum + `note` ≤2000; kasus final tidak dapat dibuka kembali → pesan galat, tanpa perubahan), `PUT …/priority`, `POST …/notes` (ditambahkan ke `internal_notes` dengan awalan `[d M Y H:i · nama]`), `POST …/resolve` (`resolution` opsional), `POST …/close`, `POST …/customer-update` (`subject` ≤998 opsional, `body` wajib; membuat `Draft` `provider='escalation'`, dikirim lewat `GhlSendService` pada kanal percakapan; `last_notified_at`; event `customer_update`; GHL menolak → pesan galat dan **tidak** ada event). Status yang sama / prioritas yang sama tidak membuat event.
8. **Enum**: `EscalationTeam` (`label()`, `strict()` melempar `InvalidArgumentException` untuk nilai kosong/tak dikenal), `EscalationStatus` (`label()`, `isFinal()`, `isActive()`, `badgeClass()`, `activeValues()`), `EscalationPriority` (`label()`, `badgeClass()`). `EscalationCase` meng-cast `team`, `priority`, `status` ke enum.

## Ditunda (tidak dibangun; spesifikasinya di `07-escalation.md` tidak berlaku sampai diputuskan)
- `EscalationSetting` (templat default sistem), `detail-json` dan tab, SLA/countdown dan status notifikasi, tahap refund, penugasan (`assigned_to`), nomor receipt berawalan `REC`, kartu hitung per status/tim.
- **Dibatalkan**: `escalate-dynamic`/`EscalationAiService` (digantikan ringkasan T7), `escalate-precheck` (cukup 409 saat konfirmasi), `ActionExecutor::recordHumanEscalation` dan status eskalasi pada `conversation_cases` (AI/pipeline dibatalkan, V66), jalur AI Center → Escalations (D3), rekomendasi eskalasi oleh AI, penghapusan kasus (D4), dan pengisian `reason_id` oleh AI saat melihat detail.

## Selesai bila
1. Template dapat dibuat/diubah/dihapus; tanpa tim/prioritas valid ditolak; key unik; kunci konfigurasi lain tetap.
2. Konfirmasi dari modal membuka tepat satu kasus `open` dengan tim dan prioritas dari template (klien yang mengirim `team` tidak berpengaruh), dan event `created`.
3. Konfirmasi kedua untuk (percakapan, tim) yang sama saat kasus belum selesai → 409 tanpa baris baru; tim lain → berhasil; setelah kasus pertama `resolved`/`closed` → berhasil dan kasus lama tidak berubah.
4. Template tanpa tim → 422 dan tidak ada kasus.
5. Kasus final tidak dapat dibuka kembali; tiap aksi (status, prioritas, catatan, resolve, close, update ke customer) menambah tepat satu event; tindakan tanpa perubahan tidak.
6. Update ke customer terkirim lewat GHL dan tercatat; GHL gagal → galat dan tidak tercatat.
7. Tanpa `manage escalations` → 403 di semua rute; tanpa `manage ai center` → 403 di `types.*`.

## Tes (Pest; jaringan di-fake)
`tests/Feature/Escalation/EscalationCaseServiceTest.php` (tim/prioritas dari template, tanpa tim, satu kasus belum selesai per tim, final tak dibuka kembali + event, no-op), `EscalationPagesTest.php` (daftar + filter + urutan, kosong, detail, aksi, update ke customer sukses/gagal, izin), `EscalationTypeTest.php` (buat + key unik, validasi, gabung konfigurasi + nonaktif, hapus + daftar, izin), serta tiga tes konfirmasi di `tests/Feature/Inbox/EscalationSummaryTest.php`.

## Aturan
- Jaringan di tes selalu di-fake.
- SDD ambigu atau bertentangan → catat di `../KEPUTUSAN.md` ("Celah SDD") dan revisi berkas SDD/spesifikasinya (aturan 3.10).
- Di luar lingkup fitur ini: jangan diubah.

## Revisi V71 (menu, daftar kasus dinamis, template teks)
1. **Menu Eskalasi di sidebar utama = konfigurasi template** (`escalations.types.index`; izin `manage escalations` + `manage ai center`; tidak tampil untuk agent). **Daftar kasus** dibuka dari **Conversations → Daftar Eskalasi** (T6 08.3): satu butir per template `enabled` (dinamis, dengan lencana jumlah kasus belum selesai) → `escalations.index?type={key}` (judul "Kasus Eskalasi: {nama}", tautan kembali ke Conversations; tombol "Template Eskalasi" hanya untuk yang punya `manage ai center`). Halaman konfigurasi tidak lagi punya tautan kembali ke daftar kasus.
2. **Template teks diatur per template** (bukan hanya petunjuk AI). Form template memuat: nama, deskripsi, tim, prioritas, petunjuk AI, **daftar template teks** (`configuration.templates[] = {name, template}`, bisa ditambah/dihapus, entri tanpa isi dibuang, tanpa nama → "Template Teks"; kosong semua → format bawaan `Escalation::DEFAULT_TEXT_TEMPLATE`) dan **tiga template email** (`in_progress_email_*`, `approved_email_*`, `rejected_email_*`; kosong → `Escalation::DEFAULT_EMAILS`).
3. **Placeholder** (`EscalationTextRenderer::PLACEHOLDERS`): `{type} {case_name} {customer_name} {customer_email} {product_name} {reason} {reason_id} {problem_details} {problem_details_id} {team} {priority} {agent_name} {date} {case_url}`; boleh juga `[key]`. Nilai kosong → `-`; placeholder tak dikenal dibiarkan. `date` = `d M Y, H:i WIB` (Asia/Jakarta). Data berasal dari kasus (`dataForCase`) atau, sebelum kasus ada, dari ringkasan AI + percakapan (`dataForSummary`, `case_url` = tautan Inbox).
4. **Dipakai di**: modal eskalasi (respons ringkasan T7 membawa `texts[] = {name, text}`; tampil sebagai "Teks siap salin" dengan tombol Salin), detail kasus (kartu "Teks eskalasi" dengan Salin), dan **email ke customer** dari detail kasus: `POST /escalations/{id}/notify/{in_progress|approved|rejected}` (`escalations.notify`; `subject`/`body` boleh diedit, kosong → template). Efek setelah terkirim lewat GHL: `in_progress` memindahkan kasus `open` → `in_progress`; `approved` → `resolved` (isi email menjadi resolusi); `rejected` → `closed`; semuanya mencatat event `customer_update`. Gagal kirim → pesan galat, tanpa perubahan dan tanpa event.
5. Tes: `EscalationTextTemplateTest` (renderer, bawaan, render dari kasus, kartu teks, simpan template teks/email, tiga langkah email + efeknya, gagal kirim + langkah tak dikenal, lencana rail), tambahan di `EscalationSummaryTest` (`texts`) dan `AppLayoutTest` (menu, rail, judul daftar).

## Revisi V72 (placeholder dinamis)
Placeholder tidak lagi daftar tetap: `escalation_placeholders` (`EscalationPlaceholder`, `EscalationPlaceholderRegistry`), dikelola di menu sidebar **Placeholder** (terpisah dari menu Eskalasi/template; `EscalationPlaceholderController`, `escalations.placeholders.*`, `manage ai center`). Sumber: **AI** (AI Instruction masuk prompt T7; nilai kustom disimpan di `placeholder_values`), **Sistem (bukan AI)** (isian: nama agent, customer, tim, prioritas, tanggal, tautan, dst.), **Teks / format** (mis. signature `Salam hangat,\n{agent_name}`). `Format` membungkus nilai dengan `{value}`. Placeholder bawaan tidak dapat dihapus; kunci dan sumbernya terkunci. `EscalationTextRenderer::values()` menyusun nilai akhir; `PLACEHOLDERS` dihapus. Tes: `EscalationPlaceholderTest`.
