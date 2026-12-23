<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/';
// Konfigurasi Nginx dari pemasang versi awal tidak meneruskan bagian "?..." ke PHP.
if (!$_GET) parse_str((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_QUERY), $_GET);
// Server bawaan PHP (pengembangan): aset statis dilayani langsung.
const TIPE_ASET = ['css' => 'text/css', 'js' => 'text/javascript', 'json' => 'application/json', 'svg' => 'image/svg+xml', 'woff2' => 'font/woff2', 'ttf' => 'font/ttf'];
const SIMPAN_LAMA = 'Cache-Control: public, max-age=31536000';
if (PHP_SAPI === 'cli-server' && preg_match('~^/assets/[\w/-]+\.(\w+)$~', $path, $m) && isset(TIPE_ASET[$m[1]]) && is_file(__DIR__ . $path)) {
    header('Content-Type: ' . TIPE_ASET[$m[1]]);
    header(SIMPAN_LAMA);
    readfile(__DIR__ . $path);
    return;
}

require dirname(__DIR__) . '/app/db.php';

function e($v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES);
}

function asset(string $f): string
{
    return "/assets/$f?v=" . filemtime(__DIR__ . "/assets/$f");
}

/** Berubah kalau kode layar TV berubah, supaya TV tahu kapan simpanannya harus diperbarui. */
function versi_app(): string
{
    return substr(md5(asset('tv.css') . asset('tv.js') . asset('hisab.js') . filemtime(dirname(__DIR__) . '/app/tv.php')), 0, 8);
}

function json(array $data): void
{
    header('Content-Type: application/json');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
}

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Cache-Control: no-store');

if ($path === '/') {
    // Disimpan browser TV supaya jam tetap terbuka walau server belum hidup; tv.js memuat ulang kalau versi_app berubah.
    header(SIMPAN_LAMA);
    require dirname(__DIR__) . '/app/tv.php';
} elseif (rtrim($path, '/') === '/dashboard') {
    require dirname(__DIR__) . '/app/dashboard.php';
} elseif ($path === '/health') {
    json(['ok' => true]);
} elseif ($path === '/api/version') {
    json(['app' => versi_app(), 'version' => data_version(), 'now' => (int) (microtime(true) * 1000)]);
} elseif ($path === '/api/display') {
    // Versi dibaca lebih dulu: kalau data berubah di tengah jalan, TV akan mengambil ulang.
    $versi = data_version();
    $s = settings();
    $latar = isset(THEMES[$s['theme']]) ? $s['theme'] : DEFAULTS['theme'];
    json(['version' => $versi, 'settings' => $s, 'tema' => tema($s) + ['latar' => asset("latar/$latar.svg")], 'cards' => cards(true), 'events' => events(true), 'ayat' => ayat(true),
        'texts' => array_column(running_texts(true), 'text')]);
} elseif ($path === '/api/ayat') {
    try {
        json(ambil_ayat((int) ($_GET['surah'] ?? 0), (int) ($_GET['dari'] ?? 0), (int) ($_GET['sampai'] ?? 0)));
    } catch (DomainException $e) {
        json(['salah' => $e->getMessage()]);
    }
} elseif (preg_match('~^/uploads/([a-f0-9]{32}\.(png|jpg|webp))$~', $path, $m) && is_file(DATA_DIR . "/uploads/$m[1]")) {
    header('Content-Type: image/' . ($m[2] === 'jpg' ? 'jpeg' : $m[2]));
    header(SIMPAN_LAMA);
    readfile(DATA_DIR . "/uploads/$m[1]");
} else {
    http_response_code(404);
    echo 'Tidak ditemukan';
}
