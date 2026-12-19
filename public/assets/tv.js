const $ = id => document.getElementById(id);
const NAMA = { imsak: 'Imsak', subuh: 'Subuh', syuruq: 'Syuruq', dzuhur: 'Dzuhur', ashar: 'Ashar', maghrib: 'Maghrib', isya: 'Isya' };
// Siklus layar penuh: jam, semua event, semua infak, lalu satu ayat; putaran berikutnya ayat berikutnya. Berhenti hanya selama khutbah dan sholat Jumat;
// mulai 5 menit sebelum sholat sampai iqomah, hitung mundurnya tampil di pojok slide.
// Lama tiap slide diatur satu per satu di Setelan > Durasi (kolom durasi, detik).
const JELANG_SHOLAT = 5 * MIN;
const FONT_ARAB = "1rem 'Amiri Quran'";

// ?simulasi=2026-12-25T11:53:00 menjalankan layar dari waktu itu (jam masjid), untuk mencoba tampilan.
const simulasi = Date.parse(new URLSearchParams(location.search).get('simulasi') + 'Z');
let geser = 0;
const kini = () => Date.now() + geser;

let data = null, gagal = 0, jamBeda = false;
const dibuka = Date.now();

const teks = (id, isi) => { const el = $(id); if (el.textContent !== isi) el.textContent = isi; };
const dua = n => String(n).padStart(2, '0');
let jam12 = false;
const jamMenit = ms => {
  const t = new Date(ms).toISOString().slice(11, 16);
  return jam12 ? (+t.slice(0, 2) % 12 || 12) + t.slice(2) : t;
};
const ampm = ms => jam12 ? (new Date(ms).getUTCHours() < 12 ? 'AM' : 'PM') : '';
const durasi = ms => {
  const d = Math.max(0, Math.ceil(ms / 1000)), j = Math.floor(d / 3600);
  return (j ? j + ':' : '') + dua(Math.floor(d / 60) % 60) + ':' + dua(d % 60);
};
const buat = (tag, kelas, isi = '') => {
  const el = document.createElement(tag);
  el.className = kelas;
  el.textContent = isi;
  return el;
};

const tanggal = ms => new Date(ms).toLocaleDateString('id-ID', { timeZone: 'UTC', weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
const waktuEvent = ev => Date.parse(ev.starts_at + 'Z');
const jamEvent = ev => `Pukul ${jamMenit(waktuEvent(ev))} ${ampm(waktuEvent(ev))}`.trim();

// Warna tulisan di atas aksen: gelap atau putih, mana yang lebih terbaca.
function kontras(hex) {
  const [r, g, b] = [1, 3, 5].map(i => (parseInt(hex.slice(i, i + 2), 16) / 255) ** 2.2);
  return 0.2126 * r + 0.7152 * g + 0.0722 * b > 0.25 ? '#1c1408' : '#fff';
}

async function ambil(url) {
  const batal = new AbortController();
  const waktu = setTimeout(() => batal.abort(), 8000);
  try {
    const r = await fetch(url, { cache: 'no-store', signal: batal.signal });
    if (!r.ok) throw new Error(r.status);
    return await r.json();
  } finally {
    clearTimeout(waktu);
  }
}

// Data terakhir disimpan di browser, jadi jam tetap muncul kalau TV menyala lebih dulu daripada server.
function simpan(baru) {
  try { localStorage.simpanan = JSON.stringify({ app: versiApp, baru }); } catch { /* penyimpanan penuh atau dimatikan */ }
}
function pulihkan() {
  try {
    const { app, baru } = JSON.parse(localStorage.simpanan);
    if (app === versiApp) pasang(baru);
  } catch { /* belum ada simpanan */ }
}

async function sinkron() {
  try {
    const v = await ambil('/api/version');
    jamBeda = Math.abs(v.now - Date.now()) > 6e4;
    // Kode baru di server: muat ulang sekali untuk mengganti halaman yang tersimpan di browser.
    if (v.app !== versiApp && sessionStorage.muatUntuk !== v.app) {
      sessionStorage.muatUntuk = v.app;
      location.reload();
      return;
    }
    if (!data || v.version !== data.version) {
      const baru = await ambil('/api/display');
      pasang(baru);
      simpan(baru);
    }
    gagal = 0;
    // Muat ulang harian pukul 02.00, hanya saat server terbukti hidup supaya tidak berakhir di halaman error.
    const jam = new Date(Date.now() + data.settings.tz * 36e5).getUTCHours();
    if (jam === 2 && Date.now() - dibuka > 2 * 36e5) location.reload();
  } catch {
    gagal++;
  }
  const pesan = gagal > 1 || !data ? 'Menghubungkan…' : jamBeda ? 'Jam TV dan server berbeda. Periksa pengaturan jam.' : '';
  teks('status', pesan);
  $('status').hidden = !pesan;
  setTimeout(sinkron, 5000);
}

// Dipakai halaman Setelan untuk pratinjau sebelum disimpan.
let coba = null;
window.cobaSetelan = c => { coba = c; if (data) pasang(data); };

function rekening(a) {
  const r = buat('div', 'rekening');
  r.append(buat('span', '', a.bank_name), buat('b', '', a.account_no), buat('span', '', a.account_name && 'a.n. ' + a.account_name));
  return r;
}

const ajakan = k => k.qr_file ? 'Scan QR atau transfer' : 'Transfer ke rekening';

function pasang(baru) {
  if (coba) baru = { ...baru, settings: { ...baru.settings, ...coba, features: { ...baru.settings.features, ...coba.features } } };
  const s = baru.settings;
  jam12 = s.jam.format === 12;
  if (!isNaN(simulasi)) geser = simulasi - s.tz * 36e5 - dibuka;
  const gaya = document.documentElement.style, t = baru.tema;
  for (const k in t.css) gaya.setProperty('--' + k, t.css[k]);
  if (s.accent) {
    gaya.setProperty('--aksen', s.accent);
    gaya.setProperty('--warna', t.gelap ? `color-mix(in srgb, ${s.accent} 45%, #fff3dc)` : s.accent);
  }
  gaya.setProperty('--di-aksen', kontras(s.accent || t.css.aksen));
  if (s.background) {
    // Foto di tema gelap butuh lapisan lebih pekat supaya tulisan putih terbaca.
    const samar = s.bg_dim / 100;
    gaya.setProperty('--lapis', t.gelap ? .35 + samar * .65 : samar);
  }
  $('latar').style.backgroundImage = `url("${s.background ? '/uploads/' + s.background : t.latar}")`;
  $('jam').className = 'angka ' + s.jam.ukuran;
  gaya.setProperty('--tebal', s.jam.tebal);
  $('detik').hidden = !s.jam.detik;
  teks('nama', s.name);
  teks('alamat', s.address);

  const kartu = s.features.infak ? baru.cards : [];
  $('infak').replaceChildren(...kartu.map(k => {
    const el = buat('article', '');
    el.append(buat('h2', '', k.title), buat('p', '', ajakan(k)));
    if (k.qr_file) {
      const img = buat('img', '');
      img.src = '/uploads/' + k.qr_file;
      img.alt = 'QR ' + k.title;
      el.append(img);
    }
    el.append(...k.accounts.map(rekening));
    return el;
  }));
  $('infak').hidden = !kartu.length;

  const acara = s.features.event ? baru.events : [];
  $('kabar').replaceChildren(...acara.map(ev => {
    const el = buat('article', ''), isi = [];
    if (ev.starts_at) isi.push(tanggal(waktuEvent(ev)), jamEvent(ev));
    if (ev.location) isi.push(ev.location);
    el.append(buat('h2', '', ev.title));
    if (isi.length) el.append(buat('p', 'rincian', isi.join(' · ')));
    if (ev.body) el.append(buat('p', 'ket', ev.body));
    el.dataset.hari = ev.starts_at?.slice(0, 10) ?? '';
    return el;
  }));
  $('event').replaceChildren(...acara.filter(ev => ev.is_full).map(ev => {
    const el = buat('article', ev.poster ? 'berposter' : '');
    if (ev.poster) {
      const img = buat('img', '');
      img.src = '/uploads/' + ev.poster;
      img.alt = '';
      el.append(img);
    }
    const isi = buat('div', 'isi');
    isi.append(buat('h2', '', ev.title));
    if (ev.starts_at) isi.append(buat('p', 'kapan', tanggal(waktuEvent(ev))), buat('p', 'kapan', jamEvent(ev)));
    if (ev.location) isi.append(buat('p', 'tempat', ev.location));
    if (ev.body) isi.append(buat('p', 'ket', ev.body));
    el.append(isi);
    el.dataset.hari = ev.starts_at?.slice(0, 10) ?? '';
    el.dataset.lama = ev.durasi * 1e3;
    return el;
  }), ...(s.features.infak_penuh ? baru.cards : []).map(k => {
    const el = buat('article', 'donasi'), isi = buat('div', 'isi');
    if (k.qr_file) {
      const img = buat('img', '');
      img.src = '/uploads/' + k.qr_file;
      img.alt = 'QR ' + k.title;
      el.append(img);
    }
    isi.append(buat('h2', '', k.title), buat('p', 'ajakan', ajakan(k)), ...k.accounts.map(rekening));
    el.append(isi);
    el.dataset.lama = k.durasi * 1e3;
    return el;
  }), ...(s.features.ayat ? baru.ayat : []).map(a => {
    const el = buat('article', 'ayat'), isi = buat('div', 'isi');
    for (const [kelas, t] of [['basmalah', a.basmalah], ['arab', a.arab]]) if (t) {
      const p = buat('p', kelas, t);
      p.lang = 'ar';
      p.dir = 'rtl';
      isi.append(p);
    }
    isi.append(buat('p', 'arti', a.arti), buat('p', 'sumber', a.sumber));
    el.append(isi);
    // Otomatis: waktu baca mengikuti panjang arti, 20 sampai 60 detik.
    el.dataset.lama = a.durasi * 1e3 || Math.min(60e3, Math.max(20e3, 10e3 + a.arti.length * 80));
    return el;
  }));
  if (baru.ayat.length) document.fonts.load(FONT_ARAB);

  const kolom = Object.keys(NAMA).filter(k => s.features[k] ?? true);
  $('jadwal').replaceChildren(...kolom.map(k => {
    const el = buat('div', 'waktu');
    el.dataset.nama = k;
    el.append(buat('span', '', NAMA[k]), buat('b', ''));
    return el;
  }));

  const jalan = $('berjalan').firstElementChild;
  const isi = s.features.running ? baru.texts.join('   •   ') : '';
  $('berjalan').hidden = !isi;
  $('layar').hidden = false;
  if (jalan.textContent !== isi) jalan.textContent = isi;
  // Kecepatan dalam persen lebar layar per detik.
  const lebar = $('berjalan').offsetWidth;
  jalan.style.animationDuration = (lebar + jalan.offsetWidth) / (lebar * s.running_speed / 100) + 's';

  data = baru;
  gambar();
}

function giliran(daftar, lama) {
  const aktif = Math.floor(Date.now() / lama) % (daftar.length || 1);
  [...daftar].forEach((el, i) => el.classList.toggle('tampil', i === aktif));
}

// Ayat panjang atau rekening yang banyak dikecilkan sampai muat di layar.
function paskan(el) {
  if (el.dataset.pas || el.classList.contains('ayat') && !document.fonts.check(FONT_ARAB)) return;
  for (let skala = 1; skala >= .4; skala -= .04) {
    el.style.setProperty('--skala', skala);
    if (el.scrollHeight <= el.clientHeight && el.scrollWidth <= el.clientWidth) break;
  }
  el.dataset.pas = 1;
}

function gambar() {
  const s = data.settings;
  const k = keadaan(kini(), s);
  const d = new Date(k.kini);
  const masuk = k.fase === 'adzan' || k.fase === 'iqomah', gelap = k.fase === 'jumat';
  const sebut = n => n === 'dzuhur' && k.jumat ? 'Jumat' : NAMA[n];

  const [jj, mm] = jamMenit(k.kini).split(':');
  teks('jj', jj);
  teks('mm', mm);
  teks('ampm', ampm(k.kini));
  $('titik').style.opacity = s.jam.kedip && d.getUTCSeconds() % 2 ? .15 : 1;
  teks('detik', dua(d.getUTCSeconds()));
  teks('masehi', tanggal(k.kini));
  teks('hijriah', s.features.hijri
    ? new Intl.DateTimeFormat('id-ID-u-ca-islamic-umalqura', { timeZone: 'UTC', day: 'numeric', month: 'long', year: 'numeric' }).format(k.kini + s.hijri_adj * DAY)
    : '');
  teks('berikut', sebut(k.berikut.nama));
  teks('berikut-jam', jamMenit(k.berikut.waktu));
  teks('mundur', durasi(k.berikut.waktu - k.kini));

  for (const el of $('jadwal').children) {
    const n = el.dataset.nama;
    el.classList.toggle('aktif', n === (masuk ? k.aktif : k.berikut.nama));
    const [label, jam] = el.children;
    if (label.textContent !== sebut(n)) label.textContent = sebut(n);
    const isi = jamMenit(k.hari + k.waktu[n] * MIN);
    if (jam.textContent !== isi) jam.textContent = isi;
  }

  giliran($('infak').children, s.durasi.infak * 1e3);

  // Event yang harinya sudah lewat tidak ikut giliran.
  const hariIni = d.toISOString().slice(0, 10);
  const berlaku = id => [...$(id).children].filter(el => {
    const ya = !el.dataset.hari || el.dataset.hari >= hariIni;
    if (!ya) el.classList.remove('tampil');
    return ya;
  });
  const kabar = berlaku('kabar');
  $('kabar').hidden = !kabar.length;
  giliran(kabar, s.durasi.kabar * 1e3);

  const penuh = berlaku('event');
  const ayat = penuh.filter(el => el.classList.contains('ayat')), acara = penuh.filter(el => !ayat.includes(el));
  const urutan = (ayat.length ? ayat : [null]).flatMap(a => [null, ...acara, ...(a ? [a] : [])]);
  const lama = el => el ? +el.dataset.lama : s.durasi.jam * 1e3;
  let posisi = kini() % urutan.reduce((n, el) => n + lama(el), 0);
  const giliranIni = urutan.find(el => (posisi -= lama(el)) < 0);
  const tampil = !!giliranIni && !gelap;
  $('event').hidden = $('event-atas').hidden = !tampil;
  teks('event-jam', jamMenit(k.kini));
  const sisa = k.berikut.waktu - k.kini;
  $('event-info').hidden = !masuk && sisa > JELANG_SHOLAT;
  teks('event-info-nama', (k.fase === 'adzan' ? 'Masuk waktu ' : k.fase === 'iqomah' ? 'Iqomah ' : 'Menuju ') + sebut(masuk ? k.aktif : k.berikut.nama));
  teks('event-info-mundur', k.fase === 'adzan' ? '' : durasi(masuk ? k.sampai - k.kini : sisa));
  $('layar').classList.toggle('redup', tampil || gelap);
  if (tampil) {
    penuh.forEach(el => el.classList.toggle('tampil', el === giliranIni));
    if (giliranIni.matches('.ayat, .donasi')) paskan(giliranIni);
  }

  // Adzan dan iqomah tampil di dalam layar jam, supaya info lain tetap terlihat.
  $('masuk').hidden = !masuk;
  $('menuju').hidden = masuk;
  if (masuk) {
    const iqomah = k.fase === 'iqomah';
    teks('masuk-atas', iqomah ? 'Menuju iqomah' : 'Telah masuk waktu sholat');
    teks('masuk-nama', sebut(k.aktif));
    teks('masuk-mundur', iqomah ? durasi(k.sampai - k.kini) : '');
  }

  $('fase').hidden = !gelap;
  teks('fase-jam', jamMenit(k.kini));
}

function detak() {
  // Dijadwalkan lebih dulu supaya satu kesalahan gambar tidak menghentikan jam.
  setTimeout(detak, 1000 - kini() % 1000);
  if (data) gambar();
}

pulihkan();
detak();
sinkron();
