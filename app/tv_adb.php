<?php
const BROWSER_TV = 'com.phlox.tvwebbrowser'; // TV Bro
const TV_MENYALA = ['nyala', 'browser', 'gagal'];
const STATUS_TV = [
    'mati' => 'Mati, atau IP dan debugging-nya belum benar', 'tidur' => 'Siaga', 'izin' => 'Tekan Izinkan di layar TV',
    'browser' => 'TV Bro belum terpasang', 'gagal' => 'Menyala, tetapi jam gagal dibuka', 'nyala' => 'Menyala',
];

/** Keadaan semua TV yang ditulis scripts/tv.php; null kalau layanannya tidak berjalan. */
function status_tv(): ?array
{
    $f = DATA_DIR . '/tv-status.json';
    clearstatcache(true, $f);
    // Longgar, karena memasang browser bisa menahan satu putaran sampai 2 menit.
    if (!is_file($f) || filemtime($f) < time() - 180) return null;
    return json_decode(file_get_contents($f), true) ?: [];
}

/**
 * Memeriksa satu TV dan membuka jam kalau TV baru menyala atau diminta dari dashboard.
 * $adb(array $argumen, int $detik): string, $terjangkau(string $ip): bool
 */
function periksa_tv(array $tv, array $lama, callable $adb, callable $terjangkau, int $kini): array
{
    $st = ['status' => 'mati', 'buka_pada' => null, 'dibuka' => $lama['dibuka'] ?? null];
    if (!$terjangkau($tv['ip'])) return $st;

    $alat = $tv['ip'] . ':5555';
    $sh = fn(string $perintah) => $adb(['-s', $alat, 'shell', $perintah], 10);
    $jawab = $adb(['connect', $alat], 10) . $sh('dumpsys power | grep mWakefulness=');
    if (preg_match('/unauthorized|authenticate/i', $jawab)) return ['status' => 'izin'] + $st;
    if (!preg_match('/mWakefulness=(\w+)/', $jawab, $m)) {
        $adb(['disconnect', $alat], 10); // sambungan lama yang menggantung setelah TV mati
        return $st;
    }
    if (!in_array($m[1], ['Awake', 'Dreaming'], true)) return ['status' => 'tidur'] + $st;

    if (in_array($lama['status'] ?? '', TV_MENYALA, true)) {
        $st = ['status' => $lama['status'], 'buka_pada' => $lama['buka_pada'] ?? null] + $st;
    } else {
        $st = ['status' => 'nyala', 'buka_pada' => $kini + 8] + $st; // TV butuh waktu sampai layar utamanya siap
    }
    if ($tv['minta'] === 'pasang') $adb(['-s', $alat, 'install', '-r', DATA_DIR . '/tvbro.apk'], 120);
    if (!$tv['minta'] && ($st['buka_pada'] === null || $kini < $st['buka_pada'])) return $st;

    $st['buka_pada'] = null;
    if (!str_contains($sh('pm path ' . BROWSER_TV), 'package:')) return ['status' => 'browser'] + $st;
    $sh('am force-stop ' . BROWSER_TV);
    $hasil = $sh('am start -a android.intent.action.VIEW -d ' . escapeshellarg($tv['alamat']) . ' -p ' . BROWSER_TV);
    if (!str_contains($hasil, 'Starting') || str_contains($hasil, 'Error')) return ['status' => 'gagal'] + $st;
    return ['status' => 'nyala', 'dibuka' => $kini] + $st;
}
