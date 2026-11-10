# Kabardewata

Tema WordPress untuk [kabardewata.com](https://kabardewata.com/) — portal berita yang sangat ringan di mobile dan siap Google AdSense.

Tema ada di folder [`kabardewata-theme/`](kabardewata-theme/).

## Apa yang berubah dibanding tampilan lama (Astra + Elementor)

| | Lama | Tema ini |
|---|---|---|
| Berkas CSS di beranda | 40+ | 0 (satu blok CSS inline ±11 KB) |
| JavaScript tema / jQuery | Elementor, Swiper, jQuery, Font Awesome | tidak ada |
| Font | Google Fonts (Karla, Rubik) + Font Awesome | font sistem + ikon SVG inline |
| HTML beranda | ±364 KB | ±50 KB |
| Request beranda (mobile) | ±130 | ±17 (hampir semuanya gambar) |

Angka "tema ini" diukur di WordPress lokal dengan 40 artikel salinan dari situs, belum termasuk skrip Site Kit/AdSense.

## Fitur

- **Beranda berita**: berita utama + 4 berita pendamping, daftar "Berita Terbaru" berhalaman, blok per kanal (otomatis 4 kategori teratas atau pilih sendiri).
- **Header menempel** dengan logo, pencarian, dan menu — dibuat dengan `<details>`, tanpa JavaScript.
- **Strip kanal** yang bisa digeser di bawah header.
- **Halaman artikel**: breadcrumb (Rank Math bila aktif), penulis dan tanggal berbahasa Indonesia, tautan "Baca juga" di dalam teks, topik, tombol bagikan (tautan biasa), 6 berita terkait, kolom "Terkini".
- **Gambar hemat kuota**: `srcset`/`sizes` mengikuti lebar kolom, lazy-load, dan gambar utama diprioritaskan (LCP). Memakai ukuran gambar bawaan WordPress, jadi **tidak perlu regenerate thumbnail**.
- **Mode ringan** (aktif secara bawaan): CSS/JS Elementor, PRO Elements, Header Footer Elementor, Font Awesome, Google Fonts, dan jQuery tidak dimuat di beranda, arsip, dan artikel. Header/footer Elementor lama dinonaktifkan. Halaman yang memang dibangun dengan Elementor tetap tampil normal.

## AdSense

Atur di **Tampilan → Sesuaikan → Kabardewata: Iklan / AdSense**.

- 9 posisi: bawah menu, beranda (2), dalam daftar berita, artikel (bawah foto, setelah paragraf ke-3, setelah paragraf ke-8, setelah isi), dan sidebar menempel.
- Tiap posisi diisi **ID slot** (angka saja) atau **kode iklan/banner lengkap**. Posisi kosong tidak dicetak.
- Setiap slot punya tinggi yang sudah dipesan, sehingga tata letak tidak bergeser saat iklan muncul (CLS 0 pada pengujian lokal).
- Iklan dalam artikel hanya disisipkan di antara paragraf dan hanya bila masih tersisa minimal dua paragraf setelahnya.
- Iklan **tidak** tampil di halaman 404, hasil pencarian kosong, pratinjau, dan halaman statis (Tentang, Kontak, Kebijakan Privasi).
- Label slot memakai "Advertisement", salah satu label yang diizinkan AdSense.
- Bila Site Kit sudah memasang skrip AdSense, biarkan opsi "Muat skrip AdSense dari tema" mati agar tidak ganda.

### Yang masih perlu disiapkan di luar tema

1. **Halaman Kebijakan Privasi** (wajib untuk AdSense), serta Tentang Kami, Redaksi, Kontak, dan Pedoman Media Siber. Masukkan ke menu lokasi **Menu footer**.
2. Hapus halaman contoh yang tidak relevan (`Typography`, `Refund and Returns Policy`, `Podcasts`).
3. Rapikan kategori kosong (`Politik`, `Travel`, `Viral`) — halaman arsip kosong tidak baik untuk peninjauan AdSense.
4. Setelah semua stabil, pertimbangkan menonaktifkan Elementor/PRO Elements/Header Footer Elementor/Font Awesome sepenuhnya bila tidak ada halaman yang masih memakainya.

## Pemasangan

1. Buat zip dari folder tema dengan nama folder `kabardewata`:

   ```bash
   cp -r kabardewata-theme kabardewata && zip -r kabardewata.zip kabardewata && rm -r kabardewata
   ```

2. Di wp-admin: **Tampilan → Tema → Tambah Tema → Unggah Tema**, pilih `kabardewata.zip`.
3. Klik **Pratinjau Langsung** dulu untuk memeriksa tampilan, baru **Aktifkan**.
4. **Tampilan → Menu**: pastikan lokasi *Menu utama* dan *Menu footer* terisi.
5. **Tampilan → Sesuaikan**: isi slot iklan, pilih kanal beranda, sesuaikan warna.
6. **LiteSpeed Cache → Toolbox → Purge All**.

Untuk kembali ke tampilan lama, cukup aktifkan lagi tema Astra — tema ini tidak mengubah konten atau pengaturan Elementor.

## Catatan pengujian

Diuji di WordPress lokal bersama Elementor dan Header Footer Elementor. **PRO Elements belum ikut diuji** (paketnya tidak bisa diunduh di lingkungan pengujian); tema mendaftarkan lokasi Theme Builder dan memulihkan templat tema sebagai pengaman, tetapi periksa lewat Pratinjau Langsung sebelum mengaktifkan.
