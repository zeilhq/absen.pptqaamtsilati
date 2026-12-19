# Absensi PPTQA

Sistem informasi kehadiran dan akademik terpadu untuk **PPTQA** yang dibangun dengan **Laravel 13**, **Inertia.js v3**, **Vue 3**, **TypeScript**, dan **Tailwind CSS v4**.

## Fitur Utama

- **4 Peran Pengguna (`admin`, `supervisor`, `akademik`, `pengajar`)** dengan pembatasan akses per middleware dan aksen antarmuka per peran.
- **Absensi Santri & Setoran** per sesi/jam KBM efektif dengan validasi jadwal, catatan wajib, serta materi setoran.
- **Absensi & Pengajuan Izin Pengajar** dengan alur persetujuan (_ACC / Tolak_) oleh Supervisor.
- **Board Pantauan Supervisor** untuk santri alfa harian, sesi KBM yang belum diabsen, dan catatan koordinasi.
- **Akademik, Sub-Level, Tes Santri & Kenaikan Tingkat** dengan penomoran percobaan tes otomatis (_Tes ke-1, ke-2, ..._) dan checklist kesiapan 2 tahap (Admin & Ketua Akademik).
- **Laporan PDF (DomPDF)** per santri (bulanan/tahunan) serta laporan rekap multi-filter Admin.
- **Notifikasi WhatsApp & Telegram** via antrean (_queue_) serta **Admin AI Agent Panel** dengan gerbang konfirmasi aksi tulis (_pending actions_).

## Persyaratan

- PHP 8.3+
- Composer
- Node.js 20+ dan npm

## Memulai Proyek

```bash
# 1. Pasang dependensi backend & frontend
composer install
npm install

# 2. Konfigurasi environment
cp .env.example .env
php artisan key:generate

# 3. Migrasi database & isi data contoh
php artisan migrate --seed

# 4. Jalankan server pengembangan
composer run dev
# atau secara terpisah:
php artisan serve
npm run dev
```

## Akun Demo Seeder

Password untuk seluruh akun seeder adalah `password`:

| Peran          | Email                   | Username     | Area Utama                                                                                  |
| :------------- | :---------------------- | :----------- | :------------------------------------------------------------------------------------------ |
| **Admin**      | `admin@pptqa.test`      | `admin`      | Master data, absensi lintas akademik, tes, kenaikan tingkat, rekap PDF, Telegram, AI Agent  |
| **Supervisor** | `supervisor@pptqa.test` | `supervisor` | Absensi pengajar, ACC izin pengajar, pantauan KBM, log WhatsApp                             |
| **Akademik**   | `akademik@pptqa.test`   | `akademik`   | Scope akademik, input izin pengajar, absensi santri, checklist kenaikan tingkat, PDF santri |
| **Pengajar**   | `pengajar1@pptqa.test`  | `pengajar1`  | Absensi santri & setoran kelompok sendiri, laporan PDF kelompok                             |

## Skrip Pengembangan & Pengujian

```bash
npm run dev          # Server pengembangan Vite+
npm run build        # Build produksi frontend
npm run types:check  # Pemeriksaan TypeScript (tsc --noEmit)
php artisan test     # Suite pengujian Pest
vendor/bin/pint      # Pemformat kode PHP (Laravel Pint)
composer types:check # Analisis statis PHPStan / Larastan
```

## Dokumentasi Lanjutan

- Lihat [docs/notifikasi-dan-ai-agent.md](docs/notifikasi-dan-ai-agent.md) untuk konfigurasi Meta WhatsApp Cloud API, Telegram Bot (mode real-time & digest), scheduler cron, dan arsitektur AI Agent Panel.
