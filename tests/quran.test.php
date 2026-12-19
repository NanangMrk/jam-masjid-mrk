<?php
// Jalankan: php tests/quran.test.php
require dirname(__DIR__) . '/app/quran.php';

function cek(bool $ok, string $pesan): void
{
    if (!$ok) exit("GAGAL: $pesan\n");
}
function ditolak(int ...$a): bool
{
    try { ambil_ayat(...$a); return false; } catch (DomainException) { return true; }
}

// Teks harus utuh: jumlah ayat dan sidik file Tanzil yang asli.
foreach (['quran-uthmani.txt', 'id.indonesian.txt'] as $f) {
    cek(count(teks_quran($f)) === 6236, "$f tidak lengkap");
    foreach (SURAH as $no => [, $jumlah]) cek(isset(teks_quran($f)["$no|$jumlah"]) && !isset(teks_quran($f)["$no|" . ($jumlah + 1)]), "$f surah $no");
}
cek(hash_file('sha256', dirname(__DIR__) . '/app/quran/quran-uthmani.txt') === 'bf4f57b968d03f4131c070b1e285da9be0e0a108a21c910e872801ca273312c8', 'teks Arab berubah dari aslinya');

// Basmalah dipisah di semua surah selain Al-Fatihah dan At-Taubah, tanpa ada teks yang hilang.
$polos = fn($t) => preg_replace('/\p{Mn}/u', '', $t);
foreach (SURAH as $no => $_) {
    if (in_array($no, [1, 9])) continue;
    $b = ambil_ayat($no, 1, 1);
    cek($polos($b['basmalah']) === $polos(teks_quran('quran-uthmani.txt')['1|1']), "basmalah surah $no");
    cek(str_starts_with($b['basmalah'] . ' ' . $b['arab'], teks_quran('quran-uthmani.txt')["$no|1"]), "ayat 1 surah $no terpotong");
}
cek(ambil_ayat(1, 1, 7)['basmalah'] === '' && ambil_ayat(9, 1, 1)['basmalah'] === '', 'basmalah Al-Fatihah/At-Taubah');
cek(ambil_ayat(112, 1, 4)['sumber'] === 'QS. Al-Ikhlas: 1-4', 'sumber');
ambil_ayat(2, 255, 255); // Ayat Kursi harus muat
cek(ditolak(0, 1, 1) && ditolak(115, 1, 1) && ditolak(1, 0, 1) && ditolak(1, 1, 8) && ditolak(2, 5, 4) && ditolak(2, 1, 100) && ditolak(2, 282, 282), 'rentang salah harus ditolak');
echo "quran OK\n";
