-- TV yang dibukakan halaman jam oleh scripts/tv.php. Tidak ikut /api/display, supaya alamat TV tidak terbuka untuk umum.
CREATE TABLE tv (
  id INTEGER PRIMARY KEY,
  nama TEXT NOT NULL,
  ip TEXT NOT NULL UNIQUE,
  alamat TEXT NOT NULL, -- alamat layar jam yang dibuka di TV
  is_active INTEGER NOT NULL DEFAULT 1,
  minta TEXT -- perintah dari dashboard: 'buka' atau 'pasang'
);
