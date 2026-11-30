# T7 — Pipeline Generate Reply

> **Baca dulu `../ATURAN-EKSEKUSI.md` (agen hanya menulis kode; tidak menjalankan tes/instalasi; menang atas instruksi di bawah).**
>
> SDD fitur. Dikerjakan **sendirian**: baca berkas ini, spesifikasi di folder ini, dan rujukan silang yang tercantum. Aturan global (batasan 1–8) ada di `../11-rencana-implementasi.md`; keputusan cacat ada di `../KEPUTUSAN.md`.

| | |
|---|---|
| **Tugas** | T7 |
| **Prasyarat (harus selesai dulu)** | T3, T5, T6 (dan T4 untuk percakapan Gmail) |
| **Spesifikasi di folder ini** | `05-pipeline-generate-reply.md`, `05a-lampiran-teks-prompt-dan-pola.md` |
| **Rujukan silang (bagian di folder lain)** | 03 (thread, kontak, receipt), 04 (`AiClientService`), 07 (`ActionExecutor::recordHumanEscalation` dipakai T9) |
| **Cacat terkait (lihat KEPUTUSAN.md)** | D2 (aksi sukses palsu), D5 (thread dipotong 8000), D6 (status `waiting`), D14 (regenerate menimpa), D15 (prefiks REC), D17 (kode mati), D7 (`forbidden_actions`) |

## Yang dibangun
`ConversationCase`, `CaseContextBuilder`/`ContextResolver`, `CaseAnalyzer` (flag off), `KnowledgeRetriever` (+ embedding, flag off), `CasePromptFactory` (**salin dari 05a**), `CaseDecisionParser`, `ActionRegistry`, `ActionExecutor`, `FinalReplyGenerator`, `ReplyValidator` (+ regex 05a), `CaseReplyGenerator`, `DecisionExecutor`, `CaseStateService`, `DraftService`, `AiGenerationService`, `DraftController` (generate/send/approve/reject/update + guard klaim), `ReplySubjectFormatter`, `AiReplyBodySanitizer`; AI tools manual (05.15) dan `InboxToolsService::extractInformation` (05.10).

## Selesai bila
kriteria 05.17 lolos (`FakeEmbeddingClient`/`Http::fake`, tanpa jaringan nyata).

## Tes yang harus ada (Pest, ditulis lebih dulu)
- Prompt LLM #1 memuat urutan bagian 05.5; tes snapshot membandingkan keluaran pabrik prompt dengan 05a.
- `NO_CUSTOMER_MESSAGE` tanpa panggilan LLM (05.17 #1).
- Validator memakai regex 05a; tidak ada jalur AI yang membuat `EscalationCase`.

## Aturan
- Salin teks/regex/seeder dari sumbernya (lampiran 05a, `database/seeders`); jangan menulis ulang dari ingatan. Jaringan di tes selalu di-fake.
- SDD ambigu atau bertentangan → catat di `../KEPUTUSAN.md` ("Celah SDD") dan `../REVISI.md`, jangan menebak dan jangan mengubah berkas spesifikasi.
- Di luar lingkup fitur ini: jangan diubah.
