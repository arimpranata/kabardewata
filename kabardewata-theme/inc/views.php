<?php
/**
 * Penghitung pembaca per berita dan penanda viral otomatis.
 *
 * Situs memakai cache halaman, jadi hitungan tidak bisa dilakukan saat PHP
 * merender halaman. Sebagai gantinya, halaman artikel mengirim satu
 * permintaan kecil ke REST API. Yang disimpan hanya angka per artikel:
 * tidak ada alamat IP, cookie, atau pengenal pengunjung.
 *
 * @package Kabardewata
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KD_VIEWS_META', 'kd_views' );

/**
 * Jumlah pembaca sebuah artikel.
 *
 * @param int|null $post_id ID artikel.
 */
function kd_views( $post_id = null ) {
	return (int) get_post_meta( $post_id ? $post_id : get_the_ID(), KD_VIEWS_META, true );
}

/**
 * Jumlah pembaca untuk ditampilkan: pembaca di situs ini ditambah jumlah
 * pembaca lama dari arsip. Aturan Viral hanya memakai pembaca di situs ini.
 *
 * @param int|null $post_id ID artikel.
 */
function kd_views_total( $post_id = null ) {
	$post_id = $post_id ? $post_id : get_the_ID();
	$a       = function_exists( 'kd_arsip' ) ? kd_arsip( $post_id ) : array();
	return kd_views( $post_id ) + ( isset( $a['views'] ) ? (int) $a['views'] : 0 );
}

/**
 * Angka ringkas ala Indonesia: 950, 1,2 rb, 15 rb, 1,3 jt.
 *
 * @param int $n Jumlah.
 */
function kd_views_short( $n ) {
	if ( $n >= 1000000 ) {
		return str_replace( '.', ',', (string) round( $n / 1000000, 1 ) ) . ' jt';
	}
	if ( $n >= 10000 ) {
		return round( $n / 1000 ) . ' rb';
	}
	if ( $n >= 1000 ) {
		return str_replace( '.', ',', (string) round( $n / 1000, 1 ) ) . ' rb';
	}
	return (string) $n;
}

/**
 * Label pembaca untuk kartu dan halaman artikel.
 *
 * @param int|null $post_id ID artikel.
 * @param bool     $live    Diperbarui langsung oleh skrip (halaman artikel).
 */
function kd_views_label( $post_id = null, $live = false ) {
	if ( ! get_theme_mod( 'kd_views_show', true ) ) {
		return '';
	}
	$n = kd_views_total( $post_id );
	// Di kartu berita, angka nol disembunyikan; di halaman artikel selalu tampil.
	if ( ! $n && ! $live ) {
		return '';
	}
	return sprintf(
		'<span class="views"%s>%s</span>',
		$live ? ' data-views' : '',
		/* translators: %s: jumlah pembaca */
		esc_html( sprintf( __( '%s dibaca', 'kabardewata' ), kd_views_short( $n ) ) )
	);
}

/**
 * Rute REST penghitung.
 */
function kd_views_route() {
	register_rest_route(
		'kd/v1',
		'/view/(?P<id>\d+)',
		array(
			'methods'             => 'POST',
			'callback'            => 'kd_views_hit',
			'permission_callback' => '__return_true',
			'args'                => array(
				'id' => array(
					'validate_callback' => function ( $v ) {
						return is_numeric( $v );
					},
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'kd_views_route' );

/**
 * Tambah satu pembaca, dan masukkan ke kategori Viral bila ambangnya tercapai.
 *
 * @param WP_REST_Request $request Permintaan.
 */
function kd_views_hit( $request ) {
	global $wpdb;
	$id   = absint( $request['id'] );
	$post = get_post( $id );
	if ( ! $post || 'post' !== $post->post_type || 'publish' !== $post->post_status ) {
		return new WP_Error( 'kd_not_found', 'Not found', array( 'status' => 404 ) );
	}

	// Penambahan langsung di basis data supaya dua pembaca bersamaan tidak saling menimpa.
	$done = $wpdb->query( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare(
			"UPDATE {$wpdb->postmeta} SET meta_value = meta_value + 1 WHERE post_id = %d AND meta_key = %s",
			$id,
			KD_VIEWS_META
		)
	);
	if ( ! $done ) {
		add_post_meta( $id, KD_VIEWS_META, 1, true );
	}
	wp_cache_delete( $id, 'post_meta' );
	$views = kd_views( $id );

	kd_maybe_viral( $id, $views );

	$res = rest_ensure_response(
		array(
			'views' => $views,
			/* translators: %s: jumlah pembaca */
			'label' => sprintf( __( '%s dibaca', 'kabardewata' ), kd_views_short( kd_views_total( $id ) ) ),
		)
	);
	$res->header( 'Cache-Control', 'no-store' );
	return $res;
}

/**
 * Masukkan artikel ke kategori Viral saat jumlah pembaca mencapai ambang.
 * Kategori lain tidak diubah.
 *
 * @param int $id    ID artikel.
 * @param int $views Jumlah pembaca.
 */
function kd_maybe_viral( $id, $views ) {
	$min = max( 1, (int) get_theme_mod( 'kd_viral_min', 500 ) );
	if ( $views < $min || ! get_theme_mod( 'kd_viral_auto', true ) ) {
		return;
	}
	$cat = kd_viral_cat();
	if ( ! $cat || has_category( $cat->term_id, $id ) ) {
		return;
	}
	wp_set_post_categories( $id, array( $cat->term_id ), true );
	do_action( 'kd_post_went_viral', $id, $views );
}

/**
 * Skrip penghitung di halaman artikel (±0,4 KB). Satu hitungan per peramban
 * per artikel per 24 jam; penandanya disimpan di peramban, bukan di server.
 */
function kd_views_script() {
	if ( ! is_singular( 'post' ) || is_preview() || is_customize_preview() ) {
		return;
	}
	$id  = get_queried_object_id();
	$url = rest_url( 'kd/v1/view/' . $id );
	?>
<script>(function(){var k='kd_v_<?php echo (int) $id; ?>',n=Date.now();try{var t=+localStorage.getItem(k);if(t&&n-t<864e5)return;localStorage.setItem(k,n)}catch(e){}if(!window.fetch)return;fetch(<?php echo wp_json_encode( $url ); ?>,{method:'POST',keepalive:true}).then(function(r){return r.ok?r.json():null}).then(function(d){var e=document.querySelector('[data-views]');if(e&&d&&d.label)e.textContent=d.label}).catch(function(){})})();</script>
	<?php
}
add_action( 'wp_footer', 'kd_views_script', 20 );

/**
 * Kolom "Dibaca" di daftar pos wp-admin, bisa diurutkan.
 *
 * @param array $cols Kolom.
 */
function kd_views_admin_col( $cols ) {
	$cols['kd_views'] = __( 'Dibaca', 'kabardewata' );
	return $cols;
}
add_filter( 'manage_post_posts_columns', 'kd_views_admin_col' );

/**
 * Isi kolom.
 *
 * @param string $col     Kolom.
 * @param int    $post_id ID artikel.
 */
function kd_views_admin_cell( $col, $post_id ) {
	if ( 'kd_views' === $col ) {
		echo esc_html( number_format_i18n( kd_views( $post_id ) ) );
	}
}
add_action( 'manage_post_posts_custom_column', 'kd_views_admin_cell', 10, 2 );

/**
 * Kolom bisa diurutkan.
 *
 * @param array $cols Kolom.
 */
function kd_views_admin_sortable( $cols ) {
	$cols['kd_views'] = 'kd_views';
	return $cols;
}
add_filter( 'manage_edit-post_sortable_columns', 'kd_views_admin_sortable' );

/**
 * Urutkan berdasarkan jumlah pembaca.
 *
 * @param WP_Query $q Query.
 */
function kd_views_admin_order( $q ) {
	if ( is_admin() && $q->is_main_query() && 'kd_views' === $q->get( 'orderby' ) ) {
		$q->set(
			'meta_query',
			array(
				'relation' => 'OR',
				array(
					'key'     => KD_VIEWS_META,
					'compare' => 'EXISTS',
					'type'    => 'NUMERIC',
				),
				array(
					'key'     => KD_VIEWS_META,
					'compare' => 'NOT EXISTS',
				),
			)
		);
		$q->set( 'orderby', 'meta_value_num' );
	}
}
add_action( 'pre_get_posts', 'kd_views_admin_order' );

/**
 * ID artikel yang jumlah pembacanya (situs + arsip) di atas ambang,
 * dihitung ulang paling lama setiap 12 jam. Hanya membaca penanda arsip
 * di awal isi artikel, bukan seluruh isi.
 *
 * @param int $min Ambang pembaca.
 * @return int[]
 */
function kd_popular_ids( $min = 3000 ) {
	global $wpdb;
	$key = 'kd_pop_' . (int) $min;
	$ids = get_transient( $key );
	if ( is_array( $ids ) ) {
		return $ids;
	}
	$total = array();
	$rows  = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		"SELECT ID, LEFT(post_content, 700) AS head FROM {$wpdb->posts} WHERE post_type = 'post' AND post_status = 'publish' AND post_content LIKE '<!-- kd-arsip %'"
	);
	foreach ( $rows as $r ) {
		if ( preg_match( '/views="(\d+)"/', $r->head, $m ) ) {
			$total[ (int) $r->ID ] = (int) $m[1];
		}
	}
	$meta = $wpdb->get_results( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->prepare( "SELECT pm.post_id, pm.meta_value FROM {$wpdb->postmeta} pm INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id WHERE pm.meta_key = %s AND p.post_type = 'post' AND p.post_status = 'publish'", KD_VIEWS_META )
	);
	foreach ( $meta as $r ) {
		$id           = (int) $r->post_id;
		$total[ $id ] = ( isset( $total[ $id ] ) ? $total[ $id ] : 0 ) + (int) $r->meta_value;
	}
	$ids = array();
	foreach ( $total as $id => $n ) {
		if ( $n > $min ) {
			$ids[] = $id;
		}
	}
	set_transient( $key, $ids, 12 * HOUR_IN_SECONDS );
	return $ids;
}

/**
 * Section "Berita Lainnya" di beranda: berita acak yang sudah dibaca
 * lebih dari 3.000 kali.
 *
 * @param int[] $exclude ID yang sudah tampil.
 */
function kd_popular_section( $exclude = array() ) {
	$min  = (int) apply_filters( 'kd_popular_min', 3000 );
	$pool = array_values( array_diff( kd_popular_ids( $min ), array_map( 'intval', (array) $exclude ) ) );
	if ( count( $pool ) < 2 ) {
		return;
	}
	shuffle( $pool );
	$q = new WP_Query(
		array(
			'post__in'            => array_slice( $pool, 0, 8 ),
			'orderby'             => 'post__in',
			'posts_per_page'      => 8,
			'ignore_sticky_posts' => true,
			'no_found_rows'       => true,
		)
	);
	if ( ! $q->have_posts() ) {
		return;
	}
	echo '<section class="block block-pop"><h2 class="sec-title"><span>' . esc_html__( 'Berita Lainnya', 'kabardewata' ) . '</span><small class="sec-sub">' . esc_html( sprintf( /* translators: %s: jumlah */ __( 'Dibaca lebih dari %s kali', 'kabardewata' ), number_format( $min, 0, ',', '.' ) ) ) . '</small></h2><div class="grid swipe">';
	while ( $q->have_posts() ) {
		$q->the_post();
		kd_card( 'grid' );
	}
	wp_reset_postdata();
	echo '</div></section>';
}
