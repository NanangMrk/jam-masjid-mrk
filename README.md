![Jam Masjid TV: layar jam di TV dan dashboard di HP](docs/gambar/banner.webp)

# Jam Masjid TV

Jam digital masjid untuk TV Android. Server kecil di masjid menyimpan semua pengaturan, semua TV membuka halaman yang sama lewat WiFi, dan pengurus mengatur isinya dari HP.

![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777BB4?logo=php&logoColor=white)
![SQLite](https://img.shields.io/badge/SQLite-3-003B57?logo=sqlite&logoColor=white)
![JavaScript](https://img.shields.io/badge/JavaScript-tanpa_framework-F7DF1E?logo=javascript&logoColor=black)
![Offline](https://img.shields.io/badge/Internet-tidak_wajib-0a7f58)

- **Jadwal sholat otomatis** untuk 514 kabupaten/kota, dihitung sendiri tanpa internet.
- **Tetap tampil saat server mati**, karena halaman dan data terakhir tersimpan di browser TV.
- **Perubahan langsung terlihat** di semua TV, sekitar 5 detik setelah disimpan.
- **Tanpa Composer, npm, atau proses build.** Salin foldernya, lalu jalankan.

**Isi:** [Layar TV](#layar-tv) · [Tema](#12-tema) · [Dashboard](#dashboard) · [Teknologi](#teknologi) · [Pemasangan](#pemasangan) · [TV otomatis](#jam-terbuka-sendiri-saat-tv-menyala) · [Struktur](#struktur-proyek) · [Batasan](#batasan-saat-ini)

## Layar TV

| Jam utama | Masuk waktu sholat |
|---|---|
| ![Layar jam dengan jadwal sholat, infak, dan event](docs/gambar/tv-jam.webp) | ![Penanda masuk waktu Maghrib di bawah jam](docs/gambar/tv-masuk-waktu.webp) |
| **Hitung mundur iqomah** | **Khutbah dan sholat Jumat** |
| ![Hitung mundur iqomah di bawah jam](docs/gambar/tv-iqomah.webp) | ![Layar gelap selama khutbah dan sholat Jumat](docs/gambar/tv-jumat.webp) |
| **Event layar penuh** | **Infak layar penuh** |
| ![Event santunan dengan poster](docs/gambar/tv-event.webp) | ![QR besar dan nomor rekening](docs/gambar/tv-infak.webp) |

![Ayat Al-Qur'an dengan teks Arab dan terjemahan](docs/gambar/tv-ayat.webp)

| Fitur | Keterangan |
|---|---|
| Jam | Format 24 atau 12 jam, 3 ukuran, 3 ketebalan, detik, titik dua berkedip |
| Tanggal | Masehi dan Hijriah, dengan koreksi hari |
| Jadwal | Imsak, Subuh, Syuruq, Dzuhur, Ashar, Maghrib, Isya. Waktu berikutnya ditandai dan dihitung mundur |
| Masuk waktu dan iqomah | Lama diatur per waktu sholat. Slide tetap berganti, hitung mundur pindah ke pojok slide |
| Mode Jumat | Dzuhur menjadi Jumat, layar gelap selama khutbah dan sholat |
| Event | Nama, tanggal, tempat, keterangan, poster. Event yang harinya lewat hilang sendiri |
| Ayat Al-Qur'an | Pilih surah dan nomor ayat, teks Arab dan arti terisi sendiri. Ayat panjang mengecil sampai muat |
| Infak dan donasi | Beberapa kartu, masing-masing dengan QR dan beberapa rekening |
| Running text | Beberapa teks, urutan dan kecepatan bisa diatur |

Urutan slide: jam → semua event → semua infak → satu ayat → kembali ke jam. Lama tiap slide diatur satu per satu.

## 12 tema

![Dua belas tema: Pasir, Zamrud, Langit, Mawar, Lavender, Putih Bersih, Malam, Senja, Madinah, Samudra, Hitam Emas, Marun](docs/gambar/tema.webp)

Dari kiri atas: Pasir, Zamrud, Langit, Mawar, Lavender, Putih Bersih, Malam, Senja, Madinah, Samudra, Hitam Emas, Marun. Warna aksen dan foto latar juga bisa diganti sendiri.

## Dashboard

| Beranda | Pilih tema |
|---|---|
| ![Beranda dashboard](docs/gambar/dash-beranda.webp) | ![Pilihan tema](docs/gambar/dash-tampilan.webp) |
| **Pengaturan jam dengan pratinjau langsung** | **Durasi tiap slide** |
| ![Pengaturan jam](docs/gambar/dash-jam.webp) | ![Pengaturan durasi](docs/gambar/dash-durasi.webp) |
| **Pilih lokasi dari daftar kota** | **Koreksi jam sholat** |
| ![Profil dan lokasi](docs/gambar/dash-profil.webp) | ![Koreksi jadwal](docs/gambar/dash-jadwal.webp) |

Di HP, dashboard tampil seperti aplikasi dengan menu di bawah:

![Dashboard di HP: beranda, setelan, durasi, dan event](docs/gambar/hp.webp)

| Menu | Untuk |
|---|---|
| Beranda | Hitung mundur, tampilan TV sekarang, ringkasan isi |
| Jadwal | Koreksi menit tiap waktu sholat, ihtiyat, jadwal 7 hari ke depan |
| Event, Ayat, Infak, Teks | Tambah, ubah, nonaktifkan, dan hapus isi layar |
| Setelan › Profil & lokasi | Nama masjid, alamat, provinsi dan kota, koordinat manual |
| Setelan › Tampilan | Tema, warna aksen, foto latar |
| Setelan › Jam | Format, ukuran, ketebalan, tanggal Hijriah |
| Setelan › Durasi | Lama tiap slide, masuk waktu, iqomah, Jumat |
| Setelan › Isi layar | Nyalakan atau matikan tiap bagian |
| Setelan › Sambungkan TV | Cari TV di jaringan, status tiap TV, buka jam dari jauh, dan prompt AI |
| Setelan › Akun | Ganti password |

## Teknologi

| Bagian | Yang dipakai |
|---|---|
| Server | PHP 8.1 ke atas, tanpa framework. Dikembangkan di PHP 8.5 |
| Ekstensi PHP | `pdo_sqlite` dan `mbstring` |
| Database | SQLite 3, satu file di `data/jam.db` |
| Layar TV dan dashboard | HTML, CSS, dan JavaScript biasa |
| Web server | Nginx + PHP-FPM, atau server bawaan PHP untuk mencoba |
| Font | Plus Jakarta Sans dan Amiri Quran, disimpan lokal |
| Tes | Node.js dan PHP. Node.js hanya perlu untuk tes |

### Cara kerja

```mermaid
flowchart LR
  HP[HP pengurus] -->|/dashboard| S[Server masjid<br/>PHP + SQLite]
  S -->|/api/display| A[TV 1]
  S -->|/api/display| B[TV 2]
  A -.->|cek versi tiap 5 detik| S
  B -.->|cek versi tiap 5 detik| S
```

**Jadwal sholat** dihitung di browser TV dengan kriteria Kemenag: Subuh 20°, Isya 18°, ditambah ihtiyat 2 menit. Kota di dataran tinggi mendapat koreksi tambahan. Saat 503 kota dibandingkan dengan jadwal Kemenag lewat myQuran untuk satu tanggal (21 Desember 2026), selisihnya paling banyak 1 menit, kecuali Konawe Kepulauan, Empat Lawang, dan Nias Utara (3 sampai 5 menit). Cocokkan dulu dengan jadwal resmi kota Anda sebelum dipakai.

**Saat server mati**, TV memakai halaman dan data yang tersimpan di browser. Begitu server hidup, TV menyambung sendiri. Ini berlaku setelah halaman jam pernah dibuka sekali di TV itu.

**Pembaruan database** berjalan otomatis dari folder `migrations/`, dan database dicadangkan dulu ke `data/`.

**Keamanan**: password disimpan sebagai hash, login dibatasi 5 kali gagal per 5 menit, form dilindungi token CSRF, dan file unggahan diperiksa serta diberi nama acak.

| Alamat | Fungsi |
|---|---|
| `/` | Layar TV |
| `/dashboard` | Dashboard pengurus |
| `/health` | Cek server hidup |
| `/api/version` | Nomor versi data, dicek TV tiap 5 detik |
| `/api/display` | Semua isi layar TV |
| `/api/ayat?surah=94&dari=5&sampai=6` | Teks dan arti ayat |

## Pemasangan

### Pasang otomatis di server masjid

**Yang dibutuhkan:** STB atau komputer dengan Debian 12, Ubuntu 22.04, Armbian yang setara, atau yang lebih baru. Internet dibutuhkan saat memasang dan memperbarui. Pemasangan dari nol sudah diuji di Debian 12 dan 13 serta Ubuntu 22.04 dan 24.04.

**1. Siapkan `curl` dan `sudo`.** Lewati kalau sudah ada. Di Debian yang masih baru, masuk sebagai `root` lalu jalankan:

```bash
apt update && apt install -y curl sudo
```

Di Armbian yang baru dipasang, selesaikan dulu pertanyaan saat pertama kali masuk sebagai `root`. Kalau ditanya "Set user language based on your location?", jawab `n`, karena pilihan itu bisa macet lama di `Generating locales`.

**2. Jalankan pemasang.** Skrip ini memasang PHP, Nginx, `adb`, programnya, dan layanan pembuka jam di TV:

```bash
sudo bash -c "$(curl -fsSL https://raw.githubusercontent.com/NanangMrk/jam-masjid-mrk/main/scripts/pasang.sh)"
```

**3. Buat akun admin** saat diminta: isi username, lalu password minimal 8 karakter. Tidak ada akun bawaan. Password memang tidak terlihat saat diketik.

**4. Buka dashboard dari HP** yang satu jaringan. Alamatnya ditampilkan di akhir pemasangan, misalnya `http://192.168.1.14:8000/dashboard`. Isi **Setelan › Profil & lokasi**, lalu kunci IP server itu di router.

**5. Ganti data contoh.** Pemasangan baru langsung terisi 7 event, 3 kartu infak, 6 ayat, dan 6 running text supaya layarnya tidak kosong. **Rekening dan QR-nya bukan asli.** Ganti atau hapus di dashboard sebelum dipakai di masjid.

**6. Sambungkan TV.** Nyalakan [debugging jaringan di TV](#jam-terbuka-sendiri-saat-tv-menyala), buka **Setelan › Sambungkan TV**, tekan **Tambah TV**, dan pilih TV yang ditemukan. Tekan **Izinkan** di layar TV.

| Keperluan | Caranya |
|---|---|
| Memperbarui program | Jalankan lagi perintah di langkah 2. Data masjid di folder `data/` tidak dihapus |
| Lupa password | `sudo runuser -u www-data -- php /var/www/jam-masjid/scripts/admin.php namaanda` |
| Mencadangkan data | Salin folder `/var/www/jam-masjid/data` |
| Melihat catatan pembuka TV | `sudo journalctl -u jam-masjid-tv -f` |

Program dipasang di `/var/www/jam-masjid`. Kalau jam masjid sudah pernah dipasang dengan Nginx di folder lain, skrip memperbarui folder itu.

### Coba di komputer

```bash
git clone https://github.com/NanangMrk/jam-masjid-mrk.git
cd jam-masjid-mrk
php scripts/admin.php namaanda
php -d upload_max_filesize=8M -d post_max_size=10M -S 0.0.0.0:8000 -t public public/index.php
```

Perintah ketiga membuat akun dan meminta password minimal 8 karakter. Jalankan lagi kalau lupa password.

- Layar TV: `http://localhost:8000/`
- Dashboard: `http://localhost:8000/dashboard`

Mau langsung melihat layar yang sudah terisi? Jalankan ini sebelum mengisi apa pun di dashboard:

```bash
php scripts/contoh.php
```

Isinya 7 event, 3 kartu infak, 6 ayat, dan 6 running text. Skrip ini hanya mau mengisi database yang masih kosong, jadi tidak menimpa data yang sudah ada. **Rekening dan QR-nya bukan asli.** Ganti atau hapus sebelum dipakai di masjid.

Dari TV atau HP, ganti `localhost` dengan IP komputer. Setelah masuk, isi **Setelan › Profil & lokasi** lebih dulu.

### Pasang manual di server masjid

Contoh konfigurasi Nginx. Sesuaikan folder dan versi PHP-nya:

```nginx
server {
    listen 80 default_server;
    root /var/www/jam-masjid/public;
    client_max_body_size 10m;

    location /assets/ { expires 1y; }
    location / { try_files $uri /index.php?$query_string; }
    location = /index.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME $document_root/index.php;
        fastcgi_pass unix:/run/php/php8.3-fpm.sock;
    }
    location ~ /\. { deny all; }
}
```

- `root` harus folder `public/`, supaya database tidak bisa diunduh.
- Baris `/assets/` wajib ada. Tanpa itu, halaman jam tidak tersimpan utuh di browser TV.
- Folder `data/` harus bisa ditulis oleh pengguna PHP, misalnya `www-data`.
- Buat IP server tetap di router.

**Cadangan dan pembaruan:** semua data ada di folder `data/`. Salin folder itu untuk cadangan, dan jangan ditimpa saat memperbarui program.

## Jam terbuka sendiri saat TV menyala

Pengurus cukup memasukkan IP TV di **Setelan › Sambungkan TV**. Setiap kali TV itu dinyalakan, server membuka halaman jam lewat `adb`.

1. Lewati langkah ini kalau memakai pemasangan otomatis. Kalau memasang manual, jalankan sekali di server:

   ```bash
   sudo bash scripts/pasang-tv.sh
   ```

   Skrip ini memasang `adb`, mengunduh browser [TV Bro](https://github.com/truefedex/tv-bro), dan membuat layanan `jam-masjid-tv`.
2. Nyalakan debugging jaringan di TV, lalu kunci IP server dan TV di router.
3. Buka dashboard lewat IP server, tekan **Tambah TV**, dan pilih TV yang ditemukan di jaringan. Lalu tekan **Izinkan** di layar TV.
4. Tunggu sebentar. TV Bro dipasang otomatis di TV, lalu jam terbuka.

Debugging harus tetap menyala di TV, jadi pakai hanya di jaringan yang Anda percaya. Catatan layanan bisa dilihat dengan `journalctl -u jam-masjid-tv -f`.

### Cara lain tanpa layanan

Cara ini tetap membuka jam walau server sedang mati. Salin prompt di halaman yang sama ke AI yang bisa menjalankan perintah di komputer. Untuk mengaturnya sendiri, pasang [Open on wake](https://github.com/Gathin23/cleanyourtv/tree/main/addons/wake-app) di TV, aktifkan debugging, lalu jalankan:

```bash
adb connect IP_TV:5555
adb shell pm list packages | grep -i browser
adb shell "am start-foreground-service -n io.github.luyzfernando08.wakeapp/.WatchService --es app 'PAKET_BROWSER' --es link 'http://IP_SERVER/' --ez test true"
```

Ganti `PAKET_BROWSER` dengan hasil perintah kedua. Matikan lagi debugging setelah selesai.

## Struktur proyek

```text
app/            logika PHP, tampilan dashboard, tema, teks Al-Qur'an
data/           database dan unggahan (dibuat otomatis, tidak ikut ke Git)
docs/gambar/    gambar README
migrations/     perubahan struktur database
public/         satu-satunya folder yang dibuka web server
scripts/        pemasang, akun admin, data contoh, dan layanan pembuka jam di TV
tests/          tes jadwal, teks ayat, dan pembuka TV
```

Menjalankan tes:

```bash
node tests/hisab.test.js
php tests/quran.test.php
php tests/tv.test.php
```

Untuk melihat layar pada waktu tertentu, tambahkan `simulasi` di alamat, misalnya `http://localhost:8000/?simulasi=2026-12-25T11:53:00`.

## Batasan saat ini

- Belum dites berhari-hari di TV dan STB sungguhan, termasuk layanan pembuka jam di TV.
- Tidak mengeluarkan suara adzan.
- Satu server untuk satu masjid, dan semua TV menampilkan hal yang sama.
- Cadangan data masih manual, belum ada tombolnya di dashboard.
- Laporan kas, jadwal petugas, dan daftar TV yang tersambung belum tersedia. Rencananya ada di [PRD.md](PRD.md).

## Open source

Program ini open source. Siapa saja bebas memakai, mengubah, dan membagikannya, untuk masjid mana pun.

## Kredit

- Teks Al-Qur'an: [Tanzil Project](https://tanzil.net), teksnya tidak boleh diubah. Terjemahan: Kementerian Agama RI.
- Data wilayah: [cahyadsn/wilayah](https://github.com/cahyadsn/wilayah), lisensi MIT.
- Font [Plus Jakarta Sans](https://github.com/tokotype/PlusJakartaSans) dan [Amiri](https://github.com/aliftype/amiri). Lisensinya ada di `public/assets/fonts/`.

Nama masjid, event, QR, dan nomor rekening di gambar hanya contoh.

Dibuat oleh [NanangMrk](https://github.com/NanangMrk).
