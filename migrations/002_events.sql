CREATE TABLE events (
  id INTEGER PRIMARY KEY,
  title TEXT NOT NULL,
  body TEXT NOT NULL DEFAULT '',
  starts_at TEXT, -- waktu masjid, 'YYYY-MM-DDTHH:MM'; NULL = tanpa tanggal (pengumuman)
  location TEXT NOT NULL DEFAULT '',
  poster TEXT,
  is_full INTEGER NOT NULL DEFAULT 1,
  is_active INTEGER NOT NULL DEFAULT 1
);
