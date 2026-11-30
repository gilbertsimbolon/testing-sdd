# 08 — Antarmuka, Inbox, Dashboard, Laporan, Render Email

> SDD 0.1 · Diaudit dari: `resources/views/**` (10.053 baris Blade), `public/js/*.js` (6.442 baris), `public/css/app.css`, `public/sneat/**`,
> `app/Services/Inbox/EmailBodyRenderer.php`, `app/Http/Controllers/{DashboardController,ReportsController,Inbox/*}.php`, `app/Services/AiCenter/DashboardStatsService.php`,
> `app/Services/Reports/*`, `app/Support/EmailImageProxy.php`, `app/Providers/AppServiceProvider.php`.
>
> **Batas dokumen ini (jujur):** SDD menetapkan **kontrak antarmuka** — rute, data yang dirender, atribut `data-*`, endpoint yang dipanggil JS, interval polling, aturan keamanan render.
> Ia **tidak** mereproduksi markup/CSS piksel-per-piksel dari 10 ribu baris Blade; file view, `public/js/*`, dan `public/css/app.css` diperlakukan sebagai artefak sumber yang harus dibangkitkan dari kontrak ini dan dapat berbeda secara visual.
> **Keputusan front-end (revisi):** sistem hasil bangun ulang **tidak memakai template Sneat**. Yang dipakai hanya **Bootstrap 5.3.x** (CSS + JS bundle) ditambah beberapa pustaka CDN dan satu berkas CSS kustom kecil (8.1a).
> Kode asli memang bergantung pada Sneat, tetapi hanya untuk beberapa kelas CSS dan satu skrip sidebar; seluruhnya didaftar dan diganti di 8.1a, sehingga **tidak ada folder `public/sneat` dan tidak ada aset pihak ketiga yang perlu disediakan di luar CDN**.


---

## 8.1 Stack front-end yang sebenarnya (koreksi terhadap CLAUDE.md)

CLAUDE.md menyebut "Blade + Tailwind 4 + Vite". **Fakta dari kode:**
- Layout asli `layouts/app.blade.php` memuat (kondisi kode asli; pengganti di 8.1a): Bootstrap 5.3.3 (CDN jsDelivr), animate.css 4.1.1 (CDN cdnjs), font Google, **Sneat** (`public/sneat/assets/vendor/css/core.css`, `iconify-icons.css`, `demo.css`, perfect-scrollbar, apex-charts), `public/css/app.css`; skrip: jQuery, popper, Bootstrap, perfect-scrollbar, `menu.js`, apexcharts, Sneat `main.js` + `dashboards-analytics.js`, SweetAlert2 11 (CDN), `public/js/table-filter.js`.
- Vite + Tailwind hanya membangun `resources/css/app.css` (9 baris) dan `resources/js/app.js` (1 baris), yang hanya dipakai `welcome.blade.php` (`@vite`). `package.json`: `vite ^8`, `tailwindcss ^4`, `@tailwindcss/vite`, `laravel-vite-plugin ^3.1`, `concurrently`.
- JS tulisan tangan (vanilla, tanpa bundler) di `public/js/`: `inbox-navigation.js` (736), `inbox-polling.js` (196), `inbox-composer.js` (1213), `inbox-toolbar.js` (2212), `table-filter.js` (249), `workflow-editor.js` (1836).
- Ikon memakai kelas `bx-*` (Boxicons, disuplai Sneat) dan badge `bg-label-*` (Sneat). Pagination: `Paginator::useBootstrapFive()` (`AppServiceProvider`).
- Teks UI berbahasa **Indonesia** (label, placeholder, validasi, flash), identifier kode dan komentar berbahasa Inggris.
- **Ketergantungan nyata pada Sneat (diverifikasi `grep` pada `resources/views` dan `public/js`):** hanya (a) kelas CSS shell layout dan menu sidebar, `bg-label-*`, `avatar*`, `btn-icon`, `app-brand*`; (b) ikon Boxicons (88 ikon `bx-*` berbeda dipakai); (c) skrip `menu.js` untuk perilaku sidebar. **Tidak bergantung** pada: jQuery (JS aplikasi tidak memakainya), ApexCharts (dimuat tetapi tidak dipakai; grafik dashboard memakai **Chart.js 4** dari CDN pada `<canvas id="emailAnalyticsChart">`), perfect-scrollbar, `main.js`, `dashboards-analytics.js`. JS aplikasi memakai API Bootstrap (`bootstrap.Modal` 12×, `bootstrap.Tooltip` 11×, `bootstrap.Dropdown` 2×, `bootstrap.Tab` 1×, plus `data-bs-toggle` untuk offcanvas/collapse) dan `Swal.fire` (SweetAlert2, 25×).

## 8.1a Kontrak front-end tanpa template (yang HARUS dibangun)

**Pustaka (semua dari CDN, tanpa build front-end):**

| Pustaka | Versi | Dipakai untuk |
|---|---|---|
| Bootstrap CSS + **`bootstrap.bundle.min.js`** (sudah memuat Popper) | 5.3.3 | seluruh komponen; JS bundle menyediakan `window.bootstrap` yang dibutuhkan `public/js/*` |
| Boxicons CSS | 2.1.x | kelas `bx bx-*` tetap dipakai apa adanya (88 ikon; daftar diambil dari view/JS saat membangun) |
| Chart.js | 4.x | grafik dashboard (`#emailAnalyticsChart`; data `email_chart`: `labels`, `incoming`, `outgoing`, `pending`, `replied`) |
| SweetAlert2 | 11.x | dialog konfirmasi/galat (`Swal.fire`) |
| Font Google (opsional) | — | tipografi |

Tidak ada Sneat, jQuery, ApexCharts, perfect-scrollbar, Tailwind, maupun Vite untuk UI. (Vite/Tailwind hanya boleh dipertahankan bila ingin mereproduksi halaman `welcome` bawaan Laravel; tidak berpengaruh pada fungsi.)

**CSS kustom yang wajib ditulis sendiri** (`public/css/app.css`) karena sebelumnya berasal dari Sneat — nama kelas dipertahankan agar Blade dan JS tidak berubah. Angka ukuran/opasitas di tabel adalah **nilai acuan, bukan kontrak** (tidak diverifikasi dari kode; yang diverifikasi adalah nama kelas dan perannya):

| Kelas | Perilaku yang harus dipenuhi |
|---|---|
| `bg-label-{primary,secondary,success,danger,warning,info,dark}` | badge/latar "lembut": latar berwarna transparan (±16% opasitas warna tema Bootstrap) + teks warna tema penuh. Dipakai sebagai badge status (mis. `EscalationStatus::badgeClass()` → `bg-label-primary/info/warning/secondary/success/dark`), dan sebagai highlight item aktif daftar (`bg-label-primary`). Bobot pemakaian di view: primary 26, secondary 21, success 17, warning 7, danger 7, info 6 |
| `avatar`, `avatar-initial`, `avatar-sm`, `avatar-online` | lingkaran berinisial (ukuran dasar ±40 px, `-sm` ±32 px), `-online` menambah titik hijau |
| `btn-icon` | tombol persegi/bulat berisi satu ikon (padding seragam, tanpa teks) |
| `layout-wrapper`, `layout-container`, `layout-page`, `layout-menu`, `layout-navbar`, `layout-menu-fixed`, `layout-navbar-fixed`, `layout-compact`, `layout-menu-collapsed`, `layout-menu-hover`, `layout-menu-toggle` | shell: sidebar kiri tetap (lebar ±260 px; ±78 px saat `layout-menu-collapsed`, kembali melebar saat `layout-menu-hover`), navbar atas tetap, area konten menyisa. Di bawah 1200 px sidebar tersembunyi dan dibuka lewat tombol (`layout-menu-toggle`) sebagai panel geser |
| `menu-vertical`, `menu-inner`, `menu-item`, `menu-link`, `menu-icon`, `menu-header`, `menu-header-text`, `menu-toggle`, `menu-sub`, `menu-divider`, `menu-inner-shadow`, `menu-inner-bottom`, `menu-theme`, `menu-start`, `menu-end` | gaya daftar menu: item dengan ikon + teks, judul grup huruf kapital kecil, submenu yang dapat dilipat (`menu-toggle` membuka/menutup `menu-sub`), status `.active`/`.open` |
| `app-brand`, `app-brand-link`, `app-brand-text` | blok logo/nama aplikasi di kepala sidebar |
| `lockViewport` (`vh-100 overflow-hidden`) | halaman Inbox mengunci tinggi viewport; hanya panel (daftar, thread, info) yang menggulir |

**Perilaku skrip (menggantikan `menu.js`/`main.js`, ditulis sendiri ≤ ±80 baris vanilla):**
1. Tombol toggle sidebar: di ≥ 1200 px menambah/mencabut kelas `layout-menu-collapsed` pada `<html>` dan menyimpan `localStorage.sidebarCollapsed` (`'true'`); skrip kecil di `<head>` memulihkan kelas itu **sebelum render pertama** bila nilainya `'true'` (agar tidak berkedip) — perilaku ini sudah ada di `layouts/app.blade.php` dan dipertahankan.
2. Di < 1200 px tombol yang sama membuka/menutup sidebar sebagai panel geser dengan latar penutup.
3. `menu-toggle` melipat/membuka `menu-sub`; item yang rute-nya aktif otomatis terbuka.
4. Inisialisasi tooltip Bootstrap untuk `[data-bs-toggle="tooltip"]` (juga dipanggil ulang oleh `inbox-navigation.js` setelah tiap penggantian panel).

**Aturan kesetiaan antarmuka (penentu "sama" untuk front-end):** yang wajib identik adalah **struktur dan perilaku**: rute, data yang dirender, id/kelas/atribut `data-*` yang dibaca JS (8.3–8.5), kontrak JSON, interval polling, aturan keamanan render (8.6–8.7), teks Indonesia untuk label/pesan, dan hierarki menu per-izin (8.2). Yang **boleh berbeda**: warna persis, jarak, bayangan, dan font — selama kelas di atas terpenuhi dan halaman dapat dipakai pada layar desktop dan seluler.

## 8.2 Inventaris halaman

| Halaman | Rute | Izin | View |
|---|---|---|---|
| Login | `GET /` (`login.index`), `POST /login` | publik | `auth/login` |
| Lupa / reset password | `GET|POST /lupa-password`, `GET /reset-password/{token}/{email}`, `POST /reset-password` | publik | `auth/lupa_password`, `auth/reset_password`, `emails/lupa-password` |
| Logout | `POST /logout` | — | — |
| Profil | `GET /profil`, `POST /profil/update`, `POST /profil/password` | auth | `profile/index` |
| Dashboard | `GET /dashboard` | auth | `dashboard` |
| Inbox GHL | `GET /inbox` + sub-rute | `inbox` | `inbox/index` + `inbox/components/*` |
| Inbox Gmail | `GET /gmail-inbox` | `inbox` | `gmail-inbox/index`, `…/components/*` |
| Escalations | `/escalations/*` | `manage escalations` | `escalations/index` (2046 baris), `escalations/show` |
| AI Center | `/ai-center/*` | `manage ai center` / `manage workflow` | `ai-center/**` |
| Reports | `GET /reports` | `view reports` | `reports/overview` |
| Settings (Gmail akun) | `/settings`, `/settings/gmail/*` | auth | `settings/index` |
| Gmail OAuth config | `/settings/gmail-config` | `manage gmail` | `settings/gmail-config` |
| AI Configuration | `/settings/ai-config` | `manage models` | `settings/ai-config` |
| Pengguna | `/users` (resource kecuali `show`) | `manage users` | `users/index`, `users/form` |
| Health | `GET /up` | publik | (Laravel health) |

Sidebar (`partials/sidebar`) — kelompok menu: *Conversations* (Dashboard, Inbox GHL, Inbox Gmail dengan badge unread, Escalations bila `@can('manage escalations')`), *AI Knowledge* (Knowledge Base, Reply Templates, AI Instructions bila `manage ai center`), *Automation* (Workflows bila `manage workflow`; Escalations bila `manage ai center`), *Advanced* (Template Variables, AI Logs bila `manage ai center`), *Reports* (bila `view reports`), *Administration* (AI Configuration bila `manage models`, Users bila `manage users`; Settings & Gmail Config bila `manage gmail`), Profil.
Badge Gmail unread = jumlah percakapan `is_read=false` pada akun Gmail milik user login (view composer di `AppServiceProvider`).

## 8.3 Inbox GHL (`/inbox`)

Layout tiga panel dalam `#inboxApp` (`d-flex`): `#conversationListPanel` (daftar), `#threadPanel` (thread + composer), `#infoPanel` (panel AI/ info, `d-none d-xl-flex`; di layar kecil dalam `offcanvas` `#mobileInfoPanel`). Tombol `#btn-toggle-ai-panel` mengubah/ mengingat lipatan panel AI di `localStorage` kunci `inbox:ai-panel-collapsed`.
Atribut `#inboxApp`: `data-star-url-template` (`inbox.star` dengan `__ID__`), `data-read-url-template` (`inbox.read.toggle`), `data-list-poll-url` (`inbox.index` + `filter` + `q`), `data-messages-poll-url-template` (`inbox.messages`), `data-active-conversation-id` (`ghl_conversation_id` aktif).

### Filter daftar
`unread`, `all`, `starred`, `recent`, `waiting_agent`, `waiting_customer`, `ai_draft`, `closed` (default `all`); pencarian `q`. Perilaku data: 03.4. Item daftar (`GhlConversationListItem::toArray`): `ghl_conversation_id, contact_name, contact_email, contact_phone, channel_label, preview, last_activity_at (ISO8601), last_activity_human (diffForHumans(null,true)), is_read, is_starred, status, has_draft, unread_count`.

### Kontrak AJAX `GET /inbox`
- **Navigasi thread** (`Accept: application/json` + `?conversation=ID`): respons JSON `{thread_html, ai_panel_html, conversation_id, is_read}`; gagal memuat → HTTP 502 `{message:'Percakapan tidak dapat dimuat dari GoHighLevel. Server sedang sibuk atau data belum tersedia.'}`. Jalur ini sengaja **tidak** memanggil `getConversations()`.
- **Poll daftar** (JSON tanpa `conversation`): `{items:[{id, is_read, html}], nextCursor:{startAfterDate,startAfter}|null}`.
- **Halaman penuh**: Blade `inbox.index` dengan `conversations, nextCursor, localPaginator, filter, search, ghlConfigured, ghlError, unreadCount, activeConversation, activeDraft, contactDetails, paymentHistory, case, mergeFieldGroups`.
- Seluruh rute `inbox.*` diberi middleware `nostore.json` (header `Cache-Control: no-store, no-cache, must-revalidate, private`, `Pragma: no-cache`, `Vary: X-Requested-With, Accept` untuk respons JSON) agar JSON tidak pernah dipakai sebagai halaman navigasi.
- `GET /inbox/{conversation}` (permalink lama) → redirect: percakapan Gmail numerik → `gmail-inbox.index?conversation=`; selain itu → `inbox.index?conversation=`.
- `GET /inbox/{conversation}/messages?since=ts` (polling thread) → `{success:true, messages:[{id (ghl_message_id), html}]}`; `html` dirender `inbox.components.message-bubble` dengan `isLastMessage=true`; gagal → HTTP 502 `{success:false, message:'Unable to load messages from GHL.'}`.
- `PUT /inbox/{conversation}/status` (`UpdateConversationStatusRequest`) → flash `Status percakapan berhasil diperbarui.`; `PUT …/star` → `{is_starred}`; `PUT …/read` → `{is_read}` (keduanya membalik nilai lokal).

### Polling (`inbox-polling.js`)
`LIST_POLL_MS = 7000`, `MESSAGES_POLL_MS = 5000`; hanya berjalan bila `document.visibilityState === 'visible'`; **single-flight** (permintaan baru tidak dimulai selama sebelumnya belum selesai); `fetch(..., {headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}, cache:'no-store', credentials:'same-origin'})`; hanya merespons bila `Content-Type` JSON (halaman login/419/500 diabaikan); daftar hanya menambah/menambal baris yang berubah; thread hanya menambahkan pesan yang belum ada di DOM (dedup `data-message-id`); tidak pernah `location.reload()`. Tidak ada webhook GHL (tanpa realtime sungguhan).

### Navigasi (`inbox-navigation.js`)
Memuat thread via `fetch` AJAX, mengganti `#threadPanel`/`#aiPanelBody` secara menyeluruh, menampilkan skeleton (`skeleton-thread`), menandai item aktif (`bg-label-primary`), inisialisasi ulang tooltip dan composer setiap ganti percakapan; token CSRF dari `meta[name=csrf-token]`.

## 8.4 Composer (`inbox-composer.js`, `composer.blade.php`)

Atribut: `data-generate-url` (`inbox.drafts.generate`), `data-send-url` (`inbox.drafts.send`), `data-draft-update-url-template` (`inbox.drafts.update`, `__ID__`), `data-draft-id`.
- **Autosave draf** 2500 ms setelah pengetikan (`PUT` draft; hanya bila `draftId` ada; JSON `{saved_at}`).
- **Generate/Regenerate** memanggil endpoint 05.2; Regenerate menyediakan chip feedback (daftar chip di 05.2) + teks bebas + tombol "versi baru" (`as_new_version`); dapat dibatalkan lewat `AbortController`.
- **Aturan subjek:** Generate/Regenerate hanya mengubah **body**; subjek yang sudah diedit manual agen tidak ditimpa (`subjectManuallyEdited`, di-reset tiap composer dirender ulang).
- **Reply-to-message**: klik "Reply" pada kartu pesan menyimpan `messageId/senderName/subject` ke `currentReplyToMessageId` dan mengirimnya sebagai `reply_to_message_id`.
- Sisipkan emoji dan "merge field" (`data-token` = `[variabel]` dari katalog `TemplateVariable`, dikelompokkan per `group`, default `Lainnya`); modal perluasan composer (`composer-expand-modal`).
- Send: `POST data-send-url` dengan `body`, `subject`, dan opsional `confirm_claims`; respons error `REPLY_CLAIMS_UNCONFIRMED_ACTION` (05.14) memunculkan konfirmasi agen yang bila disetujui mengirim ulang dengan `confirm_claims=true`. Respons sukses dapat menyertakan `sent_message_html` yang di-append ke thread tanpa render ulang.
- Galat AI ditampilkan inline di composer (bukan SweetAlert) dengan `error_code` spesifik.

## 8.5 Toolbar AI & panel kanan

- `ai-toolbar.blade.php` (`#ai-toolbar`) menyuplai atribut: `data-summarize-url`, `data-translate-url`, `data-extract-info-url`, `data-sentiment-url` → rute 05.15. Hasil ditampilkan di modal (`ai-tool-modals`) dengan tombol Copy/Download/Print; terjemahan memakai 7 bahasa (`en,id,ja,zh,es,fr,de`, default `en`).
- **Eskalasi** (`escalate-picker-modal`, `inbox-toolbar.js`): memilih tipe → `POST /inbox/{id}/escalate-dynamic` (hanya teks; 07.2) → menampilkan teks yang dapat disalin → tombol **"Sudah di eskalasi"** → `POST …/escalate-precheck` lalu (setelah konfirmasi agen) `POST …/escalate-confirm` (07.3); URL dibangun di JS sebagai `"/inbox/" + convId + "/escalate-…"`.
- **Jalur JS mati (diverifikasi `grep` atribut pada view):** `inbox-toolbar.js` memiliki penanganan `detect-intent`, `dynamic-action`, `selectWorkflowUrl`, `confirmStepUrl`, `workflowEditUrlTemplate`, tetapi tidak ada view yang merender atribut `data-detect-intent-url`, `data-dynamic-action-url`, `data-select-workflow-url`, `data-confirm-step-url`, `data-workflow-edit-url-template`; dan rute servernya tidak ada. Kode ini tidak aktif.
- **Panel AI** (`ai-panel.blade.php`, 1140 baris) menampilkan: detail kontak GHL (`ParsedGhlContactData`), riwayat pembayaran (`paymentHistory` dari 03.7, tanpa tautan receipt), dan **AI Case Summary** (`ai-case-summary.blade.php`) dari `conversation_cases` (tab "AI Case"); `inbox.components.ai-case-summary` dirender ulang oleh endpoint generate dan `escalate-confirm`. Komentar kode: workflow stepper dan alert "workflow belum dibuat" telah digantikan AI Case Summary.

## 8.6 Render email (`EmailBodyRenderer`) — aturan keamanan

Dipakai thread (`message-bubble.blade.php`), `ConversationThreadFormatter`, dan parser Gmail.
- **`sanitizeHtml(raw, messageId)`**: ambil isi `<body>` bila dokumen penuh (`extractBodyContent`); parse dengan `DOMDocument` dalam akar sintetis; **tag diizinkan** (`ALLOWED_TAGS`): `p, div, span, br, strong, b, em, i, u, s, ul, ol, li, table, thead, tbody, tr, td, th, blockquote, a, img, h1–h6`; **tag dibuang beserta isinya** (`DROPPED_TAGS`): `script, style, iframe, object, embed, applet, form, input, button, select, option, textarea, link, meta, base, title, noscript, svg, math, audio, video, source, track, canvas, frame, frameset, noframes, xml`; tag lain di-*unwrap* menjadi teks; atribut event-handler dan URL `javascript:`/`vbscript:`/`data:` non-gambar dibersihkan; `src` gambar `http(s)` ditulis ulang ke proxy bertanda tangan (8.7). Tidak pernah memodifikasi body asli (kembalikan terpisah).
- `toIframeSrcdoc` membungkus HTML bersih ke dokumen `srcdoc` iframe (tipografi, link `target` baru); `splitQuotedHistory` memisahkan riwayat kutipan HTML (`blockquote`, `.gmail_quote/.gmail_attr/.gmail_signature`, `#divRplyFwdMsg`, `.yahoo_quoted`, `.moz-cite-prefix`); `splitQuotedPlainText` hanya memotong pada penanda tunggal yang jelas (`-----Original Message-----`, `On … wrote:`) atau gugus ≥2 label header (From/Sent/To/Cc/Subject/Date), bukan satu `From:`; `toPlainText` mengubah HTML ke teks (blok→paragraf, `<br>`→baris, `<a href>`→`teks (href)`, tabel→baris `label: value`), output hanya untuk Blade ber-escape `{{ }}`; `normalizeEmailText` (kolaps spasi, ≥3 newline → 2); `formatPlainTextToHtml`, `formatEmailHtmlForSending`, `linkifyPlainText` (termasuk konversi tautan Markdown `[label](url)` dan bentuk ganda `[[url]](url)` serta `\&`).

## 8.7 Image proxy (`GET /inbox/image-proxy`, `permission:inbox`)

Didaftarkan **sebelum** `/{conversation}`. `EmailImageProxy::proxiedSrc(url)` menghasilkan `route('inbox.image-proxy', {url, sig})` dengan `sig = hash_hmac('sha256', url, config('app.key'))`; hanya URL `http(s)` (atau `//host` → `https:`) yang diproksikan, `cid:`/`data:`/relatif dibiarkan.
`InboxImageProxyController::show`: `verify(url, sig)` gagal → PNG 1×1 placeholder (cache 300 s). Lulus → cache `email_image_proxy:{sha256(url)}` **7 hari** (gagal: 300 detik); `fetch`: tolak bila bukan http/https atau hostname tidak resolve ke **IPv4 publik non-reserved** saja (`FILTER_FLAG_NO_PRIV_RANGE|NO_RES_RANGE`; satu A-record privat = tolak); koneksi dipin ke IP tervalidasi (`CURLOPT_RESOLVE`); timeout 10 s; header `User-Agent` Chrome 128 dan `Accept: image/*,*/*;q=0.8`; **Bearer GHL hanya ditambahkan bila host sama dengan host `ghl.base_url`**; respons harus 2xx, `Content-Type` diawali `image/`, ≤ 8 MiB. Respons: isi + `Content-Type`, `Cache-Control: public, max-age=604800`, `X-Content-Type-Options: nosniff`.

## 8.8 Dashboard (`/dashboard`) dan Reports (`/reports`)

`DashboardController::index`: `stats = DashboardStatsService::compute()`, `recentConversations` = 8 percakapan terbaru milik akun Gmail user (`latest last_message_at`, dengan `analysis`).
`DashboardStatsService::compute()` (semua agregat SQL; "hari ini" = hari kalender lokal, "bulan ini" = bulan kalender berjalan):

| Kunci | Definisi |
|---|---|
| `ai_provider`, `active_model` | `AiModel::default()` → `provider.label()`, `model` |
| `ai_requests_today`, `ai_errors_today`, `ai_healthy` | jumlah `ai_logs` hari ini; yang `status=failed`; `healthy = errors==0` |
| `incoming_today`, `outgoing_today` | `messages` `sender_type` customer/agent dengan `sent_at` hari ini (**hanya Gmail**, karena pesan GHL tidak disimpan) |
| `pending_reply` | `conversations.status=pending_review` |
| `drafts_generated_today` | `drafts` ber-`ai_log_id` dibuat hari ini |
| `avg_response_minutes`, `response_sample_count` | `ResponseTimeCalculator::stats(bulan)` |
| `tokens_month`, `cost_month` | jumlah `total_tokens`, `cost` bulan ini |
| `human_approval_rate` | `% draft ber-ai_log_id berstatus approved/sent` dari semua draft ber-ai_log_id (1 desimal) atau `null` |
| `total_knowledge_bases`, `total_templates`, `total_workflows`, `total_escalations` | hitung baris tabel |
| `email_chart` | per hari bulan ini: `labels (j M)`, `incoming`, `outgoing` (messages), `pending`, `replied` (conversations menurut `last_message_at`) |
| `ai_usage` | `prompt_tokens, completion_tokens, total_tokens, requests, estimated_cost` bulan ini |
| `model_usage` | per `AiModel` dengan ≥1 request bulan ini: `name, provider, model, requests, tokens, cost` urut `requests` menurun |
| `period_label` | `translatedFormat('F Y')` |

`ResponseTimeCalculator`: per percakapan yang punya pesan agen (dan, bila rentang diberikan, punya pesan customer dalam rentang): selisih menit antara **pesan customer pertama** dan **pesan agen pertama setelahnya**; `stats` = `average` (1 desimal), `median`, `fastest`, `slowest`, `count`; kosong → semua 0.
`ReportsController::overview` (satu-satunya halaman laporan; hanya baca): bulan ini: `ai` (`requests, errors, prompt/completion/total tokens, avg_tokens, estimated_cost`), `response`, `drafts` (`generated`, `approved` = approved|sent, `rejected` = discarded; hanya draft ber-`ai_log_id`), plus `stats`. Ekspor PDF/Excel/CSV dihapus; paket `barryvdh/laravel-dompdf` dan `maatwebsite/excel` masih ada di `composer.json` tanpa pemakai di kode aplikasi (**[diverifikasi]** tidak ada `use` terkait di `app/`).
> Fakta: kartu "incoming/outgoing" dan grafik harian tidak mencerminkan lalu lintas GHL.

## 8.9 Komponen tabel (`<x-table-filter>`, `table-filter.js`)

Dua mode: **client** (menyaring baris yang sudah ada; status disalin ke URL `?q=&status=…`; debounce 300 ms) dan **server** (form GET; select submit otomatis; pencarian debounce 500 ms; pagination Laravel + `withQueryString`). Tidak berefek pada halaman tanpa toolbar. Komponen lain: `x-alert`, `x-empty-state`, `x-table-no-results`.

## 8.10 Halaman Escalations (UI)

`escalations/index` (kartu hitung per status & tim aktif, filter, daftar paginate 15, modal "Kelola Kasus & Template" untuk tipe + template default) dan `escalations/show` (detail, linimasa, aksi). Detail modal/tab dimuat dari `GET /escalations/{id}/detail-json` (Tab 1 Data Customer & Transaksi, Tab 2 Masalah & terjemahan Indonesia, Tab 3 Template Eskalasi WhatsApp/Sheets) — kontrak data di 07.5. Tidak ada formulir "buat kasus manual" pada kode saat ini (tidak ada rute `POST /escalations`).

## 8.11 Penanganan galat umum

`bootstrap/app.php`: `shouldRenderJsonWhen(fn ($r) => $r->is('api/*') || $r->expectsJson())` — exception pada rute `web` yang meminta JSON selalu dirender JSON (memperbaiki kegagalan `fetch()` yang menerima HTML). `routes/api.php` dideklarasikan pada routing dan **ada, tetapi hanya 1 baris (tanpa rute)**; seluruh endpoint AJAX berada di `routes/web.php`.

## 8.12 Kriteria penerimaan (antarmuka)

1. Memilih percakapan di daftar memuat thread tanpa reload penuh (JSON `thread_html` + `ai_panel_html`) dan tanpa memanggil `conversations/search` GHL.
2. Dengan tab tersembunyi tidak ada polling; dengan tab terlihat, daftar tiap 7 s dan thread tiap 5 s, tanpa permintaan tumpang-tindih.
3. Mengetik di composer menyimpan draf otomatis 2,5 s setelah jeda; Generate tidak menimpa subjek yang diedit manual.
4. Body email berisi `<script>`, `<iframe>`, `onerror=`, `javascript:` tidak mengeksekusi apa pun dan tidak muncul sebagai teks kode.
5. `GET /inbox/image-proxy?url=http://169.254.169.254/…` (dengan atau tanpa tanda tangan valid) tidak pernah menghasilkan respons dari host internal; tanda tangan salah → PNG 1×1.
6. Bearer GHL tidak pernah dikirim ke host selain host `ghl.base_url`.
7. Dashboard dan Reports menampilkan angka dari agregat SQL yang sama (kartu bulanan identik di kedua halaman).
8. Menu sidebar hanya menampilkan grup yang diizinkan izin pengguna; mengakses URL tanpa izin → 403.
9. **Front-end tanpa template:** `grep -rni sneat resources public/js public/css` kosong; tidak ada folder `public/sneat`; semua kelas pada tabel 8.1a (`bg-label-*`, `avatar*`, `btn-icon`, `layout-*`, `menu-*`, `app-brand*`) terdefinisi di `public/css/app.css`; sidebar dapat dilipat di ≥1200 px (tersimpan di `localStorage.sidebarCollapsed`, pulih tanpa berkedip) dan menjadi panel geser di <1200 px; grafik dashboard tampil lewat Chart.js; dialog memakai SweetAlert2; tidak ada galat konsol akibat objek `bootstrap`/`Swal` tidak terdefinisi pada halaman Inbox, Escalations, dan Dashboard.
