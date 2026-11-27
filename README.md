# Kabardewata

Tema WordPress untuk [kabardewata.com](https://kabardewata.com/) — portal berita yang sangat ringan di mobile dan siap Google AdSense.

Tema ada di folder [`kabardewata-theme/`](kabardewata-theme/).

## Apa yang berubah dibanding tampilan lama (Astra + Elementor)

| | Lama | Tema ini |
|---|---|---|
| Berkas CSS di beranda | 40+ | 0 (satu blok CSS inline ±21 KB) |
| JavaScript tema / jQuery | Elementor, Swiper, jQuery, Font Awesome | tanpa berkas JS; hanya ±1,5 KB skrip inline untuk pilihan cookie |
| Font | Google Fonts (Karla, Rubik) + Font Awesome | font sistem + ikon SVG inline |
| HTML beranda | ±364 KB | ±70 KB |
| Request beranda (mobile) | ±130 | ±17 (hampir semuanya gambar) |

Angka "tema ini" diukur di WordPress lokal dengan 40 artikel salinan dari situs, belum termasuk skrip Site Kit/AdSense.

## Fitur

- **Gaya enerjik**: header gradien, kanal berbentuk chip, tombol pil dengan bayangan tegas yang "tertekan" saat diklik, sorotan warna pada judul saat disentuh.
- **Animasi murni CSS** (tanpa pustaka, hanya `transform`/`opacity` agar tetap ringan): kartu muncul saat digulir, foto utama bergerak pelan, teks berjalan, penanda judul berdenyut, bilah progres baca di artikel, garis pelangi di footer. Semua dimatikan otomatis bagi pengunjung yang memilih *kurangi gerakan*; efek muncul-saat-digulir hanya aktif di browser yang mendukungnya.
- **Section "🔥 Lagi Viral"**: deretan kartu potret bernomor yang bisa digeser, teks berjalan judul viral di bawah menu, dan chip "Viral" di strip kanal. Isinya diambil dari kategori berslug `viral` (atau pilih kategori lain di Sesuaikan). Section hanya tampil bila kategorinya berisi artikel — saat ini kategori **Viral di situs masih kosong**.

- **Beranda berita**: berita utama + 4 berita pendamping, daftar "Berita Terbaru" berhalaman, blok per kanal (otomatis 4 kategori teratas atau pilih sendiri).
- **Header menempel** dengan logo, pencarian, dan menu — dibuat dengan `<details>`, tanpa JavaScript.
- **Strip kanal** yang bisa digeser di bawah header.
- **Halaman artikel**: breadcrumb (Rank Math bila aktif), penulis dan tanggal berbahasa Indonesia, tautan "Baca juga" di dalam teks, topik, tombol bagikan (tautan biasa), 6 berita terkait, kolom "Terkini".
- **Gambar hemat kuota**: `srcset`/`sizes` mengikuti lebar kolom, lazy-load, dan gambar utama diprioritaskan (LCP). Memakai ukuran gambar bawaan WordPress, jadi **tidak perlu regenerate thumbnail**.
- **Mode ringan** (aktif secara bawaan): CSS/JS Elementor, PRO Elements, Header Footer Elementor, Font Awesome, Google Fonts, dan jQuery tidak dimuat di beranda, arsip, dan artikel. Header/footer Elementor lama dinonaktifkan. Halaman yang memang dibangun dengan Elementor tetap tampil normal.

## Banner iklan (tanpa AdSense)

Atur di **Tampilan → Sesuaikan → Kabardewata: Banner Iklan**.

- **Di atas menu:** Lightandpulse. **Melayang kiri:** uvasara.com. **Melayang kanan:** Medkliniku (medkliniku.com). Iklan Lightandpulse di sidebar adalah widget "Iklan" di Tampilan → Widget.
- Visual dibuat dengan HTML/CSS di dalam tema: tanpa gambar, skrip, atau pelacak. Tiap banner bisa dimatikan, diganti tautannya, atau diganti dengan gambar sendiri.
- Banner kiri/kanan menempel di sisi halaman pada layar selebar 1540px ke atas dan punya tombol tutup. Di layar lebih sempit keduanya tampil sebagai dua kartu di atas footer agar tidak menutupi berita.
- **AdSense dimatikan:** tag AdSense dari Site Kit diblokir dan skrip `pagead2.googlesyndication.com` dibuang dari halaman. Slot iklan AdSense lama sudah dihapus dari tema.

## Jumlah pembaca dan viral otomatis

Atur di **Tampilan → Sesuaikan → Kabardewata: Pembaca & Viral**.

- Halaman artikel mengirim satu permintaan kecil ke `wp-json/kd/v1/view/<id>` sehingga hitungan tetap jalan walau halaman di-cache. Satu hitungan per peramban per artikel per 24 jam.
- Yang disimpan hanya angka per artikel (meta `kd_views`); tidak ada alamat IP, cookie, atau pengenal pengunjung.
- Jumlah pembaca tampil di kartu berita (bila sudah ada pembaca) dan di halaman artikel, serta sebagai kolom "Dibaca" di daftar pos wp-admin.
- Artikel otomatis masuk kategori **Viral** saat pembacanya mencapai 500 (bisa diubah). Kategori lain tidak disentuh.
- Angka di kartu mengikuti cache halaman, jadi bisa tertinggal sampai cache diperbarui.

## Halaman Podcast

Halaman berslug `podcasts` menampilkan 12 episode podcast Indonesia yang paling ramai di YouTube (8 di beranda), diperbarui setiap 8 jam.

- Sumbernya feed publik tiap kanal (tanpa API key); daftar kanal diatur di **Sesuaikan → Kabardewata: Podcast**.
- Dari episode sepuluh hari terakhir dipilih 12 dengan laju tontonan tertinggi, paling banyak dua per kanal (dilonggarkan bila belum genap 12); YouTube Shorts dilewati.
- Gambar sampul disalin ke `uploads/kd-podcasts/`, dan video baru dimuat dari `youtube-nocookie.com` saat pengunjung menekan putar.
- Pembaruan berjalan lewat WP-Cron setiap 8 jam; bila cron tidak jalan, daftar disusun ulang saat halaman dibuka setelah lebih dari 9 jam.

## Artikel pindahan dari arsip lama

Artikel dari `kabardewata.com/arsip` (CouchCMS) dipindahkan sebagai pos WordPress biasa dengan judul, slug, tanggal, isi, deskripsi meta, dan kategori asli. Medianya tidak dipindahkan: gambar tetap dimuat dari `/arsip/uploads/`.

- Setiap artikel pindahan diawali penanda `<!-- kd-arsip src="…" img="…" views="…" -->` (tidak ikut tercetak di halaman). Dari penanda itu tema mengambil gambar utama, og:image untuk Rank Math, dan jumlah pembaca lama.
- Jumlah pembaca yang tampil = pembaca lama di arsip + pembaca baru. Aturan Viral hanya memakai pembaca baru.
- Pengalihan alamat lama: lihat `arsip-redirect.htaccess`. Bila aplikasi arsip kelak dimatikan dan permintaan sampai ke WordPress, tema juga mengalihkan `/arsip/…/judul.html` ke artikel barunya.

## Data pribadi (UU 27/2022 tentang PDP)

Atur di **Tampilan → Sesuaikan → Kabardewata: Data Pribadi (UU PDP)**.

- **Form komentar**: kolom situs web dihapus (minimisasi data); ada pemberitahuan berisi dasar pemrosesan, tujuan, jenis data, retensi, jangka waktu, penerima, dan hak subjek; kotak persetujuan tidak tercentang dan diperiksa juga di server; bukti persetujuan (waktu, versi teks, tujuan) disimpan sebagai meta komentar `kd_pdp_consent`.
- **Cookie statistik**: Google Consent Mode v2 dengan nilai awal *ditolak*, banner pilihan untuk statistik, dan tautan "Pengaturan cookie" di footer. Izin iklan selalu ditolak karena situs tidak memakai jaringan iklan.
- Tanpa Gravatar, tanpa Google Fonts, dan tombol bagikan hanya berupa tautan biasa — tidak ada data yang terkirim ke pihak ketiga sebelum pengunjung mengekliknya.

Naikkan `KD_PDP_VERSION` di `inc/privacy.php` setiap kali teks pemberitahuan diubah. Ini alat bantu, bukan nasihat hukum.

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

## Pembaruan dari GitHub (tanpa unggah manual)

Mulai v2.6.0, tema memeriksa rilis terbaru di
[github.com/arimpranata/kabardewata](https://github.com/arimpranata/kabardewata/releases)
dan WordPress menampilkannya seperti pembaruan tema biasa.

- **Merilis versi baru:** naikkan `Version:` di `kabardewata-theme/style.css`
  (dan `KD_VERSION` di `functions.php`), lalu push ke `main`. GitHub Actions
  (`.github/workflows/release.yml`) membungkus `kabardewata.zip` dan membuat
  rilis `vX.Y.Z` secara otomatis. Push tanpa kenaikan versi tidak membuat rilis.
- **Di WordPress:** Dasbor → Pembaruan → *Periksa lagi*, lalu perbarui tema
  Kabardewata. Atau nyalakan *Aktifkan pembaruan otomatis* di Tampilan → Tema →
  Kabardewata. Situs memeriksa GitHub paling sering setiap 6 jam.
- **Repositori privat:** buat fine-grained token dengan izin *Contents:
  Read-only* untuk repositori ini, lalu tambahkan di `wp-config.php`:
  `define( 'KD_GITHUB_TOKEN', 'token-anda' );`
- Versi 2.6.0 perlu diunggah manual satu kali; setelah itu pembaruan berikutnya
  datang dari GitHub.

## Catatan pengujian

Diuji di WordPress lokal bersama Elementor dan Header Footer Elementor. **PRO Elements belum ikut diuji** (paketnya tidak bisa diunduh di lingkungan pengujian); tema mendaftarkan lokasi Theme Builder dan memulihkan templat tema sebagai pengaman, tetapi periksa lewat Pratinjau Langsung sebelum mengaktifkan.
