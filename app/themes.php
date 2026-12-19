<?php
/**
 * Tema layar TV. 'css' dikirim ke TV sebagai variabel CSS (lihat tv.css), 'dasbor' = warna utama dashboard.
 * Tiap tema punya gambar public/assets/latar/<id>.svg. Menambah tema cukup di sini plus gambarnya.
 *   alas: RGB lapisan di atas latar · lapis: pekatnya (0-1) · aksen: isian sorotan · warna: tulisan berwarna
 */
const TERANG = ['tinta' => '#1d1a15', 'redup' => '#5d564a', 'alas' => '253 250 244', 'lapis' => '.45', 'kartu' => 'rgb(255 255 255 / .9)',
    'garis' => 'rgb(0 0 0 / .1)', 'batas' => 'transparent', 'sudut' => '1rem', 'bayang' => '0 .4rem 1.6rem rgb(0 0 0 / .12)'];
const GELAP = ['tinta' => '#faf6ee', 'redup' => '#cfc9be', 'alas' => '10 12 18', 'lapis' => '.15', 'kartu' => 'rgb(12 16 28 / .78)',
    'garis' => 'rgb(255 255 255 / .15)', 'batas' => 'transparent', 'sudut' => '1rem', 'bayang' => '0 .4rem 1.6rem rgb(0 0 0 / .3)'];

const THEMES = [
    'pasir' => ['nama' => 'Pasir', 'gelap' => false, 'dasbor' => '#0a7f58',
        'css' => ['aksen' => '#9a5200', 'warna' => '#9a5200'] + TERANG],
    'zamrud' => ['nama' => 'Zamrud', 'gelap' => false, 'dasbor' => '#0a7f58',
        'css' => ['aksen' => '#08734f', 'warna' => '#08734f', 'tinta' => '#10291f', 'redup' => '#476558', 'alas' => '246 254 250', 'lapis' => '.35', 'sudut' => '1.6rem'] + TERANG],
    'langit' => ['nama' => 'Langit', 'gelap' => false, 'dasbor' => '#1d5fbf',
        'css' => ['aksen' => '#1a55b0', 'warna' => '#1a55b0', 'tinta' => '#0f2444', 'redup' => '#4a6080', 'alas' => '246 250 255', 'lapis' => '.35'] + TERANG],
    'mawar' => ['nama' => 'Mawar', 'gelap' => false, 'dasbor' => '#b02d58',
        'css' => ['aksen' => '#a8264f', 'warna' => '#a8264f', 'tinta' => '#3a1420', 'redup' => '#7a5058', 'alas' => '255 248 245', 'lapis' => '.35', 'sudut' => '1.6rem'] + TERANG],
    'lavender' => ['nama' => 'Lavender', 'gelap' => false, 'dasbor' => '#6a3fb5',
        'css' => ['aksen' => '#5f37a6', 'warna' => '#5f37a6', 'tinta' => '#271a42', 'redup' => '#665a80', 'alas' => '252 249 255', 'lapis' => '.35'] + TERANG],
    'putih' => ['nama' => 'Putih Bersih', 'gelap' => false, 'dasbor' => '#2f3a45',
        'css' => ['aksen' => '#161616', 'warna' => '#161616', 'tinta' => '#161616', 'redup' => '#666', 'alas' => '255 255 255', 'lapis' => '0', 'kartu' => '#fff', 'batas' => '#d4d4d0', 'sudut' => '.3rem', 'bayang' => 'none'] + TERANG],
    'malam' => ['nama' => 'Malam', 'gelap' => true, 'dasbor' => '#2c4a8f',
        'css' => ['aksen' => '#f0c060', 'warna' => '#ffd98a', 'alas' => '8 14 34'] + GELAP],
    'senja' => ['nama' => 'Senja', 'gelap' => true, 'dasbor' => '#b4481e',
        'css' => ['aksen' => '#ffa24d', 'warna' => '#ffc27d', 'redup' => '#e6cbd0', 'alas' => '38 14 48', 'lapis' => '.38', 'kartu' => 'rgb(42 18 52 / .84)', 'sudut' => '1.4rem'] + GELAP],
    'madinah' => ['nama' => 'Madinah', 'gelap' => true, 'dasbor' => '#0b6a4e',
        'css' => ['aksen' => '#e6bf67', 'warna' => '#f3d68f', 'redup' => '#b9d3c6', 'alas' => '3 37 28', 'kartu' => 'rgb(3 34 26 / .86)', 'batas' => 'rgb(230 191 103 / .5)', 'sudut' => '1.4rem'] + GELAP],
    'samudra' => ['nama' => 'Samudra', 'gelap' => true, 'dasbor' => '#0b6a94',
        'css' => ['aksen' => '#5fd0ef', 'warna' => '#8fe3f8', 'redup' => '#b3cfe0', 'alas' => '4 24 47', 'kartu' => 'rgb(4 26 50 / .84)'] + GELAP],
    'hitam' => ['nama' => 'Hitam Emas', 'gelap' => true, 'dasbor' => '#7d5c12',
        'css' => ['aksen' => '#d8b25c', 'warna' => '#fff', 'redup' => '#b5ab95', 'alas' => '0 0 0', 'kartu' => 'rgb(10 10 10 / .88)', 'batas' => 'rgb(216 178 92 / .6)', 'sudut' => '.3rem', 'bayang' => 'none'] + GELAP],
    'marun' => ['nama' => 'Marun', 'gelap' => true, 'dasbor' => '#8f1f3b',
        'css' => ['aksen' => '#f0c27c', 'warna' => '#f8d8a4', 'redup' => '#e0bfc4', 'alas' => '44 6 17', 'kartu' => 'rgb(44 6 17 / .84)', 'batas' => 'rgb(240 194 124 / .35)'] + GELAP],
];

function tema(array $s): array
{
    return THEMES[$s['theme']] ?? THEMES[DEFAULTS['theme']];
}
