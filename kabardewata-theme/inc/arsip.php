<?php
/**
 * Artikel pindahan dari arsip lama (kabardewata.com/arsip, CouchCMS).
 *
 * Media artikel arsip tidak dipindahkan: gambar tetap dimuat dari
 * /arsip/uploads/. Setiap artikel pindahan membawa penanda HTML di awal
 * isinya, misalnya:
 *
 *   <!-- kd-arsip src="https://kabardewata.com/arsip/berita/.../judul.html"
 *        img="https://kabardewata.com/arsip/uploads/image/foto.jpg" views="366" -->
 *
 * Dari penanda itu tema mengambil gambar utama, jumlah pembaca lama, dan
 * alamat lama untuk pengalihan.
 *
 * @package Kabardewata
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Data penanda arsip sebuah artikel, atau array kosong.
 *
 * @param int|WP_Post|null $post Artikel.
 * @return array{src?:string,img?:string,views?:int}
 */
function kd_arsip( $post = null ) {
	static $cache = array();
	$post = get_post( $post );
	if ( ! $post ) {
		return array();
	}
	if ( isset( $cache[ $post->ID ] ) ) {
		return $cache[ $post->ID ];
	}
	$out  = array();
	$head = substr( (string) $post->post_content, 0, 600 );
	if ( 0 === strpos( ltrim( $head ), '<!-- kd-arsip ' ) && preg_match( '/<!-- kd-arsip (.*?)-->/s', $head, $m ) ) {
		preg_match_all( '/(\w+)="([^"]*)"/', $m[1], $pairs, PREG_SET_ORDER );
		foreach ( $pairs as $p ) {
			$out[ $p[1] ] = html_entity_decode( $p[2], ENT_QUOTES, 'UTF-8' );
		}
		if ( isset( $out['views'] ) ) {
			$out['views'] = (int) $out['views'];
		}
		// Gambar hanya diterima dari folder arsip situs ini.
		if ( isset( $out['img'] ) ) {
			$host = wp_parse_url( $out['img'], PHP_URL_HOST );
			$path = (string) wp_parse_url( $out['img'], PHP_URL_PATH );
			$ok   = in_array( $host, array( wp_parse_url( home_url(), PHP_URL_HOST ), 'kabardewata.com', 'www.kabardewata.com' ), true );
			if ( ! $ok || 0 !== strpos( $path, '/arsip/' ) ) {
				unset( $out['img'] );
			}
		}
	}
	$cache[ $post->ID ] = $out;
	return $out;
}

/**
 * URL gambar utama dari arsip bila artikel tidak punya gambar unggulan.
 *
 * @param int|WP_Post|null $post Artikel.
 */
function kd_arsip_img( $post = null ) {
	$a = kd_arsip( $post );
	return isset( $a['img'] ) ? $a['img'] : '';
}

/**
 * Tag <img> untuk gambar arsip.
 *
 * @param string $url   URL gambar.
 * @param bool   $eager Dimuat segera.
 * @param string $alt   Teks alternatif.
 */
function kd_arsip_img_tag( $url, $eager = false, $alt = '' ) {
	return sprintf(
		'<img src="%s" alt="%s" loading="%s" decoding="async"%s>',
		esc_url( $url ),
		esc_attr( $alt ),
		$eager ? 'eager' : 'lazy',
		$eager ? ' fetchpriority="high"' : ''
	);
}

/**
 * Pengunjung lama yang membuka alamat arsip (bila aplikasi arsip kelak
 * dimatikan dan permintaan sampai ke WordPress) diarahkan ke artikel
 * barunya berdasarkan slug.
 */
function kd_arsip_redirect() {
	$path = strtolower( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	// Hanya untuk alamat yang tidak dikenali WordPress: 404, atau alamat
	// asing yang oleh sebagian server dibaca sebagai beranda.
	$lost = is_404() || ( ( is_front_page() || is_home() ) && '/' !== rtrim( $path, '/' ) . '/' );
	if ( ! $lost ) {
		return;
	}

	// Alamat artikel lama, baik di /arsip/ maupun di akar domain (masa
	// CouchCMS): /berita/berita-utama/ekonomi/judul.html, /headlines/judul.html.
	if ( preg_match( '#^/(?:arsip/)?(?:berita|headlines)/(?:[^/]+/)*([a-z0-9_-]+)\.html?$#', $path, $m ) ) {
		$found = get_posts(
			array(
				'name'           => sanitize_title( $m[1] ),
				'post_type'      => 'post',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
				'no_found_rows'  => true,
			)
		);
		if ( $found ) {
			wp_safe_redirect( get_permalink( $found[0] ), 301 );
			exit;
		}
		return;
	}

	// Halaman daftar lama (/berita/berita-utama/sosial/?pg=9, /berita/1647/)
	// ke kategori yang setara, atau ke beranda. Ini juga mencegah WordPress
	// menebak artikel yang tidak berhubungan.
	if ( preg_match( '#^/(?:arsip/)?(berita|headlines)(?:/([^.]*))?/?$#', $path, $m ) ) {
		$target = home_url( '/' );
		$parts  = array_reverse( array_filter( explode( '/', isset( $m[2] ) ? $m[2] : '' ) ) );
		$map    = apply_filters( 'kd_arsip_folder_map', kd_arsip_folder_map() );
		foreach ( $parts as $part ) {
			if ( isset( $map[ $part ] ) ) {
				$cat = get_category_by_slug( $map[ $part ] );
				if ( $cat ) {
					$target = get_category_link( $cat );
					break;
				}
			}
		}
		wp_safe_redirect( $target, 301 );
		exit;
	}
}

/**
 * Folder CouchCMS lama → slug kategori WordPress.
 */
function kd_arsip_folder_map() {
	return array(
		'ekonomi'           => 'ekonomi',
		'entrepreneur'      => 'bisnis',
		'bisnis-bali'       => 'bisnis',
		'produk'            => 'bisnis',
		'hospitality'       => 'bisnis',
		'restoran'          => 'bisnis',
		'cafe'              => 'bisnis',
		'jasa'              => 'bisnis',
		'property'          => 'bisnis',
		'tato-studio'       => 'bisnis',
		'taman-rekreasi'    => 'travel',
		'sosial'            => 'sosbud',
		'sejarah-hari-ini'  => 'sosbud',
		'kriminal'          => 'sosbud',
		'pariwisata'        => 'pariwisata',
		'travel'            => 'travel',
		'kuliner'           => 'travel',
		'teknologi'         => 'teknologi',
		'sport'             => 'sport',
		'kesehatan'         => 'kesehatan',
		'pendidikan'        => 'pendidikan',
		'politik'           => 'politik',
		'lainnya'           => 'lainnya',
		'loker'             => 'lainnya',
		'resensi-buku-film' => 'lainnya',
		'curhat-zodiak'     => 'lainnya',
		'opini'             => 'lainnya',
		'cerita-bersambung' => 'lainnya',
	);
}
add_action( 'template_redirect', 'kd_arsip_redirect', 0 );

/**
 * Penanda arsip tidak perlu ikut tercetak di halaman.
 *
 * @param string $content Isi artikel.
 */
function kd_arsip_strip_marker( $content ) {
	return 0 === strpos( ltrim( $content ), '<!-- kd-arsip ' ) ? preg_replace( '/^\s*<!-- kd-arsip .*?-->\s*/s', '', $content, 1 ) : $content;
}
add_filter( 'the_content', 'kd_arsip_strip_marker', 1 );

/**
 * Foto arsip dipakai sebagai gambar pratinjau (Open Graph/Twitter) oleh
 * Rank Math, yang biasanya hanya membaca gambar dari Media.
 *
 * @param object $image Objek gambar Rank Math (RankMath\OpenGraph\Image).
 */
function kd_arsip_og_image( $image ) {
	if ( ! is_singular( 'post' ) || has_post_thumbnail( get_queried_object_id() ) ) {
		return;
	}
	$url = kd_arsip_img( get_queried_object_id() );
	if ( $url && is_object( $image ) && method_exists( $image, 'add_image' ) ) {
		$image->add_image( $url );
	}
}
add_action( 'rank_math/opengraph/facebook/add_images', 'kd_arsip_og_image' );
add_action( 'rank_math/opengraph/twitter/add_images', 'kd_arsip_og_image' );
