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
	$n = kd_views( $post_id );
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
			'label' => sprintf( __( '%s dibaca', 'kabardewata' ), kd_views_short( $views ) ),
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
