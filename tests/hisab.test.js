// Jalankan: node tests/hisab.test.js
const assert = require('assert');
const { jadwal, keadaan, hijriah, MIN } = require('../public/assets/hisab.js');

const p = () => ({ adj: 0, adzan: 3, iqomah: 10 });
const s = {
  lat: -6.2, lng: 106.8167, tz: 7, ihtiyat: 2, syuruq_adj: 0, jumat_min: 45,
  features: { phases: true, jumat: true },
  prayers: { subuh: p(), dzuhur: p(), ashar: p(), maghrib: p(), isya: p() },
};
const m = jam => { const [h, i] = jam.split(':'); return h * 60 + +i; };

// Jadwal Kota Jakarta 21 Des 2026 dari api.myquran.com (data Kemenag); toleransi 1 menit.
const acuan = { subuh: '04:13', dzuhur: '11:54', ashar: '15:20', maghrib: '18:08', isya: '19:24' };
const hari = Date.UTC(2026, 11, 21);
const t = jadwal(hari, s);
for (const n in acuan) assert(Math.abs(t[n] - m(acuan[n])) <= 1, `${n}: ${t[n]} vs ${acuan[n]}`);

assert.strictEqual(hijriah(Date.UTC(2026, 11, 23)), '14 Rajab 1448 H');
assert.strictEqual(hijriah(Date.UTC(2027, 1, 8)), '1 Ramadan 1448 H');
assert.strictEqual(hijriah(Date.UTC(2027, 2, 9)), '1 Syawal 1448 H');

const TINGGI = {"32.73": {"subuh": "04:08", "dzuhur": "11:51", "ashar": "15:17", "maghrib": "18:11", "isya": "19:22", "syuruq": "05:24"}, "94.05": {"subuh": "04:10", "dzuhur": "11:51", "ashar": "15:17", "maghrib": "18:06", "isya": "19:21", "syuruq": "05:29"}};
// Dataran tinggi: Kota Bandung dan Kabupaten Puncak pada tanggal yang sama (data Kemenag)
const KOTA = Object.values(require('../public/assets/kota.json')).flat();
for (const [kode, a] of Object.entries(TINGGI)) {
  const [, , lat, lng, tz, dataran] = KOTA.find(k => k[0] === kode);
  const w = jadwal(hari, { ...s, lat, lng, tz, dataran });
  for (const n in a) assert(Math.abs(w[n] - m(a[n])) <= 1, `${kode} ${n}: ${w[n]} vs ${a[n]}`);
}

// Koreksi per waktu
const s2 = structuredClone(s); s2.prayers.ashar.adj = 3;
assert.equal(jadwal(hari, s2).ashar, t.ashar + 3);

// Fase: Senin
const pada = (h, menit, set = s) => keadaan(h + menit * MIN - 7 * 36e5, set);
const d = t.dzuhur;
assert.equal(pada(hari, d - 0.01).fase, 'normal');
assert.equal(pada(hari, d - 0.01).berikut.nama, 'dzuhur');
assert.equal(pada(hari, d).fase, 'adzan');
assert.equal(pada(hari, d + 3).fase, 'iqomah');
assert.equal(pada(hari, d + 13).fase, 'normal');
assert.equal(pada(hari, d, { ...s, features: {} }).fase, 'normal');

// Setelah Isya, berikutnya Subuh besok
const malam = pada(hari, 23 * 60);
assert.equal(malam.berikut.nama, 'subuh');
assert(malam.berikut.waktu > hari + 864e5);

// Jumat 25 Des 2026: tanpa iqomah di Dzuhur, Ashar tetap biasa
const jum = Date.UTC(2026, 11, 25), tj = jadwal(jum, s);
assert.equal(pada(jum, tj.dzuhur + 3).fase, 'jumat');
assert.equal(pada(jum, tj.dzuhur + 48).fase, 'normal');
assert.equal(pada(jum, tj.ashar + 3).fase, 'iqomah');
console.log('hisab OK');
