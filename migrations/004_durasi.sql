-- Lama tampil layar penuh tiap slide, dalam detik. Ayat 0 = otomatis mengikuti panjang arti.
ALTER TABLE events ADD COLUMN durasi INTEGER NOT NULL DEFAULT 15;
ALTER TABLE donation_cards ADD COLUMN durasi INTEGER NOT NULL DEFAULT 20;
ALTER TABLE ayat ADD COLUMN durasi INTEGER NOT NULL DEFAULT 0;
