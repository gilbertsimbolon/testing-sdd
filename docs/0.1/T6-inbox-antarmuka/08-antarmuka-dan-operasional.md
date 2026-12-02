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

**Tiga kolom:** **(a)** kolom daftar `#conversationListPanel` (uraian di bawah); **(b)** kolom tengah `#threadPanel`: percakapan dengan customer terpilih (bubble pesan + composer); **(c)** kolom kanan `#infoPanel`: detail profil customer (kontak GHL, riwayat pembayaran, AI Case). Di < 1200 px tampil satu panel per layar dengan tombol kembali (kontrak responsif 02.6).

Layout tiga panel dalam `#inboxApp` (`d-flex`): `#conversationListPanel` (daftar), `#threadPanel` (thread + composer), `#infoPanel` (panel AI/ info, `d-none d-xl-flex`; di layar kecil dalam `offcanvas` `#mobileInfoPanel`). Tombol `#btn-toggle-ai-panel` mengubah/ mengingat lipatan panel AI di `localStorage` kunci `inbox:ai-panel-collapsed`.
Atribut `#inboxApp`: `data-star-url-template` (`inbox.star` dengan `__ID__`), `data-read-url-template` (`inbox.read.toggle`), `data-list-poll-url` (`inbox.index` + `filter` + `q` + `sort`), `data-messages-poll-url-template` (`inbox.messages`), `data-active-conversation-id` (`ghl_conversation_id` aktif). Dua atribut sementara diatur skrip, bukan server: `data-list-loading` (ada selama daftar diganti saat pindah tab) dan `data-list-version` (naik tiap ada baris yang dibuang dari daftar); polling memakainya untuk membuang jawaban yang sudah usang.

**Aset (V37):** skrip inbox (`inbox-navigation|polling|selection|row-star|tabs|time.js`) dan `public/css/app.css` dimuat dengan `?v=<waktu ubah berkas>` (`filemtime`) agar berkas yang diedit tidak dipakai dari cache peramban.

### Kolom daftar (a), dari atas ke bawah

**1. Judul, filter, dan urutkan (V30, V31, V36).** Baris pertama berisi judul **"Inbox"** (`#conversationListTitle`, huruf biasa) di kiri dan satu kelompok `.conversation-list-actions` di kanan: **tombol filter** lalu **tombol urutkan**, tepat di atas tab.
- **Filter** (`#conversationFilterButton`, ikon `bx-filter-alt`, dropdown Bootstrap): Semua (default), Menunggu agent (`waiting_agent`), Menunggu customer (`waiting_customer`), Draf AI (`ai_draft`), Ditutup (`closed`); memakai parameter `filter` (filter lokal dibaca dari anchor, 07/08.2), `q` dan `sort` terbawa; pilihan aktif bertanda `active` dan tombol tersorot bila filter selain Semua. Terpisah dari 4 tab: saat salah satunya aktif tidak ada tab yang tersorot.
- **Urutkan** (`#conversationSortButton`, ikon `bx-sort`, dropdown Bootstrap): empat pilihan berurutan **Latest - All Messages** (default), **Oldest - All Messages**, **Latest - Manual Messages**, **Oldest - Manual Messages**. Dikirim lewat parameter `sort` (`latest_all`, `oldest_all`, `latest_manual`, `oldest_manual`; nilai lain dianggap default) dan dipetakan di `GhlInboxListService::SORTS` ke parameter pencarian GHL `sortBy` (`last_message_date` untuk "All Messages", `last_manual_message_date` untuk "Manual Messages" = pesan terakhir yang ditulis orang, bukan otomatis) dan `sort` (`desc`/`asc`). Pilihan default tidak mengirim parameter apa pun ke GHL. **Hanya tab All dan Unread (daftar GHL langsung) yang dapat diurutkan**; pada Recent dan filter lokal tombol `disabled` (tooltip "Urutan hanya untuk tab All dan Unread") dan `sort` diabaikan. Pilihan non-default menyalakan tombol (`is-active`, hanya bila dapat diurutkan) dan pilihan aktif bertanda `active`. `sort` terbawa di tab, menu filter, form pencarian (input tersembunyi), tautan hapus pencarian, tautan baris percakapan, "Muat lebih banyak", dan URL polling. Untuk urutan Manual, kursor halaman berikutnya (`startAfterDate`) memakai `lastManualMessageDate` baris terakhir (cadangan `dateUpdated`).
- **Tanpa border:** tombol filter dan urutkan tidak pernah bergaris tepi pada keadaan apa pun, termasuk saat urutkan `disabled`, disorot, atau menunya terbuka (`border: 0`; tanpa itu `.btn` polos Bootstrap menggambar garis `currentcolor` pada keadaan disabled/hover/open).

**2. Tab (V14, V29).** 4 tab berupa ikon dengan nama tertulis di bawahnya (berat huruf biasa, bukan tebal) — Unread (`bx-envelope`), All (`bx-conversation`), Recent (`bx-time-five`), Starred (`bx-star`); teks keterangan juga di `title`/`aria-label`; default All; **jumlah tampil sebagai badge kecil di ikon** (di atas ikon, bukan di teks) dalam format ringkas GHL (`1216` → `1.2K`, `1000` → `1K`, `1250000` → `1.2M`; dipotong, bukan dibulatkan; angka penuh di tooltip) — saat ini hanya tab Unread yang berbadge (jumlah belum dibaca dari GHL; tidak ada badge bila 0); `q` dan `sort` terbawa ke setiap tab. Perpindahan tab tanpa reload: lihat "Perpindahan tab tanpa reload" (V35).

**3. Toolbar Select all (V33).** Checkbox + teks "Select all" dan, setelah ada yang dipilih, "N selected" dengan tombol **Actions** di kanannya; rincian di "Aksi massal dan hapus".

**4. Baris percakapan (V32, mengikuti `public/img/kolom-kiri-inbox.png`).** Checkbox, avatar, lalu isi.
- **Avatar:** **dua inisial** (huruf pertama kata pertama dan kata terakhir nama; satu kata → satu huruf) dengan warna lembut tetap per nama (`conversation-avatar-tone-0..3`, dari `crc32(nama) % 4`); bila percakapan **email** (`is_email`, dari `channelSlug() === 'email'`) ada **ikon amplop kecil** (`.conversation-item-channel`, `bx-envelope`) di sudut kanan bawah avatar. Kanal lain tanpa ikon dan tanpa teks/badge nama kanal.
- **Baris atas:** nama di kiri; di **sisi kanan atas waktu lalu badge jumlah belum dibaca tepat di sampingnya** (format ringkas K; badge berupa **persegi membulat**, titik bulat kecil bila belum dibaca tanpa jumlah). **Waktu bukan durasi relatif ("49 minutes")**, melainkan seperti GHL: **hari ini `12:49 AM`**, hari lain di tahun ini `Aug 14`, tahun lain `Aug 14, 2025`. Server mengisi label dengan zona waktu aplikasi (cadangan); browser menulis ulang dalam **zona waktu lokal pengguna** (`public/js/inbox-time.js`, juga untuk baris yang ditambah polling).
- **Baris cuplikan** (`.conversation-item-line`): cuplikan pesan di kiri dipotong dengan **"…" (`text-truncate`)** bila melewati lebar baris, dan **ikon bintang di kanan, tepat di bawah badge**: garis (`bx-star`, abu-abu) bila belum berbintang, penuh (`bxs-star`, kuning) bila berbintang; dapat diklik (lihat "Bintang di baris"). Baris meta di bawahnya hanya bila ada draf ("Draf AI").
- **Keadaan:** baris yang dibuka ditandai garis tipis berwarna primer (bukan latar penuh); antarbaris ada garis pemisah tipis.

### Filter daftar, tab, dan data item
**Tab pada UI (V14):** `unread`, `all`, `recent`, `starred` (default `all`). **`recent` = percakapan GHL (live) yang aktivitas terakhirnya dalam 24 jam terakhir** (daftar GHL urut terbaru, disaring `last_activity_at >= now()-24 jam`; item tanpa tanggal tidak ikut); `starred` = filter lokal dari anchor. Filter `waiting_agent`, `waiting_customer`, `ai_draft`, `closed` didukung server (`?filter=`) dan **tidak punya tab**; pada UI ia dipilih lewat **tombol filter di judul kolom**. Pencarian `q`.

**Pilihan baris:** setiap baris punya checkbox; checkbox "Select all" memilih semua baris yang tampil (status setengah-terpilih bila sebagian).

**Item daftar** (`GhlConversationListItem::toArray`; `channel_label` dan `last_activity_human` tetap ada di data tetapi tidak ditampilkan): `ghl_conversation_id, contact_name, contact_email, contact_phone, channel_label, preview, last_activity_at (ISO8601), last_activity_human (diffForHumans(null,true)), is_read, is_starred, status, has_draft, unread_count, is_email`. Perilaku data: 03.4.

### Aksi massal dan hapus (V33)
**Toolbar:** bila belum ada yang dipilih, teks di samping checkbox adalah "Select all" (`#selectAllText`) dan menu aksi tersembunyi; setelah ada yang dipilih (semua atau sebagian) teks menjadi **"N selected"** (`#selectedText`) dan **di kanannya muncul tombol biru "Actions"** (`#conversationBulkButton`, dropdown Bootstrap) berisi lima butir, **ikon di kiri lalu teks di kanan**: **Mark as read** (`bx-envelope-open`, `read`), **Mark as unread** (`bx-envelope`, `unread`), **Add star** (`bx-star`, `star`), **Remove star** (`bxs-star`, `unstar`), pemisah, **Delete conversations** (`bx-trash`, `delete`, merah).

`POST /inbox/bulk` (`inbox.bulk`; `BulkConversationActionRequest`): `ids` (1–50 id GHL, unik) + `action` ∈ `read|unread|star|unstar|delete`. Untuk empat aksi pertama: membuat anchor yang belum ada (lazy, dari GHL) lalu menyetel hanya flag itu; respons `{updated, failed}` (id yang tak dapat dimuat dari GHL dihitung `failed`); setelah sukses halaman dimuat ulang.

**`delete`:** selalu didahului dialog konfirmasi (SweetAlert2, "Hapus percakapan?", menyebut jumlah dan bahwa penghapusan permanen di GoHighLevel dan di sistem ini); per id memanggil `DELETE /conversations/{id}` GHL (`GoHighLevelApiService::deleteConversation`), lalu **menghapus anchor lokal yang ikut menghapus (cascade) pesan, draf, analisis, kasus, eksekusi workflow, dan kasus eskalasi percakapan itu**. 404 dari GHL (sudah tidak ada) dihitung terhapus; kegagalan lain membiarkan kedua sisi utuh dan dihitung `failed` (dialog "Sebagian gagal dihapus"). Setelah selesai halaman dimuat ulang **tanpa** parameter `conversation`. Izin: sama dengan aksi lain (`inbox`; tidak ada izin khusus hapus).

### Bintang di baris (V33, V34, V36, V37)
Ikon bintang di baris (`[data-row-star]`, `role="button"`, `aria-pressed`) dapat diklik: `PUT inbox.star` (membalik `is_starred` pada anchor, dibuat bila belum ada) lalu ikon berganti garis/penuh tanpa memuat ulang halaman dan **tanpa membuka percakapan** (`inbox-row-star.js`; `inbox-navigation.js` mengabaikan klik pada bintang).
- **Loading (V34):** selama permintaan berjalan ikon menjadi spinner (`bx-loader-alt bx-spin`, kelas `is-loading`, `aria-busy`, berwarna primer); klik saat loading diabaikan (bukan diteruskan ke tautan baris). Berlaku untuk memberi maupun menghapus bintang. Berhasil → bintang penuh/garis sesuai `is_starred`; gagal → kembali ke keadaan semula **dan tampil toast "Bintang gagal diperbarui. Coba lagi." + `console.error` (V37)**.
- **Starred tanpa reload (V36):** bila bintang dilepas saat tab Starred aktif (filter `starred` pada `data-list-poll-url`), setelah loading selesai barisnya **hilang dari daftar tanpa memuat ulang** (memudar dan menciut ±250 ms, langsung hilang bila pengguna memilih gerak minimal); daftar jadi kosong → "Belum ada percakapan."; berlaku juga untuk bintang di header thread (event `inbox:star-changed` menjaga baris daftar sejalan). Polling membuang jawaban yang dimulai sebelum penghapusan (`data-list-version`). Tab lain hanya mengganti ikon.
- **Warna (V37):** kuning berarti berbintang saja; hover pada bintang kosong menggelapkannya (bukan kuning) agar tidak tampak berbintang saat kursor berada di atasnya.

### Status baca seperti GHL (V40)
**Membuka percakapan otomatis menandainya dibaca**, seperti GoHighLevel: `activeConversationData` menyetel `is_read=true` pada anchor dan **memberi tahu GHL** (`GoHighLevelApiService::updateConversation`, `PUT /conversations/{id}` dengan `locationId` + `unreadCount: 0`) sehingga tab Unread, badge jumlah belum dibaca, dan aplikasi GHL ikut berubah. Hal yang sama berlaku untuk tombol baca/belum dibaca di header thread dan aksi massal Mark as read/unread (`unreadCount` 0 atau 1; Add/Remove star dan Delete tidak menyentuhnya). GHL hanya dipanggil bila flag benar-benar berubah (percakapan yang sudah dibaca tidak dikirim ulang). **GHL gagal/tidak terjangkau tidak menghalangi agent:** flag lokal tetap berubah, kegagalan dicatat di log (`GHL read state could not be updated`). Setelah panggilan berhasil, cache jumlah belum dibaca (`ghl_unread_conversations_total`) dibuang. Di peramban: baris yang dibuka langsung kehilangan penanda belum dibaca (`is-unread`) dan badge-nya, dan **badge tab Unread berkurang satu** (`shiftUnreadBadge`; atribut `data-tab` dan `data-count`; badge hilang bila 0; bertambah satu hanya bila badge sudah tampil). Membalas pesan menandai dibaca bila belum dibaca (tahap 2, 8.4; belum ada).

### Nama pada filter lokal (V34)
Respons `GET /conversations/{id}` GHL tidak memuat nama, email, dan telepon kontak, sehingga `GhlInboxListService::liveOrAnchorData` mengisi nilai yang kosong dari anchor (nilai langsung dari GHL tetap menang); anchor yang belum punya nama/email diisi sekali dari kontak GHL (`contactDetails`); dan `InboxConversationService::resolveAnchor` mengisi anchor baru dari kontak bila GHL tidak memberi nama. "Tanpa nama" hanya muncul bila nama, email, dan telepon memang kosong.

### Kolom tengah: thread (V38, mengikuti `public/img/kolom-tengah-inbox.png`)
Dari atas ke bawah di `#threadPanel` (`thread.blade.php`, `message-bubble.blade.php`, `composer.blade.php`):
1. **Header kontak** (`.thread-header`, V39): (kembali dan tombol detail profil hanya di < 1200 px), avatar dua inisial berwarna lembut (sama dengan daftar) dan **nama saja** (`.thread-header-name`, berat 500; tanpa email/telepon dan **tanpa dropdown status**), lalu **tiga ikon berurutan: bintang** (`toggle-star`), **hapus** (`delete-conversation`) dan **baca/belum dibaca** (`toggle-read`; ikon amplop terbuka bila sudah dibaca, amplop tertutup bila belum; label dan tooltip berganti "Tandai belum dibaca"/"Tandai sudah dibaca"). Ikon hapus memakai dialog konfirmasi dan `POST inbox.bulk` (`action=delete`, satu id) yang sama dengan menu Actions, lalu memuat halaman tanpa parameter `conversation`; gagal → toast galat dan percakapan tetap. Pengubahan status lewat UI dihapus (rute `PUT inbox.status` tetap ada). Ikon telepon/assign pada gambar GHL **tidak dibuat**.
2. **Pemisah hari** (`.thread-day`, `data-thread-day`): pil bergaris dengan ikon kalender: `Today`, `Yesterday`, `Aug 14`, atau `Aug 14, 2025`, muncul sekali tiap berganti hari (zona waktu aplikasi). Pesan yang ditambah polling tidak membawa pemisah baru (batasan; muncul setelah halaman dimuat ulang). Pemisah "New" pada gambar belum dibuat (butuh penanda terakhir dibaca).
3. **Kartu pesan** (`.message-bubble`, satu per pesan, atribut data lama tetap): **bar abu-abu** berisi subjek (`.message-bubble-subject`, dipotong "…"; cadangan "Pesan dari customer"/"Balasan agent") dan tombol panah (`data-message-toggle`, `aria-expanded`) yang membuka/menutup isi; **baris pengirim**: avatar inisial (ikon amplop kecil bila pesan punya subjek/email), nama pengirim (500) di atas **cuplikan isi satu baris** (`.message-bubble-preview`, tag dibuang, dipotong "…"), dan **waktu** `h:i A` di kanan (`<time>`; tooltip tanggal lengkap). **Isi lengkap** (`.message-bubble-content`) memakai penyaringan yang sama seperti sebelumnya (iframe `sandbox`, teks biasa, riwayat kutipan, lampiran, 08.6–08.7). **Hanya pesan terakhir yang terbuka**; yang lain tertutup (`hidden`) dan iframe-nya disesuaikan tingginya saat dibuka (`inbox-navigation.js`). Ikon balas dan menu titik tiga pada gambar **tidak dibuat** sampai composer tahap 2 (reply-to-message, 8.4).
**Interaksi kartu pesan (V43, mengikuti `public/img/buble-message.png`):**
- **Seluruh header kartu melipat/membuka isi pesan:** mengeklik di mana saja pada bar subjek atau baris pengirim (termasuk ruang kosong di antara nama dan waktu, bukan hanya panahnya) membuka atau menutup isi (`toggleMessage`; `is-open`, `aria-expanded`, panah berputar). Pengecualian: klik pada tautan, klik pada ikon perbesar, dan klik saat ada teks yang sedang diseleksi (supaya menyalin teks tidak melipat kartu). Kursor berupa tangan dan baris pengirim menyorot tipis saat disentuh.
- **Ikon perbesar** (`bx-fullscreen`, `data-message-expand`, di kiri panah pada bar subjek) membuka **modal besar** (`#messageModal`, Bootstrap `modal-xl`, dapat digulir, di `index.blade.php`) berisi subjek sebagai judul, baris pengirim, dan isi lengkap pesan dengan huruf lebih besar dan iframe setinggi ≥ 60% layar; ditutup dengan tombol silang, Esc, atau klik di luar. Modal membuat salinan kartu sehingga tidak mengubah kartu di thread; ia dapat dibuka walau kartu sedang tertutup.
- **Baris "To:"** (`.message-bubble-to`, dari `Message::to`; "To: alamat (+N)" bila lebih dari satu penerima): tampil menggantikan cuplikan **saat kartu terbuka** dan di modal; saat tertutup yang tampil cuplikan. Tanpa penerima, tidak ada baris.
- Ikon balas, titik tiga, dropdown penerima, dan tombol "Reply" pada gambar **belum dibuat** (menunggu composer tahap 2, 8.4).
4. **Composer** (tahap 1: nonaktif): ikon kanal amplop, kolom ketik "Pengiriman balasan belum tersedia", tombol kirim nonaktif (`.thread-composer`). Fungsinya tahap 2 (8.4).

**Kekokohan tampilan (V41):** kartu pesan dan pemisah hari tidak boleh mengecil di area gulir (`flex-shrink: 0`), avatar thread berat 500 (bukan tebal), dan thread tetap di ujung bawah selama ±4 detik saat iframe isi pesan selesai dimuat dan menambah tinggi (berhenti bila agent menggulir).

**Skeleton thread (V38):** saat percakapan dimuat (`skeleton()` di `inbox-navigation.js`) panel tidak lagi berupa beberapa garis di atas, melainkan kerangka dengan **urutan yang sama dengan percakapan terbuka**: header (avatar bulat, dua garis nama, tiga ikon bulat), pil hari, dua kartu pesan (bar subjek + avatar + dua garis + waktu), pil hari kedua, satu kartu, lalu composer (ikon, kolom, tombol). Kilau memakai `skeleton-line`; gerak dimatikan bila pengguna memilih gerak minimal.

### Kecepatan membuka thread (V42)
Membuka percakapan sempat berujung "Maximum execution time of 30 seconds exceeded": satu permintaan menjalankan **berurutan** `GET /conversations/{id}`, `PUT` status baca, seluruh halaman pesan (sampai 50 halaman × 100), kontak, dan riwayat pembayaran (transaksi, pesanan, detail, receipt), sedangkan tiap panggilan GHL bisa memakan sampai `GHL_TIMEOUT` × percobaan ulang. Perubahannya:
- **Thread dan profil dipisah.** `GET /inbox?conversation=ID` (JSON maupun halaman penuh) hanya memuat percakapan dan **pesan terbaru**; panel kanan berisi placeholder skeleton (`info-panel-loading`, `data-info-url`). Setelah thread tampil, `inbox-navigation.js` (`loadProfile`) mengambil panel lewat **`GET /inbox/{conversation}/profile`** (`inbox.profile`; JSON `{conversation_id, ai_panel_html}`; izin `inbox`; GHL gagal → 502) dan membuang jawaban bila percakapan sudah berganti. Gagal memuat → "Detail profil tidak dapat dimuat." (thread tetap bisa dipakai).
- **Pesan dibatasi saat dibuka:** paling banyak 3 halaman (300 pesan terbaru; `InboxController::OPEN_MAX_PAGES`); polling pesan memakai `since` sehingga tidak terpengaruh. Pesan yang lebih lama dari itu belum bisa ditampilkan (butuh "muat pesan sebelumnya" bila diperlukan).
- **Sinkron status baca ke GHL dilakukan setelah respons terkirim** (`app()->terminating`), sehingga tidak menambah waktu tunggu.
Kontrak AJAX: `ai_panel_html` pada respons buka-thread kini placeholder, bukan isi profil.

### Kontrak AJAX `GET /inbox`
- **Navigasi thread** (`Accept: application/json` + `?conversation=ID`): respons JSON `{thread_html, ai_panel_html, conversation_id, is_read}`; gagal memuat → HTTP 502 `{message:'Percakapan tidak dapat dimuat dari GoHighLevel. Server sedang sibuk atau data belum tersedia.'}`. Jalur ini sengaja **tidak** memanggil `getConversations()`.
- **Poll daftar** (JSON tanpa `conversation`): `{items:[{id, is_read, html}], nextCursor:{startAfterDate,startAfter}|null}`. Memakai parameter `filter`, `q`, dan `sort` yang sama dengan halaman (dari `data-list-poll-url`).
- **Halaman tab** (HTML, `Accept: text/html`): halaman penuh yang sama dengan di bawah; `inbox-tabs.js` mengambil bagian-bagiannya (V35), jadi halaman wajib memuat `#inboxApp` (dengan `data-list-poll-url`), `#conversationList`, `.conversation-tabs`, `.conversation-list-actions`, dan `#inboxSearchForm`. Parameter `sort` (`latest_all|oldest_all|latest_manual|oldest_manual`; lainnya = default) berlaku untuk `filter` `all` dan `unread` saja (V31).
- **Halaman penuh**: Blade `inbox.index` dengan `conversations, nextCursor, localPaginator, filter, sort, search, ghlConfigured, ghlError, unreadCount, activeConversation (hanya percakapan + pesan; profil dimuat lewat `inbox.profile`, V42), activeDraft, case, mergeFieldGroups`.
- Seluruh rute `inbox.*` diberi middleware `nostore.json` (header `Cache-Control: no-store, no-cache, must-revalidate, private`, `Pragma: no-cache`, `Vary: X-Requested-With, Accept` untuk respons JSON) agar JSON tidak pernah dipakai sebagai halaman navigasi.
- `GET /inbox/{conversation}` (permalink lama) → redirect: semua permalink → `inbox.index?conversation=`.
- `GET /inbox/{conversation}/profile` (V42) → `{conversation_id, ai_panel_html}` (kontak + pembayaran; dimuat setelah thread).
- `GET /inbox/{conversation}/messages?since=ts` (polling thread) → `{success:true, messages:[{id (ghl_message_id), html}]}`; `html` dirender `inbox.components.message-bubble` dengan `isLastMessage=true`; gagal → HTTP 502 `{success:false, message:'Unable to load messages from GHL.'}`.
- `PUT /inbox/{conversation}/status` (`UpdateConversationStatusRequest`) → flash `Status percakapan berhasil diperbarui.`; `PUT …/star` → `{is_starred}`; `PUT …/read` → `{is_read}` (keduanya membalik nilai lokal).

### Perpindahan tab tanpa reload (`inbox-tabs.js`, V35)
Mengeklik **tab** (`.conversation-tab`) atau butir **menu filter/urutkan** (`.conversation-list-actions .dropdown-item`) tidak memuat ulang halaman: (1) tab yang diklik langsung bertanda `active`; (2) isi `#conversationList` seketika diganti **skeleton**: 7 baris (avatar bulat + dua garis dengan kilau `skeleton-line`, kelas `conversation-skeleton-row`), `aria-busy`, gulir ke atas, minimal tampil 250 ms agar terbaca sebagai transisi dan bukan kedipan; (3) halaman tujuan diambil dengan `fetch` (`Accept: text/html`, `no-store`; permintaan sebelumnya dibatalkan bila diklik cepat) lalu hanya bagian ini yang diganti: `#conversationList`, `.conversation-tabs` (status aktif + badge), `.conversation-list-actions` (tombol filter/urutkan), `#inboxSearchForm` (input tersembunyi `filter`/`sort`), dan atribut `data-list-poll-url`; baris yang sedang dibuka di panel thread tetap ditandai; pilihan Select all ikut disetel ulang (observer di `inbox-selection.js`); (4) URL diperbarui dengan `history.pushState` (state `{conversation:null, list:true}`; tombol Kembali pada state itu memuat ulang halaman biasa). Klik dengan Ctrl/Cmd/Shift atau tombol tengah tetap tautan biasa. **Cadangan:** respons bukan HTML, bukan halaman daftar (mis. halaman login), atau jaringan gagal → `window.location.href = url` (muat halaman biasa). Selama peralihan polling berhenti (`data-list-loading` pada `#inboxApp`) dan jawaban polling untuk URL lama dibuang. "Muat lebih banyak" dan pagination daftar lokal tetap tautan biasa.

### Polling (`inbox-polling.js`)
`LIST_POLL_MS = 7000`, `MESSAGES_POLL_MS = 5000`; hanya berjalan bila `document.visibilityState === 'visible'`; **single-flight** (permintaan baru tidak dimulai selama sebelumnya belum selesai); `fetch(..., {headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'}, cache:'no-store', credentials:'same-origin'})`; hanya merespons bila `Content-Type` JSON (halaman login/419/500 diabaikan); daftar hanya menambah/menambal baris yang berubah; thread hanya menambahkan pesan yang belum ada di DOM (dedup `data-message-id`); tidak pernah `location.reload()`. Polling daftar **tidak berjalan selama `data-list-loading`** (pindah tab) dan **jawabannya dibuang** bila `data-list-poll-url` sudah berganti atau `data-list-version` sudah naik sejak permintaan dimulai (V35, V36). Tidak ada webhook GHL (tanpa realtime sungguhan).

### Navigasi (`inbox-navigation.js`)
Memuat thread via `fetch` AJAX, mengganti `#threadPanel`/`#aiPanelBody` secara menyeluruh, menampilkan skeleton (`skeleton-thread`), menandai item aktif (`bg-label-primary`), inisialisasi ulang tooltip dan composer setiap ganti percakapan; token CSRF dari `meta[name=csrf-token]`. Klik pada `[data-row-star]` diabaikan (ditangani `inbox-row-star.js`); bintang di header thread menyiarkan event `inbox:star-changed` (`{id, starred}`) agar baris daftar sejalan.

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
10. (V31) Tombol urutkan mengirim `sortBy`/`sort` ke GHL sesuai pilihan dan tidak mengirim apa pun untuk pilihan default; hanya tab All dan Unread yang diurutkan (tombol `disabled` di tab lain); `sort` terbawa di tab, filter, pencarian, "Muat lebih banyak", dan polling.
11. (V33) Memilih baris mengubah "Select all" menjadi "N selected" dengan menu Actions (lima butir, ikon di kiri teks). Mark as read/unread dan Add/Remove star hanya menyetel flag itu; Delete selalu meminta konfirmasi, menghapus di GHL lalu anchor lokal; kegagalan GHL membiarkan percakapan utuh di kedua sisi dan dihitung `failed`; tanpa izin `inbox` → 403 dan tidak ada permintaan ke GHL.
12. (V32–V37) Baris percakapan menampilkan dua inisial, ikon amplop hanya untuk email, badge persegi membulat, cuplikan terpotong "…", dan bintang di bawah badge. Bintang dapat diklik tanpa membuka percakapan, berubah menjadi spinner selama menyimpan, kembali ke keadaan semula disertai toast bila gagal, dan di tab Starred barisnya hilang tanpa reload saat bintang dilepas.
13. (V35) Pindah tab/filter/urutkan menampilkan skeleton lalu mengganti daftar tanpa reload; polling tidak menyelipkan baris dari tab sebelumnya; gagal → muat halaman biasa.
14. (V34) Filter lokal (Starred dkk.) menampilkan nama dari data anchor atau kontak GHL, bukan "Tanpa nama", walau respons `GET /conversations/{id}` tidak memuat kontak.
