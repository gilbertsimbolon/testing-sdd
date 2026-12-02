# 08 — Antarmuka, Inbox, Dashboard, Laporan, Render Email

> SDD 0.1 · Diaudit dari: `resources/views/**` (10.053 baris Blade), `public/js/*.js` (6.442 baris), `public/css/app.css`, `public/sneat/**`,
> `app/Services/Inbox/EmailBodyRenderer.php`, `app/Http/Controllers/{DashboardController,ReportsController,Inbox/*}.php`, `app/Services/AiCenter/DashboardStatsService.php`,
> `app/Services/Reports/*`, `app/Support/EmailImageProxy.php`, `app/Providers/AppServiceProvider.php`.
>
> **Batas dokumen ini (jujur):** SDD menetapkan **kontrak antarmuka** — rute, data yang dirender, atribut `data-*`, endpoint yang dipanggil JS, interval polling, aturan keamanan render.
> Ia **tidak** mereproduksi markup/CSS piksel-per-piksel dari 10 ribu baris Blade; file view, `public/js/*`, dan `public/css/app.css` diperlakukan sebagai artefak sumber yang harus dibangkitkan dari kontrak ini dan dapat berbeda secara visual.
> **Keputusan front-end (revisi):** sistem hasil bangun ulang **tidak memakai template Sneat**. Yang dipakai hanya **Bootstrap 5.3.x** (CSS + JS bundle) ditambah beberapa pustaka CDN dan satu berkas CSS kustom kecil (02.2, T4).
> Kode asli memang bergantung pada Sneat, tetapi hanya untuk beberapa kelas CSS dan satu skrip sidebar; seluruhnya didaftar dan diganti di T4 (`../T4-kerangka-antarmuka/02-kerangka-antarmuka.md` 02.2), sehingga **tidak ada folder `public/sneat` dan tidak ada aset pihak ketiga yang perlu disediakan di luar CDN**.


---
## 8.1 Kerangka antarmuka dipindah ke T4

Stack front-end, kontrak tanpa template (Bootstrap 5.3 CDN, Boxicons, Chart.js, SweetAlert2, `public/css/app.css`, skrip sidebar), layout, navbar, sidebar per izin, dan kontrak **responsif** kini ada di `../T4-kerangka-antarmuka/02-kerangka-antarmuka.md` (02.1–02.9). Dokumen ini hanya memakai kerangka itu; halaman Inbox mengisi `@section('content')` dan menambah kelas `lockViewport` (02.3).


## 8.2 Inventaris halaman

| Halaman | Rute | Izin | View |
|---|---|---|---|
| Login | `GET /` (`login.index`), `POST /login` | publik | `auth/login` |
| Lupa / reset password | `GET|POST /lupa-password`, `GET /reset-password/{token}/{email}`, `POST /reset-password` | publik | `auth/lupa_password`, `auth/reset_password`, `emails/lupa-password` |
| Logout | `POST /logout` | — | — |
| Profil | `GET /profil`, `POST /profil/update`, `POST /profil/password` | auth | `profile/index` |
| Dashboard | `GET /dashboard` | auth; **hanya Admin (`developer`)**, agent dialihkan ke Conversations (V11) | `dashboard` |
| Conversations (menu sidebar; GHL) | `GET /inbox` + sub-rute | `inbox` | `inbox/index` + `inbox/components/*` |
| Eskalasi (satu menu tanpa dropdown, V24; juga entri "Daftar Eskalasi" di sidebar kiri Conversations, V26) | `/escalations/*` | `manage escalations` | `escalations/index` (2046 baris), `escalations/show` |
| Template Eskalasi (tombol di dalam halaman Eskalasi, V24) | `GET /escalations/types` (`escalations.types.index`) | `manage escalations` + `manage ai center` | `escalations/types` |
| AI Center | `/ai-center/*` | `manage ai center` / `manage workflow` | `ai-center/**` |
| Reports | `GET /reports` | `view reports` | `reports/overview` |
| Pengguna | `/users` (resource kecuali `show`) | `manage users` | `users/index`, `users/form` |
| Health | `GET /up` | publik | (Laravel health) |

Sidebar dan navbar: lihat `../T4-kerangka-antarmuka/02-kerangka-antarmuka.md` (02.4–02.5). Tidak ada Inbox Gmail, badge unread Gmail, maupun menu Settings/Gmail (V9).

## 8.3 Conversations (`/inbox`, menu sidebar "Conversations")

**Tampilan mirip GoHighLevel: sidebar kiri + tiga kolom** (kerangka statisnya dibangun di T4, 02.7; T6 mengisinya). Acuan visual: `public/img/layout-halaman-conversations.png` (perkiraan ukuran dari gambar, bukan pengukuran).

**Sidebar kiri** (`#inboxRail`; kolom paling kiri dan **kolom tersendiri**, tidak digabung ke kolom conversations; keadaan di atribut `data-rail` pada `#inboxApp`):

- **Terbuka (default setiap halaman dimuat), 220 px.** Hanya berisi satu panel (`#inboxSearchBox`), **tanpa strip ikon dan tanpa ikon ganda**, dari atas: (1) **bar pencarian** (`#inboxSearchForm`, form GET): ikon kaca pembesar di dalam bar, placeholder "Cari nama, email, atau nomor telepon", **tanpa tombol Cari dan tanpa judul**, sudut membulat sedang (`border-radius: .5rem`, bukan pil dan bukan siku). Menekan **Enter** memuat ulang halaman dengan `?q=` dan **hasilnya tampil di kolom conversations** (nama, email, atau telepon lewat `query` GHL; tidak ada dropdown hasil dan tidak ada endpoint pencarian terpisah). Kata kunci tetap di bar, "×" kecil di dalam bar menghapusnya, tab aktif terbawa (`filter` tersembunyi); (2) **baris menu** (`.inbox-rail-links`): **Inbox** (ikon amplop; tautan ke `inbox.index`, tersorot sebagai menu aktif; isinya adalah kolom daftar percakapan di sebelahnya; terlihat untuk semua pengguna inbox) lalu **Daftar Eskalasi** (V26).
- **Daftar Eskalasi:** baris berupa dropdown (`<details>`, tanpa JS, caret di kanan) yang butirnya adalah **nama template konfigurasi eskalasi** (model `Escalation` yang `enabled`, urut `sort_order` lalu nama); tiap butir menaut ke `escalations.index?type={key}` (penyaringan menurut tipe adalah isi T9; sebelum itu membuka daftar yang sama); kosong → "Belum ada template eskalasi." Seluruh baris dan datanya hanya tampil bila pengguna punya izin `manage escalations`.
- **Tertutup, 56 px.** Hanya strip ikon (`.inbox-rail-icons`), berurutan: **search** (`#inboxSearchToggle`), **Inbox** (`#inboxInboxIcon`), **Daftar Eskalasi** (`#inboxEscalationIcon`, menaut ke `escalations.index`, izin `manage escalations`). Mengeklik ikon search membuka sidebar dan memfokuskan bar pencarian.
- **Tombol panah** (`#inboxRailHandle`): bulat kecil, **tepat di tengah (vertikal) tepi kanan sidebar**, menumpang sedikit ke kolom sebelahnya; membuka/menutup sidebar; menghadap kiri saat terbuka dan kanan saat tertutup. Pilihan tidak disimpan (selalu mulai terbuka). Bila ada `q` di URL, daftar tersaring dan ikon search tersorot.
- **Tanpa huruf tebal (V29):** seluruh halaman Conversations memakai berat huruf biasa (400); nama percakapan belum dibaca dan subjek pesan 500; tag `strong`/`b` di dalam halaman 500. Tidak ada 600/700/bold pada nama tab, baris, atau badge tab.
- **Ukuran dan jarak baris menu** (satu aturan untuk semua baris, V28): teks 14 px berat reguler (butir dropdown 13 px), tinggi baris 36 px (butir dropdown 32 px), jarak antar baris 4 px, jarak dari bar pencarian ke menu pertama 16 px, strip ikon berjarak 8 px.
- **< 1200 px:** panel sidebar tampil di atas daftar dan panah berada di tengah tepi bawahnya (menghadap bawah/atas); tertutup menjadi baris ikon di atas daftar. (Belum diuji di peramban.)

**(a)** kolom `#conversationListPanel`, dari atas:

 **Judul kolom dan filter (V30):** baris pertama berisi judul **"Inbox"** (`#conversationListTitle`, huruf biasa) di kiri dan **tombol filter** (`#conversationFilterButton`, ikon `bx-filter-alt`, dropdown Bootstrap) di kanannya, tepat di atas tab. Menu filter berisi: Semua (default), Menunggu agent (`waiting_agent`), Menunggu customer (`waiting_customer`), Draf AI (`ai_draft`), Ditutup (`closed`); memakai parameter `filter` yang sudah ada (filter lokal dibaca dari anchor, 07/08.2), kata kunci `q` terbawa; pilihan aktif bertanda `active` dan tombol tersorot bila filter selain Semua. Filter ini terpisah dari 4 tab (Unread/All/Recent/Starred); saat salah satunya aktif tidak ada tab yang tersorot.

 **Urutkan (V31):** di kanan tombol filter (satu kelompok `.conversation-list-actions`) ada **tombol urutkan** (`#conversationSortButton`, ikon `bx-sort`, dropdown Bootstrap) dengan empat pilihan berurutan: **Latest - All Messages** (default), **Oldest - All Messages**, **Latest - Manual Messages**, **Oldest - Manual Messages**. Pilihan dikirim lewat parameter `sort` (`latest_all`, `oldest_all`, `latest_manual`, `oldest_manual`; nilai lain dianggap default) dan dipetakan di `GhlInboxListService::SORTS` ke parameter pencarian GHL `sortBy` (`last_message_date` untuk "All Messages", `last_manual_message_date` untuk "Manual Messages" = pesan terakhir yang ditulis orang, bukan otomatis) dan `sort` (`desc`/`asc`). Pilihan default tidak mengirim parameter apa pun ke GHL. **Hanya tab All dan Unread (daftar GHL langsung) yang dapat diurutkan**; pada Recent dan filter lokal tombol `disabled` (tooltip "Urutan hanya untuk tab All dan Unread") dan `sort` diabaikan. Pilihan non-default menyalakan tombol (`is-active`) dan pilihan aktif bertanda `active`. `sort` terbawa di tab, menu filter, form pencarian (input tersembunyi), tautan hapus pencarian, tautan baris percakapan, "Muat lebih banyak", dan URL polling (`data-list-poll-url`). Untuk urutan Manual, kursor halaman berikutnya (`startAfterDate`) memakai `lastManualMessageDate` baris terakhir (cadangan `dateUpdated`).



 **4 tab berupa ikon dengan nama tertulis di bawahnya (berat huruf biasa, bukan tebal; V29)** — Unread (`bx-envelope`), All (`bx-conversation`), Recent (`bx-time-five`), Starred (`bx-star`); teks keterangan ("Unread", "All", "Recent", "Starred") berada tepat di bawah tiap ikon (juga di `title`/`aria-label`); default All; **jumlah tampil sebagai badge kecil di ikon** (di atas ikon, bukan di teks) dalam format ringkas GHL
 (`1216` → `1.2K`, `1000` → `1K`, `1250000` → `1.2M`; dipotong, bukan dibulatkan; angka penuh di tooltip) — saat ini hanya tab Unread yang berbadge (jumlah belum dibaca dari GHL; tidak ada badge bila 0); pencarian `q` terbawa ke setiap tab. Lalu baris **Select all** (checkbox + aksi massal), lalu daftar customer. **Baris percakapan (V32, mengikuti `public/img/kolom-kiri-inbox.png`):** checkbox, avatar, lalu isi. **Avatar** berisi **dua inisial** (huruf pertama kata pertama dan kata terakhir nama; satu kata → satu huruf) dengan warna lembut tetap per nama (`conversation-avatar-tone-0..3`, dari `crc32(nama) % 4`); bila percakapan **email** (`is_email`, dari `channelSlug() === 'email'`) ada **ikon amplop kecil** (`.conversation-item-channel`, `bx-envelope`) di sudut kanan bawah avatar, kanal lain tanpa ikon. Baris atas: nama di kiri; di **sisi kanan atas waktu lalu badge jumlah belum dibaca tepat di sampingnya** (format ringkas K; badge berupa **persegi membulat**, titik bulat kecil bila belum dibaca tanpa jumlah). **Baris cuplikan** (`.conversation-item-line`): cuplikan pesan di kiri dipotong dengan **"…" (`text-truncate`)** bila melewati lebar baris, dan **ikon bintang di kanan, tepat di bawah badge**: garis (`bx-star`, abu-abu) bila belum berbintang, penuh (`bxs-star`, kuning) bila berbintang. Baris meta di bawahnya hanya bila ada draf ("Draf AI"). Baris yang dibuka ditandai garis tipis berwarna primer (bukan latar penuh) dan antarbaris ada garis pemisah tipis. Bintang di baris dapat diklik (V33). **Waktu bukan durasi relatif ("49 minutes")**, melainkan seperti GHL: **hari ini `12:49 AM`**, hari lain di tahun ini `Aug 14`, tahun lain `Aug 14, 2025`. Server mengisi label dengan zona waktu aplikasi (cadangan); browser menulis ulang dalam **zona waktu lokal pengguna** (`public/js/inbox-time.js`, juga untuk baris yang ditambah polling). Tanpa teks/badge nama kanal; hanya ikon amplop untuk email, lihat V32); **(b)** kolom tengah `#threadPanel`: percakapan dengan customer terpilih (bubble pesan + composer); **(c)** kolom kanan `#infoPanel`: detail profil customer (kontak GHL, riwayat pembayaran, AI Case). Di < 1200 px tampil satu panel per layar dengan tombol kembali (kontrak responsif 02.6).

Layout tiga panel dalam `#inboxApp` (`d-flex`): `#conversationListPanel` (daftar), `#threadPanel` (thread + composer), `#infoPanel` (panel AI/ info, `d-none d-xl-flex`; di layar kecil dalam `offcanvas` `#mobileInfoPanel`). Tombol `#btn-toggle-ai-panel` mengubah/ mengingat lipatan panel AI di `localStorage` kunci `inbox:ai-panel-collapsed`.
Atribut `#inboxApp`: `data-star-url-template` (`inbox.star` dengan `__ID__`), `data-read-url-template` (`inbox.read.toggle`), `data-list-poll-url` (`inbox.index` + `filter` + `q`), `data-messages-poll-url-template` (`inbox.messages`), `data-active-conversation-id` (`ghl_conversation_id` aktif).

### Filter daftar, tab, dan Select all
**Tab pada UI (V14):** `unread`, `all`, `recent`, `starred` (default `all`). **`recent` = percakapan GHL (live) yang aktivitas terakhirnya dalam 24 jam terakhir** (daftar GHL urut terbaru, disaring `last_activity_at >= now()-24 jam`; item tanpa tanggal tidak ikut); `starred` = filter lokal dari anchor. Filter `waiting_agent`, `waiting_customer`, `ai_draft`, `closed` didukung server (`?filter=`) dan **tidak punya tab**; pada UI ia dipilih lewat **tombol filter di judul kolom** (V30, lihat "Judul kolom dan filter" di atas). Pencarian `q`.

**Select all:** setiap baris punya checkbox; checkbox "Select all" memilih semua baris yang tampil (status setengah-terpilih bila sebagian). **Toolbar (V33, mengikuti `public/img/kolom-kiri-inbox.png`):** bila belum ada yang dipilih, teks di samping checkbox adalah "Select all" dan menu aksi tersembunyi; setelah ada yang dipilih (semua atau sebagian) teks menjadi **"N selected"** dan **di kanannya muncul tombol biru "Actions"** (`#conversationBulkButton`, dropdown Bootstrap) berisi lima butir, **ikon di kiri lalu teks di kanan**: **Mark as read** (`bx-envelope-open`, `read`), **Mark as unread** (`bx-envelope`, `unread`), **Add star** (`bx-star`, `star`), **Remove star** (`bxs-star`, `unstar`), pemisah, **Delete conversations** (`bx-trash`, `delete`, merah). `POST /inbox/bulk` (`inbox.bulk`; `BulkConversationActionRequest`): `ids` (1–50 id GHL, unik) + `action` ∈ `read|unread|star|unstar|delete`. Untuk empat aksi pertama: membuat anchor yang belum ada (lazy, dari GHL) lalu menyetel hanya flag itu; respons `{updated, failed}` (id yang tak dapat dimuat dari GHL dihitung `failed`); setelah sukses halaman dimuat ulang. **`delete` (V33):** selalu didahului dialog konfirmasi (SweetAlert2, "Hapus percakapan?", menyebut jumlah dan bahwa penghapusan permanen di GoHighLevel dan di sistem ini); per id memanggil `DELETE /conversations/{id}` GHL (`GoHighLevelApiService::deleteConversation`), lalu **menghapus anchor lokal yang ikut menghapus (cascade) pesan, draf, analisis, kasus, eksekusi workflow, dan kasus eskalasi percakapan itu**. 404 dari GHL (sudah tidak ada) dihitung terhapus; kegagalan lain membiarkan kedua sisi utuh dan dihitung `failed` (dialog "Sebagian gagal dihapus"). Setelah selesai halaman dimuat ulang **tanpa** parameter `conversation`. Izin: sama dengan aksi lain (`inbox`).

**Bintang di baris (V33):** ikon bintang di baris (`[data-row-star]`, `role="button"`, `aria-pressed`) dapat diklik: `PUT inbox.star` (membalik `is_starred` pada anchor, dibuat bila belum ada) lalu ikon berganti garis/penuh tanpa memuat ulang halaman dan **tanpa membuka percakapan** (`inbox-row-star.js`; `inbox-navigation.js` mengabaikan klik pada bintang). **Animasi loading (V34):** selama permintaan berjalan ikon bintang menjadi spinner (`bx-loader-alt bx-spin`, kelas `is-loading`, `aria-busy`, berwarna primer); klik saat loading diabaikan (bukan diteruskan ke tautan baris). Berlaku untuk memberi maupun menghapus bintang. Berhasil → ikon menjadi bintang penuh/garis sesuai `is_starred`; gagal → kembali ke keadaan semula. **Nama pada filter lokal (V34):** respons `GET /conversations/{id}` GHL tidak memuat nama, email, dan telepon kontak, sehingga `GhlInboxListService::liveOrAnchorData` mengisi nilai yang kosong dari anchor (nilai langsung dari GHL tetap menang); anchor yang belum punya nama/email diisi sekali dari kontak GHL (`contactDetails`); dan `InboxConversationService::resolveAnchor` mengisi anchor baru dari kontak bila GHL tidak memberi nama. "Tanpa nama" hanya muncul bila nama, email, dan telepon memang kosong. Perilaku data: 03.4. Item daftar (`GhlConversationListItem::toArray`; `channel_label` dan `last_activity_human` tetap ada di data tetapi tidak ditampilkan): `ghl_conversation_id, contact_name, contact_email, contact_phone, channel_label, preview, last_activity_at (ISO8601), last_activity_human (diffForHumans(null,true)), is_read, is_starred, status, has_draft, unread_count`.

### Kontrak AJAX `GET /inbox`
- **Navigasi thread** (`Accept: application/json` + `?conversation=ID`): respons JSON `{thread_html, ai_panel_html, conversation_id, is_read}`; gagal memuat → HTTP 502 `{message:'Percakapan tidak dapat dimuat dari GoHighLevel. Server sedang sibuk atau data belum tersedia.'}`. Jalur ini sengaja **tidak** memanggil `getConversations()`.
- **Poll daftar** (JSON tanpa `conversation`): `{items:[{id, is_read, html}], nextCursor:{startAfterDate,startAfter}|null}`.
- **Halaman penuh**: Blade `inbox.index` dengan `conversations, nextCursor, localPaginator, filter, search, ghlConfigured, ghlError, unreadCount, activeConversation, activeDraft, contactDetails, paymentHistory, case, mergeFieldGroups`.
- Seluruh rute `inbox.*` diberi middleware `nostore.json` (header `Cache-Control: no-store, no-cache, must-revalidate, private`, `Pragma: no-cache`, `Vary: X-Requested-With, Accept` untuk respons JSON) agar JSON tidak pernah dipakai sebagai halaman navigasi.
- `GET /inbox/{conversation}` (permalink lama) → redirect: semua permalink → `inbox.index?conversation=`.
- `GET /inbox/{conversation}/messages?since=ts` (polling thread) → `{success:true, messages:[{id (ghl_message_id), html}]}`; `html` dirender `inbox.components.message-bubble` dengan `isLastMessage=true`; gagal → HTTP 502 `{success:false, message:'Unable to load messages from GHL.'}`.
- `PUT /inbox/{conversation}/status` (`UpdateConversationStatusRequest`) → flash `Status percakapan berhasil diperbarui.`; `PUT …/star` → `{is_starred}`; `PUT …/read` → `{is_read}` (keduanya membalik nilai lokal).

### Polling (`inbox-polling.js`)
`LIST_POLL_MS = 7000`, `MESSAGES_POLL_MS = 5000`; hanya berjalan bila `document.visibilityState === 'visible'`; **single-flight** (permintaan baru tidak dimulai selama sebelumnya belum selesai); `fetch(..., {headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}, cache:'no-store', credentials:'same-origin'})`; hanya merespons bila `Content-Type` JSON (halaman login/419/500 diabaikan); daftar hanya menambah/menambal baris yang berubah; thread hanya menambahkan pesan yang belum ada di DOM (dedup `data-message-id`); tidak pernah `location.reload()`. Tidak ada webhook GHL (tanpa realtime sungguhan).

### Navigasi (`inbox-navigation.js`)
Memuat thread via `fetch` AJAX, mengganti `#threadPanel`/`#aiPanelBody` secara menyeluruh, menampilkan skeleton (`skeleton-thread`), menandai item aktif (`bg-label-primary`), inisialisasi ulang tooltip dan composer setiap ganti percakapan; token CSRF dari `meta[name=csrf-token]`.

## 8.4 Composer (`inbox-composer.js`, `composer.blade.php`)

> **Tahap 2 (V13):** composer dan toolbar AI (8.4–8.5) dibangun setelah endpoint draf/AI T7 ada. Pada tahap 1 halaman hanya menampilkan kotak balasan nonaktif.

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

Dipakai thread (`message-bubble.blade.php`), `ConversationThreadFormatter`.
- **`sanitizeHtml(raw, messageId)`**: ambil isi `<body>` bila dokumen penuh (`extractBodyContent`); parse dengan `DOMDocument` dalam akar sintetis; **tag diizinkan** (`ALLOWED_TAGS`): `p, div, span, br, strong, b, em, i, u, s, ul, ol, li, table, thead, tbody, tr, td, th, blockquote, a, img, h1–h6`; **tag dibuang beserta isinya** (`DROPPED_TAGS`): `script, style, iframe, object, embed, applet, form, input, button, select, option, textarea, link, meta, base, title, noscript, svg, math, audio, video, source, track, canvas, frame, frameset, noframes, xml`; tag lain di-*unwrap* menjadi teks; atribut event-handler dan URL `javascript:`/`vbscript:`/`data:` non-gambar dibersihkan; `src` gambar `http(s)` ditulis ulang ke proxy bertanda tangan (8.7). Tidak pernah memodifikasi body asli (kembalikan terpisah).
- `toIframeSrcdoc` membungkus HTML bersih ke dokumen `srcdoc` iframe (tipografi, link `target` baru); `splitQuotedHistory` memisahkan riwayat kutipan HTML (`blockquote`, `.gmail_quote/.gmail_attr/.gmail_signature`, `#divRplyFwdMsg`, `.yahoo_quoted`, `.moz-cite-prefix`); `splitQuotedPlainText` hanya memotong pada penanda tunggal yang jelas (`-----Original Message-----`, `On … wrote:`) atau gugus ≥2 label header (From/Sent/To/Cc/Subject/Date), bukan satu `From:`; `toPlainText` mengubah HTML ke teks (blok→paragraf, `<br>`→baris, `<a href>`→`teks (href)`, tabel→baris `label: value`), output hanya untuk Blade ber-escape `{{ }}`; `normalizeEmailText` (kolaps spasi, ≥3 newline → 2); `formatPlainTextToHtml`, `formatEmailHtmlForSending`, `linkifyPlainText` (termasuk konversi tautan Markdown `[label](url)` dan bentuk ganda `[[url]](url)` serta `\&`).

## 8.7 Image proxy (`GET /inbox/image-proxy`, `permission:inbox`)

Didaftarkan **sebelum** `/{conversation}`. `EmailImageProxy::proxiedSrc(url)` menghasilkan `route('inbox.image-proxy', {url, sig})` dengan `sig = hash_hmac('sha256', url, config('app.key'))`; hanya URL `http(s)` (atau `//host` → `https:`) yang diproksikan, `cid:`/`data:`/relatif dibiarkan.
`InboxImageProxyController::show`: `verify(url, sig)` gagal → PNG 1×1 placeholder (cache 300 s). Lulus → cache `email_image_proxy:{sha256(url)}` **7 hari** (gagal: 300 detik); `fetch`: tolak bila bukan http/https atau hostname tidak resolve ke **IPv4 publik non-reserved** saja (`FILTER_FLAG_NO_PRIV_RANGE|NO_RES_RANGE`; satu A-record privat = tolak); koneksi dipin ke IP tervalidasi (`CURLOPT_RESOLVE`); timeout 10 s; header `User-Agent` Chrome 128 dan `Accept: image/*,*/*;q=0.8`; **Bearer GHL hanya ditambahkan bila host sama dengan host `ghl.base_url`**; respons harus 2xx, `Content-Type` diawali `image/`, ≤ 8 MiB. Respons: isi + `Content-Type`, `Cache-Control: public, max-age=604800`, `X-Content-Type-Options: nosniff`.

## 8.9 Komponen tabel (`<x-table-filter>`, `table-filter.js`)

> **V13:** dibangun saat tabel pertama yang memakainya (T8/T9) ada, bukan pada tahap 1 T6.

Dua mode: **client** (menyaring baris yang sudah ada; status disalin ke URL `?q=&status=…`; debounce 300 ms) dan **server** (form GET; select submit otomatis; pencarian debounce 500 ms; pagination Laravel + `withQueryString`). Tidak berefek pada halaman tanpa toolbar. Komponen lain: `x-alert`, `x-empty-state`, `x-table-no-results`.

## 8.10 Halaman Escalations (UI)

> **Revisi V11 (diganti V24: menu Eskalasi kini satu tautan tanpa dropdown, konfigurasi template lewat tombol di halaman Eskalasi):** di sidebar, Eskalasi adalah menu induk: "Kasus Eskalasi" (`escalations.index`) dan "Template Eskalasi" (`escalations.types.index`, halaman mandiri untuk "Kelola Kasus & Template"; T4 02.5). Modal "Kelola Kasus & Template" pada `escalations/index` kini dibuka lewat halaman Template Eskalasi.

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
7. (dipindah ke `../T10-dashboard-reports/08-dashboard-reports.md`: Dashboard dan Reports menampilkan angka dari agregat SQL yang sama.)
8–9. (dipindah ke T4: menu sidebar per izin, front-end tanpa template, dan responsif; lihat `../T4-kerangka-antarmuka/02-kerangka-antarmuka.md` 02.9.)
