<?php
/**
 * Kategori "Loker" untuk berita lowongan kerja.
 *
 * - Kategori Loker (slug "loker") dibuat otomatis bila belum ada.
 * - Satu kali, saat admin membuka Dasbor, berita lama yang judulnya
 *   menyebut lowongan kerja (atau yang dulu berada di folder /loker/ arsip
 *   lama) dimasukkan ke Loker dan Loker dijadikan kanal utamanya. Kategori
 *   lain tidak dihapus. Dikerjakan bertahap, 300 berita per muatan halaman.
 * - Berita baru yang judulnya cocok otomatis masuk Loker saat pertama kali
 *   terbit. Editor tetap bisa melepasnya; tema tidak memasangnya lagi.
 *
 * @package Kabardewata
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KD_LOKER_DONE', 'kd_loker_migrated_v1' );

/**
 * Pola judul berita lowongan kerja.
 */
function kd_loker_pattern() {
	return (string) apply_filters( 'kd_loker_pattern', '/\b(lowongan|loker|lowker|rekrutmen|recruitment|job\s*fair|bursa\s+kerja)\b/iu' );
}

/**
 * ID kategori Loker; dibuat bila belum ada.
 *
 * @return int
 */
function kd_loker_cat_id() {
	$cat = get_category_by_slug( 'loker' );
	if ( $cat ) {
		return (int) $cat->term_id;
	}
	$res = wp_insert_term(
		'Loker',
		'category',
		array(
			'slug'        => 'loker',
			'description' => __( 'Lowongan kerja terbaru di Bali dan sekitarnya.', 'kabardewata' ),
		)
	);
	return is_wp_error( $res ) ? 0 : (int) $res['term_id'];
}

/**
 * Masukkan satu berita ke Loker dan jadikan kanal utamanya.
 *
 * @param int $post_id ID berita.
 * @param int $cat_id  ID kategori Loker.
 */
function kd_loker_assign( $post_id, $cat_id ) {
	wp_set_post_categories( $post_id, array( $cat_id ), true );
	update_post_meta( $post_id, 'rank_math_primary_category', $cat_id );
}

/**
 * Pemindahan berita lama, bertahap, hanya di Dasbor oleh admin.
 */
function kd_loker_migrate() {
	if ( get_option( KD_LOKER_DONE ) || ! current_user_can( 'manage_categories' ) || wp_doing_ajax() ) {
		return;
	}
	$cat_id = kd_loker_cat_id();
	if ( ! $cat_id ) {
		return;
	}
	global $wpdb;
	$like = array( 'lowongan', 'loker', 'lowker', 'rekrutmen', 'recruitment', 'job fair', 'jobfair', 'bursa kerja' );
	$conds = array();
	foreach ( $like as $w ) {
		$conds[] = $wpdb->prepare( 'p.post_title LIKE %s', '%' . $wpdb->esc_like( $w ) . '%' );
	}
	$conds[] = $wpdb->prepare( '( p.post_content LIKE %s AND LEFT( p.post_content, 600 ) LIKE %s )', $wpdb->esc_like( '<!-- kd-arsip ' ) . '%', '%' . $wpdb->esc_like( '/loker/' ) . '%' );
	$skipped = array_map( 'intval', (array) get_option( 'kd_loker_skipped', array() ) );
	$not_in  = $skipped ? ' AND p.ID NOT IN ( ' . implode( ',', $skipped ) . ' )' : '';

	$rows = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"SELECT p.ID, p.post_title, LEFT( p.post_content, 600 ) AS head FROM {$wpdb->posts} p
			WHERE p.post_type = 'post' AND p.post_status IN ( 'publish', 'future', 'draft', 'pending' )
			AND ( " . implode( ' OR ', $conds ) . ' )' . $not_in . "
			AND p.ID NOT IN ( SELECT tr.object_id FROM {$wpdb->term_relationships} tr INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id WHERE tt.term_id = %d )
			ORDER BY p.ID LIMIT 300",
			$cat_id
		)
	); // phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared

	$pattern = kd_loker_pattern();
	foreach ( $rows as $r ) {
		$arsip = 0 === strpos( ltrim( $r->head ), '<!-- kd-arsip ' ) && preg_match( '#src="[^"]*/loker/#', $r->head );
		if ( $arsip || preg_match( $pattern, wp_strip_all_tags( $r->post_title ) ) ) {
			kd_loker_assign( (int) $r->ID, $cat_id );
		} else {
			$skipped[] = (int) $r->ID;
		}
	}
	// Judul yang cocok LIKE tetapi bukan kata utuh (mis. "blokernya") dicatat
	// supaya tidak diperiksa ulang.
	update_option( 'kd_loker_skipped', array_values( array_unique( $skipped ) ), false );

	if ( count( $rows ) < 300 ) {
		update_option( KD_LOKER_DONE, time(), false );
		delete_option( 'kd_loker_skipped' );
		delete_transient( 'kd_trend_5' );
	}
}
add_action( 'admin_init', 'kd_loker_migrate' );

/**
 * Berita baru yang judulnya tentang lowongan kerja masuk Loker saat
 * pertama kali terbit.
 *
 * @param string  $new  Status baru.
 * @param string  $old  Status lama.
 * @param WP_Post $post Berita.
 */
function kd_loker_on_publish( $new, $old, $post ) {
	if ( 'publish' !== $new || 'publish' === $old || 'post' !== $post->post_type ) {
		return;
	}
	if ( ! preg_match( kd_loker_pattern(), wp_strip_all_tags( $post->post_title ) ) ) {
		return;
	}
	$cat_id = kd_loker_cat_id();
	if ( $cat_id && ! has_category( $cat_id, $post ) ) {
		kd_loker_assign( $post->ID, $cat_id );
	}
}
add_action( 'transition_post_status', 'kd_loker_on_publish', 10, 3 );

/**
 * Kategori Loker (bila sudah berisi berita) untuk menu kanal.
 *
 * @return WP_Term|null
 */
function kd_loker_cat() {
	$cat = get_category_by_slug( 'loker' );
	return ( $cat && $cat->count > 0 ) ? $cat : null;
}

/**
 * Kotak "Loker" ringkas di kolom tengah berita utama beranda.
 *
 * @param int[] $exclude ID yang sudah tampil.
 * @param int   $count   Jumlah lowongan.
 * @return int[] ID yang ditampilkan.
 */
function kd_loker_box( $exclude = array(), $count = 3 ) {
	$cat = kd_loker_cat();
	if ( ! $cat ) {
		return array();
	}
	$q = new WP_Query(
		array(
			'cat'                    => $cat->term_id,
			'posts_per_page'         => $count,
			'post__not_in'           => $exclude,
			'ignore_sticky_posts'    => true,
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
		)
	);
	if ( ! $q->have_posts() ) {
		return array();
	}
	$ids = array();
	echo '<section class="top-loker"><h2 class="sec-title"><a href="' . esc_url( get_category_link( $cat ) ) . '"><span aria-hidden="true">💼</span> ' . esc_html( $cat->name ) . '</a><a class="more" href="' . esc_url( get_category_link( $cat ) ) . '">' . esc_html__( 'Semua lowongan', 'kabardewata' ) . ' <i>→</i></a></h2><ul class="latest">';
	while ( $q->have_posts() ) {
		$q->the_post();
		$ids[] = get_the_ID();
		kd_card( 'text' );
	}
	wp_reset_postdata();
	echo '</ul></section>';
	return $ids;
}
