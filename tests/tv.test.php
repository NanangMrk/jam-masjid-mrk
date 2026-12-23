<?php
define('DATA_DIR', sys_get_temp_dir() . '/tv-test-' . getmypid());
mkdir(DATA_DIR);
register_shutdown_function(function () { @unlink(DATA_DIR . '/tvbro.apk'); rmdir(DATA_DIR); });
require dirname(__DIR__) . '/app/tv_adb.php';

$tv = ['ip' => '10.0.0.9', 'alamat' => 'http://10.0.0.1:8000/', 'minta' => null];
$hidup = true; $layar = 'mWakefulness=Awake'; $browser = 'package:/data/app/base.apk'; $log = [];
$adb = function (array $a) use (&$layar, &$browser, &$log) {
    $p = implode(' ', $a);
    $log[] = $p;
    if (str_contains($p, ' install ')) $browser = 'package:x';
    return match (true) {
        str_contains($p, 'dumpsys') => $layar, str_contains($p, 'pm path') => $browser,
        str_contains($p, 'am start') => 'Starting: Intent { }', default => '',
    };
};
$st = [];
$cek = function (int $kini, string $status, bool $dibuka, string $pesan) use (&$st, &$log, &$tv, &$hidup, $adb) {
    $log = [];
    $st = periksa_tv($tv, $st, $adb, fn() => $hidup, $kini);
    $ada = (bool) preg_grep('/am start/', $log);
    if ($st['status'] !== $status || $ada !== $dibuka) exit("GAGAL: $pesan, dapat $st[status], dibuka " . var_export($ada, true) . "\n");
};
$cek(100, 'nyala', false, 'baru menyala, menunggu dulu');
$cek(108, 'nyala', true, 'dibuka setelah 8 detik');
$cek(113, 'nyala', false, 'tidak dibuka berulang');
$layar = 'mWakefulness=Asleep';
$cek(200, 'tidur', false, 'siaga');
$layar = 'mWakefulness=Awake';
$cek(300, 'nyala', false, 'bangun dari siaga');
$cek(310, 'nyala', true, 'dibuka lagi setelah siaga');
$tv['minta'] = 'buka';
$cek(320, 'nyala', true, 'diminta dari dashboard');
$browser = '';
$cek(330, 'browser', false, 'browser belum ada');
$tv['minta'] = null;
$cek(340, 'browser', false, 'status browser bertahan');
touch(DATA_DIR . '/tvbro.apk'); $tv['minta'] = 'buka';
$cek(350, 'nyala', true, 'browser dipasang otomatis');
if (!preg_grep('/ install /', $log)) exit("GAGAL: browser tidak dipasang\n");
$tv['minta'] = null; $layar = 'error: device unauthorized.';
$cek(400, 'izin', false, 'belum diizinkan');
$layar = 'error: device offline';
$cek(410, 'mati', false, 'sambungan menggantung');
if (!preg_grep('/^disconnect/', $log)) exit("GAGAL: sambungan tidak diputus\n");
$hidup = false;
$cek(420, 'mati', false, 'TV mati');
if ($log) exit("GAGAL: adb dipanggil saat TV mati\n");
echo "tv OK\n";
