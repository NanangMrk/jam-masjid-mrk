#!/usr/bin/env bash
# Memasang Jam Masjid TV lengkap di Debian, Ubuntu, atau Armbian. Jalankan lagi untuk memperbarui; data masjid tidak dihapus.
# Pakai: sudo bash -c "$(curl -fsSL https://raw.githubusercontent.com/NanangMrk/jam-masjid-mrk/main/scripts/pasang.sh)"
# Pilihan: FOLDER=/lokasi/program kalau pemasangan lama tidak ditemukan sendiri.
set -euo pipefail
REPO=${REPO:-https://github.com/NanangMrk/jam-masjid-mrk.git}
export DEBIAN_FRONTEND=noninteractive

langkah() { printf '\n== %s\n' "$1"; }
gagal() { printf '\nGAGAL: %s\n' "$1" >&2; exit 1; }
trap 'printf "\nBerhenti di baris %s. Perbaiki pesan di atas, lalu jalankan lagi.\n" "$LINENO" >&2' ERR

[ "$(id -u)" = 0 ] || gagal "jalankan dengan sudo."
command -v apt-get >/dev/null && command -v systemctl >/dev/null || gagal "butuh Debian, Ubuntu, atau Armbian dengan systemd."

# Pemasangan lama dicari dari konfigurasi Nginx, supaya folder dan alamatnya tetap dipakai.
app=${FOLDER:-}
# Tanpa folder log ini, Nginx tidak menyala dan "nginx -T" di bawah tidak bisa membaca konfigurasinya.
! command -v nginx >/dev/null || mkdir -p /var/log/nginx
if [ -z "$app" ] && command -v nginx >/dev/null; then
    while read -r root; do
        if [ -f "$root/../app/tv.php" ]; then app=$(cd "$root/.." && pwd); break; fi
    done < <(nginx -T 2>/dev/null | sed -nE 's/^[[:space:]]*root[[:space:]]+"?([^";]+)"?;.*/\1/p')
fi
if [ -n "$app" ]; then
    [ -f "$app/app/tv.php" ] || gagal "$app bukan folder Jam Masjid."
    baru=
else
    app=/var/www/jam-masjid
    baru=1
    [ ! -e "$app" ] || [ -d "$app/.git" ] || gagal "$app sudah ada tetapi belum dikenali. Pindahkan dulu folder itu."
fi

langkah "Memasang paket yang dibutuhkan"
# Sistem yang baru menyala sering memperbarui paket sendiri, jadi apt ditunggu sampai bebas.
apt_pasang() { apt-get -o DPkg::Lock::Timeout=600 install -y "$@"; }
for i in $(seq 40); do
    apt-get update && break
    [ "$i" -lt 40 ] || gagal "daftar paket tidak bisa diambil. Periksa internet, lalu jalankan lagi."
    echo "apt sedang dipakai atau internet belum siap, dicoba lagi dalam 15 detik..."
    sleep 15
done
if [ "$baru" ]; then
    versi=$(apt-cache policy php-fpm | sed -nE 's/.*Candidate: ([0-9]+:)?([0-9]+\.[0-9]+).*/\2/p')
    [ -n "$versi" ] && dpkg --compare-versions "$versi" ge 8.1 || gagal "sistem ini hanya punya PHP ${versi:-?}, padahal butuh 8.1. Pakai Debian 12 atau Ubuntu 22.04 ke atas."
    apt_pasang ca-certificates curl git iproute2 adb nginx php-fpm php-cli php-sqlite3 php-mbstring
else
    apt_pasang ca-certificates curl git adb
    for m in pdo_sqlite mbstring; do
        php -r 'exit((int) !extension_loaded($argv[1]));' "$m" 2>/dev/null || apt_pasang php-cli php-sqlite3 php-mbstring
    done
fi

langkah "Mengambil program ke $app"
if [ -d "$app/.git" ]; then
    # Dijalankan sebagai pemilik folder, karena git menolak folder milik pengguna lain.
    runuser -u "$(stat -c %U "$app/.git")" -- env HOME=/tmp git -C "$app" pull --ff-only
elif [ "$baru" ]; then
    git clone --depth 1 "$REPO" "$app"
else
    cadangan="$app.cadangan-$(date +%Y%m%d-%H%M%S)"
    cp -a "$app" "$cadangan"
    echo "Program lama disalin ke $cadangan"
    sementara=$(mktemp -d)
    git clone --depth 1 "$REPO" "$sementara/program"
    # data/ tidak ada di GitHub, jadi data masjid tidak tertimpa.
    chown -R --reference="$app" "$sementara/program"
    cp -a "$sementara/program/." "$app/"
    rm -rf "$sementara"
fi
[ -d "$app/data" ] || install -d -o www-data -g www-data -m 750 "$app/data"
pemilik=$(stat -c %U "$app/data")
sebagai() { runuser -u "$pemilik" -- "$@"; }
sebagai php -r 'require $argv[1]; db();' "$app/app/db.php"

if [ "$baru" ] && [ ! -f /etc/nginx/conf.d/jam-masjid.conf ]; then
    langkah "Mengatur Nginx"
    port=8000
    while [ -n "$(ss -ltnH "sport = :$port")" ]; do port=$((port + 1)); done
    fpm=php$(php -r 'echo PHP_MAJOR_VERSION . "." . PHP_MINOR_VERSION;')-fpm
    systemctl enable --now "$fpm" nginx
    cat > /etc/nginx/conf.d/jam-masjid.conf <<EOF
server {
    listen $port default_server;
    root $app/public;
    client_max_body_size 10m;

    location /assets/ { expires 1y; }
    location / { try_files \$uri /index.php?\$query_string; }
    location = /index.php {
        include fastcgi_params;
        fastcgi_param SCRIPT_FILENAME \$document_root/index.php;
        fastcgi_pass unix:/run/php/$fpm.sock;
    }
    location ~ /\\. { deny all; }
}
EOF
    nginx -t || { rm /etc/nginx/conf.d/jam-masjid.conf; gagal "konfigurasi Nginx ditolak."; }
    systemctl reload nginx
fi

langkah "Mengisi data contoh"
# Hanya mengisi database yang belum pernah dipakai; selain itu dilewati skripnya sendiri.
sebagai php "$app/scripts/contoh.php" && contoh=1 || true

if [ "$(sebagai php -r 'require $argv[1]; echo q("SELECT COUNT(*) FROM admins")->fetchColumn();' "$app/app/db.php")" = 0 ]; then
    langkah "Membuat akun admin"
    { : </dev/tty; } 2>/dev/null || gagal "jalankan dari terminal, supaya username dan password bisa diisi."
    until read -rp "Username: " nama </dev/tty && sebagai php "$app/scripts/admin.php" "$nama" </dev/tty; do echo "Coba lagi."; done
fi

langkah "Memasang pembuka jam di TV"
bash "$app/scripts/pasang-tv.sh"

langkah "Mengatur nyala otomatis"
# Armbian menyimpan log di RAM. Kalau listrik dicabut, /var/log/nginx bisa hilang dan Nginx menolak menyala.
mkdir -p /etc/systemd/system/nginx.service.d
cat > /etc/systemd/system/nginx.service.d/jam-masjid.conf <<EOF
[Service]
LogsDirectory=nginx
Restart=on-failure
RestartSec=5
EOF
systemctl daemon-reload
fpm=$(systemctl list-units --all --plain --no-legend --state=active,failed 'php*-fpm.service' | awk '{print $1}')
systemctl enable nginx jam-masjid-tv $fpm
# Yang sedang mati dinyalakan juga, misalnya setelah listrik STB dicabut.
for u in nginx $fpm; do
    systemctl is-active --quiet "$u" && continue
    systemctl reset-failed "$u" 2>/dev/null || true
    systemctl start "$u" || { journalctl -u "$u" -n 15 --no-pager; gagal "$u tidak bisa menyala. Penyebabnya ada di pesan di atas."; }
done

port=$(nginx -T 2>/dev/null | awk -v r="$app/public" '/^[[:space:]]*server[[:space:]]*\{/ {p=""} /^[[:space:]]*listen/ && !p {p=$2; gsub(/;|.*:/, "", p)} /^[[:space:]]*root/ {gsub(/[";]|\/+;?$/, "", $2); if ($2 == r) {print p; exit}}')
[ -n "$port" ] || gagal "program terpasang, tetapi belum ada konfigurasi Nginx untuk $app/public. Contohnya ada di README."
langkah "Memeriksa hasil"
situs="http://127.0.0.1:$port"
periksa() { # nama, alamat, tulisan yang harus ada di jawabannya
    [[ "$(curl -fsS -m 20 "$situs$2")" == *"$3"* ]] || gagal "$1 tidak berjalan ($situs$2). Kirim pesan ini ke pembuat program."
    echo "OK  $1"
}
periksa "Server" /health '"ok":true'
periksa "Layar TV" / '<html'
periksa "Isi layar" /api/display '"settings"'
periksa "Dashboard" /dashboard 'name="csrf"'
# Pernah rusak: Nginx tidak meneruskan "?..." sehingga semua menu dashboard kembali ke Beranda.
periksa "Menu dashboard" '/api/ayat?surah=94&dari=5&sampai=6' 'Asy-Syarh'
ip=$(ip -4 route get 192.0.2.1 2>/dev/null | sed -nE 's/.* src ([0-9.]+).*/\1/p' || true)
[ -n "$ip" ] || ip=$(hostname -I | awk '{print $1}')
alamat="http://$ip"; [ "$port" = 80 ] || alamat="$alamat:$port"
# TV yang alamat jamnya salah atau sudah berubah langsung dibetulkan dan dibukakan lagi.
sebagai php -r 'require $argv[1]; q("UPDATE tv SET alamat = ?, minta = ? WHERE alamat <> ?", [$argv[2], "buka", $argv[2]]);' "$app/app/db.php" "$alamat/"
langkah "Selesai"
echo "Dashboard : $alamat/dashboard"
echo "Layar TV  : $alamat/"
echo "Kunci IP $ip di router, lalu tambahkan TV di Setelan > Sambungkan TV."
[ -z "${contoh:-}" ] || echo "PENTING: event, rekening, dan QR di layar masih contoh. Ganti atau hapus sebelum dipakai di masjid."
[ "$(timedatectl show -p NTPSynchronized --value 2>/dev/null)" != no ] || echo "Perhatian: jam server belum tersinkron dengan internet. Cek dengan: timedatectl"
