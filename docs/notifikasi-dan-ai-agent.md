# Dokumentasi Sistem Notifikasi (WhatsApp & Telegram) dan AI Agent Panel

Dokumen ini menjelaskan arsitektur, alur kerja, konfigurasi lingkungan, perintah otomatisasi (scheduler/cron), dan sistem keamanan dari integrasi WhatsApp, Telegram, serta Panel AI Agent pada aplikasi **Absensi PPTQA**.

---

## 1. Notifikasi WhatsApp

Notifikasi WhatsApp ditujukan secara otomatis kepada **Supervisor** untuk memberikan peringatan cepat terkait kejadian di lapangan.

### Jalur Kejadian (Events)

1. **Pengajuan Izin Pengajar (`teacher_leave_requested`)**
    - **Pemicu**: Tim Akademik (atau Pengajar secara mandiri) mengajukan izin melalui halaman _Input Izin Pengajar_.
    - **Penerima**: Seluruh Supervisor aktif yang memiliki nomor WhatsApp (`wa_number`).
    - **Isi Pesan**: Nama pengajar, kelompok akademik, jadwal KBM, alasan, dan pemohon izin.

2. **Santri Alfa (`student_alfa`)**
    - **Pemicu**: Pengajar atau Akademik mencatat absensi santri dengan status **Alfa**.
    - **Penerima**: Seluruh Supervisor aktif dengan nomor WhatsApp.
    - **Isi Pesan**: Nama & NIS santri, kelompok pengajar, pengajar bertugas, jadwal KBM, dan catatan absensi.

3. **KBM Belum Diabsen (`kbm_unrecorded`)**
    - **Pemicu**: Command `php artisan kbm:notify-unrecorded` menemukan sesi KBM yang telah melewati jam selesai + batas toleransi (_grace period_, default 15 menit) namun belum memiliki record absensi santri.
    - **Penerima**: Seluruh Supervisor aktif dengan nomor WhatsApp.

### Arsitektur & Antrean Job

- **Deduplikasi**: Setiap log notifikasi memiliki `dedup_key` unik (misal: `student_alfa:{id}:{supervisor_id}`) untuk mencegah pengiriman pesan ganda saat terjadi retry request.
- **Queue Job**: `App\Jobs\SendWaNotificationJob` dikirim secara _asynchronous_ melalui antrean Laravel (`ShouldQueue`) dengan batas percobaan retry hingga 3 kali dan backoff otomatis (`30s`, `120s`, `300s`).
- **Provider Gateway**: Secara bawaan menggunakan `App\Services\WhatsApp\HttpWhatsAppClient` yang kompatibel dengan **Meta WhatsApp Cloud API**. Penyedia jasa lain (seperti Fonnte atau Wablas) dapat diintegrasikan dengan mengganti _interface binding_ `WhatsAppClient` pada `AppServiceProvider`.

---

## 2. Notifikasi Telegram

Notifikasi Telegram ditujukan khusus untuk **Admin** sebagai log audit aktivitas sistem secara _real-time_ maupun ringkasan berkala.

### Jalur Kejadian (Events)

- **Pengajuan Izin Pengajar (`leave_submitted`)**: Log saat izin diajukan.
- **Keputusan Izin Pengajar (`leave_decided`)**: Log ACC / penolakan izin oleh Supervisor.
- **Santri Alfa (`student_alfa`)**: Notifikasi santri alfa.
- **KBM Belum Diabsen (`kbm_unrecorded`)**: Notifikasi jam KBM terlewat tanpa absensi.
- **Perubahan Kelompok (`group_changed`)**: Notifikasi perubahan anggota kelompok pengajar/akademik oleh Admin.
- **Perubahan Jam KBM (`schedule_changed`)**: Notifikasi pembuatan, pembaruan, atau penghapusan jadwal KBM oleh Admin.
- **Ekspor Laporan PDF (`report_exported`)**: Log saat laporan PDF santri diunduh (tidak terpicu pada mode preview).
- **Kenaikan Tingkat Santri (`promotion_notified`)**: Pemberitahuan saat santri dipindahkan ke akademik tujuan (dikirim ke chat admin serta `telegram_chat_id` Ketua Akademik tujuan bila tersedia).

### Mode Pengiriman & Digest

- **Real-time**: Notifikasi langsung dipicu ke `SendTelegramNotificationJob` ketika event terjadi.
- **Digest (Ringkasan Berkala)**: Notifikasi disimpan terlebih dahulu dengan status `pending` dan mode `digest`. Perintah `php artisan telegram:send-digest` akan menggabungkan seluruh pesan menjadi satu ringkasan (harian atau per jam) dan mengelompokkan log dalam `digest_summary`.

---

## 3. Configuration & Environment Setup

Tambahkan variabel berikut ke dalam file `.env`:

```env
# ==========================================
# WHATSAPP NOTIFICATION CONFIGURATION
# ==========================================
WA_ENABLED=true
WA_API_URL=https://graph.facebook.com/v21.0
WA_API_TOKEN=your-meta-cloud-api-token
WA_PHONE_NUMBER_ID=your-phone-number-id
WA_TIMEOUT=10
WA_TRIES=3

# Peringatan KBM Belum Diabsen (WA)
WA_NOTIFY_UNRECORDED=true
WA_UNRECORDED_GRACE=15

# ==========================================
# TELEGRAM NOTIFICATION CONFIGURATION
# ==========================================
TELEGRAM_ENABLED=true
TELEGRAM_BOT_TOKEN=123456789:AAFg...your-bot-token
TELEGRAM_ADMIN_CHAT_ID=-100123456789,987654321
TELEGRAM_BASE_URL=https://api.telegram.org
TELEGRAM_TIMEOUT=10
TELEGRAM_TRIES=3

# ==========================================
# AI AGENT PANEL CONFIGURATION
# ==========================================
AI_ENABLED=true
AI_BASE_URL=https://api.openai.com/v1
AI_API_KEY=sk-proj-...your-openai-or-groq-api-key
AI_MODEL=gpt-4o-mini
AI_TIMEOUT=30
AI_MAX_TOOL_ROUNDS=6
AI_MAX_HISTORY=20
```

---

## 4. Perintah Artisan & Jadwal Otomatis (Scheduler)

Untuk menjalankan tugas latar belakang secara berkala, daftarkan perintah berikut di server/cronjob atau jalankan `php artisan schedule:work` di lingkungan pengembang.

### Perintah Cronjob / Scheduler

```bash
# Pengecekan KBM belum diabsen (disarankan setiap 15 menit)
php artisan kbm:notify-unrecorded

# Pengiriman ringkasan berkala Telegram Admin (disarankan setiap jam atau harian)
php artisan telegram:send-digest

# Menjalankan pemprosesan antrean notifikasi (Queue Worker)
php artisan queue:work --tries=3
```

---

## 5. Admin AI Agent Panel

Panel AI Agent berbasis percakapan alami yang beroperasi di **Dashboard Admin** (`/admin/ai-agent`). Agent berinteraksi langsung dengan database melalui _Tool Calling_ yang aman.

### Daftar Tool Berbasis Peran

#### Tool Baca (Read Tools — Dieksekusi Langsung)

1. `stats.attendance`: Menghitung statistik kehadiran (hadir, alfa, izin, persentase, tren bulanan/tahunan).
2. `students.alfa`: Menampilkan daftar santri yang memiliki catatan alfa dalam periode tertentu.
3. `teacher_leaves.list`: Menampilkan daftar dan status pengajuan izin pengajar.
4. `monitoring.unrecorded`: Memeriksa sesi KBM yang belum diabsen pada tanggal tertentu.
5. `groups.list`: Membaca daftar kelompok akademik dan kelompok pengajar beserta anggotanya.
6. `schedules.list`: Membaca daftar jadwal jam KBM (umum maupun khusus).
7. `student.summary`: Ringkasan profil, kelompok, dan riwayat absensi santri berdasarkan NIS/nama.
8. `report.pdf_url`: Menghasilkan URL langsung ke laporan PDF santri.

#### Tool Tulis (Write Tools — Gerbang Konfirmasi Wajib)

1. `schedule.save`: Usulan tambah/ubah jadwal jam KBM.
2. `schedule.delete`: Usulan hapus jadwal KBM yang belum berelasi dengan absensi.
3. `teaching_group.sync_students`: Usulan sinkronisasi anggota santri pada kelompok pengajar.
4. `academic_group.assign_teachers`: Usulan penetapan pengajar pada kelompok akademik.
5. `leave.decide`: Usulan ACC atau penolakan pengajuan izin pengajar.
6. `student_test.save`: Usulan pencatatan hasil tes santri (`lulus`, `gagal`, atau `her`) dengan penomoran percobaan otomatis.

### Alur Konfirmasi & Keamanan Aksi AI

1. **Model Propose**: Ketika Admin meminta AI melakukan perubahan data, AI menembak _Write Tool_. Sistem **TIDAK** langsung mengubah database, melainkan membuat _Action Proposal_ di tabel `ai_pending_actions` dengan status `pending` dan menampilkan kartu konfirmasi di UI.
2. **Kadaluwarsa 15 Menit**: Usulan yang tidak dikonfirmasi dalam waktu 15 menit secara otomatis berstatus `expired`.
3. **Konfirmasi Admin**: Saat Admin menekan tombol **Konfirmasi**, sistem mengeksekusi aksi dalam transaksi database (`DB::transaction`) dengan kunci baris (`lockForUpdate`).
4. **Audit Log**: Seluruh perubahan dicatat pada tabel `ai_action_logs` yang menyimpan payload sebelum (_before_) dan sesudah (_after_), status eksekusi, serta alamat IP Admin.

---

## 6. Akun Pengujian & Demografi

| Peran          | Username / Email                       | Password   | Hak Akses Utama                                             |
| :------------- | :------------------------------------- | :--------- | :---------------------------------------------------------- |
| **Admin**      | `admin@pptqa.test` / `admin`           | `password` | Master data, Pengaturan Telegram, AI Agent Panel, Semua PDF |
| **Supervisor** | `supervisor@pptqa.test` / `supervisor` | `password` | Absensi Pengajar KBM, ACC Izin, Board Pantauan, Log WA      |
| **Akademik**   | `akademik@pptqa.test` / `akademik`     | `password` | Scope Akademik, Input Izin Pengajar, Absensi Santri, PDF    |
| **Pengajar**   | `pengajar1@pptqa.test` / `pengajar1`   | `password` | Absensi Santri Kelompok Sendiri, Laporan PDF Kelompok       |
