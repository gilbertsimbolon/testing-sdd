# 02 — Integrasi Gmail

> SDD 0.1 · Diaudit dari kode: `config/gmail.php`, `app/Services/Gmail/*`,
> `app/Jobs/SyncGmailAccountJob.php`, `app/Console/Commands/SyncGmailCommand.php`,
> `app/Repositories/*`, `app/Http/Controllers/{GmailOAuthController,GmailSettingsController,GmailInboxController,SettingsController}.php`,
> `app/Models/{GmailAccount,GmailSetting}.php`, `routes/console.php`, `routes/web.php`.

Gmail adalah sumber percakapan **yang dicerminkan ke database** (berbeda dengan GHL
yang dibaca langsung — lihat 03). Inbox Gmail tinggal di `/gmail-inbox`; inbox GHL di `/inbox`.

---

## 2.1 Konfigurasi & sumber kebenaran kredensial

`config/gmail.php`:

| Kunci | Env | Nilai |
|---|---|---|
| `client_id` / `client_secret` / `redirect_uri` | `GOOGLE_CLIENT_ID` / `GOOGLE_CLIENT_SECRET` / `GOOGLE_REDIRECT_URI` | cadangan env |
| `scopes` | — | `https://www.googleapis.com/auth/gmail.modify`, `openid`, `email`, `profile` |
| `auth_url` | — | `https://accounts.google.com/o/oauth2/v2/auth` |
| `token_url` | — | `https://oauth2.googleapis.com/token` |
| `revoke_url` | — | `https://oauth2.googleapis.com/revoke` |
| `userinfo_url` | — | `https://openidconnect.googleapis.com/v1/userinfo` |
| `api_base_url` | — | `https://gmail.googleapis.com/gmail/v1` |
| `timeout` | `GMAIL_TIMEOUT` | `30` |
| `sync_interval_seconds` | `GMAIL_SYNC_INTERVAL_SECONDS` | `30` (tidak dipakai scheduler; interval ditulis literal `everyThirtySeconds()`) |
| `history_max_results` | `GMAIL_HISTORY_MAX_RESULTS` | `100` |

**Baris database mengalahkan env** (`GmailConfigurationService`, singleton di
`AppServiceProvider`): `client_id`, `client_secret`, `redirect_uri` = nilai baris
`gmail_settings` bila terisi (`?:`), jika tidak `config('gmail.*')`. `getScopes()` selalu dari config.
- `isEnabled()`: ada baris → `enabled`; **tidak ada baris → `true`**.
- `isConfigured()`: ketiga kredensial `filled`.
- `source()`: `'database'` bila ada baris, selain itu `'env'`.
- `save($data)`: ambil/buat baris `GmailSetting::current()` (record pertama); isi `client_id`,
  `redirect_uri`, `enabled`; **`client_secret` hanya ditimpa bila `filled`** (kosong = pertahankan).
  Form tidak pernah menampilkan balik secret.
- `GmailSetting`: `client_secret` bertipe `encrypted`, `hidden`; `enabled` boolean.

Mengubah `.env` tidak mengubah perilaku bila baris `gmail_settings` sudah ada.

---

## 2.2 Alur OAuth

Rute (di dalam grup `auth`): `GET settings/gmail/connect`, `GET settings/gmail/callback`,
`DELETE settings/gmail/{gmailAccount}`.

1. **redirect**: bila `!isEnabled()` → kembali ke `settings.index` dengan error `gmail`:
   "Integrasi Gmail sedang dinonaktifkan oleh administrator." Selain itu buat `state = Str::random(40)`,
   simpan di sesi `gmail_oauth_state`, redirect ke URL otorisasi dengan param:
   `client_id, redirect_uri, response_type=code, scope(dipisah spasi), access_type=offline, prompt=consent, state`.
2. **callback**: `state` diambil dengan `session->pull` (sekali pakai). Urutan pemeriksaan:
   - `error` ada di query → "Koneksi Gmail dibatalkan."
   - state kosong atau tak cocok → "Sesi OAuth tidak valid, silakan coba lagi."
   - `code` kosong → "Google tidak mengembalikan kode otorisasi."
   - `connectAccount` melempar → "Gagal menghubungkan akun Gmail: {pesan}"
   - sukses → flash `success`: "Akun Gmail berhasil terhubung."
3. **connectAccount(user, code)**: tukar code (`POST token_url`, form: `code, client_id, client_secret,
   redirect_uri, grant_type=authorization_code`), ambil `userinfo` dengan bearer, lalu
   `GmailAccount::updateOrCreate(['user_id','email'], [access_token, refresh_token ?? null,
   token_expires_at = now + expires_in(default 3600), scope])`. **`history_id` sengaja tidak
   di-set** agar sinkron berikutnya melakukan backfill penuh.
4. **disconnect**: `abort_unless(account.user_id === user.id, 403)`; revoke `refresh_token`
   (kegagalan revoke hanya `warning`), lalu hapus baris.
5. **ensureFreshToken(account)**: bila `token_expires_at` ≠ null dan sudah lewat → `POST token_url`
   dengan `refresh_token`; update `access_token`, `token_expires_at`, `scope` (`?? lama`); kembalikan `fresh()`.
   `refresh_token` tidak diganti.

`GmailAccount`: `access_token` dan `refresh_token` bertipe `encrypted` + `hidden`
(dikunci `APP_KEY`).

### Pengaturan global (hanya `permission:manage gmail`)
Prefix `settings/gmail-config`: `GET /` (form), `PUT /` (simpan), `POST /test-connection`.
- Form menampilkan `clientId, redirectUri, enabled, hasClientSecret (bool), source`; **tidak** menampilkan secret.
- `test-connection`: validasi `client_id` (wajib, ≤255), `client_secret` (nullable ≤255),
  `redirect_uri` (wajib, `url`, ≤255). Secret kosong → pakai secret tersimpan; tetap kosong → HTTP 422
  `{success:false, message:"Client Secret belum diisi."}`.
- `testCredentials`: `POST token_url` dengan `refresh_token='test-connection-probe'` + kredensial.
  Respons `error`: `invalid_grant` → sukses "Client ID dan Client Secret valid."; `invalid_client`
  → gagal "Client ID atau Client Secret tidak valid."; lainnya → gagal "Respon tidak terduga dari Google: {error|status}";
  `ConnectionException` → gagal "Tidak dapat menghubungi server Google: {pesan}".

---

## 2.3 Klien API (`GmailApiService`)

Stateless: menerima access token mentah, mengembalikan array. Klien HTTP: `timeout(gmail.timeout)`,
`retry(3, 1000ms, …, throw:false)`. Aturan retry: bukan `RequestException` → retry; `429` →
`sleep(clamp(Retry-After,1..10))` lalu retry; `400/401/403/404/422` → tidak retry; `>=500` → retry.
`request()` melempar ulang `RequestException`/`ConnectionException` setelah log `error`.

| Method | HTTP & URL | Param |
|---|---|---|
| `getUserInfo` | GET `userinfo_url` | bearer |
| `getProfile` | GET `/users/me/profile` | — |
| `listMessages` | GET `/users/me/messages` | `maxResults`, `labelIds` |
| `getMessage` | GET `/users/me/messages/{id}` | `format=full` |
| `getAttachment` | GET `/users/me/messages/{mid}/attachments/{aid}` | — |
| `listHistory` | GET `/users/me/history` | `startHistoryId`, `historyTypes=messageAdded` |
| `sendRawMessage` | POST `/users/me/messages/send` | JSON `array_filter({raw, threadId})` |
| `revokeToken` | POST `revoke_url` (form `token`) | — |

---

## 2.4 Sinkronisasi (scheduler → job → service)

**Jadwal** (`routes/console.php`): `Schedule::call(...)->name('gmail-sync-dispatch')->everyThirtySeconds()->withoutOverlapping()`.
Tiap tick: untuk setiap `GmailAccount` dispatch `SyncGmailAccountJob($id)`. Komentar kode menyebut
ini sebagai *polling fallback* karena Pub/Sub push tidak diasumsikan tersedia. Perintah manual
`php artisan gmail:sync` men-dispatch job yang sama untuk semua akun (output `"Dispatched Gmail sync for N account(s)."`).
Tidak ada scheduler GHL.

**Job** `SyncGmailAccountJob` (`ShouldQueue`, `ShouldBeUnique`): `uniqueFor=120`,
`uniqueId='gmail-sync-{id}'`; `handle`: akun tak ditemukan → return; selain itu `GmailSyncService::sync`.
Queue dan scheduler berjalan di container sendiri (lihat dokumen 10).

**`GmailSyncService::sync(account)`**:
1. `ensureFreshToken`.
2. `history_id` kosong → `fullSync`, selain itu `incrementalSync`.
3. Sukses → update `last_synced_at=now()`, `status='connected'`, `last_error=null`.
4. Exception → update `status='error'`, `last_error=pesan`, log `error`, **lempar ulang**.

**fullSync**: `listMessages(maxResults=history_max_results(100), labelIds=['INBOX'])`; tiap id →
`processMessage`; lalu `getProfile` dan simpan `history_id = profile.historyId` (bila ada).

**incrementalSync**: `listHistory(startHistoryId=history_id, historyTypes='messageAdded')`.
`RequestException` berstatus **404** → `warning`, set `history_id=null`, `fullSync(account->fresh())`, selesai;
status lain dilempar ulang. Untuk tiap `history[].messagesAdded[].message.id` → `processMessage`.
Bila response punya `historyId`, simpan sebagai cursor baru.

**processMessage(account, messageId)**:
1. `getMessage(format=full)`.
2. `ConversationRepository::upsertConversation(account, parser.conversationFromMessage(...))`.
3. `MessageRepository::recordMessage(conversation, parser.messageFromMessage(...))`.
4. Bila `recordMessage` mengembalikan `null` (sudah ada) → selesai (idempoten).
5. Bila pesan **inbound**: `conversation.is_read=false` dan `MessageReceived::dispatch(conversation->fresh())`.
   **Fakta:** event `MessageReceived` tidak memiliki listener di codebase (hasil `grep`); dispatch tidak berefek lain.

---

## 2.5 Parser (`GmailParserService`)

**Percakapan** (`conversationFromMessage`): `gmailThreadId = message.threadId`. Kontak =
`To` bila `From` sama dengan email akun (case-insensitive), selain itu `From`. `contactId/contactPhone = null`.
`subject = header Subject`.

**Pesan** (`messageFromMessage`): `direction = 'outbound'` bila email `From` sama dengan email akun
(case-insensitive), selain itu `'inbound'`. `body = extractBody(payload) ?: message.snippet ?: ''`.
`sentAt = Carbon::createFromTimestampMs(internalDate)` atau `now()`. `labelIds`, `messageIdHeader = header Message-ID`.

**Alamat** (`parseAddress`): string kosong → `{null,null}`; pola `Nama <email>` → nama (trim ` \t"'`) + email;
selain itu seluruh string = email.

**Body** (`extractBody`):
- Bila ada `parts`: cari rekursif part `text/plain` yang `body.data`-nya tidak kosong → decode; bila tidak ada, part
  `text/html` → decode lalu `EmailBodyRenderer::toPlainText` + trim; bila tidak ada → `''`.
- Tanpa `parts`: decode `payload.body.data`; bila `mimeType === 'text/html'` → `toPlainText` + trim; selain itu apa adanya.
- Decode: base64 URL-safe (`strtr('-_','+/')`); kosong/gagal → `''`.
- (Alasan: `strip_tags` meninggalkan isi `<style>/<script>`.)

**Attachment**: part (rekursif) yang punya `filename` **dan** `body.attachmentId` →
`{id, filename, mime_type (default application/octet-stream), size (default 0)}`.

---

## 2.6 Repository

- **`ConversationRepository::upsertConversation`**: kunci `(gmail_account_id, gmail_thread_id)`. Pada update:
  `contact_*` = nilai baru `?? lama`; `channel = ChannelType::Email`; `subject = lama ?? Str::limit(subject,100)`
  (subjek tidak pernah ditimpa); `status = lama ?? PendingReview` (tidak pernah di-reset).
- **`MessageRepository::recordMessage`**: dedup berdasarkan `gmail_message_id` global (sudah ada → `null`).
  Buat pesan dengan `gmail_message_id, message_id_header, sender_type (inbound→Customer else Agent),
  message_type=Email, body, attachments, label_ids, sent_at`. Perbarui `conversations.last_message_at`
  bila kosong atau `sentAt` lebih baru.

---

## 2.7 Inbox Gmail (`/gmail-inbox`, `permission:inbox`, `nostore.json`)

- Daftar: percakapan milik akun Gmail milik user yang login (`whereHas gmailAccount user_id`),
  paginate 15, urut `last_message_at` desc. Filter: `unread` (`is_read=false`), `starred`, `recent`
  (`last_message_at` ≥ 1 hari), `waiting_agent`, `waiting_customer`, `ai_draft`, `closed`. Pencarian `q`: `LIKE`
  pada `contact_name, contact_email, contact_phone, subject` atau body pesan terakhir (`latestMessage`).
- Membuka percakapan: hanya milik user; bila `is_read=false` → set `true`. Detail kontak GHL
  dimuat bila anchor punya `contact_id` (untuk Gmail umumnya `null`).
- Lampiran: `GET /gmail-inbox/messages/{message}/attachments/{attachmentId}` (unduh,
  `Content-Disposition: attachment`) dan `/preview` (`inline`). Memerlukan `authorizeConversation`,
  attachment id harus ada di `message.attachments` (404 bila tidak), akun harus ada (404), token disegarkan,
  `getAttachment` lalu decode base64 URL-safe.
- Penyaring otorisasi bersama (`AuthorizesConversationAccess`): percakapan dengan
  `ghl_conversation_id` **lolos tanpa pemeriksaan kepemilikan** (semua user ber-izin `inbox` boleh);
  percakapan Gmail wajib `gmailAccount.user_id === user.id`, kalau tidak 403.
- Badge sidebar: `gmailUnreadCount` = jumlah percakapan `is_read=false` pada akun Gmail user yang login
  (view composer `partials.sidebar`, `AppServiceProvider`).

### Pengiriman balasan (`GmailSendService::sendDraft`)
1. Tanpa akun → `RuntimeException("Percakapan ini belum terhubung dengan akun Gmail manapun.")`;
   `contact_email` kosong → `RuntimeException("Alamat email tujuan tidak diketahui, tidak bisa mengirim balasan.")`.
2. `ensureFreshToken`. Subjek = `draft.content.subject ?? 'Re: ' . (conversation.subject ?? 'percakapan Anda')`;
   body = `draft.content.body ?? ''`.
3. `In-Reply-To`/`References` = `message_id_header` pesan Customer terbaru (jika ada).
4. Pesan RFC 822: header `From` (email akun), `To` (contact_email), `Subject` (UTF-8 B-encoded
   `=?UTF-8?B?…?=` bila ada karakter di luar ASCII 0x20–0x7E), `MIME-Version: 1.0`,
   `Content-Type: text/plain; charset=UTF-8`, `Content-Transfer-Encoding: 8bit`, dipisah `\r\n`, baris kosong, body.
   Diencode base64 URL-safe tanpa padding `=`.
5. `sendRawMessage(token, raw, conversation.gmail_thread_id)`; sukses → `draft.status=Sent`,
   `conversation.status=Replied`.

---

## 2.8 Kriteria penerimaan (Gmail)

1. Akun baru tersambung → sinkron pertama melakukan backfill ≤100 pesan INBOX, lalu `history_id` terisi.
2. Sinkron ulang tanpa pesan baru tidak membuat duplikat (`gmail_message_id` unik secara pemeriksaan).
3. `history_id` kedaluwarsa (404) memicu backfill penuh otomatis; status akun tidak menjadi `error`.
4. Kegagalan API menyetel `status='error'` + `last_error` dan job gagal (exception dilempar ulang).
5. Pesan inbound baru menjadikan percakapan unread walau sebelumnya sudah dibaca/dibalas.
6. Status/subjek percakapan yang sudah ada tidak pernah di-reset oleh sinkronisasi.
7. Tidak ada `client_secret`/token di Blade, log, atau response; secret kosong pada form = pertahankan.
8. User A tidak dapat membuka/mengunduh lampiran percakapan Gmail milik user B (403).
9. Dengan baris `gmail_settings` tersimpan, perubahan `GOOGLE_CLIENT_ID` di `.env` tidak mengubah perilaku.
