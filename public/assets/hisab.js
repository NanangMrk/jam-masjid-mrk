// Hisab jadwal sholat (kriteria Kemenag RI) dan penentuan fase layar.
// Waktu "lokal" = epoch ms + zona waktu masjid, dibaca lewat getUTC*, supaya zona waktu TV tidak berpengaruh.
const DAY = 864e5, MIN = 6e4;
const SHOLAT = ['subuh', 'dzuhur', 'ashar', 'maghrib', 'isya'];
const rad = Math.PI / 180;

function matahari(ms) {
  const d = ms / DAY + 2440587.5 - 2451545;
  const g = (357.529 + 0.98560028 * d) * rad;
  const q = 280.459 + 0.98564736 * d;
  const l = (q + 1.915 * Math.sin(g) + 0.02 * Math.sin(2 * g)) * rad;
  const e = (23.439 - 0.00000036 * d) * rad;
  const ra = Math.atan2(Math.cos(e) * Math.sin(l), Math.cos(l)) / rad;
  const selisih = (((q - ra + 180) % 360) + 360) % 360 - 180;
  return { dekl: Math.asin(Math.sin(e) * Math.sin(l)), eqt: selisih / 15 };
}

// hari = tengah malam lokal (ms). Hasil: menit sejak tengah malam, sudah termasuk ihtiyat dan koreksi.
function jadwal(hari, s) {
  const lat = s.lat * rad;
  // arah: -1 sebelum dzuhur, 1 sesudahnya; tinggi(dekl) = tinggi matahari dalam radian
  const hitung = (arah, tinggi) => {
    let jam = 12;
    for (let i = 0; i < 4; i++) {
      const { dekl, eqt } = matahari(hari + (jam - s.tz) * 36e5);
      const sudut = arah && Math.acos((Math.sin(tinggi(dekl)) - Math.sin(lat) * Math.sin(dekl)) / (Math.cos(lat) * Math.cos(dekl)));
      jam = 12 + s.tz - s.lng / 15 - eqt + arah * sudut / rad / 15;
    }
    return jam * 60;
  };
  const tetap = derajat => () => derajat * rad;
  // Dataran tinggi: jadwal Kemenag menambah 1 derajat, di 1 = syuruq & maghrib, 2 = juga subuh & isya.
  // Dicocokkan dengan jadwal terbitan 514 kabupaten/kota; tandanya per kota ada di kota.json.
  const ufuk = s.dataran ? -2 : -1, fajar = s.dataran === 2 ? 1 : 0;
  const aman = (menit, nama) => Math.ceil(menit) + s.ihtiyat + s.prayers[nama].adj;
  const subuh = aman(hitung(-1, tetap(-20 - fajar)), 'subuh');
  return {
    imsak: subuh - 10,
    subuh,
    // -1 derajat dan tambahan 1 menit Dzuhur mengikuti jadwal terbitan Kemenag (lihat tests/hisab.test.js).
    // Terbit adalah batas akhir Subuh, jadi ihtiyatnya dikurangkan.
    syuruq: Math.floor(hitung(-1, tetap(ufuk))) - s.ihtiyat + s.syuruq_adj,
    dzuhur: aman(hitung(0), 'dzuhur') + 1,
    ashar: aman(hitung(1, dekl => Math.atan(1 / (1 + Math.tan(Math.abs(lat - dekl))))), 'ashar'),
    maghrib: aman(hitung(1, tetap(ufuk)), 'maghrib'),
    isya: aman(hitung(1, tetap(-18 - fajar)), 'isya'),
  };
}

// fase: normal | adzan | iqomah | sholat | jumat. sampai & berikut.waktu dalam ms lokal.
function keadaan(epoch, s) {
  const kini = epoch + s.tz * 36e5;
  const hari = Math.floor(kini / DAY) * DAY;
  const waktu = jadwal(hari, s);
  const jumat = s.features.jumat && new Date(hari).getUTCDay() === 5;
  const hasil = { kini, hari, waktu, jumat, fase: 'normal' };

  const nama = SHOLAT.find(n => hari + waktu[n] * MIN > kini);
  hasil.berikut = nama
    ? { nama, waktu: hari + waktu[nama] * MIN }
    : { nama: 'subuh', waktu: hari + DAY + jadwal(hari + DAY, s).subuh * MIN };

  if (!s.features.phases) return hasil;
  const aktif = SHOLAT.filter(n => hari + waktu[n] * MIN <= kini).pop();
  if (!aktif) return hasil;
  const p = s.prayers[aktif];
  const urutan = jumat && aktif === 'dzuhur'
    ? [['adzan', p.adzan], ['jumat', s.jumat_min]]
    : [['adzan', p.adzan], ['iqomah', p.iqomah]];
  let sampai = hari + waktu[aktif] * MIN;
  for (const [fase, menit] of urutan) {
    sampai += menit * MIN;
    if (kini < sampai) return { ...hasil, fase, aktif, sampai };
  }
  return hasil;
}

const BULAN_HIJRIAH = ['Muharram', 'Safar', 'Rabiulawal', 'Rabiulakhir', 'Jumadilawal', 'Jumadilakhir', 'Rajab', 'Syakban', 'Ramadan', 'Syawal', 'Zulkaidah', 'Zulhijah'];
// Nama bulan ditulis sendiri, karena browser di sebagian TV menyebut Rajab sebagai "Juli".
function hijriah(ms) {
  const bagian = new Intl.DateTimeFormat('en-u-ca-islamic-umalqura-nu-latn', { timeZone: 'UTC', day: 'numeric', month: 'numeric', year: 'numeric' }).formatToParts(ms);
  const ambil = jenis => parseInt(bagian.find(b => b.type === jenis).value, 10);
  return `${ambil('day')} ${BULAN_HIJRIAH[ambil('month') - 1]} ${ambil('year')} H`;
}

if (typeof module !== 'undefined') module.exports = { jadwal, keadaan, hijriah, DAY, MIN };
