<?php
/**
 * Slot iklan (Google AdSense atau banner langsung).
 *
 * Setiap slot punya tinggi yang sudah dipesan di CSS supaya tata letak tidak
 * bergeser saat iklan muncul (CLS), dan slot yang kosong tidak dicetak sama
 * sekali sehingga tidak ada kotak kosong.
 *
 * @package Kabardewata
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Daftar posisi iklan.
 */
function kd_ad_positions() {
	return array(
		'header'         => __( 'Bawah menu (semua halaman)', 'kabardewata' ),
		'home_1'         => __( 'Beranda: setelah berita utama', 'kabardewata' ),
		'home_2'         => __( 'Beranda: di antara kanal', 'kabardewata' ),
		'feed'           => __( 'Di dalam daftar berita (setelah berita ke-5)', 'kabardewata' ),
		'article_top'    => __( 'Artikel: di bawah foto utama', 'kabardewata' ),
		'article_in_1'   => __( 'Artikel: setelah paragraf ke-3', 'kabardewata' ),
		'article_in_2'   => __( 'Artikel: setelah paragraf ke-8', 'kabardewata' ),
		'article_bottom' => __( 'Artikel: setelah isi berita', 'kabardewata' ),
		'sidebar'        => __( 'Sidebar (menempel saat digulir, desktop)', 'kabardewata' ),
	);
}

/**
 * ID penerbit AdSense dalam bentuk ca-pub-XXXXXXXXXXXXXXXX.
 */
function kd_adsense_client() {
	$id = preg_replace( '/[^0-9]/', '', (string) get_theme_mod( 'kd_adsense_client', '' ) );
	return $id ? 'ca-pub-' . $id : '';
}

/**
 * Jangan tampilkan iklan pada tampilan yang dilarang kebijakan AdSense
 * (halaman tanpa konten: 404, hasil pencarian kosong, pratinjau)
 * maupun halaman statis yang isinya tipis.
 */
function kd_ads_allowed() {
	if ( is_404() || is_preview() || is_customize_preview() || is_feed() ) {
		return false;
	}
	// Halaman statis (Tentang, Kontak, Kebijakan Privasi) dibiarkan bersih.
	if ( is_page() && ! is_front_page() ) {
		return false;
	}
	if ( ( is_search() || is_archive() ) && ! have_posts() ) {
		return false;
	}
	return (bool) apply_filters( 'kd_ads_allowed', true );
}

/**
 * HTML untuk satu posisi iklan, atau string kosong jika belum diisi.
 *
 * @param string $pos Nama posisi.
 */
function kd_get_ad( $pos ) {
	if ( ! kd_ads_allowed() ) {
		return '';
	}

	$val = trim( (string) get_theme_mod( 'kd_ad_' . $pos, '' ) );
	if ( '' === $val ) {
		return '';
	}

	if ( ctype_digit( $val ) ) {
		// Hanya ID slot: tema yang membuat unit iklan responsifnya.
		$client = kd_adsense_client();
		if ( ! $client ) {
			return '';
		}
		$code = sprintf(
			'<ins class="adsbygoogle" style="display:block" data-ad-client="%s" data-ad-slot="%s" data-ad-format="%s" data-full-width-responsive="true"></ins><script>(adsbygoogle=window.adsbygoogle||[]).push({});</script>',
			esc_attr( $client ),
			esc_attr( $val ),
			'sidebar' === $pos ? 'vertical' : 'auto'
		);
	} else {
		// Kode iklan lengkap atau banner (<a><img></a>) dari admin.
		$code = $val;
	}

	return '<div class="ad ad-' . esc_attr( str_replace( '_', '-', $pos ) ) . '"><span class="ad-label">Advertisement</span>' . $code . '</div>';
}

/**
 * Cetak satu posisi iklan.
 *
 * @param string $pos Nama posisi.
 */
function kd_ad( $pos ) {
	echo kd_get_ad( $pos ); // phpcs:ignore WordPress.Security.EscapeOutput
}

/**
 * Skrip AdSense dimuat sekali, async, hanya bila diminta. Bila Site Kit
 * sudah memasang skripnya, opsi ini dibiarkan mati agar tidak ganda.
 */
function kd_adsense_script() {
	$client = kd_adsense_client();
	if ( ! $client || ! get_theme_mod( 'kd_adsense_load', ! defined( 'GOOGLESITEKIT_VERSION' ) ) || ! kd_ads_allowed() ) {
		return;
	}
	$src = 'https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=' . rawurlencode( $client );

	if ( get_theme_mod( 'kd_ads_strict', false ) && kd_cookie_banner_on() ) {
		// Mode ketat: skrip baru dipasang setelah pengunjung menyetujui iklan.
		printf(
			'<script>window.kdLoadAds=function(){if(window.kdAds)return;window.kdAds=1;var s=document.createElement("script");s.async=true;s.crossOrigin="anonymous";s.src=%s;document.head.appendChild(s)};if(window.kdConsent&&kdConsent.ads)kdLoadAds();</script>' . "\n",
			wp_json_encode( $src )
		);
		return;
	}

	printf(
		'<script async src="%s" crossorigin="anonymous"></script>' . "\n", // phpcs:ignore WordPress.WP.EnqueuedResources
		esc_url( $src )
	);
}
add_action( 'wp_head', 'kd_adsense_script', 20 );

/**
 * Sambungan lebih awal ke server iklan bila ada slot yang terisi.
 *
 * @param array  $urls URL.
 * @param string $rel  Jenis hint.
 */
function kd_ad_hints( $urls, $rel ) {
	if ( 'preconnect' === $rel && kd_adsense_client() ) {
		$urls[] = array(
			'href' => 'https://pagead2.googlesyndication.com',
			'crossorigin',
		);
	}
	return $urls;
}
add_filter( 'wp_resource_hints', 'kd_ad_hints', 10, 2 );

/**
 * Sisipkan iklan dan tautan "Baca juga" di dalam isi artikel.
 *
 * Iklan hanya disisipkan di antara paragraf tingkat atas dan hanya bila
 * artikelnya cukup panjang, supaya porsi iklan tidak melebihi konten.
 *
 * @param string $content Isi artikel.
 */
function kd_in_article( $content ) {
	if ( ! is_singular( 'post' ) || ! in_the_loop() || ! is_main_query() ) {
		return $content;
	}

	$inserts = array();
	$related = kd_related_ids( get_the_ID() );

	if ( $related ) {
		$inserts[2] = sprintf(
			'<p class="also"><b>%s</b> <a href="%s">%s</a></p>',
			esc_html__( 'Baca juga:', 'kabardewata' ),
			esc_url( get_permalink( $related[0] ) ),
			esc_html( get_the_title( $related[0] ) )
		);
	}

	$inserts[3] = ( isset( $inserts[3] ) ? $inserts[3] : '' ) . kd_get_ad( 'article_in_1' );
	$inserts[8] = kd_get_ad( 'article_in_2' );

	$parts = explode( '</p>', $content );
	$total = count( $parts ) - 1;
	$out   = '';
	$depth = 0;
	$n     = 0;

	foreach ( $parts as $i => $part ) {
		$out .= $part;
		if ( $i >= $total ) {
			break;
		}
		$out .= '</p>';

		// Lewati paragraf di dalam kutipan, tabel, daftar, atau figure.
		$depth += preg_match_all( '#<(blockquote|table|ul|ol|figure|div)\b#i', $part );
		$depth -= preg_match_all( '#</(blockquote|table|ul|ol|figure|div)>#i', $part );
		if ( $depth > 0 ) {
			continue;
		}
		$depth = 0;
		++$n;

		// Sisakan minimal dua paragraf setelah sisipan.
		if ( ! empty( $inserts[ $n ] ) && ( $total - $i ) > 2 ) {
			$out .= $inserts[ $n ];
		}
	}

	return $out;
}
add_filter( 'the_content', 'kd_in_article', 20 );
