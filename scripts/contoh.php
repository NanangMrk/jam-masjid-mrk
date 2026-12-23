<?php
// Mengisi database yang masih kosong dengan data contoh. Tidak membuat akun admin.
// Pakai: php scripts/contoh.php
if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__) . '/app/db.php';

foreach (['events', 'donation_cards', 'running_texts', 'ayat', 'settings'] as $tabel) {
    if (q("SELECT 1 FROM $tabel LIMIT 1")->fetch()) {
        fwrite(STDERR, "Dibatalkan: database sudah berisi data, tidak ada yang diubah.\n");
        exit(1);
    }
}

$gambar = function (string $file): string {
    $nama = bin2hex(random_bytes(16)) . '.png';
    if (!copy(__DIR__ . "/contoh/$file", DATA_DIR . "/uploads/$nama")) throw new RuntimeException("Gambar $file gagal disalin.");
    return $nama;
};
// Dihitung dari hari ini, supaya event contoh tidak langsung kedaluwarsa.
$tgl = fn(string $kapan, string $jam) => date('Y-m-d', strtotime($kapan)) . "T$jam";

db()->beginTransaction();

foreach ([
    'name' => 'Masjid Al-Ikhlas', 'address' => 'Kota Jakarta Pusat', 'kota' => '31.71',
    'lat' => -6.1729, 'lng' => 106.8187, 'tz' => 7,
    'features' => ['imsak' => true] + DEFAULTS['features'],
] as $k => $v) q('INSERT INTO settings VALUES (?, ?)', [$k, json_encode($v)]);

foreach ([ // judul, keterangan, waktu, tempat, poster, layar penuh, detik
    ['Jumat Berkah', 'Makan siang gratis untuk jamaah setelah sholat Jumat.', $tgl('next friday', '12:30'), 'Serambi masjid', null, 0, 15],
    ['Kajian Ahad Pagi', 'Tema: Adab Bertetangga dalam Islam. Terbuka untuk umum, tersedia sarapan bersama.', $tgl('next sunday', '06:30'), 'Ruang utama masjid', null, 1, 15],
    ['Pesantren Liburan', 'Belajar tahsin, adab, dan praktik sholat untuk anak usia 7 sampai 15 tahun. Daftar di sekretariat.', $tgl('+8 days', '08:00'), 'Aula masjid', $gambar('pesantren.png'), 1, 15],
    ['Santunan Anak Yatim', 'Mari berbagi kebahagiaan. Donasi bisa diserahkan ke sekretariat masjid.', $tgl('+14 days', '16:00'), 'Halaman masjid', $gambar('santunan.png'), 1, 15],
    ['Tabligh Akbar', 'Bersama penceramah tamu. Terbuka untuk umum, parkir tersedia di halaman.', $tgl('+30 days', '19:30'), 'Ruang utama masjid', $gambar('tabligh.png'), 1, 20],
    ['Pendaftaran TPA', "TPA menerima santri baru. Pendaftaran dibuka setiap hari ba'da Ashar di sekretariat.", null, '', null, 0, 15],
    ['Kebersihan Masjid', 'Mari menjaga kebersihan lingkungan masjid. Matikan keran air setelah digunakan dan buang sampah pada tempatnya.', null, '', null, 0, 15],
] as $e) q('INSERT INTO events (title, body, starts_at, location, poster, is_full, durasi) VALUES (?, ?, ?, ?, ?, ?, ?)', $e);

foreach ([ // judul, QR, detik, rekening
    ['Infak & Donasi', 'qr-infak.png', 20, [['Bank BSI', '000 111 2222', 'Masjid Al-Ikhlas (contoh)'], ['Bank Mandiri', '000 333 4444', 'Masjid Al-Ikhlas (contoh)']]],
    ['Pembangunan Masjid', 'qr-pembangunan.png', 20, [['Bank BRI', '000 555 6666', 'Panitia Pembangunan (contoh)']]],
    ['Santunan Yatim & Dhuafa', 'qr-infak.png', 15, [['Bank Muamalat', '000 777 8888', 'Santunan Al-Ikhlas (contoh)']]],
] as $i => [$judul, $qr, $durasi, $rekening]) {
    q('INSERT INTO donation_cards (title, qr_file, sort, durasi) VALUES (?, ?, ?, ?)', [$judul, $gambar($qr), $i + 1, $durasi]);
    $id = (int) db()->lastInsertId();
    foreach ($rekening as $r) q('INSERT INTO bank_accounts (card_id, bank_name, account_no, account_name) VALUES (?, ?, ?, ?)', [$id, ...$r]);
}

foreach ([
    'Harap matikan atau senyapkan ponsel saat berada di dalam masjid',
    'Rapatkan dan luruskan shaf sebelum sholat dimulai',
    'Parkir kendaraan dengan rapi dan jangan menutup jalan warga',
    'Infak dan sedekah bisa disalurkan lewat QR di layar atau kotak infak masjid',
    'Kajian rutin setiap Ahad pukul 06.30, terbuka untuk umum',
    'Jaga kebersihan tempat wudhu dan hemat air',
] as $i => $teks) q('INSERT INTO running_texts (text, sort) VALUES (?, ?)', [$teks, $i + 1]);

foreach ([[94, 5, 6], [9, 18, 18], [2, 261, 261], [13, 28, 28], [14, 7, 7], [62, 9, 9]] as $a) {
    q('INSERT INTO ayat (surah, dari, sampai) VALUES (?, ?, ?)', $a);
}

q("UPDATE meta SET value = value + 1 WHERE key = 'data_version'");
db()->commit();
echo "Data contoh sudah masuk. Ganti rekening dan QR sebelum dipakai di masjid.\n";
