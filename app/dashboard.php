<?php
require __DIR__ . '/tv_adb.php';
const PRAYERS = ['subuh' => 'Subuh', 'dzuhur' => 'Dzuhur', 'ashar' => 'Ashar', 'maghrib' => 'Maghrib', 'isya' => 'Isya'];
const FEATURES = [
    'phases' => 'Masuk waktu, iqomah, dan khutbah Jumat', 'jumat' => 'Mode Jumat', 'infak' => 'Kartu infak di samping jam', 'infak_penuh' => 'Infak layar penuh', 'event' => 'Event', 'ayat' => "Ayat Al-Qur'an",
    'running' => 'Running text', 'syuruq' => 'Waktu Syuruq', 'imsak' => 'Waktu Imsak',
];
const PAGES = ['beranda' => 'Beranda', 'jadwal' => 'Jadwal', 'event' => 'Event', 'ayat' => 'Ayat', 'infak' => 'Infak', 'teks' => 'Teks', 'atur' => 'Setelan'];
const BAGIAN = [ // kategori di halaman Setelan => [nama, keterangan]
    'masjid' => ['Profil & lokasi', 'Nama, alamat, kota'], 'tampilan' => ['Tampilan', 'Tema, warna, foto latar'],
    'jam' => ['Jam', 'Format, ukuran, detik'], 'durasi' => ['Durasi', 'Slide, adzan, iqomah'],
    'layar' => ['Isi layar', 'Yang muncul di TV'], 'tv' => ['Sambungkan TV', 'Jam terbuka otomatis'],
    'akun' => ['Akun', 'Password dan keluar'],
];
const DURASI = [ // [label, minimal, maksimal] dalam detik
    'jam' => ['Layar jam', 10, 600],
    'infak' => ['Ganti kartu infak tiap (detik)', 5, 120], 'kabar' => ['Ganti kabar event tiap (detik)', 5, 120],
];
const IMAGE_TYPES = [IMAGETYPE_PNG => 'png', IMAGETYPE_JPEG => 'jpg', IMAGETYPE_WEBP => 'webp'];

session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Strict', 'use_strict_mode' => true]);
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));

function str_in(string $key, int $max = 200): string
{
    $v = $_POST[$key] ?? '';
    return is_string($v) ? mb_substr(trim($v), 0, $max) : '';
}

function halaman($v): string
{
    return is_string($v) && isset(PAGES[$v]) ? $v : 'beranda';
}

/** IP komputer server di jaringan masjid; null kalau tidak tersambung jaringan. */
function ip_server(): ?string
{
    // UDP connect tidak mengirim apa pun, hanya memilih alamat IP jaringan yang dipakai.
    $s = @stream_socket_client('udp://192.0.2.1:9');
    return $s ? explode(':', stream_socket_get_name($s, false))[0] : null;
}

/** Alamat layar TV di jaringan masjid, juga saat dashboard dibuka lewat localhost di komputer servernya. */
function alamat_tv(): string
{
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    // Nginx di beberapa sistem mengirim nama server tanpa port, padahal tanpa port TV membuka situs lain di port 80.
    $port = (int) ($_SERVER['SERVER_PORT'] ?? 80);
    if ($port !== 80 && !preg_match('/:\d+$/', $host)) $host .= ":$port";
    if (preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/', $host, $m)) {
        $host = (ip_server() ?? $m[1]) . ($m[2] ?? '');
    }
    return "http://$host/";
}

function bagian($v): ?string
{
    return is_string($v) && isset(BAGIAN[$v]) ? $v : null;
}

function clamp($v, float $min, float $max): float
{
    return max($min, min($max, is_numeric($v) ? (float) $v : 0));
}

/** Lama tampil satu slide. Ayat boleh kosong, artinya otomatis (0). */
function lama_slide($v, bool $ayat = false): int
{
    return $ayat && !(is_numeric($v) && $v > 0) ? 0 : (int) clamp($v, 5, 600);
}

function login(): string
{
    $ip = $_SERVER['REMOTE_ADDR'];
    q('DELETE FROM login_fails WHERE at < ?', [time() - 300]);
    if (q('SELECT COUNT(*) FROM login_fails WHERE ip = ?', [$ip])->fetchColumn() >= 5) {
        return 'Terlalu banyak percobaan. Coba lagi 5 menit lagi.';
    }
    $admin = q('SELECT * FROM admins WHERE username = ?', [str_in('username')])->fetch();
    if (!$admin || !password_verify((string) ($_POST['password'] ?? ''), $admin['password_hash'])) {
        q('INSERT INTO login_fails VALUES (?, ?)', [$ip, time()]);
        return 'Username atau password salah.';
    }
    q('DELETE FROM login_fails WHERE ip = ?', [$ip]);
    session_regenerate_id(true);
    $_SESSION['admin'] = $admin['username'];
    return '';
}

/** Isian per waktu sholat; $batas: kolom => [minimal, maksimal]. Kolom lain dan yang tidak dikirim tetap. */
function isi_sholat(array $batas): array
{
    $prayers = settings()['prayers'];
    foreach (PRAYERS as $k => $_) {
        foreach ($batas as $kolom => [$min, $max]) {
            $prayers[$k][$kolom] = (int) clamp($_POST['prayers'][$k][$kolom] ?? $prayers[$k][$kolom], $min, $max);
        }
    }
    return $prayers;
}

/**
 * Tiap halaman hanya menyimpan bagiannya sendiri, jadi pengaturan halaman lain tidak tersentuh.
 * Mengembalikan nama foto latar lama yang boleh dihapus.
 */
function save_settings(string $bagian, ?string $gambar): ?string
{
    $int = fn($k, $min, $max) => (int) clamp($_POST[$k] ?? DEFAULTS[$k], $min, $max);
    $s = [];
    $lama = null;
    if ($bagian === 'masjid') {
        $s = [
            'name' => str_in('name', 80) ?: DEFAULTS['name'],
            'address' => str_in('address', 120),
            'lat' => clamp($_POST['lat'] ?? 0, -12, 8),
            'lng' => clamp($_POST['lng'] ?? 0, 94, 142),
            'tz' => $int('tz', 7, 9),
            'dataran' => $int('dataran', 0, 2),
            'kota' => preg_match('/^\d\d\.\d\d$/', str_in('kota')) ? str_in('kota') : null,
        ];
    } elseif ($bagian === 'tampilan') {
        $s = [
            'theme' => isset(THEMES[str_in('theme')]) ? str_in('theme') : DEFAULTS['theme'],
            'accent' => isset($_POST['accent_on']) && preg_match('/^#[0-9a-f]{6}$/i', str_in('accent')) ? str_in('accent') : DEFAULTS['accent'],
            'bg_dim' => $int('bg_dim', 0, 90),
        ];
        $lama = settings()['background'];
        $s['background'] = pilih_gambar($gambar, $lama);
        if ($s['background'] === $lama) $lama = null;
    } elseif ($bagian === 'jam') {
        $ukuran = str_in('ukuran');
        $s['jam'] = [
            'format' => str_in('format') === '12' ? 12 : 24,
            'ukuran' => in_array($ukuran, ['kecil', 'sedang', 'besar'], true) ? $ukuran : 'sedang',
            'tebal' => in_array(str_in('tebal'), ['300', '600'], true) ? (int) str_in('tebal') : 800,
            'detik' => isset($_POST['detik']),
            'kedip' => isset($_POST['kedip']),
        ];
        $s['features'] = ['hijri' => isset($_POST['features']['hijri'])] + settings()['features'];
        $s['hijri_adj'] = $int('hijri_adj', -3, 3);
    } elseif ($bagian === 'durasi') {
        foreach (DURASI as $k => [, $min, $max]) $s['durasi'][$k] = (int) clamp($_POST['durasi'][$k] ?? DEFAULTS['durasi'][$k], $min, $max);
        foreach (['events', 'donation_cards', 'ayat'] as $tabel) {
            foreach ((array) ($_POST['slide'][$tabel] ?? []) as $id => $v) {
                q("UPDATE $tabel SET durasi = ? WHERE id = ?", [lama_slide($v, $tabel === 'ayat'), (int) $id]);
            }
        }
        $s['running_speed'] = $int('running_speed', 3, 20);
        $s['jumat_min'] = $int('jumat_min', 5, 120);
        $s['prayers'] = isi_sholat(['adzan' => [1, 15], 'iqomah' => [0, 60]]);
    } elseif ($bagian === 'layar') {
        $s['features'] = settings()['features'];
        foreach (FEATURES as $k => $_) $s['features'][$k] = isset($_POST['features'][$k]);
    } else {
        $s = [
            'ihtiyat' => $int('ihtiyat', 0, 10),
            'syuruq_adj' => $int('syuruq_adj', -30, 30),
            'prayers' => isi_sholat(['adj' => [-30, 30]]),
        ];
    }
    foreach ($s as $k => $v) q('REPLACE INTO settings VALUES (?, ?)', [$k, json_encode($v)]);
    return $lama;
}

/** Menyimpan gambar yang diunggah (QR, poster, atau latar); null kalau tidak ada file. */
function save_image(): ?string
{
    $f = $_FILES['gambar'] ?? null;
    if (!$f || $f['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($f['error'] !== UPLOAD_ERR_OK) throw new DomainException('Gambar gagal diunggah. Ukurannya mungkin terlalu besar (batas server: ' . ini_get('upload_max_filesize') . ').');
    $ext = IMAGE_TYPES[getimagesize($f['tmp_name'])[2] ?? 0] ?? null;
    if (!$ext) throw new DomainException('File harus berupa gambar PNG, JPG, atau WebP.');
    $name = bin2hex(random_bytes(16)) . ".$ext";
    if (!move_uploaded_file($f['tmp_name'], DATA_DIR . "/uploads/$name")) throw new DomainException('Gambar tidak bisa disimpan di server.');
    return $name;
}

/** Gambar baru kalau ada, kosong kalau diminta hapus, selain itu tetap yang lama. */
function pilih_gambar(?string $baru, ?string $lama): ?string
{
    return $baru ?? (isset($_POST['hapus_gambar']) ? null : $lama);
}

/** Mengembalikan nama file QR lama yang boleh dihapus setelah transaksi selesai. */
function save_card(?string $qr): ?string
{
    $title = str_in('title', 60);
    if ($title === '') throw new DomainException('Judul kartu wajib diisi.');
    $id = (int) ($_POST['id'] ?? 0);
    $old = $id ? q('SELECT qr_file FROM donation_cards WHERE id = ?', [$id])->fetch() : null;
    if ($id && !$old) throw new DomainException('Kartu sudah dihapus.');
    $oldFile = $old['qr_file'] ?? null;
    $file = pilih_gambar($qr, $oldFile);
    $row = [$title, $file, (int) ($_POST['sort'] ?? 0), (int) isset($_POST['is_active']), lama_slide($_POST['durasi'] ?? 20)];
    if ($id) {
        q('UPDATE donation_cards SET title = ?, qr_file = ?, sort = ?, is_active = ?, durasi = ? WHERE id = ?', [...$row, $id]);
        q('DELETE FROM bank_accounts WHERE card_id = ?', [$id]);
    } else {
        q('INSERT INTO donation_cards (title, qr_file, sort, is_active, durasi) VALUES (?, ?, ?, ?, ?)', $row);
        $id = (int) db()->lastInsertId();
    }
    foreach ((array) ($_POST['accounts'] ?? []) as $a) {
        $a = array_map(fn($k) => mb_substr(trim((string) ($a[$k] ?? '')), 0, 60), ['bank_name', 'account_no', 'account_name']);
        if ($a[1] !== '') q('INSERT INTO bank_accounts (card_id, bank_name, account_no, account_name) VALUES (?, ?, ?, ?)', [$id, ...$a]);
    }
    return $file === $oldFile ? null : $oldFile;
}

/** Mengembalikan nama poster lama yang boleh dihapus. */
function save_event(?string $gambar): ?string
{
    $title = str_in('title', 100);
    if ($title === '') throw new DomainException('Nama event wajib diisi.');
    $waktu = str_in('starts_at');
    if ($waktu !== '' && (DateTime::createFromFormat('Y-m-d\TH:i', $waktu) ?: null)?->format('Y-m-d\TH:i') !== $waktu) {
        throw new DomainException('Tanggal event tidak valid.');
    }
    $id = (int) ($_POST['id'] ?? 0);
    $old = $id ? q('SELECT poster FROM events WHERE id = ?', [$id])->fetch() : null;
    if ($id && !$old) throw new DomainException('Event sudah dihapus.');
    $lama = $old['poster'] ?? null;
    $poster = pilih_gambar($gambar, $lama);
    $row = [$title, str_in('body', 400), $waktu ?: null, str_in('location', 100), $poster,
        (int) isset($_POST['is_full']), (int) isset($_POST['is_active']), lama_slide($_POST['durasi'] ?? 15)];
    $id ? q('UPDATE events SET title = ?, body = ?, starts_at = ?, location = ?, poster = ?, is_full = ?, is_active = ?, durasi = ? WHERE id = ?', [...$row, $id])
        : q('INSERT INTO events (title, body, starts_at, location, poster, is_full, is_active, durasi) VALUES (?, ?, ?, ?, ?, ?, ?, ?)', $row);
    return $poster === $lama ? null : $lama;
}

function save_password(): void
{
    $hash = q('SELECT password_hash FROM admins WHERE username = ?', [$_SESSION['admin']])->fetchColumn();
    $baru = (string) ($_POST['baru'] ?? '');
    if (!$hash || !password_verify((string) ($_POST['lama'] ?? ''), $hash)) throw new DomainException('password sekarang salah.');
    if (strlen($baru) < 8) throw new DomainException('password baru minimal 8 karakter.');
    if ($baru !== ($_POST['ulang'] ?? '')) throw new DomainException('ulangan password baru tidak sama.');
    q('UPDATE admins SET password_hash = ? WHERE username = ?', [password_hash($baru, PASSWORD_DEFAULT), $_SESSION['admin']]);
}

function save_text(): void
{
    $text = preg_replace('/\s+/u', ' ', str_in('text', 500)); // satu baris di TV
    if ($text === '') throw new DomainException('Teks wajib diisi.');
    $row = [$text, (int) ($_POST['sort'] ?? 0), (int) isset($_POST['is_active'])];
    $id = (int) ($_POST['id'] ?? 0);
    $id ? q('UPDATE running_texts SET text = ?, sort = ?, is_active = ? WHERE id = ?', [...$row, $id])
        : q('INSERT INTO running_texts (text, sort, is_active) VALUES (?, ?, ?)', $row);
}

function save_ayat(): void
{
    $row = [(int) ($_POST['surah'] ?? 0), (int) ($_POST['dari'] ?? 0), (int) ($_POST['sampai'] ?? 0)];
    ambil_ayat(...$row); // sekaligus memeriksa rentangnya
    array_push($row, (int) isset($_POST['is_active']), lama_slide($_POST['durasi'] ?? 0, true));
    $id = (int) ($_POST['id'] ?? 0);
    $id ? q('UPDATE ayat SET surah = ?, dari = ?, sampai = ?, is_active = ?, durasi = ? WHERE id = ?', [...$row, $id])
        : q('INSERT INTO ayat (surah, dari, sampai, is_active, durasi) VALUES (?, ?, ?, ?, ?)', $row);
}

function save_tv(): void
{
    $ip = str_in('ip');
    if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) throw new DomainException('IP TV tidak valid. Contoh yang benar: 192.168.1.50');
    // Alamat ini dijalankan di TV, jadi bentuknya dibatasi.
    $alamat = alamat_tv();
    if (!preg_match('~^http://[\w.-]+(:\d+)?/$~D', $alamat)) throw new DomainException('buka dashboard lewat alamat IP server, lalu coba lagi.');
    $id = (int) ($_POST['id'] ?? 0);
    if (q('SELECT 1 FROM tv WHERE ip = ? AND id <> ?', [$ip, $id])->fetch()) throw new DomainException('IP itu sudah dipakai TV lain di daftar.');
    $row = [str_in('nama', 60) ?: "TV $ip", $ip, (int) isset($_POST['is_active']), $alamat];
    $id ? q('UPDATE tv SET nama = ?, ip = ?, is_active = ?, alamat = ? WHERE id = ?', [...$row, $id])
        : q('INSERT INTO tv (nama, ip, is_active, alamat) VALUES (?, ?, ?, ?)', $row);
}

function handle(string $action): void
{
    $gambar = in_array($action, ['card_save', 'event_save', 'tampilan'], true) ? save_image() : null;
    $trash = null;
    db()->beginTransaction();
    try {
        $id = (int) ($_POST['id'] ?? 0);
        switch ($action) {
            case 'masjid': case 'tampilan': case 'jam': case 'durasi': case 'layar': case 'jadwal': $trash = save_settings($action, $gambar); break;
            case 'card_save': $trash = save_card($gambar); break;
            case 'event_save': $trash = save_event($gambar); break;
            case 'event_delete':
                $trash = q('SELECT poster FROM events WHERE id = ?', [$id])->fetchColumn() ?: null;
                q('DELETE FROM events WHERE id = ?', [$id]);
                break;
            case 'card_delete':
                $trash = q('SELECT qr_file FROM donation_cards WHERE id = ?', [$id])->fetchColumn() ?: null;
                q('DELETE FROM donation_cards WHERE id = ?', [$id]);
                break;
            case 'ayat_save': save_ayat(); break;
            case 'ayat_delete': q('DELETE FROM ayat WHERE id = ?', [$id]); break;
            case 'tv_save': save_tv(); break;
            case 'tv_delete': q('DELETE FROM tv WHERE id = ?', [$id]); break;
            case 'tv_buka': q("UPDATE tv SET minta = 'buka' WHERE id = ?", [$id]); break;
            case 'password': save_password(); break;
            case 'text_save': save_text(); break;
            case 'text_delete': q('DELETE FROM running_texts WHERE id = ?', [$id]); break;
            default: throw new DomainException('Perintah tidak dikenal.');
        }
        q("UPDATE meta SET value = value + 1 WHERE key = 'data_version'");
        db()->commit();
    } catch (Throwable $e) {
        db()->rollBack();
        if ($gambar) unlink(DATA_DIR . "/uploads/$gambar");
        throw $e;
    }
    if ($trash) @unlink(DATA_DIR . "/uploads/$trash");
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = str_in('action');
    $ok = false;
    if (!hash_equals($_SESSION['csrf'], str_in('csrf'))) {
        $msg = 'Belum tersimpan: sesi berakhir atau file terlalu besar. Coba lagi.';
    } elseif ($action === 'login') {
        $msg = login();
    } elseif (empty($_SESSION['admin'])) {
        $msg = 'Silakan masuk dulu.';
    } elseif ($action === 'logout') {
        $_SESSION = [];
        session_regenerate_id(true);
        $msg = '';
    } else {
        try {
            handle($action);
            [$ok, $msg] = [true, match ($action) {
                'password' => 'Password sudah diganti.', 'tv_save', 'tv_delete' => 'Daftar TV tersimpan.', 'tv_buka' => 'Perintah dikirim ke TV.',
                default => 'Tersimpan. TV ikut berubah sebentar lagi.',
            }];
        } catch (DomainException $e) {
            $msg = 'Belum tersimpan: ' . $e->getMessage();
        }
    }
    $_SESSION['flash'] = [$ok, $msg];
    header('Location: /dashboard?hal=' . halaman($_POST['hal'] ?? '') . (($b = bagian($_POST['bagian'] ?? null)) ? "&bagian=$b" : ''), true, 303);
    exit;
}

if (isset($_GET['pindai']) && !empty($_SESSION['admin'])) {
    session_write_close(); // pemindaian beberapa detik, halaman lain jangan ikut menunggu
    json(pindai_tv(ip_server()));
    exit;
}

[$flashOk, $flash] = $_SESSION['flash'] ?? [true, ''];
unset($_SESSION['flash']);
require __DIR__ . '/dashboard_view.php';
