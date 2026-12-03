# T5 — Integrasi GHL: Spesifikasi (spec)

| | |
|---|---|
| **Tugas** | T5 |
| **Prasyarat (harus selesai dulu)** | T0, T1 |
| **Rujukan silang (bagian di folder lain)** | 01.3 (percakapan/anchor), 08.7 (image proxy memakai host `ghl.base_url`) |
| **Cacat terkait ** | D12 (versi API), D15 (prefiks REC) |

## Lingkup (yang dibangun)
`config/ghl.php` disamakan dengan `.env.example` (V12), `GoHighLevelApiService` (header, versi per keluarga, retry, pool), `GhlParserService`, DTO (`ParsedGhlConversationData`, `ParsedGhlMessageData`, `ParsedGhlContactData`, `GhlConversationListItem`), `GhlThreadLoader` (paginasi `lastMessageId`, batas 50×100), `GhlConversationAnchorService`, `GhlSendService` (per kanal), `GhlPaymentService` + rantai receipt (03.7). `ReplySubjectFormatter` versi minimal (dipakai subjek email; T7 boleh memperluas). GHL tidak dicerminkan ke DB kecuali anchor percakapan.


## Revisi sesudah T6 (V50–V55)
Spesifikasi 03 disesuaikan dengan apa yang terbukti saat T6 dipakai ke GHL sungguhan: parameter urutan pencarian selalu dikirim; kursor memakai `lastMessageDate`; waktu daftar = `lastMessageDate`; `starred` dan `lastMessageDirection` dibaca; status baca ditentukan GHL (dibalas = terbaca) dan anchor disinkronkan dari GHL; lampiran berupa objek terbaca; pool email per 10 id dengan pengambilan ulang tunggal; email gagal menjadi placeholder di inbox; `PUT /conversations/{id}` juga membawa `starred` (belum diuji). Tes terkait ada di `GhlParserServiceTest` dan `InboxPageTest`.

## Spesifikasi rinci

> Bagian di bawah adalah isi spesifikasi bernomor yang sudah direvisi selama eksekusi. Nomor bagian dipertahankan karena dirujuk berkas lain.


> SDD 0.1 · Dokumen ini diaudit langsung dari kode. Setiap aturan di bawah ini
> ditemukan di file yang disebut di setiap bagian. Hal yang tidak dapat
> dipastikan dari kode ditandai **[TIDAK TERVERIFIKASI]**.

File sumber: `config/ghl.php`, `app/Services/Ghl/*`, `app/DataTransferObjects/{ParsedGhl*,GhlConversationListItem}.php`,
`app/Http/Controllers/InboxController.php`, `routes/console.php`.

---

## 3.1 Prinsip yang mengikat

1. **GHL tidak pernah dicerminkan (mirror) ke database.** Daftar percakapan, isi
   thread, detail kontak, dan riwayat pembayaran dibaca langsung dari API GHL
   pada setiap request. Tidak ada scheduler GHL maupun sumber percakapan lain (`routes/console.php` tanpa jadwal; Gmail dihapus, V9).
2. **Satu-satunya baris lokal untuk percakapan GHL adalah "anchor"**
   (`conversations.ghl_conversation_id`). Anchor dibuat *lazy* — hanya saat agent
   benar-benar berinteraksi (membuka percakapan, menjalankan AI tool,
   generate/kirim draft, mengubah star/read/status). Tidak pernah dibuat oleh job
   latar belakang. Anchor ada agar `Draft`, `Analysis`, `AiLog`, `ConversationCase`
   punya tempat menempel, dan agar status kerja agent (`status`, `is_read`,
   `is_starred`) yang tidak dikenal GHL bisa disimpan.
3. **Status kerja agent bersifat lokal-saja** dan tidak pernah ditimpa dari GHL
   setelah anchor ada: `status`, `is_read`, `is_starred`.
4. **Data identitas kontak disinkronkan ulang dari GHL pada setiap pemuatan**
   (lihat 3.6) agar nilai kosong/basi tidak menempel.
5. **Rahasia tidak pernah dirender atau dicatat.** `GHL_API_KEY` hanya ada di
   header `Authorization` request keluar. Log hanya mencatat *fingerprint*
   (12 karakter pertama `sha256` + panjang) dan `api_key_present`.
6. **Tidak ada pengarangan data.** Pengirim, arah pesan, nomor receipt: bila
   sumber kosong maka hasilnya `null`; Blade yang memutuskan tampilan cadangan.

---

## 3.2 Konfigurasi (`config/ghl.php`)

| Kunci | Env | Default | Keterangan |
|---|---|---|---|
| `base_url` | `GHL_BASE_URL` | `https://services.leadconnectorhq.com` | |
| `api_key` | `GHL_API_KEY` | — | Private Integration token, dikirim sebagai `Bearer` |
| `location_id` | `GHL_LOCATION_ID` | — | |
| `conversation_provider_id` | `GHL_CONVERSATION_PROVIDER_ID` | `null` | Wajib untuk pengiriman tipe `Custom` (3.8) |
| `version` | `GHL_API_VERSION` | `2021-07-28` | Header `Version` untuk Contacts & Payments |
| `conversations_version` | `GHL_CONVERSATIONS_API_VERSION` | `2021-04-15` | Header `Version` untuk Conversations/Messages |
| `timeout` | `GHL_TIMEOUT` | `10` (detik) | Harus jauh di bawah `max_execution_time` PHP (30 detik) |
| `connect_timeout` | `GHL_CONNECT_TIMEOUT` | `5` | |
| `retry_times` | `GHL_RETRY_TIMES` | `2` | |
| `retry_delay_ms` | `GHL_RETRY_DELAY_MS` | `500` | |
| `verify_ssl` | `GHL_VERIFY_SSL` | `true` | Hanya boleh `false` untuk dev di balik proxy; wajib `true` di produksi |

> **Revisi pemilik (V12, keputusan D12):** `.env.example` adalah kontrak konfigurasi GHL dan kode disamakan dengannya. Default di `config/ghl.php` kini **sama dengan `.env.example`**: `GHL_API_VERSION=2021-07-28` dan `GHL_CONVERSATIONS_API_VERSION=2021-04-15` (GHL saat ini hanya menerima `2021-04-15` untuk Conversations/Messages/Email; `2021-07-28` untuk Contacts dan Payments). Versi lama SDD memakai default kode `2021-07-28` untuk Conversations; itu dihapus. Variabel yang dibaca kode hanyalah yang ada di `.env.example` (`GHL_BASE_URL`, `GHL_API_KEY`, `GHL_LOCATION_ID`, `GHL_CONVERSATION_PROVIDER_ID`, `GHL_API_VERSION`, `GHL_CONVERSATIONS_API_VERSION`, `GHL_TIMEOUT`, `GHL_CONNECT_TIMEOUT`, `GHL_RETRY_TIMES`) ditambah dua variabel **opsional** yang tidak ada di `.env.example` (`GHL_RETRY_DELAY_MS`, default 500; `GHL_VERIFY_SSL`, default true). Tes `GhlConfigTest` menjaga kesesuaian ini.

Status "terkonfigurasi": `filled(config('ghl.api_key')) && filled(config('ghl.location_id'))`
(dipakai `InboxController::index` sebagai `ghlConfigured`).

---

## 3.3 Klien HTTP (`GoHighLevelApiService`)

### Header & versi
- Setiap request memakai `Authorization: Bearer {api_key}`, `Accept: application/json`,
  `Content-Type: application/json`, dan `Version` sesuai keluarga endpoint:
  - Conversations/Messages/Email → `conversations_version`
  - Contacts/Payments (orders, transactions) → `version`

### Timeout & retry (method `client()`)
- `timeout` dan `connectTimeout` dari config; `retry(retry_times, retry_delay_ms, …, throw: false)`.
- Aturan retry:
  - `ConnectionException` → **tidak** di-retry (gagal cepat).
  - Bukan `RequestException` → tidak di-retry.
  - HTTP `429` → catat peringatan, `sleep(max(1, min(Retry-After, 10)))`, lalu retry.
  - HTTP `400, 401, 403, 404, 422` → tidak di-retry.
  - HTTP `>= 500` → retry.
- `verify_ssl=false` → `withoutVerifying()`.

### Pembungkus `request(operation, callable, context)`
Memanggil `->throw()`, mengembalikan `$response->json() ?? []`. Saat sukses mencatat
`debug` (hanya *kunci* response). `RequestException` dan `ConnectionException`
dicatat `error` lalu **dilempar ulang**. Pemanggil bertanggung jawab menangkap.

### Redaksi log
`redactSensitive()` mengganti nilai kunci (case-insensitive) berikut dengan `[REDACTED]`
secara rekursif: `authorization, bearer, token, access_token, refresh_token, secret,
secret_key, client_secret, stripe_secret_key, password, cookie, set-cookie, api_key,
apikey, private_integration_token`. `safeBodyPreview()` memotong body menjadi 2000 karakter
(`... [truncated]`). Payload `sendMessage` dilog setelah redaksi, dengan `message` dan
`html` dipotong 200 karakter.

### Daftar endpoint yang dipakai

| Method di kode | HTTP | URL | Param tetap | `Version` |
|---|---|---|---|---|
| `getConversations($params)` | GET | `/conversations/search` | `locationId`, `limit=20` (di-merge dengan `$params`; T6 memakai `query`, `status`, `sortBy`, `sort`, `startAfterDate`, `startAfter`; V31. **Terverifikasi ke GHL sungguhan (V53, `ghl:list-report`):** `sortBy=last_message_date&sort=desc` dijawab terurut menurun menurut `lastMessageDate`; `total` dibatasi 10000; baris memuat `id, lastMessageDate, dateUpdated, lastManualMessageDate, contactId, contactName, fullName, email, phone, type, lastMessageType, lastMessageBody, lastMessageDirection, unreadCount, tags, followers, dateAdded` dll; tanggal berupa epoch milidetik) | conversations |
| `getConversation($id)` | GET | `/conversations/{id}` | — (respons tanpa nama, email, dan telepon kontak; V34) | conversations |
| `updateConversation($id,$payload)` | PUT | `/conversations/{id}` | `locationId` + payload (T6 mengirim `unreadCount` (0 = dibaca, 1 = belum; V40) dan `starred` (V50); **keduanya belum diuji ke GHL sungguhan**, kegagalan hanya dicatat dan tidak memblokir agen) | conversations |
| `deleteConversation($id)` | DELETE | `/conversations/{id}` | — (V33; menghapus permanen; 404 = sudah tidak ada; scope `conversations.write` pada API key belum diuji) | conversations |
| `getConversationMessages($id,$params)` | GET | `/conversations/{id}/messages` | `$params` | conversations |
| `getEmailById($emailId)` | GET | `/conversations/messages/email/{emailId}` | — | conversations |
| `getEmailsById($ids[])` | GET (pool) | `/conversations/messages/email/{id}` | — | conversations |
| `getContact($id)` | GET | `/contacts/{id}` | — | version |
| `sendMessage($payload)` | POST | `/conversations/messages` | body = payload | conversations |
| `getOrders($contactId)` | GET | `/payments/orders` | `altId=location_id`, `altType=location`, `contactId`, `limit=10` | version |
| `getOrder($orderId)` | GET | `/payments/orders/{orderId}` | `altId`, `altType=location` | version |
| `getOrdersDetail($ids[])` | GET (pool) | `/payments/orders/{id}` | `altId`, `altType=location` | version |
| `getTransactions($contactId)` | GET | `/payments/transactions` | `altId`, `altType=location`, `contactId`, `limit=10` | version |
| `getTransactionsDetail($ids[])` | GET (pool) | `/payments/transactions/{id}` | `altId`, `altType=location` | version |
| `getReceipts($receiptIds[])` | GET (pool) | **`https://backend.leadconnectorhq.com/payments/receipts/preview`** | `receiptId` | header `Version` = `version` (lihat 3.5) |

Method `*Detail`/`getEmailsById`/`getReceipts` memakai `Http::pool()` (satu putaran
untuk seluruh batch) untuk menghindari N+1 yang pernah melewati batas 30 detik PHP.
Pada versi pool, request memakai `timeout`/`connectTimeout` dari config tanpa retry
(kecuali `getReceipts` yang memakai `timeout(8)`). Id kosong/non-string disaring dan
di-`array_unique`. Response gagal dicatat `warning` dan **dilewati** (kunci tidak
muncul di hasil) — tidak melempar exception.

`getOrders()` dan `getOrder()` ada di kelas tetapi **tidak dipanggil dari mana pun**
(diverifikasi dengan `grep` pada `app/` dan `resources/`); `GhlPaymentService` hanya memakai
`getOrdersDetail()` (lihat 3.7). Reimplementasi boleh menyertakan keduanya (perilaku sama) tanpa
mengubah hasil sistem.

Pemakai `GhlPaymentService::getAllPaymentDetails()` (diverifikasi `grep`): `InboxController::loadPaymentHistory`
(panel Payment), `InboxToolsService` (AI tool Extract Info) dan `TemplateVariableResolver`
(variabel template balasan). `formatReceiptNumber()` hanya dipanggil dari `InboxToolsService`.

---

## 3.4 Daftar percakapan & thread

### Daftar (`InboxController::conversationsFromGhl`)
- Param: `limit=20` (`PAGE_SIZE`), `query` bila ada pencarian `q`, `status=unread`
  bila filter `unread`, **`sortBy` + `sort` selalu dikirim** untuk tab `all`/`unread` (bawaan `last_message_date` + `desc`; V51 — sebelumnya dihilangkan pada urutan bawaan), dan kursor `startAfterDate` + `startAfter` hanya bila **keduanya** ada di request.
- Gagal → `items` kosong, `error=true` (halaman tetap tampil).
- Tiap item di-parse oleh `GhlParserService::conversationFromSearchApi()`, lalu di-*overlay*
  dengan anchor lokal (`has_draft`, `analysis`) yang diambil sekali dengan
  `whereIn('ghl_conversation_id', …)`.
- Urutan baris halaman dipaksa mengikuti waktu yang ditampilkan (terbaru di atas; "terlama" kebalikannya; tanpa waktu di akhir; waktu sama mempertahankan urutan GHL; V54).
- **Status baca ditentukan GHL (V55):** belum dibaca = `unreadCount > 0` **dan** `lastMessageDirection` bukan `outbound` (sudah dibalas = terbaca). Flag `is_read` anchor **tidak** menyembunyikan baris; anchor disinkronkan dari GHL saat percakapan dibuka. Filter `unread` menyaring setelah merge memakai aturan ini. Bintang: `starred` dari GHL dipakai bila ada, selain itu `is_starred` anchor (V50).
- `nextCursor` dihitung hanya bila jumlah baris mentah `>= 20`:
  `{startAfterDate: last.lastMessageDate ?? last.dateUpdated, startAfter: last.id}` (tanggal kursor harus tanggal yang dipakai untuk mengurutkan; urutan manual memakai `lastManualMessageDate`; V50).
- Filter lokal (`LOCAL_ONLY_FILTERS`): `recent` (updated_at ≥ 1 hari lalu), `starred`,
  `waiting_agent` (status `PendingReview`), `waiting_customer` (status `Replied`),
  `ai_draft` (punya draft status `Active`/`Regenerated`), `closed`. Filter ini
  berjalan dari tabel anchor (paginate 15, urut `updated_at` desc), lalu tiap
  anchor di-*refresh live* via `getConversation()` (gagal → item memakai data anchor); nama, email, dan telepon yang kosong dari GHL diisi dari anchor, dan anchor tanpa nama/email diisi sekali dari kontak (V34).
- Badge unread (`resolveUnreadCount`): `getConversations(limit=1,status=unread)['total']`,
  di-cache 30 detik dengan kunci `ghl_unread_conversations_total`; hanya dihitung untuk
  render halaman penuh, **tidak** untuk polling list / navigasi thread.

### Item daftar (`buildListItem`)
`isRead = !live.needsAttention()` (V55); `isStarred = live.starred ?? anchor.is_starred ?? false`;
`status = anchor.status ?? PendingReview`; `hasDraft = anchor.has_draft`.
`channelLabel` dari live (`Conversation` bila kosong), `preview` = `subject` hasil parse.

### Thread (`GhlThreadLoader::messages`)
- Memuat seluruh thread dengan mengikuti pagination GHL: param `limit=100` (`PAGE_SIZE`);
  halaman berikutnya mengirim `lastMessageId` dari response; berhenti saat `nextPage`
  bukan `true` atau `lastMessageId` kosong; batas pengaman `MAX_PAGES=50` (≤ 5.000
  pesan, lalu `warning`). Gagal di tengah → catat `error` dan berhenti (hasil sebagian dikembalikan).
- Ekstraksi list dari berbagai bentuk JSON (`extractMessages`), urutan prioritas:
  list polos → `messages.messages` → `messages` (list) → `data` (list) → kosong.
- Dedup: oleh `id` mentah entri dan oleh `ghlMessageId` hasil parse.
- Parse gagal untuk satu entri → `error`, entri dilewati.
- Hasil: koleksi `Message` (model **tidak disimpan**, hanya dibuat di memori) dengan
  `sender_type = Customer` bila `isInbound()` selain itu `Agent`, diurutkan `sent_at` naik.
- **Halaman kecil dan kursor (V57):** `messages()` menerima `pageSize` (1–100) dan `before` (kursor `lastMessageId`); `lastStatus()['next_cursor']` berisi kursor halaman lebih lama bila pembacaan berhenti karena batas halaman. Inbox membuka thread dengan 1 halaman 8 entri dan membaca halaman lebih lama saat menggulir (T6 08.3); polling memakai 1 halaman.
- Parameter `sinceTimestamp` (dipakai endpoint polling `/inbox/{id}/messages?since=`):
  entri yang tanggalnya **lebih lama dari** (`<`, bukan `<=`) cursor dilewati tanpa hidrasi.
  Alasan `<`: dua pesan bisa berbagi detik yang sama.

---

## 3.5 Parser GHL (`GhlParserService`)

### Percakapan (`conversationFromSearchApi`)
| Field DTO | Sumber (urut prioritas) |
|---|---|
| `ghlConversationId` | `id` |
| `ghlLocationId` | `locationId` |
| `contactId` | `contactId` → `contact.id` |
| `contactName` | `contactName` → `fullName` → `contact.name` |
| `contactEmail` | `email` → `contact.email` |
| `contactPhone` | `phone` → `contact.phone` |
| `subject` | `plainTextPreview(lastMessageBody → lastMessage.body)` |
| `channel` | `lastMessageType` → `type` → `channel` |
| `unreadCount` | `(int) unreadCount` |
| `lastActivityAt` | `lastMessageDate` → `dateUpdated` → `dateAdded` → `lastMessage.dateAdded` (V50: GHL menampilkan waktu pesan terakhir, bukan waktu perubahan percakapan) |
| `starred` | `starred` (boolean; `null` bila tidak ada; V50) |
| `lastMessageDirection` | `lastMessageDirection` → `lastMessage.direction`; `isReplied()` bila `outbound`; `needsAttention()` = unread dan belum dibalas (V55) |

`plainTextPreview`: hapus blok `<style>…</style>` dan `<script>…</script>` **beserta
isinya**, lalu `strip_tags`, `html_entity_decode(ENT_QUOTES|ENT_HTML5)`, kolaps spasi,
`trim`; kosong → `null`. `subject` di sini hanyalah *preview/default*, bukan subjek email asli.

### Kanal (`ParsedGhlConversationData`)
Kode numerik → string tipe: `2→TYPE_SMS, 3→TYPE_EMAIL, 11→TYPE_FACEBOOK, 14→TYPE_GMB,
16→TYPE_INSTAGRAM, 17→TYPE_WHATSAPP, 29→TYPE_LIVE_CHAT`; kode lain dibiarkan apa adanya.
`channelLabel()` = hapus awalan `TYPE_`, `_`→spasi, `ucwords(strtolower)`; kosong → `"Conversation"`.
`channelSlug()` = `email` bila mengandung `EMAIL`, `whatsapp` bila `WHATSAPP`, selain itu
`strtolower(label dengan spasi→_)`.

### Pesan (`messagesFromSearchApi($raw, $since)`)
- Tanpa `id` → `[]`.
- `$since` diterapkan seperti 3.4 (tanggal = `dateUpdated` → `dateAdded`).
- `emailMessageIds` = `meta.email.messageIds` yang terisi.
- **Hidrasi wajib** bila `jumlah id > 1` **atau** (body akar kosong **dan** ada ≥1 id).
  "Body akar kosong" = `body`, `html`, `text` semuanya kosong.
  - Bila `> 1` id: `preloadEmails()` mengambil semuanya dengan pool **per potongan 10 id** (`EMAIL_POOL_SIZE`; pool tidak punya retry sehingga satu pool besar menjatuhkan email saat kena 429); id yang gagal di pool diambil ulang satu per satu lewat `getEmailById` (yang punya retry); hasil mengisi `$emailCache` (memo selama request). (V45)
  - Tiap id menjadi **satu pesan sendiri** memakai id emailnya sendiri (tidak pernah
    id yang sama dipakai ulang/diberi akhiran, tidak ada pesan yang dibuang diam-diam).
- Selain itu pesan dibangun dari entri list (`messageFromRawEntry`).

**Dari email terhidrasi** (`messageFromHydratedEmail`, sumber otoritatif):
`direction`, `from` (di-parse jadi nama/email), `to/cc/bcc` (daftar string), `threadId`,
`subject`, `attachments`, tanggal = `dateAdded` email → `dateAdded` entri → `dateUpdated` entri
→ `now()`. Respons email dinormalisasi `normalizeHydratedEmail`: bisa dibungkus
`emailMessage` atau tidak; body = `body` → `html` → `message`; **body kosong → email
dianggap gagal (null) dan pesan dibuang** (default T5); **inbox memakai `keepUnloadedEmails = true` (V46): email yang gagal/kosong menjadi pesan *placeholder* "(Isi email ini tidak dapat dimuat dari GoHighLevel)" dan dihitung di `unloadedEmails`, sehingga thread tidak diam-diam kurang dari GHL**; `from` = `from` → `fromName`.

**Dari entri list** (`messageFromRawEntry`): body = `body` → `html` → `text`; bila semua
kosong dan ada `meta.email.subject` → `<strong>Subject: {e(subject)}</strong><br><span class='text-muted'>(Pesan masuk tanpa konten body teks)</span>`;
selain itu `<span class='text-muted'>(Tidak ada isi pesan)</span>`. Subjek = `meta.email.subject`.
Pengirim (`extractSenderIdentity`): `meta.email.fromName` → `meta.email.from` → `fromName` → `from`;
semua kosong → `name=null, email=null`. Tanggal = `dateAdded` → `dateUpdated` → `date` → `createdAt` → `now()`.
`emailMessageId` = `meta.email.messageIds.0`.

**Arah (`normalizeDirection`)**: hanya dari field `direction` GHL, huruf kecil:
`inbound|in|incoming → inbound`, `outbound|out|outgoing → outbound`, selain itu `null`
(+ `warning`). **Tidak pernah ditebak** dari `source`/`userId`/`author`. Arah `null`
diperlakukan sebagai bukan inbound → `SenderType::Agent` di `GhlThreadLoader`.

**Parse identitas** (`parseEmailIdentity`): `"Nama" <email>` → nama+email; email polos →
email saja; selain itu string dianggap nama tanpa email.
**Parse tanggal** (`parseDate`): array → `date|value|timestamp`; numerik 13 digit → ms ÷ 1000;
numerik lain → detik; string → `Carbon::parse`; gagal → `null`.
**Attachments** (V49): string URL non-kosong → `{url}`; objek dengan `url`/`link` → `{url, name?, type?}` (`name` ← `name|fileName|filename`, `type` ← `type|mimeType|contentType`); lainnya dibuang. Gambar ditampilkan lewat image proxy (08.7), yang mengikuti ≤ 3 redirect dengan memeriksa tiap lompatan dan mengenali gambar dari byte awal.

### Kontak (`contactFromApi` → `ParsedGhlContactData`)
Field: `id, firstName, lastName, email, phone, dateOfBirth, tags, customFields, dnd, companyName,
address1, city, state, postalCode, country, website, timezone, source, assignedTo, dateAdded,
dateUpdated`. `tags` = string non-kosong saja. `customFields` = tiap item array →
`{id, key: key ?? name, value: value ?? field_value}`, **hanya yang `value` terisi**.
`fullName()` = `trim(firstName + ' ' + lastName)` atau `null`.
Response kontak dibaca dari `contact` atau akar response.

---

## 3.6 Anchor percakapan (`GhlConversationAnchorService`)

- `findOrCreate(ParsedGhlConversationData)`: `Conversation::firstOrCreate(['ghl_conversation_id' => …], [...])`
  dengan nilai awal: `ghl_location_id, contact_id, contact_name, contact_email, contact_phone,
  channel = channelSlug(), subject = Str::limit(subject, 100) | null, status = PendingReview,
  is_read = !isUnread()`.
- `syncReadFromLiveData(anchor, data)` (dipakai saat percakapan dibuka; V55): `is_read = !needsAttention()` agar flag lama atau pembaruan yang gagal tidak menyembunyikan percakapan yang di GHL masih belum dibaca. Membuka percakapan **tidak** menandainya read; hanya tanda read agen (dikirim ke GHL) atau balasan.
- Setelahnya **selalu** `syncIdentityFromLiveData`: untuk `contact_id, ghl_location_id,
  contact_name, contact_email, contact_phone, channel` — nilai live yang `filled()` dan
  berbeda dari anchor ditulis ke anchor. Nilai live kosong **tidak** menimpa. Tidak
  pernah menyentuh `status/is_read/is_starred`.
- `find($ghlConversationId)` mengembalikan anchor tanpa membuatnya (dipakai daftar & polling).
- Pembukaan percakapan (`resolveActiveConversation`): `getConversation()` (gagal → `[null,null]`
  → respons JSON 502 "Percakapan tidak dapat dimuat dari GoHighLevel…" pada jalur AJAX),
  parse, `findOrCreate`, muat thread ke relasi `messages`, muat `drafts`, `activeDraft` =
  draft berstatus `Active`.
- Detail kontak (`loadContactDetails`): hanya bila anchor punya `contact_id`; **selalu fetch
  segar, tidak di-cache** (DTO yang di-cache pernah menyebabkan `__PHP_Incomplete_Class`).
  Bila `contact_name`/`contact_email` anchor kosong dan kontak punya nilainya, isi dan
  `saveQuietly()`. Gagal → `null` (peringatan).
- Riwayat pembayaran (`loadPaymentHistory`): `[]` bila tak ada `contact_id`, selain itu
  `GhlPaymentService::getAllPaymentDetails($contact_id)`.

---

## 3.7 Pembayaran & NOMOR RECEIPT (`GhlPaymentService`)

Ini satu-satunya jalur yang menghasilkan data pembayaran/receipt untuk panel Payment
dan AI tool "Extract Info".

### Aturan keras
1. Data pembayaran **hanya** dari `GET /payments/transactions` (`getTransactions`). Daftar
   *Orders* tidak pernah dianggap pembayaran.
2. Status transaksi dinormalisasi `strtolower(trim(status))` dan hanya
   `succeeded | failed | refunded` (`ALLOWED_STATUSES`) yang ditampilkan.
   Status lain (pending, processing, requires_payment_method, cancelled, unpaid, open, …)
   dibuang (`status_not_allowed`).
3. **Pencarian receipt hanya untuk `succeeded` dan `refunded`** (`RECEIPT_ELIGIBLE_STATUSES`);
   `failed` tidak pernah dicari receipt-nya.
4. Tanggal pembelian = `createdAt` milik transaksi itu sendiri (bukan tanggal order/percakapan).
5. Cache hasil per kontak: `Cache::remember("ghl_payments:{contactId}", 30 detik, …)`.
   `contactId` kosong → `[]`.

### Alur `fetchAllPaymentDetails($contactId)`
1. `getTransactions($contactId)` (`limit=10`). Gagal → `warning`, daftar kosong.
   Rekaman diambil lewat `allRecords($response, ['transactions','data'])` (daftar pada
   kunci itu; bila tidak ada dan akar adalah list, pakai akar; selain itu `[]`).
2. Filter status (aturan 2). id transaksi = `_id` → `id`.
3. `fetchRelatedOrderDetails`: untuk transaksi lolos filter dengan `entityType === 'order'`,
   kumpulkan `entityId` unik → `getOrdersDetail()` (satu pool). Order **hanya** dipakai
   sebagai metadata produk, tidak pernah menjadi entri pembayaran, dan tidak diminta
   untuk transaksi yang tidak lolos filter.
4. Untuk transaksi receipt-eligible: `getTransactionsDetail()` (pool). Body respons
   adalah **array berisi satu objek** (`[{...}]`) — di-unwrap menjadi objek tunggal.
5. `receiptId` dibaca dari akar detail transaksi (`detail.receiptId`, harus string tidak kosong).
   **`receiptId` hanyalah referensi internal GHL, BUKAN nomor receipt untuk pelanggan.**
6. `getReceipts([receiptId…])` (satu pool) memanggil endpoint internal
   `GET https://backend.leadconnectorhq.com/payments/receipts/preview?receiptId={id}`
   (BUKAN bagian REST API publik `services.leadconnectorhq.com`).
   - Header **tanpa** `Authorization`: `Accept: application/json, text/plain, */*`,
     `channel: APP`, `source: WEB_USER`, `Version: {config ghl.version}`,
     `Origin: https://link.fastpaydirect.com`, `Referer: https://link.fastpaydirect.com/`,
     `User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/128.0.0.0 Safari/537.36`.
   - `timeout(8)`. Bentuk respons yang dipakai: `{ receipt: { prefix, receiptNumber, … } }`.
   - Best-effort: kegagalan batch → `[]` + `warning`; entri gagal tidak ada di peta.
7. Nomor receipt:
   - `receipt_prefix = trim((string) receipt.prefix)` bila terisi, selain itu `null`
   - `receipt_number = (string) receipt.receiptNumber` bila terisi, selain itu `null`
   - **`receipt_display = trim((prefix ?? '') . receiptNumber)`** bila `receipt_number` ada
     (contoh `"REC" + "67342"` → `"REC67342"`), selain itu `null`. Dihitung di backend;
     Blade menampilkannya apa adanya.
8. **Larangan eksplisit** (hasil koreksi bertahap di sesi sebelumnya):
   - `chargeSnapshot.receipt_number` (Stripe) **bukan** nomor receipt GHL dan tidak boleh
     dipakai sebagai nilai/cadangan.
   - `receipt_url` tidak boleh ditampilkan sebagai nomor ataupun dirender sebagai tautan.
   - Bila receipt tak dapat di-resolve di tahap mana pun, ketiga field tetap `null`; tidak
     pernah dibuat dari `receiptId`, `receipt_url`, id transaksi, atau id lain. Pembayaran
     itu sendiri tetap ditampilkan.

### Bentuk satu pembayaran ternormalisasi (`normalizeTransaction`)
```
type: 'payment'
status                       // succeeded|failed|refunded
transaction_id               // _id ?? id
entity_type, entity_id, contact_id (contactId ?? parameter), contact_name, contact_email
amount, formatted_amount, currency, amount_refunded   // amountRefunded
payment_provider_type, payment_method                 // paymentProviderType, paymentMethod
product, products[]                                   // lihat di bawah
purchase_date                                         // 'd M Y' dari createdAt
created_at (createdAt ?? created_at), updated_at (updatedAt ?? updated_at)
receipt_id, receipt_prefix, receipt_number, receipt_display
charge_snapshot (chargeSnapshot bila array), payment_providers (paymentProviders ?? [])
raw_transaction
```
**Produk** = urut prioritas: `productName` → `description` → `chargeSnapshot.description`
→ `chargeSnapshot.charges.data.0.description` → nama item order terkait. Nama item order:
dari `items[]` (`name` → `product.name` → `displayText`), unik, digabung `", "`.
`products = [product]` bila terisi, selain itu `[]`.

### Pasca-proses
- Entri dibuang bila tidak bermakna: tak satu pun dari `transaction_id`, `entity_id`,
  `amount`, `product`, `created_at` terisi.
- Dedup berdasarkan `transaction_id` (tidak pernah berdasar nominal; entri tanpa id tidak dibuang).
- Urut `created_at` **menurun** (perbandingan string).
- `formatPrice`: `amount` null/'' → `null`; array → `amount|value`; hasil `"{currency} {amount}"`
  bila currency terisi, selain itu hanya `amount`.
- `formatPurchaseDate`: `Carbon::parse(...)->format('d M Y')`; gagal → string asli.
- `formatReceiptNumber($v)` hanya `trim`; **tidak** mereformat (mis. `ABC12345` harus tetap
  `ABC12345`). Hanya dipakai untuk nilai yang sumbernya berlabel "Receipt Number"
  (jalur custom-field pada AI tool "Extract Info" — lihat dokumen 06).
- Logging `debug` ekstensif pada setiap tahap (diperlukan hanya untuk diagnosis, tidak
  mempengaruhi perilaku).

---

## 3.8 Pengiriman balasan (`GhlSendService::sendDraft`)

Satu-satunya pemanggil `GoHighLevelApiService::sendMessage()`.

1. Anchor tanpa `ghl_conversation_id` → `RuntimeException("Percakapan ini belum terhubung dengan GoHighLevel, tidak bisa mengirim balasan.")`.
2. Body = `draft.content.body`; bila `draft.content.quoted.snippet` terisi, awali dengan
   `"> {sender ?: 'pesan sebelumnya'}: {snippet}\n\n"` (GHL tidak punya reply-to-message-id,
   jadi referensi dikirim sebagai teks kutipan).
3. **Kanal diperiksa ulang ke GHL tepat sebelum kirim** (`liveConversationData`):
   `getConversation()` → `conversation` (atau akar) → `lastMessageType` ?? `type`,
   dinormalisasi (angka → string tipe, sama seperti 3.5). `conversationProviderId` =
   `conversationProviderId ?? provider`. Gagal → `{channel:null, conversationProviderId:null}`.
4. `resolveChannel(live, anchor)`: pakai nilai live **hanya bila dikenali**; bila tidak,
   pakai `anchor.channelValue()` bila dikenali; bila tidak, `live ?? cached`. Alasan: `lastMessageType`
   mengikuti aktivitas terakhir (mis. `TYPE_ACTIVITY`) sehingga percakapan Email salah rute
   ke Custom.
   Dikenali = mengandung `EMAIL|WHATSAPP|SMS|FACEBOOK|GMB|INSTAGRAM|LIVE_CHAT` atau sama dengan `TYPE_FB`/`TYPE_IG`.
5. Payload dasar: `{conversationId, contactId (anchor), message: body}` + tambahan per kanal:

| Kanal | Tambahan payload |
|---|---|
| `EMAIL` | `type:'Email'`, `subject = draft.content.subject ?? ReplySubjectFormatter::build(anchor.subject, conversation: anchor)`, `html = nl2br(e(body))` |
| `WHATSAPP` | `type:'WhatsApp'` |
| `SMS` | `type:'SMS'` |
| `FACEBOOK` / `TYPE_FB` | `type:'FB'` |
| `INSTAGRAM` / `TYPE_IG` | `type:'IG'` |
| `GMB` | `type:'GMB'` |
| `LIVE_CHAT` | `type:'Live_Chat'` |
| lainnya | `type:'Custom'`, `conversationProviderId = live ?: config('ghl.conversation_provider_id')`; keduanya kosong → log `error` dan `RuntimeException` berbahasa Indonesia yang menyuruh mengatur `GHL_CONVERSATION_PROVIDER_ID` (menyertakan channel terdeteksi & tersimpan) — **tidak pernah mengarang id** |

6. Sukses → `draft.status = Sent`, `anchor.status = Replied`. Mengembalikan id pesan dari
   response: `messageId` → `msg.id` → `emailMessageId` (atau `null`).

---


## Kriteria penerimaan

Dipindah ke `acceptance_criteria.md` di folder ini.

## Celah dan asumsi selama eksekusi

| # | Bagian | Celah / asumsi / keputusan |
|---|---|---|
| G37 | 03.2 / V12 | (1) Sembilan variabel `GHL_*` di `.env.example` dibaca `config/ghl.php`; default kodenya sama dengan nilai `.env.example` (dijaga `GhlConfigTest`). (2) `GHL_RETRY_DELAY_MS` (500) dan `GHL_VERIFY_SSL` (true) tetap dibaca tetapi **opsional**, tidak ada di `.env.example`, dan `.env.example` tidak diubah. (3) Variabel kosong di `.env` (mis. `GHL_CONVERSATION_PROVIDER_ID=`) dianggap tidak ada (`filled()`), sehingga pengiriman ke kanal tak dikenal gagal dengan pesan yang menyebut `GHL_CONVERSATION_PROVIDER_ID`. (4) Setelah mengubah `.env`: `php artisan config:clear` dan restart worker. |
| G38 | 03.8 | `ReplySubjectFormatter` (T7) dipakai pengiriman email, tetapi spesifikasinya tidak ditulis. T5 membuat versi minimal `App\Support\ReplySubjectFormatter::build(?string $subject, ?Conversation)`: tambah `Re: ` bila belum ada (tanpa membedakan huruf), subjek kosong → subjek percakapan, masih kosong → `Re: Your request`. T7 boleh memperluasnya. |
| G39 | 03.5 | Nama properti DTO tidak ditentukan SDD; dipilih: `ParsedGhlConversationData`, `ParsedGhlMessageData` (arah `inbound`/`outbound`/`null`, `messageType` `email`/`whatsapp`), `ParsedGhlContactData`, `GhlConversationListItem::fromParsed($data, ?$anchor)`. `message_type` `Message` GHL: `whatsapp` bila `messageType`/`type` mengandung `WHATSAPP`, selain itu `email`. Properti memori `Message` (`sender_name`, `sender_email`, `subject`, `to`, `cc`, `bcc`, `thread_id`, `email_message_id`) ditambahkan ke `fillable` (bukan kolom, tidak pernah disimpan). |
| G40 | 03.5 | (1) Prioritas pengirim memakai `meta.email.fromName` lebih dulu seperti SDD, sehingga alamat email pengirim bisa `null` bila hanya `fromName` yang terisi; alamat tetap tersedia dari email terhidrasi. (2) Email terhidrasi yang gagal dimuat/ber-body kosong menjadikan pesan itu dibuang (peringatan di log). (3) `GhlThreadLoader::messages($id, $since)` menerima `CarbonInterface` atau timestamp int. (4) `loadContactDetails`/`loadPaymentHistory`/`resolveActiveConversation` (3.6) adalah bagian `InboxController` dan dibangun di T6; T5 hanya menyediakan `GhlConversationAnchorService::find/findOrCreate/syncIdentityFromLiveData`, `GoHighLevelApiService::getContact`, dan `GhlParserService::contactFromApi`. |
| G41 | 03.3 | `GoHighLevelApiService::redactSensitive`, `safeBodyPreview`, dan `apiKeyFingerprint` dibuat `public` agar dapat diuji. Pool request memakai konfigurasi timeout/versi yang sama tanpa retry (kecuali bahwa `getReceipts` memakai `timeout(8)`), gagal → dilewati + peringatan. `GhlParserService` didaftarkan `scoped` (memo email per request). |
