<?php
require __DIR__ . '/themes.php';
require __DIR__ . '/quran.php';
define('DATA_DIR', getenv('JAM_DATA') ?: dirname(__DIR__) . '/data');

const DEFAULTS = [
    'name' => 'Nama Masjid', 'address' => '',
    'lat' => -6.2, 'lng' => 106.8167, 'tz' => 7,
    'ihtiyat' => 2, 'syuruq_adj' => 0, 'hijri_adj' => 0, 'jumat_min' => 45,
    'dataran' => 0, 'kota' => null, // kode kabupaten/kota di kota.json
    'theme' => 'pasir', 'accent' => null, // null = ikut tema
    'running_speed' => 8,
    'background' => null, 'bg_dim' => 45,
    'jam' => ['format' => 24, 'ukuran' => 'sedang', 'tebal' => 800, 'detik' => true, 'kedip' => false],
    'durasi' => ['jam' => 60, 'infak' => 15, 'kabar' => 10], // detik; lama tiap slide ada di tabelnya masing-masing
    'features' => ['phases' => true, 'jumat' => true, 'hijri' => true, 'syuruq' => true,
        'imsak' => false, 'infak' => true, 'infak_penuh' => true, 'event' => true, 'ayat' => true, 'running' => true],
    'prayers' => [
        'subuh' => ['adj' => 0, 'adzan' => 3, 'iqomah' => 12],
        'dzuhur' => ['adj' => 0, 'adzan' => 3, 'iqomah' => 10],
        'ashar' => ['adj' => 0, 'adzan' => 3, 'iqomah' => 10],
        'maghrib' => ['adj' => 0, 'adzan' => 3, 'iqomah' => 7],
        'isya' => ['adj' => 0, 'adzan' => 3, 'iqomah' => 10],
    ],
];

function db(): PDO
{
    static $db;
    if ($db) return $db;
    if (!is_dir(DATA_DIR . '/uploads')) mkdir(DATA_DIR . '/uploads', 0770, true);
    $pdo = new PDO('sqlite:' . DATA_DIR . '/jam.db', null, null, [
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_TIMEOUT => 5,
    ]);
    $pdo->exec('PRAGMA foreign_keys = ON');
    migrate($pdo);
    return $db = $pdo;
}

/** Menjalankan migrations/NNN_*.sql yang belum dipakai; nomor terakhir disimpan di PRAGMA user_version. */
function migrate(PDO $pdo): void
{
    $files = glob(dirname(__DIR__) . '/migrations/*.sql');
    $version = fn() => (int) $pdo->query('PRAGMA user_version')->fetchColumn();
    if ($version() >= count($files)) return;

    if ($version() > 0) {
        $backup = DATA_DIR . '/backup-v' . $version() . '-' . date('Ymd-His') . '-' . uniqid() . '.db';
        $pdo->exec('VACUUM INTO ' . $pdo->quote($backup));
    }
    $pdo->exec('BEGIN IMMEDIATE');
    try {
        // Dibaca ulang setelah terkunci: permintaan lain mungkin sudah memigrasi.
        foreach (array_slice($files, $version(), null, true) as $i => $file) {
            $pdo->exec(file_get_contents($file));
            $pdo->exec('PRAGMA user_version = ' . ($i + 1));
        }
        $pdo->exec('COMMIT');
    } catch (Throwable $e) {
        $pdo->exec('ROLLBACK');
        throw $e;
    }
}

function q(string $sql, array $args = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($args);
    return $st;
}

function settings(): array
{
    $rows = q('SELECT key, value FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
    return array_replace_recursive(DEFAULTS, array_map(fn($v) => json_decode($v, true), $rows));
}

function data_version(): int
{
    return (int) q("SELECT value FROM meta WHERE key = 'data_version'")->fetchColumn();
}

function cards(bool $activeOnly): array
{
    $cards = q('SELECT * FROM donation_cards' . ($activeOnly ? ' WHERE is_active' : '') . ' ORDER BY sort, id')->fetchAll();
    foreach ($cards as &$c) {
        $c['accounts'] = q('SELECT bank_name, account_no, account_name FROM bank_accounts WHERE card_id = ? ORDER BY id', [$c['id']])->fetchAll();
    }
    return $cards;
}

function events(bool $activeOnly): array
{
    return q('SELECT * FROM events' . ($activeOnly ? ' WHERE is_active' : '') . ' ORDER BY starts_at IS NULL, starts_at, id')->fetchAll();
}

/** Pilihan ayat beserta teksnya. */
function ayat(bool $activeOnly): array
{
    return array_map(fn($a) => $a + ambil_ayat($a['surah'], $a['dari'], $a['sampai']),
        q('SELECT * FROM ayat' . ($activeOnly ? ' WHERE is_active' : '') . ' ORDER BY id')->fetchAll());
}

function running_texts(bool $activeOnly): array
{
    return q('SELECT * FROM running_texts' . ($activeOnly ? ' WHERE is_active' : '') . ' ORDER BY sort, id')->fetchAll();
}
