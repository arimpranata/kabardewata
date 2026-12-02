<?php
/**
 * Bilah "Wewaran hari ini" di atas menu.
 *
 * Data diambil dari Kalender Bali Digital (kalenderbali.org) sekali sehari
 * dan disimpan sebagai transient: wewaran (saptawara, pancawara, wuku),
 * penanggal/pangelong, sasih, rerainan hari itu, dan rerainan berikutnya.
 * Bila situs sumber tidak bisa dihubungi, saptawara, pancawara, dan wuku
 * dihitung sendiri dari siklus pawukon 210 hari.
 *
 * Halaman yang tersimpan di cache bisa saja berasal dari hari sebelumnya,
 * jadi skrip kecil membandingkan tanggal dan, bila berbeda, mengambil data
 * hari ini dari /wp-json/kd/v1/wewaran.
 *
 * @package Kabardewata
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KD_WEWARAN_SRC', 'https://kalenderbali.org/' );

/**
 * Wewaran pawukon yang dihitung sendiri (cadangan).
 *
 * Patokan: Redite Paing Sinta = 1 November 2026 (hari pertama siklus 210 hari).
 *
 * @param DateTimeImmutable $d Tanggal (zona waktu situs).
 * @return string Contoh: "Buda Pon Tolu".
 */
function kd_pawukon( DateTimeImmutable $d ) {
	$sapta = array( 'Redite', 'Soma', 'Anggara', 'Buda', 'Wraspati', 'Sukra', 'Saniscara' );
	$panca = array( 'Umanis', 'Paing', 'Pon', 'Wage', 'Kliwon' );
	$wuku  = array( 'Sinta', 'Landep', 'Ukir', 'Kulantir', 'Tolu', 'Gumbreg', 'Wariga', 'Warigadean', 'Julungwangi', 'Sungsang', 'Dungulan', 'Kuningan', 'Langkir', 'Medangsia', 'Pujut', 'Pahang', 'Krulut', 'Merakih', 'Tambir', 'Medangkungan', 'Matal', 'Uye', 'Menail', 'Prangbakat', 'Bala', 'Ugu', 'Wayang', 'Kelawu', 'Dukut', 'Watugunung' );
	$ref   = new DateTimeImmutable( '2026-11-01', $d->getTimezone() );
	$days  = (int) $ref->diff( $d->setTime( 0, 0 ) )->format( '%r%a' );
	$i     = ( ( $days % 210 ) + 210 ) % 210;
	return $sapta[ $i % 7 ] . ' ' . $panca[ ( $i + 1 ) % 5 ] . ' ' . $wuku[ intdiv( $i, 7 ) ];
}

/**
 * Data wewaran untuk satu tanggal (Y-m-d), dari cache atau sumber.
 *
 * @param string $ymd Tanggal.
 * @return array{date:string,label:string,wewaran:string,lunar:string,rerainan:string[],next:string,src:string}
 */
function kd_wewaran( $ymd ) {
	$key  = 'kd_wewaran_' . $ymd;
	$data = get_transient( $key );
	if ( is_array( $data ) ) {
		return $data;
	}

	$tz   = wp_timezone();
	$d    = DateTimeImmutable::createFromFormat( '!Y-m-d', $ymd, $tz );
	$data = array(
		'date'     => $ymd,
		'label'    => kd_date_from_ts( $d->getTimestamp() ),
		'wewaran'  => kd_pawukon( $d ),
		'lunar'    => '',
		'rerainan' => array(),
		'next'     => '',
		'src'      => '',
	);

	$url = add_query_arg(
		array(
			'bulan'   => (int) $d->format( 'n' ),
			'tanggal' => (int) $d->format( 'j' ),
			'tahun'   => (int) $d->format( 'Y' ),
		),
		KD_WEWARAN_SRC
	);
	$res = wp_remote_get(
		$url,
		array(
			'timeout'    => 8,
			'user-agent' => 'Kabardewata/' . KD_VERSION . '; ' . home_url( '/' ),
		)
	);
	$ok  = false;
	if ( ! is_wp_error( $res ) && 200 === (int) wp_remote_retrieve_response_code( $res ) ) {
		$html = (string) wp_remote_retrieve_body( $res );

		// Sel hari terpilih: <td ... class="aktif"> ... title="Buda Pon Tolu, Kajeng Kliwon">.
		if ( preg_match( '/class="aktif"[^>]*>\s*<div>\s*<a[^>]*title="([^"]+)"/i', $html, $m ) ) {
			$items = array_values( array_filter( array_map( 'trim', explode( ',', html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' ) ) ) ) );
			$week  = '/^(Redite|Soma|Anggara|Buda|Wraspati|Sukra|Saniscara)\s+(Umanis|Paing|Pon|Wage|Keliwon|Kliwon)\s+\S+$/i';
			foreach ( $items as $it ) {
				if ( preg_match( $week, $it ) && ! $ok ) {
					$data['wewaran'] = str_replace( 'Keliwon', 'Kliwon', $it );
					$ok              = true;
				} else {
					$data['rerainan'][] = $it;
				}
			}
		}
		if ( preg_match( '/title=\s*"Purnama, Tilem, Penanggal, dan Pangelong"\s*>\s*([^<]+)</i', $html, $m ) ) {
			$data['lunar'] = trim( $m[1] );
		}
		if ( preg_match( '/title=\s*"Sasih"\s*>\s*([^<]+)</i', $html, $m ) ) {
			$data['lunar'] = trim( $data['lunar'] . ', Sasih ' . trim( $m[1] ), ', ' );
		}
		// Rerainan berikutnya dari "DAFTAR RERAINAN": 09-12-2026. Tilem Kenam.
		if ( preg_match_all( '/<li[^>]*>\s*(\d{2})-(\d{2})-(\d{4})\.\s*([^<]+)<\/li>/i', $html, $all, PREG_SET_ORDER ) ) {
			foreach ( $all as $r ) {
				$when = $r[3] . '-' . $r[2] . '-' . $r[1];
				if ( $when > $ymd ) {
					$data['next'] = $r[1] . '/' . $r[2] . ' ' . trim( html_entity_decode( $r[4], ENT_QUOTES, 'UTF-8' ) );
					break;
				}
			}
		}
		if ( $ok ) {
			$data['src'] = $url;
		}
	}

	$data['rerainan'] = array_slice( array_map( 'sanitize_text_field', $data['rerainan'] ), 0, 3 );
	foreach ( array( 'wewaran', 'lunar', 'next' ) as $f ) {
		$data[ $f ] = sanitize_text_field( $data[ $f ] );
	}
	// Data sumber disimpan dua hari; hasil cadangan dicoba lagi sejam kemudian.
	set_transient( $key, $data, $ok ? 2 * DAY_IN_SECONDS : HOUR_IN_SECONDS );
	return $data;
}

/**
 * Isi bilah (dipakai PHP dan, lewat REST, oleh skrip pembaruan).
 *
 * @param array $w Data dari kd_wewaran().
 */
function kd_wewaran_inner( $w ) {
	$out = '<span class="ww-tag">' . esc_html__( 'Wewaran', 'kabardewata' ) . '</span>'
		. '<span class="ww-day"><b>' . esc_html( $w['wewaran'] ) . '</b>';
	if ( $w['lunar'] ) {
		$out .= '<span class="ww-lunar">' . esc_html( $w['lunar'] ) . '</span>';
	}
	$out .= '</span>';
	foreach ( $w['rerainan'] as $r ) {
		$out .= '<span class="ww-raya">' . esc_html( $r ) . '</span>';
	}
	if ( $w['next'] ) {
		/* translators: %s: tanggal dan nama rerainan */
		$out .= '<span class="ww-next">' . esc_html( sprintf( __( 'Berikutnya: %s', 'kabardewata' ), $w['next'] ) ) . '</span>';
	}
	$out .= '<a class="ww-src" href="' . esc_url( $w['src'] ? $w['src'] : KD_WEWARAN_SRC ) . '" target="_blank" rel="noopener">kalenderbali.org</a>';
	return $out;
}

/**
 * Bilah wewaran di atas menu.
 */
function kd_wewaran_bar() {
	if ( ! get_theme_mod( 'kd_wewaran_show', true ) || ( function_exists( 'kd_is_builder_view' ) && kd_is_builder_view() ) ) {
		return;
	}
	$today = wp_date( 'Y-m-d' );
	$w     = kd_wewaran( $today );
	printf(
		'<div class="ww" id="kd-ww" data-date="%s" aria-label="%s"><div class="ww-in">%s</div></div>',
		esc_attr( $today ),
		esc_attr__( 'Wewaran hari ini', 'kabardewata' ),
		kd_wewaran_inner( $w ) // phpcs:ignore WordPress.Security.EscapeOutput
	);
	$offset = wp_timezone()->getOffset( new DateTimeImmutable( 'now' ) );
	?>
<script>(function(){var b=document.getElementById('kd-ww');if(!b||!window.fetch)return;var t=new Date(Date.now()+<?php echo (int) $offset; ?>*1000).toISOString().slice(0,10);if(t===b.getAttribute('data-date'))return;fetch(<?php echo wp_json_encode( rest_url( 'kd/v1/wewaran' ) ); ?>+'?d='+t).then(function(r){return r.ok?r.json():null}).then(function(j){if(j&&j.html){b.querySelector('.ww-in').innerHTML=j.html;b.setAttribute('data-date',t)}}).catch(function(){})})();</script>
	<?php
}

/**
 * GET /wp-json/kd/v1/wewaran?d=Y-m-d (hanya kemarin, hari ini, atau besok).
 */
function kd_wewaran_route() {
	register_rest_route(
		'kd/v1',
		'/wewaran',
		array(
			'methods'             => 'GET',
			'permission_callback' => '__return_true',
			'args'                => array(
				'd' => array(
					'required'          => true,
					'validate_callback' => function ( $v ) {
						if ( ! is_string( $v ) || ! preg_match( '/^\d{4}-\d{2}-\d{2}$/', $v ) ) {
							return false;
						}
						$now = new DateTimeImmutable( 'now', wp_timezone() );
						return in_array( $v, array( $now->modify( '-1 day' )->format( 'Y-m-d' ), $now->format( 'Y-m-d' ), $now->modify( '+1 day' )->format( 'Y-m-d' ) ), true );
					},
				),
			),
			'callback'            => function ( $req ) {
				$w = kd_wewaran( $req['d'] );
				return new WP_REST_Response(
					array(
						'date' => $w['date'],
						'html' => kd_wewaran_inner( $w ),
					)
				);
			},
		)
	);
}
add_action( 'rest_api_init', 'kd_wewaran_route' );
