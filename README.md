# Seminar and Conference Management System (SCMS) — Fakultas Sains dan Teknologi

Aplikasi web dan desktop **Seminar and Conference Management System (SCMS)** untuk mengelola kegiatan akademik Fakultas Sains dan Teknologi (seminar, workshop, webinar, dan konferensi ilmiah) secara terintegrasi.

### Fitur Utama
- **Manajemen Kegiatan & Master Data:** CRUD kegiatan, kategori (ID/EN), narasumber, jadwal/rundown, serta panitia & moderator.
- **Pendaftaran & Verifikasi:** Registrasi online dengan kontrol kuota, upload & verifikasi bukti pembayaran, serta manajemen status pendaftaran dan kehadiran.
- **Konferensi Ilmiah:** Upload makalah/artikel ilmiah (PDF) dan manajemen status review.
- **E-Ticket & Sertifikat Digital:** Cetak e-ticket peserta, penerbitan sertifikat PDF otomatis dengan QR Code, dan halaman publik validasi keaslian sertifikat.
- **Interaksi, Laporan & Ekspor:** Rating & komentar peserta, notifikasi & pengingat jadwal, Language Switcher (Indonesia/Inggris), dashboard statistik, dan ekspor data peserta ke Excel (`.xlsx`).

---

## Opsi 1: Instalasi Aplikasi Desktop Windows (`.exe` / `.msi` — Tauri Offline Standalone)

Versi desktop dibangun otomatis melalui **GitHub Actions** menggunakan **Tauri v2** (ringan, sudah menyertakan PHP 8.4 portable + SQLite, tidak perlu install Docker, XAMPP, atau MySQL).

1. Buka tab **Actions** (atau **Releases**) pada repositori GitHub ini.
2. Pilih workflow **CI & Build Windows EXE (Tauri)** terbaru, lalu unduh artifact **`scms-fst-windows-tauri`**.
3. Ekstrak file ZIP dan jalankan installer **`SCMS-FST-Windows-Setup.exe`** (NSIS) atau **`SCMS-FST-Windows.msi`**.
4. Tunggu beberapa detik hingga server lokal siap, aplikasi akan terbuka otomatis.
5. **Auto-Update (Online):** Jika terhubung ke internet, aplikasi otomatis mengecek **GitHub Releases** terbaru dan menawarkan pemasangan pembaruan sekali klik (tetap berjalan normal saat offline).

---

## Opsi 2: Menjalankan dengan Docker (Web-Based)

Cocok untuk pengembangan maupun deployment web tanpa instalasi PHP, Composer, Node.js, atau MySQL secara global di host.

### Prasyarat
- **Docker** (Docker Desktop / Kiri / Rancher) aktif.

### Instalasi & Menjalankan Pertama Kali
```powershell
git clone https://github.com/Dimassaputra5/BP.git
cd BP
.\start.ps1
```

### Menjalankan Ulang / Mematikan Container
```powershell
# Menyalakan kembali
docker compose up -d

# Mematikan container
docker compose down
```

### Akses Layanan
- **Aplikasi Web:** `http://localhost:8080`
- **phpMyAdmin:** `http://127.0.0.1:8081` (`scms_user` / `scms_password`)
- **Mailpit (Email Testing):** `http://localhost:8025`

---

## Akun Demo (Seeder)

| Peran | Email | Password |
|---|---|---|
| **Admin / Panitia** | `admin@fst.ac.id` | `password123` |
| **Peserta** | `peserta@fst.ac.id` | `password123` |
