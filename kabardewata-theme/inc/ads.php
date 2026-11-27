<?php
/**
 * Iklan banner langsung (tanpa jaringan iklan pihak ketiga).
 *
 * Tiga posisi: banner di atas menu, banner melayang kiri, dan banner
 * melayang kanan. Visualnya dibuat dengan HTML/CSS di dalam tema — tidak
 * ada gambar, skrip, atau pelacak yang dimuat — dan bisa diganti dengan
 * gambar sendiri lewat Sesuaikan.
 *
 * @package Kabardewata
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Posisi banner dan pengiklan bawaannya.
 */
function kd_banners() {
	return array(
		'top'   => array(
			'label' => __( 'Banner di atas menu', 'kabardewata' ),
			'name'  => 'Lightandpulse',
			'url'   => 'https://lightandpulse.com/',
		),
		'left'  => array(
			'label' => __( 'Banner melayang kiri', 'kabardewata' ),
			'name'  => 'uvasara.com',
			'url'   => 'https://uvasara.com/',
		),
		'right' => array(
			'label' => __( 'Banner melayang kanan', 'kabardewata' ),
			'name'  => 'Medkliniku',
			'url'   => 'https://medkliniku.com/',
		),
	);
}

/**
 * Banner tampil di halaman ini? Halaman kosong (404) dan halaman yang
 * dibangun dengan page builder dibiarkan bersih.
 *
 * @param string $pos Posisi.
 */
function kd_banner_on( $pos ) {
	if ( ! get_theme_mod( 'kd_banner_' . $pos, true ) || is_404() ) {
		return false;
	}
	return (bool) apply_filters( 'kd_banner_on', true, $pos );
}

/**
 * Isi banner: gambar kustom bila diisi, selain itu visual bawaan.
 *
 * @param string $pos Posisi.
 */
function kd_banner_inner( $pos ) {
	$img = esc_url( get_theme_mod( 'kd_banner_' . $pos . '_img', '' ) );
	$b   = kd_banners()[ $pos ];
	if ( $img ) {
		return '<img src="' . $img . '" alt="' . esc_attr( $b['name'] ) . '" loading="' . ( 'top' === $pos ? 'eager' : 'lazy' ) . '" decoding="async">';
	}

	switch ( $pos ) {
		case 'top':
			return '<span class="lp-logo" aria-hidden="true">' . kd_lp_mark( 18 ) . '</span>'
				. '<span class="lp-txt"><b>lightandpulse</b><span>Brightens up <em>your brand.</em> Digital agency from Bali, since 2012.</span></span>'
				. '<span class="adv-cta">Start a project <i>→</i></span>';

		case 'left':
			return '<span class="uv-top"><svg class="uv-leaf" viewBox="0 0 20 24" width="15" height="18" aria-hidden="true"><path fill="currentColor" d="M10 0C14 5 19 9 19 15a9 9 0 0 1-18 0C1 9 6 5 10 0Z"/><path fill="none" stroke="#fdf8f5" stroke-width="1.4" stroke-linecap="round" d="M10 8v14M6.5 12.5 10 15l3.5-2.5M7.5 17.5 10 19l2.5-1.5"/></svg><b>Uvasara</b></span>'
				. '<span class="uv-arch" aria-hidden="true">'
				. '<span class="uv-feed"><i>✅ Bu Made konfirmasi hadir</i><i>📸 Wayan menambah 3 foto</i><i>💌 Komang mengirim ucapan</i></span>'
				. '<span class="uv-phone"><em>Galeri Tamu</em><strong>Reuni 2010</strong><span class="uv-tiles"><i></i><i></i><i></i><i></i></span></span>'
				. '<span class="uv-qr"><b></b>Tamu pindai QR</span>'
				. '</span>'
				. '<span class="adv-eye">Undangan digital</span>'
				. '<span class="uv-h">Buat undangan digital untuk <em>acara yang ingin dikenang.</em></span>'
				. '<span class="adv-p">Pawiwahan, upacara adat, ulang tahun, hingga acara bisnis. Kelola RSVP dan kumpulkan foto tamu lewat QR.</span>'
				. '<span class="adv-cta">Buat pratinjau gratis <i>→</i></span>'
				. '<span class="adv-brand">uvasara.com</span>';

		default:
			return '<span class="mk-top"><b>Med</b><b>kliniku</b></span>'
				. '<span class="adv-eye">Sistem pendaftaran pasien klinik</span>'
				. '<span class="mk-h">Manajemen pasien &amp; klinik, <em>tertata dengan rapi</em></span>'
				. '<span class="mk-win" aria-hidden="true"><span class="mk-bar"><i></i><i></i><i></i><small>Antrean hari ini</small></span>'
				. '<span class="mk-row"><b>A-07</b><s></s><em class="now">Dipanggil</em></span>'
				. '<span class="mk-row"><b>A-08</b><s></s><em>Menunggu</em></span>'
				. '<span class="mk-row"><b>A-09</b><s></s><em class="ok">Terdaftar</em></span></span>'
				. '<span class="mk-list"><i>Pendaftaran online</i><i>Rekam medis terenkripsi</i><i>Mulai dari satu klinik</i></span>'
				. '<span class="adv-cta">Minta demo <i>→</i></span>'
				. '<span class="adv-brand">medkliniku.com</span>';
	}
}

/**
 * Tanda logo Lightandpulse (garis luar).
 *
 * @param int $size Tinggi dalam piksel.
 */
function kd_lp_mark( $size = 20 ) {
	return '<svg viewBox="0 0 24 26" width="' . (int) round( $size * 24 / 26 ) . '" height="' . (int) $size . '" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linejoin="round" aria-hidden="true"><path d="M12 2.5 22 21.2c.8 1.6-.5 2.6-2 2.3-2.4-.5-3.6-2.6-5.1-4.7-1.5-2-4.3-2-5.8 0C7.6 20.9 6.4 23 4 23.5c-1.5.3-2.8-.7-2-2.3Z"/></svg>';
}

/**
 * Tautan banner.
 *
 * @param string $pos Posisi.
 */
function kd_banner_link( $pos ) {
	$b   = kd_banners()[ $pos ];
	$url = get_theme_mod( 'kd_banner_' . $pos . '_url', '' );
	$url = $url ? $url : $b['url'];
	return sprintf(
		'<a class="adv adv-%1$s" href="%2$s" target="_blank" rel="sponsored noopener" aria-label="%3$s">%4$s</a>',
		esc_attr( $pos ),
		esc_url( $url ),
		/* translators: %s: nama pengiklan */
		esc_attr( sprintf( __( 'Iklan: %s', 'kabardewata' ), $b['name'] ) ),
		kd_banner_inner( $pos ) // phpcs:ignore WordPress.Security.EscapeOutput
	);
}

/**
 * Banner di atas menu.
 */
function kd_banner_top() {
	if ( ! kd_banner_on( 'top' ) ) {
		return;
	}
	echo '<div class="topad"><span class="ad-label">' . esc_html__( 'Iklan', 'kabardewata' ) . '</span>' . kd_banner_link( 'top' ) . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
}

/**
 * Banner melayang kiri dan kanan. Di layar lebar keduanya menempel di sisi
 * halaman; di layar sempit (ponsel, tablet, laptop) tampil sebagai dua
 * kartu di atas footer supaya tidak menutupi berita. Tombol tutup memakai
 * checkbox, tanpa JavaScript.
 */
function kd_banner_rails() {
	if ( kd_is_builder_view() ) {
		return;
	}
	$out = '';
	foreach ( array( 'left', 'right' ) as $pos ) {
		if ( ! kd_banner_on( $pos ) ) {
			continue;
		}
		$out .= sprintf(
			'<aside class="rail rail-%1$s"><input type="checkbox" id="rail-x-%1$s" class="rail-x" aria-label="%2$s"><label for="rail-x-%1$s" title="%2$s">×</label><span class="ad-label">%3$s</span>%4$s</aside>',
			esc_attr( $pos ),
			esc_attr__( 'Tutup iklan', 'kabardewata' ),
			esc_html__( 'Iklan', 'kabardewata' ),
			kd_banner_link( $pos ) // phpcs:ignore WordPress.Security.EscapeOutput
		);
	}
	if ( $out ) {
		echo '<div class="rails">' . $out . '</div>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

/**
 * AdSense dimatikan: tag dari Site Kit diblokir dan skrip AdSense yang
 * didaftarkan plugin lain tidak dicetak.
 */
function kd_block_adsense() {
	if ( get_theme_mod( 'kd_block_adsense', true ) ) {
		add_filter( 'googlesitekit_adsense_tag_blocked', '__return_true' );
		add_filter( 'googlesitekit_adsense_tag_amp_blocked', '__return_true' );
		add_filter( 'script_loader_tag', 'kd_strip_adsense_tag', 20, 3 );
		add_action( 'template_redirect', 'kd_adsense_buffer', 1 );
		add_filter( 'wp_script_attributes', 'kd_strip_adsense_attr', 99 );
		add_filter( 'wp_resource_hints', 'kd_strip_adsense_hint', 99 );
	}
}
add_action( 'after_setup_theme', 'kd_block_adsense' );

/**
 * Buang tag skrip AdSense yang masuk antrean WordPress.
 *
 * @param string $tag    Tag HTML.
 * @param string $handle Nama aset.
 * @param string $src    URL aset.
 */
function kd_strip_adsense_tag( $tag, $handle, $src ) {
	return ( $src && false !== strpos( $src, 'pagead2.googlesyndication.com' ) ) ? '' : $tag;
}

/**
 * Jaring pengaman untuk skrip AdSense yang dicetak langsung ke halaman.
 */
function kd_adsense_buffer() {
	if ( is_admin() || is_feed() || wp_doing_ajax() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return;
	}
	ob_start(
		function ( $html ) {
			if ( false === strpos( $html, 'pagead2.googlesyndication.com' ) ) {
				return $html;
			}
			$clean = preg_replace( '#<script\b[^>]*pagead2\.googlesyndication\.com[^>]*>\s*</script>#i', '', $html );
			return null === $clean ? $html : $clean;
		}
	);
}

/**
 * Site Kit mencetak tag AdSense lewat wp_print_script_tag(); kosongkan
 * sumbernya di sana juga, sebagai lapis kedua selain penyaring halaman.
 *
 * @param array $attr Atribut tag skrip.
 */
function kd_strip_adsense_attr( $attr ) {
	if ( ! empty( $attr['src'] ) && false !== strpos( $attr['src'], 'pagead2.googlesyndication.com' ) ) {
		return array( 'type' => 'text/plain' );
	}
	return $attr;
}

/**
 * Buang petunjuk koneksi awal ke server AdSense.
 *
 * @param array $urls URL petunjuk.
 */
function kd_strip_adsense_hint( $urls ) {
	foreach ( $urls as $k => $u ) {
		$href = is_array( $u ) ? ( isset( $u['href'] ) ? $u['href'] : '' ) : $u;
		if ( false !== strpos( (string) $href, 'googlesyndication.com' ) ) {
			unset( $urls[ $k ] );
		}
	}
	return $urls;
}
