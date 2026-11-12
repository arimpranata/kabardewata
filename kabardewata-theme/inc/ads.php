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
			'name'  => 'Kliniku',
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
			return '<span class="lp-pulse" aria-hidden="true"><svg viewBox="0 0 120 32" width="120" height="32" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M2 16h26l7-11 9 22 8-17 5 6h20l5-8 6 14 4-6h26"/></svg></span>'
				. '<span class="lp-txt"><b>Lightandpulse</b><span>Brightens up your brand. Digital agency from Bali, since 2012.</span></span>'
				. '<span class="adv-cta">Start a project <i>→</i></span>';

		case 'left':
			return '<span class="adv-eye">Undangan digital</span>'
				. '<span class="uv-art" aria-hidden="true"><span class="uv-card"><i></i><i></i><i></i><b></b></span></span>'
				. '<span class="adv-h">Satu undangan. Kenangan dari semua sudut.</span>'
				. '<span class="adv-p">Untuk pawiwahan &amp; acara keluarga. Tamu memotret lewat QR, tanpa aplikasi.</span>'
				. '<span class="adv-cta">Coba pratinjau gratis</span>'
				. '<span class="adv-brand">uvasara.com</span>';

		default:
			return '<span class="adv-eye">Sistem untuk klinik</span>'
				. '<span class="kl-art" aria-hidden="true"><span><b>1</b><i>08.00</i><em>Selesai</em></span><span><b>2</b><i>08.30</i><em class="now">Diperiksa</em></span><span><b>3</b><i>09.00</i><em class="wait">Menunggu</em></span></span>'
				. '<span class="adv-h">Pasien daftar dari rumah.</span>'
				. '<span class="adv-p">Pendaftaran online, antrean, rekam medis, dan jadwal kontrol dalam satu tempat.</span>'
				. '<span class="adv-cta">Minta demo</span>'
				. '<span class="adv-brand">klinik<b>ku</b> · medkliniku.com</span>';
	}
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
