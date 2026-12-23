<?php
const ICONS = [
    'beranda' => '<path d="m3 11 9-8 9 8v9a1 1 0 0 1-1 1h-5v-7H9v7H4a1 1 0 0 1-1-1z"/>',
    'jadwal' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/>',
    'event' => '<path d="M4 6h16v15H4zM4 10.5h16M8 3v5M16 3v5M8 14.5h3"/>',
    'ayat' => '<path d="M12 6.5C10 5 7 4.5 3 4.5v14c4 0 7 .5 9 2 2-1.5 5-2 9-2v-14c-4 0-7 .5-9 2zM12 6.5v14"/>',
    'infak' => '<path d="M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h3v3h-3zM18 18h3v3h-3z"/>',
    'teks' => '<path d="M4 6h16M4 12h16M4 18h9"/>',
    'atur' => '<path d="M4 7h9M17 7h3M4 17h3M11 17h9"/><circle cx="15" cy="7" r="2"/><circle cx="9" cy="17" r="2"/>',
    'masjid' => '<path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>',
    'tampilan' => '<path d="M12 3a9 9 0 1 0 0 18c1.4 0 2-.9 2-1.8 0-1.3-1-1.5-1-2.7 0-1 .8-1.5 1.8-1.5H17a4 4 0 0 0 4-4c0-4.5-4-8-9-8z"/><path d="M7.5 12h.01M9.5 7.8h.01M14.5 7.800h.01"/>',
    'jam' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/>',
    'durasi' => '<path d="M7 3h10M7 21h10M8 3c0 5 8 5 8 9s-8 4-8 9M16 3c0 5-8 5-8 9s8 4 8 9"/>',
    'tv' => '<path d="M3 7h18v12H3zM8 3l4 4 4-4"/>',
    'akun' => '<circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.5-6.5 8-6.5s8 2.5 8 6.5"/>',
    'kembali' => '<path d="m15 5-7 7 7 7"/>',
    'keluar' => '<path d="M10 4H5v16h5M15 8l4 4-4 4M19 12H9"/>',
    'tambah' => '<path d="M12 5v14M5 12h14"/>',
    'tutup' => '<path d="m6 6 12 12M18 6 6 18"/>',
    'lanjut' => '<path d="m9 5 7 7-7 7"/>',
    'layar' => '<path d="M3 5h18v12H3zM8 21h8"/>',
    'logo' => '<path d="M6 6h12v12H6zM12 3.5l8.5 8.5-8.5 8.5L3.5 12z"/>',
];

function icon(string $n): string
{
    return '<svg class="ikon" viewBox="0 0 24 24" aria-hidden="true">' . ICONS[$n] . '</svg>';
}

function angka(string $name, $v, int $min, int $max, string $label): string
{
    return '<label class="isian"><span>' . e($label) . '</span><input type="number" inputmode="' . ($min < 0 ? 'text' : 'numeric')
        . '" name="' . e($name) . '" value="' . e($v) . "\" min=\"$min\" max=\"$max\" required></label>";
}

function saklar(string $name, bool $on, string $label): string
{
    return '<label class="baris saklar"><span>' . e($label) . '</span><input type="checkbox" role="switch" name="' . e($name) . '"' . ($on ? ' checked' : '') . '></label>';
}

function gambar_kecil(?string $file, string $ikon): string
{
    return $file ? '<img src="/uploads/' . e($file) . '" alt="">' : icon($ikon);
}

/** Satu slide di Setelan > Durasi: gambar, nama, dan isian detiknya */
function baris_slide(string $gambar, string $nama, string $jenis, string $name, $v, int $min = 5, bool $otomatis = false): string
{
    return '<label class="baris">' . $gambar . '<span>' . e($nama) . '<small>' . e($jenis) . '</small></span>'
        . '<input type="number" inputmode="numeric" name="' . e($name) . '" value="' . e($v) . "\" min=\"$min\" max=\"600\" " . ($otomatis ? 'placeholder="Auto"' : 'required') . '><i>detik</i></label>';
}

/** Pilihan berjejer; $opsi: nilai => label */
function ruas(string $name, array $opsi, $v, string $label): string
{
    $h = '<fieldset class="ruas"><legend>' . e($label) . '</legend><div>';
    foreach ($opsi as $k => $l) $h .= '<label><input type="radio" name="' . e($name) . '" value="' . e($k) . '"' . ((string) $k === (string) $v ? ' checked' : '') . '><span>' . e($l) . '</span></label>';
    return $h . '</div></fieldset>';
}

$hal = halaman($_GET['hal'] ?? '');
$dipilih = bagian($_GET['bagian'] ?? null);
$masuk = !empty($_SESSION['admin']);
$tema = tema(settings());
$csrf = '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '"><input type="hidden" name="hal" value="' . e($hal) . '"><input type="hidden" name="bagian" value="' . e($dipilih ?? ($hal === 'atur' ? 'masjid' : '')) . '">';
$toast = $flash ? '<p class="toast ' . ($flashOk ? 'baik' : 'buruk') . '" role="' . ($flashOk ? 'status' : 'alert') . '">' . e($flash) . '</p>' : '';
?>
<!doctype html>
<html lang="id" style="--pokok: <?= $tema['dasbor'] ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="<?= $masuk ? '#ffffff' : $tema['dasbor'] ?>">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-title" content="Jam Masjid">
<title><?= $masuk ? PAGES[$hal] : 'Masuk' ?> · Jam Masjid</title>
<link rel="stylesheet" href="<?= asset('dashboard.css') ?>">
</head>
<?php if (!$masuk): ?>
<body class="halaman-masuk">
<main>
  <div class="merek"><?= icon('logo') ?><h1>Jam Masjid</h1><p>Masuk untuk mengatur layar TV masjid.</p></div>
  <form method="post" class="kartu tumpuk">
    <?= $toast, $csrf ?><input type="hidden" name="action" value="login">
    <label class="isian"><span>Username</span><input name="username" required autocomplete="username" autocapitalize="none"></label>
    <label class="isian"><span>Password</span><input type="password" name="password" required autocomplete="current-password"></label>
    <button class="tombol utama">Masuk</button>
    <?php if (!q('SELECT COUNT(*) FROM admins')->fetchColumn()): ?>
      <p class="bantu">Belum ada akun. Buat di server: <code>php scripts/admin.php namaanda</code></p>
    <?php endif ?>
  </form>
</main>
</body>
<?php else:
    $s = settings();
    $cards = cards(false);
    $texts = running_texts(false);
    $events = events(false);
    $ayat = ayat(false);
    $hariIni = gmdate('Y-m-d', time() + $s['tz'] * 3600);
    $aktif = fn($rows) => count(array_filter($rows, fn($r) => $r['is_active']));
    $judul = ['beranda' => $s['name'], 'jadwal' => 'Jadwal sholat', 'event' => 'Event', 'ayat' => "Ayat Al-Qur'an", 'infak' => 'Infak & donasi', 'teks' => 'Running text', 'atur' => 'Setelan'][$hal];
    if ($hal === 'atur' && $dipilih) $judul = BAGIAN[$dipilih][0]; ?>
<body>
<aside class="sisi">
  <a class="logo" href="/dashboard"><?= icon('logo') ?><span>Jam Masjid</span></a>
  <nav aria-label="Menu utama">
    <?php foreach (PAGES as $k => $label): ?>
    <a href="/dashboard?hal=<?= $k ?>" <?= $k === $hal ? 'aria-current="page"' : '' ?>><?= icon($k) ?><span><?= $label ?></span></a>
    <?php endforeach ?>
  </nav>
  <form method="post" class="akun"><?= $csrf ?>
    <span><?= e($_SESSION['admin']) ?></span>
    <button name="action" value="logout" aria-label="Keluar" title="Keluar"><?= icon('keluar') ?></button>
  </form>
</aside>

<div class="isi">
  <header class="atas">
    <?php if ($hal === 'atur' && $dipilih): ?><a class="kembali" href="/dashboard?hal=atur" aria-label="Kembali ke Setelan"><?= icon('kembali') ?></a><?php endif ?>
    <h1><?= e($judul) ?></h1>
    <?php if (in_array($hal, ['event', 'ayat', 'infak', 'teks'], true)): ?>
    <button class="tombol utama" data-buka="<?= $hal ?>-0"><?= icon('tambah') ?> Tambah</button>
    <?php elseif ($hal === 'beranda'): ?>
    <a class="tombol" href="/" target="_blank"><?= icon('layar') ?> Buka layar TV</a>
    <?php endif ?>
  </header>
  <?= $toast ?>
  <main>
  <p class="peringatan" id="jam-beda" role="alert" hidden></p>

<?php if ($hal === 'beranda'): ?>
  <?php if ($s['name'] === DEFAULTS['name']): ?>
  <a class="peringatan" href="/dashboard?hal=atur&amp;bagian=masjid">Nama dan lokasi masjid belum diisi. Jadwal masih memakai lokasi Jakarta. Isi sekarang</a>
  <?php endif ?>
  <div class="beranda">
    <section class="hero">
      <p id="h-label">Menuju sholat</p>
      <p class="h-nama"><span id="h-nama"></span> <span id="h-jam"></span></p>
      <p class="h-mundur" id="h-mundur"></p>
      <ol id="h-waktu"></ol>
    </section>
    <section class="kartu">
      <h2>Layar TV sekarang</h2>
      <iframe src="/" title="Pratinjau layar TV" tabindex="-1"></iframe>
    </section>
    <nav class="kartu daftar" aria-label="Isi layar">
      <a class="baris" href="/dashboard?hal=event"><?= icon('event') ?><span>Event<small><?= $aktif($events) ?> aktif dari <?= count($events) ?></small></span><?= icon('lanjut') ?></a>
      <a class="baris" href="/dashboard?hal=infak"><?= icon('infak') ?><span>Kartu infak<small><?= $aktif($cards) ?> tampil dari <?= count($cards) ?></small></span><?= icon('lanjut') ?></a>
      <a class="baris" href="/dashboard?hal=teks"><?= icon('teks') ?><span>Running text<small><?= $aktif($texts) ?> tampil dari <?= count($texts) ?></small></span><?= icon('lanjut') ?></a>
      <a class="baris" href="/dashboard?hal=ayat"><?= icon('ayat') ?><span>Ayat<small><?= $aktif($ayat) ?> tampil dari <?= count($ayat) ?></small></span><?= icon('lanjut') ?></a>
      <a class="baris" href="/dashboard?hal=atur&amp;bagian=tampilan"><?= icon('atur') ?><span>Tampilan<small>Tema <?= e($tema['nama']) ?></small></span><?= icon('lanjut') ?></a>
    </nav>
  </div>

<?php elseif ($hal === 'jadwal'): ?>
  <form method="post" class="tumpuk"><?= $csrf ?>
    <section class="kartu">
      <h2>Koreksi jam sholat</h2>
      <p class="bantu">Dalam menit, boleh minus, misalnya -2. Lama adzan dan iqomah diatur di <a href="/dashboard?hal=atur&amp;bagian=durasi">Setelan Durasi</a>.</p>
      <?php foreach (PRAYERS as $k => $label): ?>
      <label class="baris koreksi"><span><?= $label ?><small data-waktu="<?= $k ?>"></small></span>
        <input type="number" name="prayers[<?= $k ?>][adj]" value="<?= e($s['prayers'][$k]['adj']) ?>" min="-30" max="30" required><i>menit</i></label>
      <?php endforeach ?>
    </section>
    <section class="kartu">
      <h2>Lainnya</h2>
      <div class="kisi">
        <?= angka('syuruq_adj', $s['syuruq_adj'], -30, 30, 'Koreksi Syuruq (menit)'),
            angka('ihtiyat', $s['ihtiyat'], 0, 10, 'Ihtiyat / pengaman (menit)') ?>
      </div>
    </section>
    <div class="simpan"><button class="tombol utama" name="action" value="jadwal">Simpan jadwal</button></div>
  </form>
  <section class="kartu">
    <h2>7 hari ke depan</h2>
    <p class="bantu">Cocokkan dengan jadwal Kemenag kota Anda. Kalau berbeda, periksa lokasi masjid dulu, baru pakai koreksi.</p>
    <div class="gulir"><table id="pratinjau"></table></div>
  </section>

<?php elseif ($hal === 'event'): ?>
  <?php if (!$events): ?>
  <div class="kosong"><?= icon('event') ?><h2>Belum ada event</h2><p>Tambahkan kajian, peringatan hari besar, kerja bakti, atau pengumuman.</p></div>
  <?php else: ?>
  <div class="kartu daftar">
    <?php foreach ($events as $ev): $lewat = $ev['starts_at'] && substr($ev['starts_at'], 0, 10) < $hariIni; ?>
    <button class="baris" data-buka="event-<?= $ev['id'] ?>">
      <?php if ($ev['poster']): ?><img src="/uploads/<?= e($ev['poster']) ?>" alt=""><?php else: echo icon('event'); endif ?>
      <span><?= e($ev['title']) ?><small <?= $ev['starts_at'] ? 'data-tanggal="' . e($ev['starts_at']) . '"' : '' ?>><?= $ev['starts_at'] ? e(str_replace('T', ' ', $ev['starts_at'])) : 'Tanpa tanggal' ?></small></span>
      <?php if (!$ev['is_active']): ?><em>Nonaktif</em><?php elseif ($lewat): ?><em>Sudah lewat</em><?php endif ?><?= icon('lanjut') ?>
    </button>
    <?php endforeach ?>
  </div>
  <?php endif ?>
  <?php foreach ([...$events, null] as $ev): $id = $ev['id'] ?? 0; ?>
  <dialog id="event-<?= $id ?>" aria-labelledby="judul-<?= $id ?>">
    <form method="post" enctype="multipart/form-data"><?= $csrf ?><input type="hidden" name="id" value="<?= $id ?>">
      <div class="kepala"><h2 id="judul-<?= $id ?>"><?= $ev ? 'Ubah event' : 'Event baru' ?></h2><button type="button" data-tutup aria-label="Tutup"><?= icon('tutup') ?></button></div>
      <div class="badan">
        <label class="isian"><span>Nama event</span><input name="title" value="<?= e($ev['title'] ?? '') ?>" maxlength="100" placeholder="Kajian Ahad Pagi" required></label>
        <label class="isian"><span>Tanggal dan jam (boleh kosong)</span><input type="datetime-local" name="starts_at" value="<?= e($ev['starts_at'] ?? '') ?>"></label>
        <label class="isian"><span>Tempat</span><input name="location" value="<?= e($ev['location'] ?? '') ?>" maxlength="100" placeholder="Ruang utama masjid"></label>
        <label class="isian"><span>Keterangan</span><textarea name="body" rows="3" maxlength="400"><?= e($ev['body'] ?? '') ?></textarea></label>
        <?php if (!empty($ev['poster'])): ?>
        <img class="qr" src="/uploads/<?= e($ev['poster']) ?>" alt="Poster saat ini">
        <?= saklar('hapus_gambar', false, 'Hapus poster ini') ?>
        <?php endif ?>
        <label class="isian"><span><?= empty($ev['poster']) ? 'Poster' : 'Ganti poster' ?> (boleh kosong)</span><input type="file" name="gambar" accept="image/png,image/jpeg,image/webp"></label>
        <div>
          <?= saklar('is_active', (bool) ($ev['is_active'] ?? 1), 'Tampilkan di TV'), saklar('is_full', (bool) ($ev['is_full'] ?? 1), 'Tampilkan juga layar penuh') ?>
        </div>
        <?= angka('durasi', $ev['durasi'] ?? 15, 5, 600, 'Lama layar penuh (detik)') ?>
      </div>
      <div class="kaki">
        <button class="tombol utama" name="action" value="event_save">Simpan</button>
        <?php if ($ev): ?><button class="tombol bahaya" name="action" value="event_delete" formnovalidate data-tanya="Hapus event ini?">Hapus</button><?php endif ?>
      </div>
    </form>
  </dialog>
  <?php endforeach ?>

<?php elseif ($hal === 'ayat'): ?>
  <?php if (!$ayat): ?>
  <div class="kosong"><?= icon('ayat') ?><h2>Belum ada ayat</h2><p>Pilih surah dan nomor ayat. Teks Arab dan artinya muncul sendiri.</p></div>
  <?php else: ?>
  <div class="kartu daftar">
    <?php foreach ($ayat as $a): ?>
    <button class="baris" data-buka="ayat-<?= $a['id'] ?>"><?= icon('ayat') ?>
      <span><?= e($a['sumber']) ?><small class="potong"><?= e($a['arti']) ?></small></span>
      <?php if (!$a['is_active']): ?><em>Nonaktif</em><?php endif ?><?= icon('lanjut') ?>
    </button>
    <?php endforeach ?>
  </div>
  <?php endif ?>
  <?php foreach ([...$ayat, null] as $a): $id = $a['id'] ?? 0; ?>
  <dialog id="ayat-<?= $id ?>" aria-labelledby="judul-<?= $id ?>">
    <form method="post" class="pilih-ayat"><?= $csrf ?><input type="hidden" name="id" value="<?= $id ?>">
      <div class="kepala"><h2 id="judul-<?= $id ?>"><?= $a ? 'Ubah ayat' : 'Ayat baru' ?></h2><button type="button" data-tutup aria-label="Tutup"><?= icon('tutup') ?></button></div>
      <div class="badan">
        <label class="isian"><span>Surah</span><select name="surah">
          <?php foreach (SURAH as $no => [$nama, $jumlah]): ?><option value="<?= $no ?>" data-jumlah="<?= $jumlah ?>" <?= $no === ($a['surah'] ?? 1) ? 'selected' : '' ?>><?= $no ?>. <?= e($nama) ?> (<?= $jumlah ?> ayat)</option><?php endforeach ?>
        </select></label>
        <div class="dua"><?= angka('dari', $a['dari'] ?? 1, 1, 286, 'Dari ayat'), angka('sampai', $a['sampai'] ?? 1, 1, 286, 'Sampai ayat') ?></div>
        <div class="lihat-ayat" aria-live="polite"></div>
        <label class="isian"><span>Lama tampil (detik), kosongkan untuk otomatis</span><input type="number" inputmode="numeric" name="durasi" value="<?= e(($a['durasi'] ?? 0) ?: '') ?>" min="5" max="600" placeholder="Otomatis"></label>
        <?= saklar('is_active', (bool) ($a['is_active'] ?? 1), 'Tampilkan di TV') ?>
      </div>
      <div class="kaki">
        <button class="tombol utama" name="action" value="ayat_save">Simpan</button>
        <?php if ($a): ?><button class="tombol bahaya" name="action" value="ayat_delete" formnovalidate data-tanya="Hapus ayat ini dari TV?">Hapus</button><?php endif ?>
      </div>
    </form>
  </dialog>
  <?php endforeach ?>

<?php elseif ($hal === 'infak'): ?>
  <?php if (!$cards): ?>
  <div class="kosong"><?= icon('infak') ?><h2>Belum ada kartu infak</h2><p>Tambahkan QRIS atau nomor rekening supaya tampil di TV.</p></div>
  <?php else: ?>
  <div class="kartu daftar">
    <?php foreach ($cards as $c): ?>
    <button class="baris" data-buka="infak-<?= $c['id'] ?>">
      <?php if ($c['qr_file']): ?><img src="/uploads/<?= e($c['qr_file']) ?>" alt=""><?php else: echo icon('infak'); endif ?>
      <span><?= e($c['title']) ?><small><?= e(implode(', ', array_map(fn($a) => trim("$a[bank_name] $a[account_no]"), $c['accounts'])) ?: 'Tanpa rekening') ?></small></span>
      <?php if (!$c['is_active']): ?><em>Nonaktif</em><?php endif ?><?= icon('lanjut') ?>
    </button>
    <?php endforeach ?>
  </div>
  <?php endif ?>
  <?php foreach ([...$cards, null] as $c): $id = $c['id'] ?? 0; ?>
  <dialog id="infak-<?= $id ?>" aria-labelledby="judul-<?= $id ?>">
    <form method="post" enctype="multipart/form-data"><?= $csrf ?><input type="hidden" name="id" value="<?= $id ?>">
      <div class="kepala"><h2 id="judul-<?= $id ?>"><?= $c ? 'Ubah kartu' : 'Kartu baru' ?></h2><button type="button" data-tutup aria-label="Tutup"><?= icon('tutup') ?></button></div>
      <div class="badan">
        <label class="isian"><span>Judul</span><input name="title" value="<?= e($c['title'] ?? '') ?>" maxlength="60" placeholder="Infak Masjid" required></label>
        <?php if (!empty($c['qr_file'])): ?>
        <img class="qr" src="/uploads/<?= e($c['qr_file']) ?>" alt="QR saat ini">
        <?= saklar('hapus_gambar', false, 'Hapus QR ini') ?>
        <?php endif ?>
        <label class="isian"><span><?= empty($c['qr_file']) ? 'Gambar QR' : 'Ganti gambar QR' ?> (PNG, JPG, WebP)</span><input type="file" name="gambar" accept="image/png,image/jpeg,image/webp"></label>
        <?php foreach ([...($c['accounts'] ?? []), []] as $i => $a): ?>
        <fieldset class="rekening"><legend><?= $a ? 'Rekening ' . ($i + 1) : 'Tambah rekening' ?></legend>
          <label class="isian"><span>Bank</span><input name="accounts[<?= $i ?>][bank_name]" value="<?= e($a['bank_name'] ?? '') ?>" maxlength="60"></label>
          <label class="isian"><span>Nomor</span><input name="accounts[<?= $i ?>][account_no]" value="<?= e($a['account_no'] ?? '') ?>" maxlength="60" inputmode="numeric"></label>
          <label class="isian lebar"><span>Atas nama</span><input name="accounts[<?= $i ?>][account_name]" value="<?= e($a['account_name'] ?? '') ?>" maxlength="60"></label>
        </fieldset>
        <?php endforeach ?>
        <p class="bantu">Kosongkan nomor untuk menghapus rekening.</p>
        <div class="dua"><label class="isian"><span>Urutan tampil</span><input type="number" name="sort" value="<?= e($c['sort'] ?? count($cards) + 1) ?>"></label>
        <?= angka('durasi', $c['durasi'] ?? 20, 5, 600, 'Layar penuh (detik)') ?></div>
        <?= saklar('is_active', (bool) ($c['is_active'] ?? 1), 'Tampilkan di TV') ?>
      </div>
      <div class="kaki">
        <button class="tombol utama" name="action" value="card_save">Simpan</button>
        <?php if ($c): ?><button class="tombol bahaya" name="action" value="card_delete" formnovalidate data-tanya="Hapus kartu ini beserta QR dan rekeningnya?">Hapus</button><?php endif ?>
      </div>
    </form>
  </dialog>
  <?php endforeach ?>

<?php elseif ($hal === 'teks'): ?>
  <?php if (!$texts): ?>
  <div class="kosong"><?= icon('teks') ?><h2>Belum ada running text</h2><p>Teks akan berjalan di bagian bawah layar TV.</p></div>
  <?php else: ?>
  <div class="kartu daftar">
    <?php foreach ($texts as $t): ?>
    <button class="baris" data-buka="teks-<?= $t['id'] ?>"><?= icon('teks') ?><span><?= e($t['text']) ?></span>
      <?php if (!$t['is_active']): ?><em>Nonaktif</em><?php endif ?><?= icon('lanjut') ?></button>
    <?php endforeach ?>
  </div>
  <?php endif ?>
  <?php foreach ([...$texts, null] as $t): $id = $t['id'] ?? 0; ?>
  <dialog id="teks-<?= $id ?>" aria-labelledby="judul-<?= $id ?>">
    <form method="post"><?= $csrf ?><input type="hidden" name="id" value="<?= $id ?>">
      <div class="kepala"><h2 id="judul-<?= $id ?>"><?= $t ? 'Ubah teks' : 'Teks baru' ?></h2><button type="button" data-tutup aria-label="Tutup"><?= icon('tutup') ?></button></div>
      <div class="badan">
        <label class="isian"><span>Teks</span><textarea name="text" rows="4" maxlength="500" required><?= e($t['text'] ?? '') ?></textarea></label>
        <label class="isian"><span>Urutan tampil</span><input type="number" name="sort" value="<?= e($t['sort'] ?? count($texts) + 1) ?>"></label>
        <?= saklar('is_active', (bool) ($t['is_active'] ?? 1), 'Tampilkan di TV') ?>
      </div>
      <div class="kaki">
        <button class="tombol utama" name="action" value="text_save">Simpan</button>
        <?php if ($t): ?><button class="tombol bahaya" name="action" value="text_delete" formnovalidate data-tanya="Hapus teks ini?">Hapus</button><?php endif ?>
      </div>
    </form>
  </dialog>
  <?php endforeach ?>

<?php else: $buka = $dipilih ?? 'masjid'; ?>
  <div class="atur <?= $dipilih ? 'terbuka' : '' ?>">
    <nav class="kartu daftar" aria-label="Kategori setelan">
      <?php foreach (BAGIAN as $k => [$nama, $ket]): ?>
      <a class="baris" href="/dashboard?hal=atur&amp;bagian=<?= $k ?>" <?= $k === $buka ? 'aria-current="page"' : '' ?>><?= icon($k) ?><span><?= e($nama) ?><small><?= e($ket) ?></small></span><?= icon('lanjut') ?></a>
      <?php endforeach ?>
    </nav>
    <div class="atur-isi">
<?php if ($buka === 'masjid'): ?>
  <form method="post" class="kartu tumpuk"><?= $csrf ?>
    <h2>Profil masjid</h2>
    <div class="kisi">
      <label class="isian"><span>Nama masjid</span><input name="name" value="<?= e($s['name']) ?>" maxlength="80" required></label>
      <label class="isian"><span>Provinsi</span><select id="provinsi" data-sumber="<?= asset('kota.json') ?>" data-kota="<?= e($s['kota'] ?? '') ?>"><option value="">Pilih provinsi</option></select></label>
      <label class="isian"><span>Kabupaten/Kota</span><select id="kota" name="kota" disabled><option value="">Pilih provinsi dulu</option></select></label>
      <label class="isian"><span>Alamat yang tampil di TV</span><input name="address" value="<?= e($s['address']) ?>" maxlength="120"></label>
    </div>
    <p class="bantu">Pilih kabupaten/kota, lalu simpan. Jam sholat menyesuaikan sendiri setiap hari.</p>
    <details class="manual"><summary>Atur manual</summary>
      <div class="kisi">
      <label class="isian"><span>Lintang</span><input type="number" step="any" min="-12" max="8" name="lat" value="<?= e($s['lat']) ?>" required></label>
      <label class="isian"><span>Bujur</span><input type="number" step="any" min="94" max="142" name="lng" value="<?= e($s['lng']) ?>" required></label>
      <label class="isian"><span>Zona waktu</span><select name="tz">
        <?php foreach ([7 => 'WIB', 8 => 'WITA', 9 => 'WIT'] as $v => $l): ?><option value="<?= $v ?>" <?= $s['tz'] == $v ? 'selected' : '' ?>><?= $l ?></option><?php endforeach ?>
      </select></label>
      <label class="isian"><span>Ketinggian</span><select name="dataran">
        <?php foreach (['Biasa', 'Dataran tinggi', 'Pegunungan tinggi'] as $v => $l): ?><option value="<?= $v ?>" <?= $s['dataran'] == $v ? 'selected' : '' ?>><?= $l ?></option><?php endforeach ?>
      </select></label>
      </div>
      <p class="bantu">Terisi sendiri dari kabupaten/kota. Untuk titik masjid yang persis, tekan lama lokasinya di Google Maps, lalu salin kedua angkanya ke sini.</p>
    </details>
    <div><button class="tombol utama" name="action" value="masjid">Simpan profil</button></div>
  </form>
<?php elseif ($buka === 'tampilan'): ?>
  <form method="post" class="tumpuk" enctype="multipart/form-data"><?= $csrf ?>
    <section class="kartu">
    <fieldset class="tema"><legend>Tema</legend>
      <?php foreach (THEMES as $id => $t): ?>
      <label><input type="radio" name="theme" value="<?= $id ?>" <?= $t === $tema ? 'checked' : '' ?>>
        <span class="mini" aria-hidden="true" style="background-image: url(<?= asset("latar/$id.svg") ?>); <?php foreach ($t['css'] as $k => $v) echo "--$k: $v; " ?>"><i></i><i></i><i></i><u></u><b>18:10</b></span>
        <span><?= e($t['nama']) ?></span></label>
      <?php endforeach ?>
    </fieldset>
    </section>
    <section class="kartu"><h2>Warna</h2>
      <?= saklar('accent_on', (bool) $s['accent'], 'Pakai warna aksen sendiri') ?>
      <label class="isian"><span>Warna aksen</span><input type="color" name="accent" value="<?= e($s['accent'] ?? $tema['css']['aksen']) ?>"></label>
    </section>
    <section class="kartu tumpuk"><h2>Foto latar</h2>
      <?php if ($s['background']): ?><div><img class="latar" src="/uploads/<?= e($s['background']) ?>" alt="Foto latar saat ini"><?= saklar('hapus_gambar', false, 'Kembali ke latar bawaan') ?></div><?php endif ?>
      <label class="isian"><span>Unggah foto sendiri (menggantikan latar tema)</span><input type="file" name="gambar" accept="image/png,image/jpeg,image/webp"></label>
      <label class="isian"><span>Lapisan di atas foto: makin ke kanan, foto makin samar</span><input type="range" name="bg_dim" min="0" max="90" value="<?= e($s['bg_dim']) ?>"></label>
    </section>
    <div class="simpan"><button class="tombol utama" name="action" value="tampilan">Simpan tampilan</button></div>
  </form>
<?php elseif ($buka === 'jam'): ?>
  <form method="post" class="tumpuk" id="setelan-jam"><?= $csrf ?>
    <section class="kartu"><h2>Pratinjau</h2>
      <iframe src="/" title="Pratinjau jam" tabindex="-1"></iframe>
    </section>
    <section class="kartu tumpuk"><h2>Jam besar</h2>
      <?= ruas('format', [24 => '24 jam', 12 => '12 jam (AM/PM)'], $s['jam']['format'], 'Format'),
          ruas('ukuran', ['kecil' => 'Kecil', 'sedang' => 'Sedang', 'besar' => 'Besar'], $s['jam']['ukuran'], 'Ukuran'),
          ruas('tebal', [300 => 'Tipis', 600 => 'Sedang', 800 => 'Tebal'], $s['jam']['tebal'], 'Ketebalan angka') ?>
      <div><?= saklar('detik', $s['jam']['detik'], 'Tampilkan detik'), saklar('kedip', $s['jam']['kedip'], 'Titik dua berkedip') ?></div>
    </section>
    <section class="kartu"><h2>Tanggal</h2>
      <?= saklar('features[hijri]', $s['features']['hijri'], 'Tampilkan tanggal Hijriah'), angka('hijri_adj', $s['hijri_adj'], -3, 3, 'Koreksi Hijriah (hari)') ?>
    </section>
    <div class="simpan"><button class="tombol utama" name="action" value="jam">Simpan jam</button></div>
  </form>
<?php elseif ($buka === 'durasi'): ?>
  <form method="post" class="tumpuk"><?= $csrf ?>
    <section class="kartu"><h2>Slide layar penuh</h2>
      <p class="bantu">Tampil berurutan dari atas, lalu kembali ke jam. Tiap putaran menampilkan satu ayat bergantian.</p>
      <div class="slide-slide">
        <?= baris_slide(icon('jam'), 'Layar jam', 'Jam utama', 'durasi[jam]', $s['durasi']['jam'], DURASI['jam'][1]);
        foreach ($s['features']['event'] ? $events : [] as $ev) if ($ev['is_active'] && $ev['is_full'] && (!$ev['starts_at'] || substr($ev['starts_at'], 0, 10) >= $hariIni))
            echo baris_slide(gambar_kecil($ev['poster'], 'event'), $ev['title'], 'Event', "slide[events][$ev[id]]", $ev['durasi']);
        foreach ($s['features']['infak_penuh'] ? $cards : [] as $c) if ($c['is_active'])
            echo baris_slide(gambar_kecil($c['qr_file'], 'infak'), $c['title'], 'Infak', "slide[donation_cards][$c[id]]", $c['durasi']);
        foreach ($s['features']['ayat'] ? $ayat : [] as $a) if ($a['is_active'])
            echo baris_slide(icon('ayat'), $a['sumber'], 'Ayat, kosongkan untuk otomatis', "slide[ayat][$a[id]]", $a['durasi'] ?: '', 5, true) ?>
      </div>
    </section>
    <section class="kartu"><h2>Masuk waktu sholat dan iqomah</h2>
      <p class="bantu">Dalam menit. Slide tetap berganti saat masuk waktu dan iqomah, hitung mundurnya selalu terlihat. Saat khutbah dan sholat Jumat, layar menjadi gelap.</p>
      <?php foreach (PRAYERS as $k => $label): $p = $s['prayers'][$k]; ?>
      <fieldset class="sholat">
        <legend class="sr"><?= $label ?></legend>
        <p aria-hidden="true"><b><?= $label ?></b></p>
        <?= angka("prayers[$k][adzan]", $p['adzan'], 1, 15, 'Masuk waktu'), angka("prayers[$k][iqomah]", $p['iqomah'], 0, 60, 'Iqomah') ?>
      </fieldset>
      <?php endforeach ?>
      <fieldset class="sholat">
        <legend class="sr">Jumat</legend>
        <p aria-hidden="true"><b>Jumat</b></p>
        <?= angka('jumat_min', $s['jumat_min'], 5, 120, 'Khutbah + sholat') ?>
      </fieldset>
      <?php if ($s['features']['phases']): ?>
      <p class="bantu contoh">Lihat contoh di layar TV, memakai durasi yang sudah disimpan:</p>
      <div class="deret"><?php foreach (['adzan' => 'Masuk waktu', 'iqomah' => 'Iqomah'] as $k => $l): ?><a class="tombol" data-contoh="<?= $k ?>" href="/" target="_blank"><?= $l ?></a><?php endforeach ?></div>
      <?php else: ?>
      <p class="bantu contoh">Layar ini sedang dimatikan. Nyalakan di <a href="/dashboard?hal=atur&amp;bagian=layar">Isi layar</a>.</p>
      <?php endif ?>
    </section>
    <section class="kartu tumpuk"><h2>Kartu kecil di layar jam</h2>
      <div class="kisi"><?php foreach (['infak', 'kabar'] as $k) { [$label, $min, $max] = DURASI[$k]; echo angka("durasi[$k]", $s['durasi'][$k], $min, $max, $label); } ?></div>
    </section>
    <section class="kartu tumpuk"><h2>Running text</h2>
      <label class="isian"><span>Kecepatan: makin ke kanan makin cepat</span><input type="range" name="running_speed" min="3" max="20" value="<?= e($s['running_speed']) ?>"></label>
    </section>
    <div class="simpan"><button class="tombol utama" name="action" value="durasi">Simpan durasi</button></div>
  </form>
<?php elseif ($buka === 'layar'): ?>
  <form method="post" class="tumpuk"><?= $csrf ?>
    <?php foreach (['Kartu dan slide' => ['infak', 'infak_penuh', 'event', 'ayat', 'running'], 'Waktu sholat' => ['phases', 'jumat', 'syuruq', 'imsak']] as $judulGrup => $grup): ?>
    <section class="kartu"><h2><?= $judulGrup ?></h2><div>
      <?php foreach ($grup as $k) echo saklar("features[$k]", $s['features'][$k], FEATURES[$k]) ?>
    </div></section>
    <?php endforeach ?>
    <div class="simpan"><button class="tombol utama" name="action" value="layar">Simpan isi layar</button></div>
  </form>
<?php elseif ($buka === 'tv'): $alamat = alamat_tv(); ?>
  <section class="kartu tumpuk"><h2>Alamat layar jam</h2>
    <label class="isian"><span>Buka alamat ini di browser TV</span><input class="alamat" value="<?= e($alamat) ?>" readonly></label>
    <p class="bantu">TV harus tersambung ke WiFi atau jaringan yang sama dengan server jam.</p>
    <div><a class="tombol" href="/" target="_blank"><?= icon('layar') ?> Lihat layar TV</a></div>
  </section>
  <?php $daftarTv = q('SELECT * FROM tv ORDER BY id')->fetchAll(); $status = status_tv(); ?>
  <section class="kartu tumpuk"><h2>Buka jam otomatis di TV</h2>
    <p class="bantu">Jam terbuka sendiri setiap kali TV di daftar ini dinyalakan. Browser TV Bro ikut dipasang di TV kalau belum ada.</p>
    <div id="daftar-tv" class="tumpuk">
      <?php if ($status === null): ?>
      <div class="peringatan">Layanan pembuka TV belum berjalan. Pasang sekali saja di terminal server jam:<code class="perintah">sudo bash <?= e(dirname(__DIR__)) ?>/scripts/pasang-tv.sh</code></div>
      <?php endif ?>
      <?php if ($daftarTv): ?>
      <div class="daftar-tv">
        <?php foreach ($daftarTv as $t): $st = $t['is_active'] ? $status[$t['id']] ?? null : null; [$warna, $koneksi] = $t['is_active'] ? koneksi_tv($st['status'] ?? null) : ['', 'Nonaktif']; ?>
        <button type="button" class="baris" data-buka="tv-<?= $t['id'] ?>"><?= icon('tv') ?><span><?= e($t['nama']) ?><small><?= e($t['ip']) ?><?= $st ? ' · ' . e(STATUS_TV[$st['status']]) . ($st['dibuka'] ? ', jam dibuka ' . gmdate('H:i', $st['dibuka'] + $s['tz'] * 3600) : '') : '' ?></small></span><em class="koneksi <?= $warna ?>"><?= $koneksi ?></em><?= icon('lanjut') ?></button>
        <?php endforeach ?>
      </div>
      <?php endif ?>
    </div>
    <div><button type="button" class="tombol utama" data-buka="tv-0"><?= icon('tambah') ?> Tambah TV</button></div>
  </section>
  <?php foreach ([...$daftarTv, null] as $t): $id = $t['id'] ?? 0; ?>
  <?php /* Form terpisah, supaya Enter di isian tetap berarti Simpan */ if ($t): ?><form method="post" id="perintah-<?= $id ?>" hidden><?= $csrf ?><input type="hidden" name="id" value="<?= $id ?>"></form><?php endif ?>
  <dialog id="tv-<?= $id ?>" aria-labelledby="judul-<?= $id ?>">
    <form method="post"><?= $csrf ?><input type="hidden" name="id" value="<?= $id ?>">
      <div class="kepala"><h2 id="judul-<?= $id ?>"><?= $t ? 'Ubah TV' : 'TV baru' ?></h2><button type="button" data-tutup aria-label="Tutup"><?= icon('tutup') ?></button></div>
      <div class="badan">
        <?php if (!$t): ?>
        <div>
          <div class="temukan"><b>TV di jaringan ini</b><button type="button" class="tombol" id="pindai">Cari lagi</button></div>
          <div id="hasil-pindai" class="daftar-tv" role="status" data-ada="<?= e(json_encode(array_column($daftarTv, 'ip'))) ?>"></div>
        </div>
        <p class="bantu">Tidak ketemu? Isi sendiri di bawah ini.</p>
        <?php endif ?>
        <label class="isian"><span>Nama TV</span><input name="nama" value="<?= e($t['nama'] ?? '') ?>" maxlength="60" placeholder="TV ruang utama"></label>
        <label class="isian"><span>IP TV</span><input name="ip" value="<?= e($t['ip'] ?? '') ?>" inputmode="decimal" placeholder="192.168.1.50" autocomplete="off" required></label>
        <?= saklar('is_active', (bool) ($t['is_active'] ?? 1), 'Buka jam saat TV menyala') ?>
        <?php if ($t && $t['is_active']): ?>
        <div class="deret">
          <button class="tombol" name="action" value="tv_buka" form="perintah-<?= $id ?>">Buka jam sekarang</button>
        </div>
        <p class="bantu">Browser TV Bro dipasang otomatis di TV. Kalau statusnya "TV Bro belum terpasang", tekan tombol ini untuk mencoba lagi.</p>
        <?php endif ?>
      </div>
      <div class="kaki">
        <button class="tombol utama" name="action" value="tv_save">Simpan</button>
        <?php if ($t): ?><button class="tombol bahaya" name="action" value="tv_delete" formnovalidate data-tanya="Hapus TV ini dari daftar?">Hapus</button><?php endif ?>
      </div>
    </form>
  </dialog>
  <?php endforeach ?>
  <section class="kartu"><h2>Persiapan di TV</h2>
    <p class="bantu">Cukup sekali untuk setiap TV.</p>
    <ol class="langkah">
      <li><b>Kunci IP server dan TV</b> di pengaturan router, supaya tidak berubah.</li>
      <li><b>Nyalakan debugging di TV.</b> Biasanya: Setelan, Sistem, Tentang, lalu tekan OK 7 kali di nomor build. Setelah itu buka Opsi developer dan nyalakan debugging USB atau jaringan.</li>
      <li><b>Tekan Tambah TV di atas,</b> lalu pilih TV yang ditemukan. TV harus sedang menyala.</li>
      <li><b>Tekan Izinkan di layar TV.</b> Centang "Selalu izinkan" supaya tidak ditanya lagi.</li>
    </ol>
  </section>
  <details class="kartu manual"><summary>Cara lain: pakai prompt AI</summary>
    <div class="tumpuk">
    <p class="bantu">Untuk TV yang harus bisa membuka jam walau server sedang mati. Tempel prompt ini ke AI yang bisa menjalankan perintah, misalnya Claude Code, di komputer yang satu jaringan dengan TV.</p>
    <label class="isian"><span>IP TV</span><input id="ip-tv" inputmode="decimal" placeholder="192.168.1.50" autocomplete="off"></label>
    <label class="isian"><span>Prompt</span><textarea id="prompt-tv" rows="12" readonly data-pola="<?= e($pola = str_replace('{ALAMAT}', $alamat, file_get_contents(__DIR__ . '/prompt_tv.txt'))) ?>"><?= e($pola) ?></textarea></label>
    <div><button type="button" class="tombol utama" id="salin-prompt">Salin prompt</button></div>
    </div>
  </details>
<?php else: ?>
  <form method="post" class="kartu tumpuk"><?= $csrf ?>
    <h2>Ganti password</h2>
    <input type="hidden" name="username" autocomplete="username" value="<?= e($_SESSION['admin']) ?>">
    <label class="isian"><span>Password sekarang</span><input type="password" name="lama" autocomplete="current-password" required></label>
    <label class="isian"><span>Password baru (minimal 8 karakter)</span><input type="password" name="baru" autocomplete="new-password" minlength="8" required></label>
    <label class="isian"><span>Ulangi password baru</span><input type="password" name="ulang" autocomplete="new-password" minlength="8" required></label>
    <div><button class="tombol utama" name="action" value="password">Ganti password</button></div>
  </form>
  <form method="post" class="kartu tumpuk"><?= $csrf ?>
    <p class="bantu">Masuk sebagai <b><?= e($_SESSION['admin']) ?></b></p>
    <div><button class="tombol bahaya" name="action" value="logout"><?= icon('keluar') ?> Keluar</button></div>
  </form>
<?php endif ?>
    </div>
  </div>
<?php endif ?>
  </main>
  <?php if ($hal === 'event'): ?>
  <footer class="catatan">Event bertanggal hilang sendiri dari TV setelah harinya lewat.</footer>
  <?php elseif ($hal === 'ayat'): ?>
  <footer class="catatan">Ayat tampil bergantian di layar penuh, satu ayat tiap putaran slide. <a href="/dashboard?hal=atur&amp;bagian=durasi">Atur durasi</a><br>Teks Arab dari <a href="https://tanzil.net" target="_blank" rel="noopener">Tanzil Project</a>, terjemahan Kementerian Agama RI.</footer>
  <?php endif ?>
</div>
<script>
  const s = <?= json_encode($s, JSON_HEX_TAG | JSON_HEX_AMP) ?>;
  const jamServer = <?= (int) (microtime(true) * 1000) ?>;
</script>
<script src="<?= asset('hisab.js') ?>"></script>
<script src="<?= asset('dashboard.js') ?>"></script>
</body>
<?php endif ?>
</html>
