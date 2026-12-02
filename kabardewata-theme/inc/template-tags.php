<?php
/**
 * Fungsi bantu templat.
 *
 * @package Kabardewata
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ikon SVG inline (tanpa font ikon).
 *
 * @param string $name Nama ikon.
 */
function kd_icon( $name ) {
	$paths = array(
		'menu'     => '<path d="M3 6h18M3 12h18M3 18h18"/>',
		'search'   => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
		'home'     => '<path d="M3 11 12 3l9 8v9a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z"/>',
		'clock'    => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
		'grid'     => '<rect x="3" y="3" width="7" height="7" rx="2"/><rect x="14" y="3" width="7" height="7" rx="2"/><rect x="3" y="14" width="7" height="7" rx="2"/><rect x="14" y="14" width="7" height="7" rx="2"/>',
		'flame'    => '<path d="M12 22c4 0 7-2.7 7-6.8 0-3.2-2-5.700-4.300-8.200-.300 2-1.300 3.300-2.700 3.800.500-3.500-1-6.600-4-8.800.2 3.500-3 6-3 10.500C5 18.900 8 22 12 22z"/>',
		'podcast'  => '<path d="M4 14v-2a8 8 0 0 1 16 0v2"/><rect x="3" y="14" width="5" height="7" rx="2"/><rect x="16" y="14" width="5" height="7" rx="2"/>',
		'close'    => '<path d="M6 6l12 12M18 6 6 18"/>',
		'whatsapp' => '<path fill="currentColor" stroke="none" d="M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm5.3 14.1c-.2.6-1.300 1.200-1.800 1.200-.5.100-1.100.100-1.700-.100-1.600-.5-3.600-1.600-5.300-4.300-.7-1.100-1.300-2.300-.5-3.500.4-.6.7-.6 1-.6h.6c.2 0 .4 0 .600.500l.800 2c.100.200.100.400 0 .600l-.600.800c-.2.200-.3.400-.100.700.9 1.500 2 2.400 3.500 3 .3.100.5.100.700-.100l.800-1c.2-.300.400-.200.700-.100l1.900.9c.3.100.5.200.500.400 0 .200 0 .700-.200 1.200z"/>',
		'facebook' => '<path fill="currentColor" stroke="none" d="M13.500 22v-8h2.700l.400-3.200h-3.100V8.800c0-.9.3-1.600 1.600-1.600h1.700V4.300c-.3 0-1.300-.1-2.400-.1-2.400 0-4 1.500-4 4.100v2.400H7.700V14h2.700v8z"/>',
		'x'        => '<path fill="currentColor" stroke="none" d="M17.800 3h3.100l-6.800 7.700L22 21h-6.200l-4.900-6.400L5.300 21H2.200l7.200-8.300L1.800 3h6.400l4.400 5.800zm-1.100 16.200h1.700L7.300 4.700H5.500z"/>',
		'instagram' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.500" cy="6.500" r=".6" fill="currentColor"/>',
		'telegram' => '<path fill="currentColor" stroke="none" d="M21.900 4.300 18.700 19.400c-.2 1-.9 1.300-1.700.8l-4.800-3.500-2.300 2.200c-.3.300-.5.500-1 .5l.3-4.900 8.900-8c.4-.3-.1-.5-.6-.2l-11 6.900-4.700-1.500c-1-.3-1-1 .2-1.500L20.600 3c.9-.3 1.600.2 1.300 1.300z"/>',
	);
	if ( ! isset( $paths[ $name ] ) ) {
		return '';
	}
	return '<svg class="ic" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $paths[ $name ] . '</svg>';
}

/**
 * Tanggal berbahasa Indonesia, apa pun bahasa situsnya.
 *
 * @param int|WP_Post|null $post  Artikel.
 * @param bool             $long  Bentuk panjang dengan hari dan jam.
 */
function kd_date( $post = null, $long = false ) {
	$ts = get_post_timestamp( $post );
	if ( ! $ts ) {
		return '';
	}
	$tz     = wp_timezone();
	$months = array( 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember' );
	$days   = array( 'Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu' );
	$d      = ( new DateTimeImmutable( '@' . $ts ) )->setTimezone( $tz );
	$month  = $months[ (int) $d->format( 'n' ) - 1 ];

	if ( $long ) {
		return sprintf( '%s, %s %s %s %s', $days[ (int) $d->format( 'w' ) ], $d->format( 'j' ), $month, $d->format( 'Y' ), $d->format( 'H:i' ) );
	}
	return sprintf( '%s %s %s', $d->format( 'j' ), substr( $month, 0, 3 ), $d->format( 'Y' ) );
}

/**
 * Tag <time> yang dapat dibaca mesin.
 *
 * @param int|WP_Post|null $post Artikel.
 * @param bool             $long Bentuk panjang.
 */
function kd_time( $post = null, $long = false ) {
	return sprintf( '<time datetime="%s">%s</time>', esc_attr( get_the_date( 'c', $post ) ), esc_html( kd_date( $post, $long ) ) );
}

/**
 * Kategori utama artikel (menghormati pilihan "primary" Rank Math).
 *
 * @param int|null $post_id ID artikel.
 * @return WP_Term|null
 */
function kd_primary_cat( $post_id = null ) {
	$cats = kd_cats( $post_id );
	return $cats ? $cats[0] : null;
}

/**
 * Semua kanal artikel: kanal spesifik lebih dulu (kanal utama paling depan),
 * kanal umum seperti "Berita" hanya dipakai bila tidak ada yang lain.
 *
 * @param int|null $post_id ID artikel.
 * @return WP_Term[]
 */
function kd_cats( $post_id = null ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	$cats    = get_the_category( $post_id );
	if ( ! $cats ) {
		return array();
	}
	$generic  = apply_filters( 'kd_generic_categories', array( 'berita', 'lainnya', 'uncategorized' ) );
	$specific = array();
	foreach ( $cats as $cat ) {
		if ( ! in_array( $cat->slug, $generic, true ) ) {
			$specific[] = $cat;
		}
	}
	if ( ! $specific ) {
		return array( $cats[0] );
	}
	$primary = (int) get_post_meta( $post_id, 'rank_math_primary_category', true );
	if ( $primary ) {
		usort(
			$specific,
			function ( $a, $b ) use ( $primary ) {
				return ( $b->term_id === $primary ) <=> ( $a->term_id === $primary );
			}
		);
	}
	return $specific;
}

/**
 * Label kanal. Di kartu berita paling banyak dua label (tanpa tautan,
 * karena seluruh kartu sudah berupa tautan); di halaman artikel semua kanal
 * tampil sebagai tautan.
 *
 * @param bool $link Sebagai tautan (halaman artikel).
 */
function kd_cat_label( $link = false ) {
	$cats = kd_cats();
	if ( ! $cats ) {
		return '';
	}
	if ( ! $link ) {
		$cats = array_slice( $cats, 0, 2 );
	}
	$out = '';
	foreach ( $cats as $cat ) {
		$out .= $link
			? '<a class="cat" href="' . esc_url( get_category_link( $cat ) ) . '">' . esc_html( $cat->name ) . '</a>'
			: '<span class="cat">' . esc_html( $cat->name ) . '</span>';
	}
	return '<span class="cats">' . $out . '</span>';
}

/**
 * Gambar utama dengan srcset; memakai ukuran bawaan WordPress sehingga
 * tidak perlu membuat ulang thumbnail artikel lama.
 *
 * @param string $size  Ukuran WordPress.
 * @param string $sizes Atribut sizes.
 * @param bool   $eager Gambar terpenting di layar pertama (LCP).
 */
function kd_thumb( $size, $sizes, $eager = false ) {
	if ( ! has_post_thumbnail() ) {
		$ext = kd_arsip_img();
		return $ext ? kd_arsip_img_tag( $ext, $eager ) : '<span class="ph" aria-hidden="true"></span>';
	}
	$attr = array(
		'sizes'    => $sizes,
		'alt'      => '',
		'decoding' => 'async',
		'loading'  => $eager ? 'eager' : 'lazy',
	);
	if ( $eager ) {
		$attr['fetchpriority'] = 'high';
	}
	return get_the_post_thumbnail( null, $size, $attr );
}

/**
 * Ringkasan pendek untuk kartu (tanpa HTML, dipotong per kata).
 *
 * @param int $words Jumlah kata.
 */
function kd_dek( $words = 24 ) {
	$txt = has_excerpt() ? get_the_excerpt() : wp_strip_all_tags( strip_shortcodes( get_the_content() ) );
	$txt = trim( preg_replace( '/\s+/', ' ', html_entity_decode( $txt, ENT_QUOTES, 'UTF-8' ) ) );
	return $txt ? wp_trim_words( $txt, $words, '…' ) : '';
}

/**
 * Perkiraan waktu baca (200 kata per menit).
 *
 * @param int|null $post_id ID artikel.
 */
function kd_read_time( $post_id = null ) {
	$words = str_word_count( wp_strip_all_tags( (string) get_post_field( 'post_content', $post_id ? $post_id : get_the_ID() ) ) );
	/* translators: %d: menit */
	return sprintf( __( '%d menit baca', 'kabardewata' ), max( 1, (int) round( $words / 200 ) ) );
}

/**
 * Kanal utama sebagai kicker kecil di atas judul kartu.
 */
function kd_kicker() {
	$cat = kd_primary_cat();
	return $cat ? '<span class="kick">' . esc_html( $cat->name ) . '</span>' : '';
}

/**
 * Kartu berita.
 *
 * @param string $type  lead | feature | grid | list | rank | text.
 * @param bool   $eager Gambar dimuat segera.
 */
function kd_card( $type = 'list', $eager = false ) {
	$url   = esc_url( get_permalink() );
	$title = get_the_title();
	$meta  = kd_time() . kd_views_label();

	switch ( $type ) {
		case 'lead':
			printf(
				'<article class="lead"><a href="%s"><span class="img">%s</span><span class="lead-txt">%s<h2>%s</h2><p class="dek">%s</p><span class="meta">%s</span></span></a></article>',
				$url,
				kd_thumb( 'large', '(max-width:960px) 100vw, 640px', $eager ),
				kd_kicker(),
				$title,
				esc_html( kd_dek( 30 ) ),
				$meta
			); // phpcs:ignore WordPress.Security.EscapeOutput
			break;

		case 'feature':
			printf(
				'<article class="card card-xl"><a href="%s"><span class="img">%s</span>%s<h3>%s</h3><p class="dek">%s</p><span class="meta">%s</span></a></article>',
				$url,
				kd_thumb( 'large', '(max-width:960px) 100vw, 560px', $eager ),
				kd_kicker(),
				$title,
				esc_html( kd_dek( 26 ) ),
				$meta
			); // phpcs:ignore WordPress.Security.EscapeOutput
			break;

		case 'grid':
			printf(
				'<article class="card"><a href="%s"><span class="img">%s</span>%s<h3>%s</h3><span class="meta">%s</span></a></article>',
				$url,
				kd_thumb( 'medium_large', '(max-width:600px) 72vw, 270px', $eager ),
				kd_kicker(),
				$title,
				$meta
			); // phpcs:ignore WordPress.Security.EscapeOutput
			break;

		case 'rank':
			printf(
				'<li><a href="%s">%s<h3>%s</h3></a><span class="meta">%s</span></li>',
				$url,
				kd_kicker(),
				$title,
				$meta
			); // phpcs:ignore WordPress.Security.EscapeOutput
			break;

		case 'text':
			printf(
				'<li><a href="%s">%s</a><span class="meta">%s</span></li>',
				$url,
				$title,
				$meta
			); // phpcs:ignore WordPress.Security.EscapeOutput
			break;

		default:
			printf(
				'<article class="item"><a href="%s"><span class="img">%s</span><span class="item-txt">%s<h3>%s</h3><p class="dek">%s</p><span class="meta">%s</span></span></a></article>',
				$url,
				kd_thumb( 'medium_large', '(max-width:600px) 120px, 260px', $eager ),
				kd_kicker(),
				$title,
				esc_html( kd_dek( 22 ) ),
				$meta
			); // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

/**
 * Berita terpopuler: paling banyak dibaca dalam 7 hari terakhir, dilengkapi
 * berita terbaru bila datanya belum cukup. Disimpan 30 menit.
 *
 * @param int $count Jumlah.
 * @return int[]
 */
function kd_trending_ids( $count = 5 ) {
	$key = 'kd_trend_' . (int) $count;
	$ids = get_transient( $key );
	if ( is_array( $ids ) ) {
		return $ids;
	}
	$base = array(
		'post_type'              => 'post',
		'posts_per_page'         => $count,
		'ignore_sticky_posts'    => true,
		'no_found_rows'          => true,
		'fields'                 => 'ids',
		'update_post_term_cache' => false,
	);
	$ids  = get_posts(
		$base + array(
			'meta_key'   => KD_VIEWS_META, // phpcs:ignore WordPress.DB.SlowDBQuery
			'orderby'    => 'meta_value_num',
			'order'      => 'DESC',
			'date_query' => array( array( 'after' => '7 days ago' ) ),
		)
	);
	if ( count( $ids ) < $count ) {
		$more = get_posts( array_merge( $base, array( 'post__not_in' => $ids ?: array( 0 ) ) ) );
		$ids  = array_slice( array_merge( $ids, $more ), 0, $count );
	}
	$ids = array_map( 'intval', $ids );
	set_transient( $key, $ids, 30 * MINUTE_IN_SECONDS );
	return $ids;
}

/**
 * Daftar "Terpopuler" bernomor.
 *
 * @param int    $count Jumlah.
 * @param string $class Kelas tambahan.
 * @return int[] ID yang ditampilkan.
 */
function kd_trending_list( $count = 5, $class = '' ) {
	$ids = kd_trending_ids( $count );
	if ( ! $ids ) {
		return array();
	}
	$q = new WP_Query(
		array(
			'post__in'            => $ids,
			'orderby'             => 'post__in',
			'posts_per_page'      => $count,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);
	echo '<section class="trend ' . esc_attr( $class ) . '"><h2 class="sec-title">' . esc_html__( 'Terpopuler', 'kabardewata' ) . '</h2><ol class="rank">';
	while ( $q->have_posts() ) {
		$q->the_post();
		kd_card( 'rank' );
	}
	wp_reset_postdata();
	echo '</ol></section>';
	return $ids;
}

/**
 * Ajakan mengikuti akun media sosial di bawah artikel.
 */
function kd_follow_cta() {
	$links = kd_social_links();
	if ( ! $links ) {
		return;
	}
	echo '<aside class="cta"><div><b>' . esc_html__( 'Cerita Bali, versi singkat dan cerdas.', 'kabardewata' ) . '</b><p>' . esc_html__( 'Ikuti Kabardewata untuk update harian langsung di feed kamu.', 'kabardewata' ) . '</p></div><div class="cta-btns">';
	foreach ( $links as $k => $v ) {
		printf(
			'<a class="f-%s" href="%s" target="_blank" rel="noopener me">%s<span>%s</span></a>',
			esc_attr( $k ),
			esc_url( $v[1] ),
			kd_icon( $k ), // phpcs:ignore WordPress.Security.EscapeOutput
			esc_html( $v[0] )
		);
	}
	echo '</div></aside>';
}

/**
 * Artikel terkait: terbaru dari kategori yang sama (tanpa ORDER BY RAND
 * supaya ringan dan bisa di-cache).
 *
 * @param int $post_id ID artikel.
 * @param int $count   Jumlah.
 * @return int[]
 */
function kd_related_ids( $post_id, $count = 7 ) {
	static $cache = array();
	if ( isset( $cache[ $post_id ] ) ) {
		return $cache[ $post_id ];
	}
	$cat  = kd_primary_cat( $post_id );
	$args = array(
		'post_type'              => 'post',
		'posts_per_page'         => $count,
		'post__not_in'           => array( $post_id ),
		'ignore_sticky_posts'    => true,
		'no_found_rows'          => true,
		'fields'                 => 'ids',
		'update_post_term_cache' => false,
	);
	if ( $cat ) {
		$args['cat'] = $cat->term_id;
	}
	$cache[ $post_id ] = get_posts( $args );
	return $cache[ $post_id ];
}

/**
 * Breadcrumb: pakai Rank Math bila aktif, selain itu versi sederhana.
 */
function kd_breadcrumb() {
	if ( function_exists( 'rank_math_the_breadcrumbs' ) && function_exists( 'rank_math' ) ) {
		$on = \RankMath\Helper::get_settings( 'general.breadcrumbs' );
		if ( $on ) {
			echo '<div class="crumb">';
			rank_math_the_breadcrumbs();
			echo '</div>';
			return;
		}
	}
	echo '<nav class="crumb" aria-label="Breadcrumb"><a href="' . esc_url( home_url( '/' ) ) . '">' . esc_html__( 'Beranda', 'kabardewata' ) . '</a>';
	if ( is_singular( 'post' ) ) {
		$cat = kd_primary_cat();
		if ( $cat ) {
			echo ' › <a href="' . esc_url( get_category_link( $cat ) ) . '">' . esc_html( $cat->name ) . '</a>';
		}
	} elseif ( is_page() ) {
		echo ' › ' . esc_html( get_the_title() );
	}
	echo '</nav>';
}

/**
 * Kategori untuk menu cadangan dan blok beranda (terbanyak artikelnya).
 *
 * @param int $number Jumlah.
 * @return WP_Term[]
 */
function kd_top_cats( $number = 10 ) {
	$cats = get_categories(
		array(
			'orderby'    => 'count',
			'order'      => 'DESC',
			'number'     => $number,
			'hide_empty' => true,
			'parent'     => 0,
		)
	);
	return is_array( $cats ) ? $cats : array();
}

/**
 * Menu cadangan bila lokasi menu belum diisi: daftar kategori.
 */
function kd_menu_fallback() {
	echo '<ul>';
	foreach ( kd_top_cats( 12 ) as $cat ) {
		printf( '<li><a href="%s">%s</a></li>', esc_url( get_category_link( $cat ) ), esc_html( $cat->name ) );
	}
	echo '</ul>';
}

/**
 * Tombol bagikan: tautan biasa, tanpa SDK atau skrip pihak ketiga.
 */
function kd_share() {
	$u = rawurlencode( get_permalink() );
	$t = rawurlencode( html_entity_decode( get_the_title(), ENT_QUOTES, 'UTF-8' ) );
	$l = array(
		'whatsapp' => array( 'WhatsApp', "https://api.whatsapp.com/send?text={$t}%20{$u}" ),
		'facebook' => array( 'Facebook', "https://www.facebook.com/sharer/sharer.php?u={$u}" ),
		'x'        => array( 'X', "https://twitter.com/intent/tweet?text={$t}&url={$u}" ),
		'telegram' => array( 'Telegram', "https://t.me/share/url?url={$u}&text={$t}" ),
	);
	echo '<div class="share"><span>' . esc_html__( 'Bagikan', 'kabardewata' ) . '</span>';
	foreach ( $l as $k => $v ) {
		printf(
			'<a class="s-%s" href="%s" target="_blank" rel="noopener nofollow" aria-label="%s">%s</a>',
			esc_attr( $k ),
			esc_url( $v[1] ),
			/* translators: %s: nama jejaring sosial */
			esc_attr( sprintf( __( 'Bagikan ke %s', 'kabardewata' ), $v[0] ) ),
			kd_icon( $k ) // phpcs:ignore WordPress.Security.EscapeOutput
		);
	}
	echo '</div>';
}

/**
 * Akun media sosial resmi (Tampilan → Sesuaikan → Kabardewata: Media Sosial).
 *
 * @return array<string, array{0:string,1:string}> Kunci ikon => array( label, URL ).
 */
function kd_social_links() {
	$out = array();
	foreach ( array(
		'instagram' => array( 'Instagram', KD_SOCIAL_INSTAGRAM ),
		'facebook'  => array( 'Facebook', KD_SOCIAL_FACEBOOK ),
	) as $k => $v ) {
		$url = trim( (string) get_theme_mod( 'kd_social_' . $k, $v[1] ) );
		if ( $url ) {
			$out[ $k ] = array( $v[0], $url );
		}
	}
	return $out;
}

/**
 * Tombol "Ikuti kami" berisi tautan ke akun media sosial.
 */
function kd_social_follow() {
	$links = kd_social_links();
	if ( ! $links ) {
		return;
	}
	echo '<div class="follow"><span>' . esc_html__( 'Ikuti kami', 'kabardewata' ) . '</span>';
	foreach ( $links as $k => $v ) {
		printf(
			'<a class="f-%s" href="%s" target="_blank" rel="noopener me" aria-label="%s">%s<b>%s</b></a>',
			esc_attr( $k ),
			esc_url( $v[1] ),
			/* translators: %s: nama jejaring sosial */
			esc_attr( sprintf( __( 'Kabardewata di %s', 'kabardewata' ), $v[0] ) ),
			kd_icon( $k ), // phpcs:ignore WordPress.Security.EscapeOutput
			esc_html( $v[0] )
		);
	}
	echo '</div>';
}

/**
 * Navigasi halaman.
 *
 * @param WP_Query|null $query Query khusus (beranda).
 * @param int           $paged Halaman aktif.
 */
function kd_pagination( $query = null, $paged = 0 ) {
	global $wp_query;
	$q     = $query ? $query : $wp_query;
	$paged = $paged ? $paged : max( 1, (int) get_query_var( 'paged' ) );
	if ( $q->max_num_pages < 2 ) {
		return;
	}
	$args = array(
		'total'     => $q->max_num_pages,
		'current'   => $paged,
		'mid_size'  => 1,
		'end_size'  => 1,
		'prev_text' => '‹',
		'next_text' => '›',
	);
	if ( $query ) {
		$args['base']   = trailingslashit( home_url() ) . '%_%';
		$args['format'] = 'page/%#%/';
	}
	$links = paginate_links( $args );
	if ( $links ) {
		echo '<nav class="pager" aria-label="' . esc_attr__( 'Halaman', 'kabardewata' ) . '">' . $links . '</nav>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
}

/**
 * Kolom samping: berita terbaru + iklan + widget.
 *
 * @param int[] $exclude ID artikel yang sudah tampil.
 */
function kd_sidebar( $exclude = array() ) {
	$latest = new WP_Query(
		array(
			'post_type'              => 'post',
			'posts_per_page'         => 6,
			'post__not_in'           => $exclude,
			'ignore_sticky_posts'    => true,
			'no_found_rows'          => true,
			'update_post_meta_cache' => false,
			'update_post_term_cache' => false,
		)
	);
	echo '<aside class="side"><div class="side-in">';
	if ( ! is_front_page() ) {
		kd_trending_list( 5 );
	}
	if ( $latest->have_posts() ) {
		echo '<section class="widget"><h2 class="sec-title">' . esc_html__( 'Terkini', 'kabardewata' ) . '</h2><ol class="latest">';
		while ( $latest->have_posts() ) {
			$latest->the_post();
			kd_card( 'text' );
		}
		echo '</ol></section>';
		wp_reset_postdata();
	}
	if ( is_active_sidebar( 'sidebar-1' ) ) {
		dynamic_sidebar( 'sidebar-1' );
	}
	echo '</div></aside>';
}

/**
 * Kategori "Viral": pilihan di Customizer, atau kategori berslug "viral".
 *
 * @return WP_Term|null
 */
function kd_viral_cat() {
	static $cat = false;
	if ( false === $cat ) {
		$id  = absint( get_theme_mod( 'kd_viral_cat', 0 ) );
		$cat = $id ? get_category( $id ) : get_category_by_slug( 'viral' );
		$cat = ( $cat && ! is_wp_error( $cat ) ) ? $cat : null;
	}
	return $cat;
}

/**
 * Artikel viral terbaru (dipakai teks berjalan dan section beranda).
 *
 * @return WP_Post[]
 */
function kd_viral_posts() {
	static $posts = null;
	if ( null === $posts ) {
		$cat   = kd_viral_cat();
		$posts = $cat ? get_posts(
			array(
				'cat'                 => $cat->term_id,
				'posts_per_page'      => 8,
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			)
		) : array();
	}
	return $posts;
}

/**
 * Teks berjalan berisi judul berita viral. Isinya digandakan agar putaran
 * animasinya mulus; salinan kedua disembunyikan dari pembaca layar.
 */
function kd_ticker() {
	$posts = kd_viral_posts();
	if ( count( $posts ) < 2 ) {
		return;
	}
	$links = '';
	foreach ( $posts as $p ) {
		$links .= sprintf( '<a href="%s">%s</a>', esc_url( get_permalink( $p ) ), esc_html( get_the_title( $p ) ) );
	}
	printf(
		'<div class="tick"><a class="tick-tag" href="%s"><span class="dot"></span>%s</a><div class="tick-run"><div style="display:flex">%s</div><div style="display:flex" aria-hidden="true">%s</div></div></div>',
		esc_url( get_category_link( kd_viral_cat() ) ),
		esc_html__( 'Viral', 'kabardewata' ),
		$links, // phpcs:ignore WordPress.Security.EscapeOutput
		str_replace( '<a ', '<a tabindex="-1" ', $links ) // phpcs:ignore WordPress.Security.EscapeOutput
	);
}

/**
 * Section "Lagi Viral" di beranda: deretan kartu potret yang bisa digeser.
 */
function kd_viral_section() {
	global $post;
	$posts = kd_viral_posts();
	if ( ! $posts ) {
		return;
	}
	$url = esc_url( get_category_link( kd_viral_cat() ) );
	echo '<section class="viral" aria-labelledby="viral-h"><div class="viral-head"><h2 id="viral-h"><span class="dot" aria-hidden="true"></span>Lagi <b>Viral</b></h2><a class="more" href="' . $url . '">' . esc_html__( 'Lihat semua', 'kabardewata' ) . ' <i>→</i></a></div><div class="viral-row">'; // phpcs:ignore WordPress.Security.EscapeOutput
	$n = 0;
	foreach ( $posts as $post ) { // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		setup_postdata( $post );
		printf(
			'<article class="vcard"><a href="%s"><span class="img">%s</span><span class="vnum" aria-hidden="true">%d</span><span class="vtxt"><h3>%s</h3><span class="meta">%s</span></span></a></article>',
			esc_url( get_permalink() ),
			kd_thumb( 'medium_large', '(max-width:600px) 64vw, 250px' ), // phpcs:ignore WordPress.Security.EscapeOutput
			++$n, // phpcs:ignore WordPress.Security.EscapeOutput
			get_the_title(), // phpcs:ignore WordPress.Security.EscapeOutput
			kd_time() . kd_views_label() // phpcs:ignore WordPress.Security.EscapeOutput
		);
	}
	wp_reset_postdata();
	echo '</div></section>';
}

/**
 * Tanggal berbahasa Indonesia dari cap waktu Unix.
 *
 * @param int $ts Cap waktu.
 */
function kd_date_from_ts( $ts ) {
	$months = array( 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember' );
	$d      = ( new DateTimeImmutable( '@' . (int) $ts ) )->setTimezone( wp_timezone() );
	return $d->format( 'j' ) . ' ' . $months[ (int) $d->format( 'n' ) - 1 ] . ' ' . $d->format( 'Y' );
}

/**
 * Singkatan zona waktu Indonesia sesuai pengaturan situs (" WITA" dsb.),
 * atau string kosong bila zona waktunya di luar Indonesia.
 */
function kd_tz_label() {
	$map = array(
		25200 => ' WIB',
		28800 => ' WITA',
		32400 => ' WIT',
	);
	$off = wp_timezone()->getOffset( new DateTimeImmutable( 'now' ) );
	return isset( $map[ $off ] ) ? $map[ $off ] : '';
}
