<!doctype html>
<html lang="id">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Jam Masjid</title>
<link rel="stylesheet" href="<?= asset('tv.css') ?>">
<body>
<div id="latar"></div>
<div id="layar" hidden>
  <header><h1 id="nama"></h1><p id="alamat"></p></header>
  <aside id="infak" class="kartu"></aside>
  <section class="tengah">
    <p class="tanggal"><span id="masehi"></span><span id="hijriah"></span></p>
    <div id="jam" class="angka"><span id="jam-menit"><span id="jj"></span><span id="titik">:</span><span id="mm"></span></span><span id="samping"><span id="ampm"></span><span id="detik"></span></span></div>
    <div id="masuk" class="kartu" hidden><div><span id="masuk-atas"></span><b id="masuk-nama"></b></div><b id="masuk-mundur" class="angka"></b></div>
    <div id="menuju" class="menuju kartu">
      <div><small>Menuju sholat</small><b id="berikut"></b></div>
      <div><small>Pukul</small><b id="berikut-jam"></b></div>
      <div><small>Sisa waktu</small><b id="mundur"></b></div>
    </div>
    <div id="kabar" class="kartu"></div>
  </section>
  <aside id="jadwal" class="kartu"></aside>
  <footer id="berjalan"><span></span></footer>
</div>
<div id="event" hidden></div>
<div id="event-atas" hidden><p id="event-info"><span id="event-info-nama"></span><b id="event-info-mundur"></b></p><p id="event-jam" class="angka"></p></div>
<div id="fase" hidden>
  <div id="fase-utama">Khutbah dan Sholat Jumat</div>
  <p>Harap tenang dan matikan ponsel</p>
  <p id="fase-jam" class="angka"></p>
</div>
<p id="status">Menghubungkan…</p>
<script>const versiApp = '<?= versi_app() ?>';</script>
<script src="<?= asset('hisab.js') ?>"></script>
<script src="<?= asset('tv.js') ?>"></script>
</body>
</html>
