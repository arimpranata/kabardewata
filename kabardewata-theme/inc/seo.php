<?php
/**
 * SEO beranda dan Google News: judul H1 beranda, teks pengantar,
 * peta situs berita (/news-sitemap.xml), dan schema daftar berita.
 *
 * Kata kunci utama beranda: "berita Bali terkini".
 *
 * @package Kabardewata
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * H1 beranda.
 */
function kd_home_h1() {
	return (string) apply_filters( 'kd_home_h1', __( 'Berita Bali Terkini Hari Ini', 'kabardewata' ) );
}

/**
 * Teks pengantar di bawah H1 beranda.
 */
function kd_home_intro() {
	return (string) apply_filters(
		'kd_home_intro',
		__( 'Kabar terbaru dari Denpasar, Badung, Gianyar hingga Buleleng: peristiwa, ekonomi, pariwisata, budaya, dan kesehatan, diperbarui setiap hari.', 'kabardewata' )
	);
}

/**
 * Paragraf singkat tentang situs di footer.
 */
function kd_home_about() {
	return (string) apply_filters(
		'kd_home_about',
		__( 'Kabardewata menyajikan berita Bali terkini dan terpercaya, dari Denpasar hingga pelosok Pulau Dewata.', 'kabardewata' )
	);
}

/*
 * ---------------------------------------------------------------------
 * Peta situs Google News: artikel 48 jam terakhir (maks. 1.000).
 * https://developers.google.com/search/docs/crawling-indexing/sitemaps/news-sitemap
 * ---------------------------------------------------------------------
 */

/**
 * Sajikan /news-sitemap.xml tanpa perlu menyimpan ulang permalink.
 */
function kd_news_sitemap_serve() {
	$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	$base = trim( (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH ), '/' );
	if ( '' !== $base ) {
		$path = trim( preg_replace( '#^' . preg_quote( $base, '#' ) . '#', '', $path ), '/' );
	}
	if ( 'news-sitemap.xml' !== $path ) {
		return;
	}

	$posts = get_posts(
		array(
			'post_type'        => 'post',
			'post_status'      => 'publish',
			'posts_per_page'   => 1000,
			'orderby'          => 'date',
			'order'            => 'DESC',
			'date_query'       => array( array( 'after' => gmdate( 'Y-m-d H:i:s', time() - 2 * DAY_IN_SECONDS ), 'column' => 'post_date_gmt' ) ),
			'no_found_rows'    => true,
			'suppress_filters' => false,
		)
	);

	$name = get_bloginfo( 'name' );
	status_header( 200 );
	header( 'Content-Type: application/xml; charset=UTF-8' );
	header( 'X-Robots-Tag: noindex, follow' );
	header( 'Cache-Control: public, max-age=600' );

	echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
	echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:news="http://www.google.com/schemas/sitemap-news/0.9">' . "\n";
	foreach ( $posts as $p ) {
		if ( 'noindex' === kd_seo_robots_of( $p->ID ) ) {
			continue;
		}
		printf(
			"<url><loc>%s</loc><news:news><news:publication><news:name>%s</news:name><news:language>id</news:language></news:publication><news:publication_date>%s</news:publication_date><news:title>%s</news:title></news:news></url>\n",
			esc_url( get_permalink( $p ) ),
			esc_html( $name ),
			esc_html( get_post_time( 'c', true, $p ) ),
			esc_html( wp_strip_all_tags( get_the_title( $p ) ) )
		);
	}
	echo '</urlset>';
	exit;
}
add_action( 'parse_request', 'kd_news_sitemap_serve', 0 );

/**
 * "noindex" bila artikel diatur noindex di Rank Math.
 *
 * @param int $id ID artikel.
 */
function kd_seo_robots_of( $id ) {
	$r = get_post_meta( $id, 'rank_math_robots', true );
	return ( is_array( $r ) && in_array( 'noindex', $r, true ) ) ? 'noindex' : 'index';
}

/**
 * Daftarkan peta situs berita di robots.txt.
 *
 * @param string $out Isi robots.txt.
 */
function kd_news_sitemap_robots( $out ) {
	$line = 'Sitemap: ' . home_url( '/news-sitemap.xml' );
	if ( false === strpos( $out, $line ) ) {
		$out = rtrim( $out ) . "\n" . $line . "\n";
	}
	return $out;
}
add_filter( 'robots_txt', 'kd_news_sitemap_robots', 99 );

/**
 * Tautan peta situs berita juga dicantumkan di indeks sitemap Rank Math.
 *
 * @param string $xml Isi tambahan indeks.
 */
function kd_news_sitemap_index( $xml ) {
	return $xml . '<sitemap><loc>' . esc_url( home_url( '/news-sitemap.xml' ) ) . '</loc><lastmod>' . esc_html( gmdate( 'c' ) ) . '</lastmod></sitemap>';
}
add_filter( 'rank_math/sitemap/index', 'kd_news_sitemap_index' );

/*
 * ---------------------------------------------------------------------
 * Schema beranda: CollectionPage + ItemList berita terbaru, seperti
 * halaman indeks portal berita besar.
 * ---------------------------------------------------------------------
 */

/**
 * Ubah WebPage beranda dari Rank Math menjadi CollectionPage dan
 * tambahkan daftar 10 berita terbaru.
 *
 * @param array $data Grafik JSON-LD Rank Math.
 */
function kd_home_schema( $data ) {
	if ( ! is_front_page() || is_paged() || ! is_array( $data ) ) {
		return $data;
	}
	$ids = get_posts(
		array(
			'post_type'        => 'post',
			'posts_per_page'   => 10,
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'suppress_filters' => false,
		)
	);
	$items = array();
	foreach ( $ids as $i => $id ) {
		$items[] = array(
			'@type'    => 'ListItem',
			'position' => $i + 1,
			'url'      => get_permalink( $id ),
			'name'     => wp_strip_all_tags( get_the_title( $id ) ),
		);
	}
	foreach ( $data as $k => $entity ) {
		if ( is_array( $entity ) && isset( $entity['@type'] ) && 'WebPage' === $entity['@type'] ) {
			$data[ $k ]['@type'] = 'CollectionPage';
			$data[ $k ]['name']  = kd_home_h1() . ' - ' . get_bloginfo( 'name' );
			$data[ $k ]['about'] = array(
				'@type' => 'Place',
				'name'  => 'Bali, Indonesia',
			);
			if ( $items ) {
				$data[ $k ]['mainEntity'] = array(
					'@type'           => 'ItemList',
					'itemListOrder'   => 'https://schema.org/ItemListOrderDescending',
					'numberOfItems'   => count( $items ),
					'itemListElement' => $items,
				);
			}
		}
	}
	return $data;
}
add_filter( 'rank_math/json_ld', 'kd_home_schema', 99 );

/**
 * Tambahkan akun media sosial ke sameAs entitas Organization/NewsMediaOrganization.
 *
 * @param array $data Grafik JSON-LD Rank Math.
 */
function kd_schema_same_as( $data ) {
	if ( ! is_array( $data ) ) {
		return $data;
	}
	$urls = wp_list_pluck( kd_social_links(), 1 );
	if ( ! $urls ) {
		return $data;
	}
	foreach ( $data as $k => $entity ) {
		if ( ! is_array( $entity ) || empty( $entity['@type'] ) ) {
			continue;
		}
		$types = (array) $entity['@type'];
		if ( array_intersect( $types, array( 'Organization', 'NewsMediaOrganization' ) ) ) {
			$same                  = isset( $entity['sameAs'] ) ? (array) $entity['sameAs'] : array();
			$data[ $k ]['sameAs'] = array_values( array_unique( array_merge( $same, array_values( $urls ) ) ) );
		}
	}
	return $data;
}
add_filter( 'rank_math/json_ld', 'kd_schema_same_as', 99 );

/**
 * Halaman login (termasuk tautan login Site Kit yang sempat dirayapi
 * Google) tidak boleh masuk indeks.
 */
function kd_login_noindex() {
	header( 'X-Robots-Tag: noindex, nofollow', true );
}
add_action( 'login_init', 'kd_login_noindex' );
