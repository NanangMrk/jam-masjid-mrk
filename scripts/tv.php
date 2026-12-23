<?php
// Layanan yang membuka halaman jam di TV setiap kali TV dinyalakan. Daftar TV diatur di Setelan > Sambungkan TV.
// Dipasang dengan: sudo bash scripts/pasang-tv.sh
if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__) . '/app/db.php';
require dirname(__DIR__) . '/app/tv_adb.php';

$adb = function (array $argumen, int $detik): string {
    $keluar = tmpfile();
    $p = proc_open([getenv('ADB') ?: 'adb', ...$argumen], [['file', '/dev/null', 'r'], $keluar, $keluar], $_);
    if (!$p) return '';
    $batas = microtime(true) + $detik;
    while (proc_get_status($p)['running']) {
        if (microtime(true) > $batas) {
            proc_terminate($p, 9);
            break;
        }
        usleep(50_000);
    }
    proc_close($p);
    rewind($keluar);
    return stream_get_contents($keluar);
};
// adb bisa menunggu lama kalau TV mati, jadi port-nya dicoba dulu.
$terjangkau = function (string $ip): bool {
    $s = @fsockopen($ip, 5555, $_, $__, 1);
    return $s && fclose($s);
};

$file = DATA_DIR . '/tv-status.json';
$versi = fn() => filemtime(__FILE__) . filemtime(dirname(__DIR__) . '/app/tv_adb.php');
$awal = $versi();
// Kalau layanan hanya dimulai ulang sebentar, TV yang sudah menyala tidak dibuka lagi.
$status = status_tv() ?? [];
// Setelah STB mati, catatan lama tidak berlaku: TV mungkin ikut mati dan menyala lebih dulu. Folder ini kosong setiap STB baru menyala.
$tanda = getenv('RUNTIME_DIRECTORY');
if ($tanda && !is_file("$tanda/berjalan")) {
    $status = [];
    touch("$tanda/berjalan");
}

while (true) {
    $baru = [];
    foreach (q('SELECT * FROM tv WHERE is_active')->fetchAll() as $tv) {
        $id = $tv['id'];
        if ($tv['minta']) q('UPDATE tv SET minta = NULL WHERE id = ?', [$id]);
        $lama = ($status[$id]['ip'] ?? null) === $tv['ip'] ? $status[$id] : [];
        $baru[$id] = periksa_tv($tv, $lama, $adb, $terjangkau, time()) + ['ip' => $tv['ip']];
        if ($baru[$id]['status'] !== ($lama['status'] ?? null)) echo "$tv[nama] ($tv[ip]): ", STATUS_TV[$baru[$id]['status']], "\n";
        if ($baru[$id]['dibuka'] !== ($lama['dibuka'] ?? null)) echo "$tv[nama] ($tv[ip]): jam dibuka\n";
    }
    $status = $baru;
    file_put_contents("$file.baru", json_encode($status, JSON_FORCE_OBJECT));
    rename("$file.baru", $file);
    sleep(5);
    clearstatcache();
    if ($versi() !== $awal) exit; // program diperbarui, systemd menjalankannya lagi
}
