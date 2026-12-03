# T8 — Rencana Implementasi (implementation_plan)

## Keadaan awal (diaudit statis, belum dijalankan)

| Komponen | Berkas di repo | Status |
|---|---|---|
| Controller | `EscalationTypeController`, `EscalationConfirmController`, `EscalationCaseController`, `EscalationPlaceholderController` | ada |
| Layanan | `app/Services/Escalation/{EscalationCaseService,EscalationTextRenderer,EscalationPlaceholderRegistry,EscalationPaymentMatcher,EscalationSummaryService}.php` | ada |
| Model | `Escalation`, `EscalationCase`, `EscalationCaseEvent`, `EscalationPlaceholder` (`EscalationSetting` tidak dipakai) | ada |
| Enum | `app/Enums/Escalation/*` (`EscalationTeam`, `EscalationStatus`, `EscalationPriority`) | ada |
| Seeder | `BillingEscalationSeeder`, `EscalationPlaceholderSeeder` (idempoten, `firstOrCreate`) | ada |
| View | `resources/views/escalations/*` | ada |
| Tes | `tests/Feature/Escalation/*` (8 berkas), `tests/Feature/Inbox/EscalationSummaryTest.php` | ada |

## Keputusan yang mengikat (dari eksekusi)

- **Kasus dibuat manual oleh agen** lewat satu jalur: `POST /inbox/{conversation}/escalation-confirm`; **tidak ada jalur AI yang membuat kasus** (batasan global 4). AI hanya meringkas (T7).
- **Tim dan prioritas diambil dari template, bukan dari klien.** Template tanpa tim yang dikenal → 422.
- **Satu kasus belum selesai per (percakapan, tim)**: transaksi + `lockForUpdate` pada baris `conversations` lalu periksa ulang; tidak ada indeks unik (D8) dan di sqlite uji `lockForUpdate` tak berefek.
- **Tidak ada rute hapus kasus** (D4). Kasus final (`resolved`/`closed`) tidak dapat dibuka kembali.
- Update ke customer lewat `GhlSendService`; GHL menolak → pesan galat dan **tidak** ada event.
- V71: menu Eskalasi = konfigurasi template (izin `manage escalations` + `manage ai center`); daftar kasus dinamis dari rail Conversations; template teks + tiga template email; placeholder (`{key}`/`[key]`).
- V72–V75: placeholder dinamis (sumber `ai`/`system`/`text`), halaman tabel + modal, pencocokan receipt per produk (`EscalationPaymentMatcher`), seeder placeholder; placeholder bawaan tidak dapat dihapus.
- **Ditunda/dibatalkan**: lihat `spec.md` "Ditunda" (email otomatis, SLA, refund stage, penugasan, REC, `escalate-dynamic`, precheck, dll.).

## Urutan langkah

1. Audit template eskalasi dan enum (tugas 1).
2. Audit pembukaan kasus dan aturan satu kasus (tugas 2).
3. Audit daftar, detail, aksi, update ke customer (tugas 3).
4. Audit template teks/email dan placeholder (tugas 4).
5. Audit seeder dan izin (tugas 5); tes dan laporan (tugas 6–7).

## Risiko

| Risiko | Mitigasi |
|---|---|
| Dua konfirmasi bersamaan membuat dua kasus | kunci baris + periksa ulang; **uji konkurensi pada MySQL oleh pemilik** (sqlite tak membuktikan) |
| Klien memalsukan tim/prioritas | nilai selalu dari template (tes) |
| Placeholder kustom merusak prompt | nilai kosong → `-`; placeholder tak dikenal dibiarkan |
