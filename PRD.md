# PRD — Jam Masjid TV

**Versi:** v0.1 (draf diskusi) · **Tanggal:** 19 Desember 2026 · **Status:** Belum ada coding

---

## 1. Ringkasan

Aplikasi jam masjid untuk TV Android. Aplikasi berjalan di **STB Linux** di dalam masjid dengan database **SQLite**. Semua TV di masjid membuka halaman yang sama lewat jaringan lokal, dan pengurus mengatur isinya lewat **dashboard** di browser.

- Layar TV: `http://<ip-stb>/`
- Dashboard: `http://<ip-stb>/dashboard`

Prinsip utama:
1. **Tahan banting.** Listrik padam, STB lambat boot, atau server mati sesaat tidak boleh membuat TV berhenti di halaman error. Masalah ini diselesaikan lewat **software**, tanpa UPS atau perangkat tambahan.
2. **Offline.** Jadwal sholat dihitung lokal, dan semua font serta aset disimpan sendiri. Aplikasi tidak bergantung pada internet.
3. **Fleksibel.** Hampir semua fitur bisa **diaktifkan atau dimatikan** dari dashboard, termasuk QR dan rekening yang bisa diganti kapan saja.
4. **Modern.** Tampilan mengacu pada screenshot referensi: tema terang dan gelap, panel kaca, angka besar.

## 2. Ruang lingkup

| Termasuk | Tidak termasuk |
|---|---|
| Satu STB = satu masjid | Multi-masjid / SaaS |
| Beberapa TV dengan **tampilan sama** | Layout berbeda per TV |
| **Tanpa suara** (masjid memakai sound system sendiri) | Audio adzan / beep |
| Akses TV lewat IP STB di jaringan lokal | ADB / `adb reverse` / USB debugging |
| Solusi ketahanan lewat software | Mini UPS, relay tunda, HDMI-CEC (STB tidak tersambung HDMI ke TV) |

## 3. Arsitektur

```
 [Router masjid] ── IP tetap (DHCP reservation)
        │
   ┌────┴──────────────────────┐
   │ STB Linux (Armbian/Debian)│
   │  Nginx + PHP-FPM          │
   │  PHP 8.x + PDO SQLite     │
   │  data/jam.db, data/uploads│
   └────┬──────────────────────┘
        │ HTTP (port 80)
  ┌─────┼─────────┐
 TV 1  TV 2  ... TV n   (Open on wake + browser / aplikasi kiosk)
```

**Stack**
- Backend: **PHP 8.x murni** (tanpa framework berat) + **SQLite** (PDO). Web server Nginx + PHP-FPM, port 80.
- Frontend TV: HTML + CSS + JavaScript murni, tanpa langkah build, dengan semua aset disimpan lokal.
- Jadwal sholat: **dihitung di sisi TV (JavaScript)** dengan library hisab yang disimpan lokal (misalnya adhan-js). Server cukup menyimpan pengaturannya. Logika yang sama nanti dipakai ulang di aplikasi kiosk supaya TV tetap bisa menghitung jadwal walaupun STB mati.
- Pembaruan ke TV: **polling ringan** `GET /api/version` setiap ±5 detik. Kalau versinya berubah, TV mengambil `/api/display` lagi. Cara ini dipilih karena lebih aman daripada SSE untuk PHP-FPM dengan jumlah worker terbatas di STB.

**Struktur folder (usulan)**
```
jam-masjid/
  public/            ← document root Nginx
    index.php        ← layar TV
    dashboard/       ← halaman admin
    api/             ← endpoint JSON
    assets/          ← css, js, font, library hisab
  app/               ← logika PHP (db, auth, migrasi)
  data/              ← TIDAK ikut ditimpa saat update
    jam.db
    uploads/
  migrations/        ← 001_init.sql, 002_xxx.sql, ...
  scripts/           ← install.sh, update.sh, backup.sh
```

## 4. Alur TV menyala (keputusan dari hasil tes)

| Komponen | Peran | Fase |
|---|---|---|
| **Open on wake** (repo cleanyourtv, `addons/wake-app`) | Pemicu: saat layar menyala, membuka alamat dashboard | 1 |
| Modifikasi Open on wake | **Cek `http://<ip-stb>/health` berulang-ulang**, dan baru membuka browser setelah server menjawab | 1 |
| TCL Browser (bawaan TV Aqua) | Penampil sementara | 1 |
| **Aplikasi kiosk sendiri** | Pengganti TCL Browser: fullscreen, layar tidak tidur, tampilan offline dari salinan lokal, sinkron otomatis | 2 |

Urutan yang diharapkan setelah listrik kembali:
1. TV menyala, lalu Open on wake terpicu.
2. Open on wake mengecek `/health`. Kalau belum ada jawaban, ia menunggu lalu mencoba lagi, dan tidak membuka browser ke halaman error.
3. Server siap, lalu browser membuka `http://<ip-stb>/`.
4. Kalau server mati di tengah jalan, halaman TV menampilkan indikator kecil "Menghubungkan…", **tetap menampilkan jam dan jadwal terakhir**, dan menyambung ulang sendiri.

## 5. Fitur

Setiap fitur bertanda 🔘 bisa diaktifkan atau dimatikan dari dashboard.

### 5.1 Layar TV (`/`)
- **Header:** nama masjid, kota/alamat singkat.
- **Jam besar** (jam:menit:detik), tanggal Masehi, dan 🔘 tanggal Hijriah (dengan koreksi ±hari).
- **Jadwal 6 waktu:** Subuh, Dzuhur, Ashar, Maghrib, Isya, dan 🔘 Syuruq/Terbit (🔘 Imsak opsional). Waktu berikutnya disorot.
- **Kotak "Menuju Sholat":** nama sholat berikutnya, jamnya, dan hitung mundur.
- **Layout** (dipilih di dashboard, berlaku untuk semua TV):
  - *Klasik*: jam di tengah, infak di kiri, jadwal di kanan (screenshot 1, 2, 4).
  - *Daftar*: jam dan hitung mundur di kiri, daftar jadwal besar di kanan (screenshot 3).
- **Tema:** terang / gelap, warna aksen bisa dipilih, overlay background bisa diatur tingkat gelapnya.
- 🔘 **Kartu Infak & Donasi:** QR + rekening, dirotasi kalau ada lebih dari satu.
- 🔘 **Pengumuman:** kartu bergantian, dengan jadwal tampil mulai–selesai.
- 🔘 **Running text** di bagian bawah, dengan kecepatan yang bisa diatur.
- 🔘 **Imam & muadzin** per waktu sholat.
- 🔘 **Background:** satu gambar atau beberapa yang dirotasi.
- 🔘 **Slide foto/poster:** sesekali mengambil alih layar penuh dengan durasi tertentu, lalu kembali ke tampilan jam.
- 🔘 **Agenda kajian:** daftar kajian terdekat (judul, ustadz, waktu).
- 🔘 **Laporan kas infak:** saldo, pemasukan, dan pengeluaran periode berjalan (misalnya per pekan atau per Jumat).
- Tampilan menyesuaikan ukuran layar (target 1920×1080, tetap rapi di 1280×720).

### 5.2 🔘 Mode fase sholat
Layar berganti otomatis mengikuti fase sholat:
1. **Adzan** (durasi diatur, misalnya 3 menit): layar "Waktu Sholat Dzuhur".
2. **Hitung mundur iqomah** (durasi per waktu sholat bisa diatur).
3. **Sholat berlangsung** (durasi diatur): layar gelap atau minimal dengan tulisan "Harap matikan ponsel / luruskan shaf".
4. Kembali ke tampilan normal.
- 🔘 **Mode Jumat:** Dzuhur di hari Jumat diganti "Jumat", dengan layar khutbah (gelap/minimal) dan durasi sendiri, tanpa hitung mundur iqomah.
- Tidak ada suara.

### 5.3 Dashboard (`/dashboard`)
- **Login admin** (username + password, password di-hash, session, proteksi CSRF), karena siapa pun di Wi-Fi masjid bisa membuka URL-nya. Bisa lebih dari satu akun admin.
- **Profil masjid:** nama, kota, koordinat (lintang/bujur), zona waktu (WIB/WITA/WIT).
- **Jadwal sholat:**
  - Metode hisab default Kemenag RI (Subuh 20°, Isya 18°) dengan ihtiyat, madzhab Ashar Syafi'i.
  - Koreksi manual per waktu (± menit).
  - Durasi adzan, iqomah, dan sholat per waktu.
  - Pratinjau jadwal 7 hari ke depan.
- **Infak & QR (fleksibel):**
  - Bisa banyak kartu (misalnya Infak, Wakaf, Pembangunan), dengan urutan yang bisa diatur dan status aktif/nonaktif.
  - Sumber QR: **unggah gambar** (misalnya QRIS) **atau buat dari teks/link** (QR dibuat otomatis).
  - Rekening: bank, nomor, atas nama. Bisa lebih dari satu per kartu.
- **Pengumuman, running text, background, slide, agenda kajian:** tambah, ubah, hapus, urutkan, aktif/nonaktif, jadwal tampil.
- **Imam & muadzin:** jadwal per waktu sholat, per hari dalam sepekan, dan pengecualian per tanggal.
- **Kas infak:** catat pemasukan/pengeluaran (tanggal, jenis, nominal, keterangan), dan pilih apa yang ditampilkan di TV.
- **Tampilan:** layout, tema, warna aksen, dan **saklar on/off semua fitur 🔘**.
- **Pratinjau langsung** layar TV di dalam dashboard.
- **Perangkat:** daftar TV yang sedang terhubung (terakhir terlihat, alamat IP), diambil dari polling.
- **Sistem:** backup (unduh file `.db` + uploads dalam satu `.zip`), restore, info versi, ganti password.

### 5.4 API
| Endpoint | Fungsi |
|---|---|
| `GET /health` | Cek server hidup (dipakai Open on wake dan aplikasi kiosk). Ringan, tanpa query berat |
| `GET /api/version` | Nomor versi data. Berubah setiap ada perubahan di dashboard |
| `GET /api/display` | Semua data yang dibutuhkan layar TV dalam satu JSON |
| `POST /api/...` | Endpoint dashboard (butuh login) |

## 6. Ketahanan & pemulihan (wajib)

| Skenario | Perilaku yang diharapkan |
|---|---|
| TV siap lebih dulu daripada STB | Open on wake (versi modifikasi) menunggu `/health`, lalu baru membuka browser |
| Server mati saat halaman sudah terbuka | Jam tetap berjalan dengan data terakhir, muncul indikator "Menghubungkan…", lalu sinkron otomatis saat server kembali |
| Server mati saat halaman **dibuka pertama kali** | Fase 1 dicegah oleh pengecekan Open on wake. Fase 2 ditangani aplikasi kiosk (tampilan offline) |
| STB restart | Aplikasi otomatis hidup lagi (service systemd untuk Nginx + PHP-FPM) |
| Layar menyala berjam-jam | Tidak ada kebocoran memori di halaman TV. Halaman me-reload diri sekali sehari pada jam sepi (misalnya 02.00) |
| Update aplikasi | Folder `data/` tidak disentuh. Migrasi database berjalan otomatis berdasarkan nomor versi skema. Backup otomatis sebelum migrasi |

Catatan: service worker (cache offline untuk web) **tidak bisa dipakai** karena halaman dibuka lewat `http://<ip-stb>`, bukan HTTPS/localhost. Itu sebabnya tampilan offline ditangani aplikasi kiosk di Fase 2.

## 7. Model data (SQLite, usulan awal)

| Tabel | Kolom utama |
|---|---|
| `settings` | key, value (JSON) — profil masjid, hisab, koreksi, durasi, tema, layout, saklar fitur |
| `admins` | id, username, password_hash, created_at |
| `donation_cards` | id, title, qr_type (image/text), qr_value, sort, is_active |
| `bank_accounts` | id, card_id, bank_name, account_no, account_name, sort |
| `announcements` | id, title, body, start_at, end_at, sort, is_active |
| `running_texts` | id, text, sort, is_active |
| `backgrounds` | id, file_path, sort, is_active |
| `slides` | id, file_path, duration_sec, start_at, end_at, sort, is_active |
| `officers` | id, prayer, weekday / date, imam, muadzin |
| `agendas` | id, title, speaker, starts_at, location, is_active |
| `cash_entries` | id, date, type (in/out), amount, note |
| `devices` | id, ip, user_agent, last_seen_at |
| `meta` | schema_version, data_version |

## 8. Instalasi & operasional
- `scripts/install.sh`: memasang Nginx, PHP-FPM, ekstensi SQLite, membuat `data/`, menjalankan migrasi, dan membuat akun admin pertama.
- `scripts/update.sh`: menarik versi baru (git pull atau zip), backup `data/`, lalu migrasi.
- Panduan pemasangan: atur **IP STB tetap** di router, pasang Open on wake (versi modifikasi) di tiap TV, dan isi alamat `http://<ip-stb>/`.

## 9. Fase pengerjaan

| Fase | Isi |
|---|---|
| **1** | Server PHP + SQLite, layar TV (semua fitur 🔘), dashboard, `/health`, sambung ulang otomatis, modifikasi Open on wake |
| **2** | Aplikasi kiosk Android: fullscreen, layar tidak tidur, tampilan offline dari salinan terakhir, mencoba ulang terus, dan bereaksi saat layar menyala |
| **3** | Penyempurnaan: tema tambahan, impor/ekspor pengaturan, dll. |

## 10. Baseline uji perangkat

Perangkat: **AQUA MatrixTV CE**, Google TV 14, firmware UKNV.260302.001, launcher cleanyourtv.

| Uji | Hasil awal | Target |
|---|---|---|
| Halaman dari server lokal di TCL Browser | ✅ Layar penuh tanpa address bar | — |
| Dashboard terbuka sendiri setelah restart (Open on wake) | ✅ Berhasil pada percobaan kedua | Berhasil konsisten |
| Layar tetap menyala | ⚠️ Belum dites berjam-jam | 24 jam nonstop |
| Server mati saat halaman dibuka | ❌ Halaman error, tidak reload sendiri | Ditangani §6 |
| Menyala sendiri saat listrik kembali | ❌ TV masuk standby | Lihat pertanyaan terbuka |
| Wake-on-LAN setelah listrik dicabut | ❌ TV tidak ada di jaringan | Tidak dipakai |
| Timer "Waktu Menyala Otomatis" setelah listrik dicabut | ❓ Belum pasti | Tes ulang |
| Menyala dari standby biasa | ❓ Belum dites | Dashboard terbuka otomatis |

## 11. Pertanyaan terbuka
1. **TV menyala sendiri setelah listrik kembali:** tes ulang timer "Waktu Menyala Otomatis" dengan prosedur yang jelas, dan cek apakah ada menu tersembunyi (hotel/pabrik) di TV Aqua.
2. **Spesifikasi STB:** model, RAM, penyimpanan (eMMC/microSD), dan OS yang akan dipakai.
3. **Kas infak:** cukup ringkasan saldo di TV, atau perlu rincian transaksi? Periode laporannya pekanan atau bulanan?
4. **Nama produk/brand** untuk tampilan dan APK.
