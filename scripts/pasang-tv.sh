#!/usr/bin/env bash
# Memasang layanan pembuka jam di TV (Debian/Ubuntu/Armbian). Aman dijalankan ulang.
# Pakai: sudo bash scripts/pasang-tv.sh
set -euo pipefail
[ "$(id -u)" = 0 ] || { echo "Jalankan sebagai root: sudo bash $0"; exit 1; }
app=$(cd "$(dirname "$0")/.." && pwd)
[ -f "$app/data/jam.db" ] || { echo "Buka dashboard sekali dulu, supaya database-nya dibuat."; exit 1; }
php=$(command -v php) || { echo "Perintah php tidak ada. Pasang paket php-cli dan php-sqlite3."; exit 1; }
"$php" -r 'exit((int) !extension_loaded("pdo_sqlite"));' || { echo "Ekstensi pdo_sqlite untuk php-cli belum ada. Pasang paket php-sqlite3."; exit 1; }
# Sama dengan pemilik database, supaya dashboard tetap bisa menulis.
pemilik=$(stat -c %U "$app/data/jam.db")

command -v adb >/dev/null || { apt-get update && apt-get install -y adb; }

apk="$app/data/tvbro.apk"
sha=4e610697825f57b468c5da13a66b9473411d0a39282d2cf4759ca475613de510
if ! echo "$sha  $apk" | sha256sum -c --status 2>/dev/null; then
    url=https://github.com/truefedex/tv-bro/releases/download/v3.2.0/tvbro-3.2.0-generic-geckoExcluded.apk
    if { curl -fL -o "$apk.unduh" "$url" || wget -O "$apk.unduh" "$url"; } && echo "$sha  $apk.unduh" | sha256sum -c --status; then
        mv "$apk.unduh" "$apk"
        chown "$pemilik" "$apk"
    else
        rm -f "$apk.unduh"
        echo "Peringatan: TV Bro gagal diunduh. TV yang belum punya TV Bro belum bisa membuka jam, jalankan skrip ini lagi nanti."
    fi
fi

# Port adb sendiri, supaya tidak bentrok dengan adb yang dijalankan manual di terminal.
cat > /etc/systemd/system/jam-masjid-tv.service <<EOF
[Unit]
Description=Pembuka jam masjid di TV
After=network-online.target
Wants=network-online.target

[Service]
User=$pemilik
StateDirectory=jam-masjid
RuntimeDirectory=jam-masjid
RuntimeDirectoryPreserve=yes
Environment=HOME=/var/lib/jam-masjid ANDROID_ADB_SERVER_PORT=5038
ExecStart="$php" "$app/scripts/tv.php"
Restart=always
RestartSec=5

[Install]
WantedBy=multi-user.target
EOF
systemctl daemon-reload
systemctl enable jam-masjid-tv
systemctl restart jam-masjid-tv
sleep 3
systemctl is-active --quiet jam-masjid-tv || { journalctl -u jam-masjid-tv -n 20 --no-pager; exit 1; }

echo "Selesai. Tambahkan TV di dashboard: Setelan > Sambungkan TV."
lama=$(systemctl list-units --plain --no-legend 'tv-autojam@*' | awk '{print $1}' | xargs)
[ -z "$lama" ] || echo "Skrip lama masih berjalan dan akan membuka jam dua kali. Matikan: systemctl disable --now $lama"
