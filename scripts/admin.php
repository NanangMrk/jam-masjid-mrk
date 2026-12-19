<?php
// Membuat akun admin, atau mengganti password akun yang sudah ada.
// Pakai: php scripts/admin.php <username>
if (PHP_SAPI !== 'cli') exit(1);
require dirname(__DIR__) . '/app/db.php';

$user = trim($argv[1] ?? '');
if ($user === '') exit("Pakai: php scripts/admin.php <username>\n");
$tty = stream_isatty(STDIN);
echo 'Password (minimal 8 karakter): ';
if ($tty) system('stty -echo');
$pass = rtrim((string) fgets(STDIN), "\r\n");
if ($tty) system('stty echo');
echo "\n";
if (strlen($pass) < 8) {
    fwrite(STDERR, "Password terlalu pendek.\n");
    exit(1);
}
q('INSERT INTO admins (username, password_hash) VALUES (?, ?)
   ON CONFLICT (username) DO UPDATE SET password_hash = excluded.password_hash', [$user, password_hash($pass, PASSWORD_DEFAULT)]);
echo "Akun \"$user\" siap dipakai.\n";
