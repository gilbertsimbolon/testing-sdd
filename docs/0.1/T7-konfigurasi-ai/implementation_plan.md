# T7 — Rencana Implementasi (implementation_plan)

## Keadaan awal (diaudit statis, belum dijalankan)

| Komponen | Berkas di repo | Status |
|---|---|---|
| Config | `config/ai.php` (enam `AI_*`), blok AI di `.env.example` | ada |
| Perintah | `app/Console/Commands/AiCheckCommand.php` (`ai:check`) | ada |
| Ringkasan | `app/Services/Escalation/EscalationSummaryService.php`, `EscalationSummaryController` (`inbox.escalation-summary`) | ada |
| Thread penuh | `InboxConversationService::fullThread` | ada |
| UI | modal `#threadEscalationModal`, `public/js/inbox-escalation.js` | ada |
| Tes | `tests/Feature/Ai/AiCheckCommandTest.php`, `tests/Feature/Inbox/EscalationSummaryTest.php` | ada |

## Keputusan yang mengikat (dari eksekusi)

- AI dihubungkan seperti GHL: hanya `.env` → `config/ai.php`, tanpa tabel, halaman, atau rute pengaturan. **Hanya enam variabel** (V68); sisanya nilai tetap.
- **Satu-satunya pemakai AI**: ringkasan seluruh percakapan menjadi `reason` + `problem_details` (Inggris dan Indonesia) untuk eskalasi; tidak disimpan di T7 (penyimpanan = T8). AI **tidak** membuat kasus, membalas, atau menerjemahkan di luar ini.
- Percakapan diperlakukan sebagai **data, bukan instruksi** (tahan suntikan prompt); transkrip dibatasi 60.000 karakter terbaru.
- Placeholder AI kustom (T8 V72) otomatis masuk prompt; nilainya disimpan di kasus oleh T8.
- Key tidak pernah dicetak/di-log/dirender; `ai:check` hanya menyebut "terisi/kosong".
- Belum dicoba ke GHL atau Gemini sungguhan.

## Urutan langkah

1. Audit `config/ai.php` ↔ `.env.example` (tugas 1).
2. Audit `ai:check` (tugas 2).
3. Audit `EscalationSummaryService` dan prompt (tugas 3), endpoint dan tabel respons (tugas 4).
4. Audit UI modal (tugas 5); tes dan laporan (tugas 6–7).

## Risiko

| Risiko | Mitigasi |
|---|---|
| Jawaban AI tanpa alasan/detail | dijawab 502; terjemahan kosong jatuh ke Inggris |
| Percakapan sangat panjang | batas 60.000 karakter + penanda `truncated`; `set_time_limit(180)` |
| Key asli masuk repo | batasan global 1; contoh `.env` pemilik tidak boleh ditulis ke berkas mana pun |
