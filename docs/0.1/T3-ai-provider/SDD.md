# T3 — Lapisan Provider AI

> **Baca dulu `../ATURAN-EKSEKUSI.md` (agen hanya menulis kode; tidak menjalankan tes/instalasi; menang atas instruksi di bawah).**
>
> SDD fitur. Dikerjakan **sendirian**: baca berkas ini, spesifikasi di folder ini, dan rujukan silang yang tercantum. Aturan global (batasan 1–8) ada di `../11-rencana-implementasi.md`; keputusan cacat ada di `../KEPUTUSAN.md`.

| | |
|---|---|
| **Tugas** | T3 |
| **Prasyarat (harus selesai dulu)** | T0, T1 |
| **Spesifikasi di folder ini** | `04-ai-provider-layer.md` |
| **Rujukan silang (bagian di folder lain)** | 01.5 (tabel konfigurasi AI), 06 (AI Logs memakai hasil panggilan) |
| **Cacat terkait (lihat KEPUTUSAN.md)** | D19 (`AiConfigurationService::save()` tanpa pemanggil) |

## Yang dibangun
`AiProvider`, DTO, `AiProviderFactory`, 3 keluarga adapter, `AiConfigurationService` (lantai 2048 token; sumber `AiModel::default() ?? AiSetting::current()`); **API key hanya di `.env` per provider (G25)**, `AiClientService` (`chat`/`json`), `GenerateReplyException` + klasifikasi galat, `OpenAiEmbeddingClient`, `AiCostEstimator`; halaman *Settings → AI Configuration* menulis ke `ai_models` (04.7), tanpa input key. Kunci API hanya dibaca dari `.env` (04.1a), tidak disimpan di DB, tidak pernah dirender/dilog.

## Selesai bila
kriteria 04.10 lolos (semua uji dengan `Http::fake`).

## Tes yang harus ada (Pest, ditulis lebih dulu)
- Setiap provider dipetakan ke adapter yang benar; key dibaca dari `.env` per provider (tidak ada kolom `api_key` di DB).
- Baca dan tulis konfigurasi menuju baris `ai_models` yang sama.
- Klasifikasi galat; estimasi biaya.

## Aturan
- Salin teks/regex/seeder dari sumbernya (lampiran 05a, `database/seeders`); jangan menulis ulang dari ingatan. Jaringan di tes selalu di-fake.
- SDD ambigu atau bertentangan → catat di `../KEPUTUSAN.md` ("Celah SDD") dan `../REVISI.md`, jangan menebak dan jangan mengubah berkas spesifikasi.
- Di luar lingkup fitur ini: jangan diubah.
