const $ = id => document.getElementById(id);
const NAMA = { subuh: 'Subuh', syuruq: 'Syuruq', dzuhur: 'Dzuhur', ashar: 'Ashar', maghrib: 'Maghrib', isya: 'Isya' };
const jam = ms => new Date(ms).toISOString().slice(11, 16);
const isi = (tag, teks, induk) => {
  const el = induk.appendChild(document.createElement(tag));
  el.textContent = teks;
  return el;
};

const beda = Math.round((Date.now() - jamServer) / 1000);
if (Math.abs(beda) > 60) {
  $('jam-beda').textContent = `Jam server berbeda ${Math.round(Math.abs(beda) / 60)} menit dari perangkat ini. Periksa jam STB dan koneksi internetnya.`;
  $('jam-beda').hidden = false;
}

// Beranda: hitung mundur
if ($('h-waktu')) {
  const detak = () => {
    const k = keadaan(Date.now(), s);
    const nama = n => n === 'dzuhur' && k.jumat ? 'Jumat' : NAMA[n];
    const d = Math.max(0, Math.ceil((k.berikut.waktu - k.kini) / 1000));
    $('h-nama').textContent = nama(k.berikut.nama);
    $('h-jam').textContent = jam(k.berikut.waktu);
    $('h-mundur').textContent = [d / 3600, d / 60 % 60, d % 60].map(n => String(Math.floor(n)).padStart(2, '0')).join(':');
    $('h-waktu').replaceChildren();
    for (const n of SHOLAT) {
      const li = isi('li', '', $('h-waktu'));
      li.classList.toggle('aktif', n === k.berikut.nama);
      isi('span', nama(n), li);
      isi('b', jam(k.waktu[n] * MIN), li);
    }
    setTimeout(detak, 1000 - Date.now() % 1000);
  };
  detak();
}

// Durasi: contoh layar memakai waktu Maghrib hari ini
document.querySelectorAll('[data-contoh]').forEach(a => {
  const hari = Math.floor((Date.now() + s.tz * 36e5) / DAY) * DAY, p = s.prayers.maghrib;
  const lewat = a.dataset.contoh === 'iqomah' ? p.adzan : 0;
  a.href = '/?simulasi=' + new Date(hari + (jadwal(hari, s).maghrib + lewat) * MIN).toISOString().slice(0, 19);
});

// Jadwal: waktu hari ini dan tabel 7 hari
if ($('pratinjau')) {
  const hariIni = Math.floor((Date.now() + s.tz * 36e5) / DAY) * DAY;
  const kini = jadwal(hariIni, s);
  document.querySelectorAll('[data-waktu]').forEach(el => el.textContent = jam(kini[el.dataset.waktu] * MIN));
  let tr = $('pratinjau').insertRow();
  ['Hari', ...Object.values(NAMA)].forEach(t => isi('th', t, tr));
  for (let i = 0; i < 7; i++) {
    const hari = hariIni + i * DAY, t = jadwal(hari, s);
    tr = $('pratinjau').insertRow();
    isi('th', new Date(hari).toLocaleDateString('id-ID', { timeZone: 'UTC', weekday: 'short', day: 'numeric', month: 'short' }), tr);
    Object.keys(NAMA).forEach(n => isi('td', jam(t[n] * MIN), tr));
  }
}

document.querySelectorAll('[data-tanggal]').forEach(el => {
  el.textContent = new Date(el.dataset.tanggal + 'Z').toLocaleString('id-ID', { timeZone: 'UTC', weekday: 'long', day: 'numeric', month: 'long', year: 'numeric', hour: '2-digit', minute: '2-digit' });
});

document.addEventListener('click', ev => {
  const tombol = ev.target.closest('button');
  if (tombol?.dataset.buka) $(tombol.dataset.buka).showModal();
  if (tombol && 'tutup' in tombol.dataset) tombol.closest('dialog').close();
  if (tombol?.dataset.tanya && !confirm(tombol.dataset.tanya)) ev.preventDefault();
  if (ev.target.tagName === 'DIALOG') ev.target.close(); // ketukan di luar panel
});

// Setelan: provinsi -> kabupaten/kota mengisi lintang, bujur, zona waktu, dan ketinggian
if ($('provinsi')) (async () => {
  const prov = $('provinsi'), kota = $('kota'), f = prov.form, awal = prov.dataset.kota;
  f.lat.closest('details').addEventListener('invalid', e => { e.currentTarget.open = true; }, true);
  const r = await fetch(prov.dataset.sumber).catch(() => null);
  if (!r || !r.ok) { prov.options[0].textContent = 'Daftar gagal dimuat, muat ulang halaman'; return; }
  const semua = await r.json();
  for (const p in semua) isi('option', p, prov).value = p;
  const daftar = () => {
    kota.replaceChildren();
    isi('option', prov.value ? 'Pilih kabupaten/kota' : 'Pilih provinsi dulu', kota).value = '';
    for (const k of semua[prov.value] || []) isi('option', k[1], kota).value = k[0];
    kota.disabled = !prov.value;
    kota.required = !!prov.value;
  };
  prov.onchange = daftar;
  kota.onchange = () => {
    const k = (semua[prov.value] || []).find(k => k[0] === kota.value);
    if (!k) return;
    [f.lat.value, f.lng.value, f.tz.value, f.dataran.value] = k.slice(2);
    // Alamat jalan yang sudah diketik jangan ditimpa; nama kota saja boleh.
    if (/^((kota|kabupaten) [^,\d]*)?$/i.test(f.address.value.trim())) f.address.value = k[1];
  };
  prov.value = Object.keys(semua).find(p => semua[p].some(k => k[0] === awal)) || '';
  daftar();
  kota.value = prov.value && awal;
})();

// Ayat: pratinjau mengikuti pilihan surah dan nomor ayat
document.querySelectorAll('.pilih-ayat').forEach(f => {
  const kotak = f.querySelector('.lihat-ayat');
  let urutan = 0;
  const lihat = async () => {
    const ini = ++urutan;
    const r = await fetch('/api/ayat?' + new URLSearchParams({ surah: f.surah.value, dari: f.dari.value, sampai: f.sampai.value }))
      .then(r => r.json()).catch(() => ({ salah: 'Ayat gagal dimuat. Periksa koneksi ke server.' }));
    if (ini !== urutan) return; // jawaban lama, pilihan sudah berubah
    kotak.replaceChildren();
    if (r.salah) { isi('p', r.salah, kotak).className = 'salah'; return; }
    for (const t of [r.basmalah, r.arab]) if (t) { const p = isi('p', t, kotak); p.lang = 'ar'; p.dir = 'rtl'; }
    isi('p', r.arti, kotak);
    isi('strong', r.sumber, kotak);
  };
  const batas = () => { f.dari.max = f.sampai.max = f.surah.selectedOptions[0].dataset.jumlah; };
  f.surah.onchange = () => { f.dari.value = f.sampai.value = 1; batas(); lihat(); };
  f.dari.oninput = () => { if (+f.sampai.value < +f.dari.value) f.sampai.value = f.dari.value; lihat(); };
  f.sampai.oninput = lihat;
  batas();
  document.querySelector(`[data-buka="${f.parentElement.id}"]`)?.addEventListener('click', lihat);
});

// Setelan jam: pratinjau mengikuti pilihan sebelum disimpan
if ($('setelan-jam')) {
  const f = $('setelan-jam'), tv = f.querySelector('iframe');
  const coba = () => tv.contentWindow.cobaSetelan?.({
    jam: { format: +f.format.value, ukuran: f.ukuran.value, tebal: +f.tebal.value, detik: f.detik.checked, kedip: f.kedip.checked },
    hijri_adj: +f.hijri_adj.value || 0,
    features: { hijri: f['features[hijri]'].checked, event: false, infak_penuh: false, ayat: false, phases: false },
  });
  f.addEventListener('input', coba);
  tv.addEventListener('load', coba);
  coba();
}

// Sambungkan TV: status tiap TV diperbarui tanpa memuat ulang halaman
if ($('daftar-tv')) setInterval(async () => {
  const r = await fetch(location.href).catch(() => null);
  if (!r?.ok) return;
  const baru = new DOMParser().parseFromString(await r.text(), 'text/html').getElementById('daftar-tv');
  if (baru && baru.innerHTML !== $('daftar-tv').innerHTML) $('daftar-tv').replaceWith(baru);
}, 5000);

// Sambungkan TV: cari TV di jaringan, ketuk untuk langsung menambahkan
if ($('pindai')) {
  const tombol = $('pindai'), hasil = $('hasil-pindai'), f = tombol.form;
  const cari = async () => {
    if (tombol.disabled) return;
    tombol.disabled = true;
    hasil.replaceChildren();
    isi('p', 'Mencari TV, sekitar 5 detik…', hasil).className = 'bantu';
    const daftar = await fetch('/dashboard?pindai=1').then(r => r.json()).catch(() => null);
    tombol.disabled = false;
    hasil.replaceChildren();
    if (!daftar?.length) {
      isi('p', daftar ? 'Tidak ada TV yang ditemukan. Pastikan TV menyala, satu jaringan dengan server, dan debugging-nya aktif.' : 'Pencarian gagal. Muat ulang halaman, lalu coba lagi.', hasil).className = 'bantu';
      return;
    }
    const ada = JSON.parse(hasil.dataset.ada);
    for (const tv of daftar) {
      const b = isi('button', '', hasil), nama = isi('span', tv.nama, b), sudah = ada.includes(tv.ip);
      b.type = 'button';
      b.className = 'baris';
      b.disabled = sudah || !tv.siap;
      isi('small', tv.siap ? tv.ip : tv.ip + ' · Debugging belum menyala', nama);
      isi('em', sudah ? 'Sudah ada' : tv.siap ? 'Tambah' : 'Belum siap', b).className = 'koneksi' + (sudah ? '' : tv.siap ? ' hijau' : ' kuning');
      b.onclick = () => {
        f.nama.value ||= tv.nama;
        f.ip.value = tv.ip;
        f.requestSubmit(f.querySelector('[value=tv_save]'));
      };
    }
  };
  tombol.addEventListener('click', cari);
  document.querySelector('[data-buka="tv-0"]').addEventListener('click', cari);
}

// Sambungkan TV: prompt untuk AI
if ($('prompt-tv')) {
  const prompt = $('prompt-tv'), ip = $('ip-tv'), tombol = $('salin-prompt');
  const isiIp = () => { prompt.value = prompt.dataset.pola.replaceAll('{IP_TV}', ip.value.trim() || 'IP_TV'); };
  ip.addEventListener('input', isiIp);
  isiIp();
  tombol.addEventListener('click', () => {
    // Dashboard dibuka lewat http, jadi navigator.clipboard tidak tersedia.
    prompt.select();
    tombol.textContent = document.execCommand('copy') ? 'Tersalin' : 'Tekan lama teksnya untuk menyalin';
    setTimeout(() => { tombol.textContent = 'Salin prompt'; }, 2500);
  });
}
