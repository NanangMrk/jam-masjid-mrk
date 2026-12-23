<?php
const BROWSER_TV = 'com.phlox.tvwebbrowser'; // TV Bro
const TV_MENYALA = ['nyala', 'browser', 'gagal'];
const STATUS_TV = [
    'mati' => 'Mati, atau IP dan debugging-nya belum benar', 'tidur' => 'Siaga', 'izin' => 'Tekan Izinkan di layar TV',
    'browser' => 'TV Bro belum terpasang', 'gagal' => 'Menyala, tetapi jam gagal dibuka', 'nyala' => 'Menyala',
];

/** Alamat "ip:port" yang menjawab. */
function port_terbuka(array $alamat, float $detik): array
{
    $terbuka = [];
    foreach (array_chunk($alamat, 128) as $sebagian) { // batas file terbuka per proses bisa hanya 256
        $s = [];
        foreach ($sebagian as $a) {
            $c = @stream_socket_client("tcp://$a", $_, $__, 0, STREAM_CLIENT_CONNECT | STREAM_CLIENT_ASYNC_CONNECT);
            if ($c) $s[$a] = $c;
        }
        $batas = microtime(true) + $detik;
        while ($s && ($sisa = $batas - microtime(true)) > 0) {
            $r = $x = null;
            $w = $s;
            if (!@stream_select($r, $w, $x, 0, (int) ($sisa * 1e6))) break;
            foreach ($w as $a => $c) {
                if (stream_socket_get_name($c, true)) $terbuka[] = $a; // kosong kalau sambungan ditolak
                unset($s[$a]);
            }
        }
    }
    return $terbuka;
}

/** Android TV di jaringan server: [['ip', 'nama', 'siap'], ...]; siap = debugging jaringan sudah menyala. */
function pindai_tv(?string $ipServer): array
{
    if (!$ipServer) return [];
    // shortcut: hanya 254 alamat yang satu kelompok dengan server, perluas kalau ada masjid dengan jaringan lebih besar.
    $awalan = substr($ipServer, 0, strrpos($ipServer, '.') + 1);
    $alamat = [];
    foreach ([5555, 8008] as $port) for ($i = 1; $i < 255; $i++) if ("$awalan$i" !== $ipServer) $alamat[] = "$awalan$i:$port";
    $terbuka = port_terbuka($alamat, .8);

    $hasil = [];
    foreach ($terbuka as $a) {
        [$ip, $port] = explode(':', $a);
        $hasil[$ip] ??= ['ip' => $ip, 'nama' => 'Android TV', 'siap' => false];
        if ($port === '5555') $hasil[$ip]['siap'] = true;
        else { // Google Cast memberi tahu nama perangkatnya
            $info = @file_get_contents("http://$a/setup/eureka_info?params=name", false, stream_context_create(['http' => ['timeout' => 1]]), 0, 20000);
            $nama = json_decode((string) $info, true)['name'] ?? '';
            if (is_string($nama) && $nama !== '') $hasil[$ip]['nama'] = mb_substr($nama, 0, 60);
        }
    }
    usort($hasil, fn($a, $b) => [$b['siap'], ip2long($a['ip'])] <=> [$a['siap'], ip2long($b['ip'])]);
    return $hasil;
}

/** Label koneksi untuk dashboard: [warna, tulisan] */
function koneksi_tv(?string $status): array
{
    return match ($status) {
        null => ['', 'Belum dicek'],
        'mati' => ['merah', 'Tidak terhubung'],
        'izin' => ['kuning', 'Perlu izin'],
        default => ['hijau', 'Terhubung'],
    };
}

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
    if (!$tv['minta'] && ($st['buka_pada'] === null || $kini < $st['buka_pada'])) return $st;

    $st['buka_pada'] = null;
    $adaBrowser = fn() => str_contains($sh('pm path ' . BROWSER_TV), 'package:');
    $apk = DATA_DIR . '/tvbro.apk'; // diunduh scripts/pasang-tv.sh
    if (!$adaBrowser()) {
        if (is_file($apk)) $adb(['-s', $alat, 'install', $apk], 120);
        if (!$adaBrowser()) return ['status' => 'browser'] + $st;
    }
    $sh('am force-stop ' . BROWSER_TV);
    $hasil = $sh('am start -a android.intent.action.VIEW -d ' . escapeshellarg($tv['alamat']) . ' -p ' . BROWSER_TV);
    if (!str_contains($hasil, 'Starting') || str_contains($hasil, 'Error')) return ['status' => 'gagal'] + $st;
    return ['status' => 'nyala', 'dibuka' => $kini] + $st;
}
