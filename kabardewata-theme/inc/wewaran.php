<?php
/**
 * Bilah "Wewaran hari ini" di atas menu, ditambah cuaca.
 *
 * Wewaran diambil dari Kalender Bali Digital (kalenderbali.org) sekali
 * sehari dan disimpan sebagai transient: wewaran (saptawara, pancawara,
 * wuku), penanggal/pangelong, sasih, dan rahinan (hari ini, atau yang
 * terdekat bila hari ini tidak ada). Cuaca dari prakiraan BMKG
 * (api.bmkg.go.id), disimpan 45 menit.
 * Bila situs sumber tidak bisa dihubungi, saptawara, pancawara, dan wuku
 * dihitung sendiri dari siklus pawukon 210 hari.
 *
 * Halaman yang tersimpan di cache bisa saja sudah lama, jadi skrip kecil
 * mengambil isi terbaru dari /wp-json/kd/v1/wewaran bila tanggalnya berbeda
 * atau umurnya lebih dari satu jam.
 *
 * @package Kabardewata
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KD_WEWARAN_SRC', 'https://kalenderbali.org/' );
define( 'KD_CUACA_SRC', 'https://api.bmkg.go.id/publik/prakiraan-cuaca' );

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
	$key  = 'kd_ww2_' . $ymd;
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
		'next_on'  => '',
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
					$data['next']    = trim( html_entity_decode( $r[4], ENT_QUOTES, 'UTF-8' ) );
					$data['next_on'] = $when;
					break;
				}
			}
		}
		if ( $ok ) {
			$data['src'] = $url;
		}
	}

	$data['rerainan'] = array_slice( array_map( 'sanitize_text_field', $data['rerainan'] ), 0, 3 );
	$data['rerainan'] = str_replace( 'Keliwon', 'Kliwon', $data['rerainan'] );
	$data['next']     = str_replace( 'Keliwon', 'Kliwon', $data['next'] );
	foreach ( array( 'wewaran', 'lunar', 'next', 'next_on' ) as $f ) {
		$data[ $f ] = sanitize_text_field( $data[ $f ] );
	}
	// Data sumber disimpan dua hari; hasil cadangan dicoba lagi sejam kemudian.
	set_transient( $key, $data, $ok ? 2 * DAY_IN_SECONDS : HOUR_IN_SECONDS );
	return $data;
}

/**
 * Cuaca terkini dari prakiraan BMKG (slot 3 jam yang paling dekat).
 *
 * @return array{t:int,desc:string,code:int,place:string}|array{}
 */
function kd_cuaca() {
	$adm4 = preg_replace( '/[^0-9.]/', '', (string) get_theme_mod( 'kd_cuaca_adm4', '51.71.03.1005' ) );
	$key  = 'kd_cuaca_' . md5( $adm4 );
	$c    = get_transient( $key );
	if ( is_array( $c ) ) {
		return $c;
	}
	$c   = array();
	$res = wp_remote_get(
		add_query_arg( 'adm4', $adm4, KD_CUACA_SRC ),
		array(
			'timeout'    => 6,
			'user-agent' => 'Kabardewata/' . KD_VERSION . '; ' . home_url( '/' ),
		)
	);
	if ( ! is_wp_error( $res ) && 200 === (int) wp_remote_retrieve_response_code( $res ) ) {
		$json  = json_decode( (string) wp_remote_retrieve_body( $res ), true );
		$slots = array();
		if ( isset( $json['data'][0]['cuaca'] ) && is_array( $json['data'][0]['cuaca'] ) ) {
			foreach ( $json['data'][0]['cuaca'] as $day ) {
				foreach ( (array) $day as $slot ) {
					if ( isset( $slot['datetime'], $slot['t'], $slot['weather_desc'] ) ) {
						$slots[] = $slot;
					}
				}
			}
		}
		$now  = time();
		$best = null;
		foreach ( $slots as $slot ) {
			$ts = strtotime( $slot['datetime'] );
			if ( $ts && ( null === $best || abs( $ts - $now ) < abs( strtotime( $best['datetime'] ) - $now ) ) ) {
				$best = $slot;
			}
		}
		if ( $best ) {
			$c = array(
				't'     => (int) round( (float) $best['t'] ),
				'desc'  => sanitize_text_field( $best['weather_desc'] ),
				'code'  => isset( $best['weather'] ) ? (int) $best['weather'] : 0,
				'place' => sanitize_text_field( (string) get_theme_mod( 'kd_cuaca_label', 'Denpasar' ) ),
			);
		}
	}
	set_transient( $key, $c, $c ? 45 * MINUTE_IN_SECONDS : 10 * MINUTE_IN_SECONDS );
	return $c;
}

/**
 * Ikon emoji dari deskripsi cuaca BMKG.
 *
 * @param string $desc Deskripsi, mis. "Cerah Berawan".
 */
function kd_cuaca_icon( $desc ) {
	$d     = strtolower( $desc );
	$h     = (int) wp_date( 'G' );
	$night = $h < 6 || $h >= 18;
	if ( false !== strpos( $d, 'petir' ) ) {
		return '⛈️';
	}
	if ( false !== strpos( $d, 'hujan' ) ) {
		return ( false !== strpos( $d, 'lebat' ) || false !== strpos( $d, 'sedang' ) ) ? '🌧️' : '🌦️';
	}
	if ( preg_match( '/kabut|asap|kabur/', $d ) ) {
		return '🌫️';
	}
	if ( false !== strpos( $d, 'cerah berawan' ) ) {
		return $night ? '☁️' : '🌤️';
	}
	if ( false !== strpos( $d, 'berawan' ) ) {
		return '☁️';
	}
	return $night ? '🌙' : '☀️';
}

/**
 * Format tanggal pendek: "9 Des".
 *
 * @param string $ymd Tanggal Y-m-d.
 */
function kd_ww_short_date( $ymd ) {
	$m = array( 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des' );
	$p = explode( '-', $ymd );
	return 3 === count( $p ) ? (int) $p[2] . ' ' . $m[ (int) $p[1] - 1 ] : '';
}

/**
 * Isi bilah (dipakai PHP dan, lewat REST, oleh skrip pembaruan).
 *
 * @param array $w Data dari kd_wewaran().
 */
function kd_wewaran_inner( $w ) {
	$out = '<span class="ww-day"><b>' . esc_html( $w['wewaran'] ) . '</b>';
	if ( $w['lunar'] ) {
		$out .= '<span class="ww-lunar">' . esc_html( $w['lunar'] ) . '</span>';
	}
	$out .= '</span>';
	if ( $w['rerainan'] ) {
		$out .= '<span class="ww-raya"><i>' . esc_html__( 'Rahinan', 'kabardewata' ) . '</i> ' . esc_html( implode( ', ', $w['rerainan'] ) ) . '</span>';
	} elseif ( $w['next'] ) {
		$out .= '<span class="ww-raya ww-soon"><i>' . esc_html__( 'Rahinan', 'kabardewata' ) . ' ' . esc_html( kd_ww_short_date( $w['next_on'] ) ) . '</i> ' . esc_html( $w['next'] ) . '</span>';
	}
	$c = kd_cuaca();
	if ( $c ) {
		$out .= sprintf(
			'<span class="ww-cuaca" title="%s"><span aria-hidden="true">%s</span> <b>%d°C</b> %s <small>%s · BMKG</small></span>',
			esc_attr__( 'Prakiraan cuaca BMKG', 'kabardewata' ),
			kd_cuaca_icon( $c['desc'] ),
			$c['t'],
			esc_html( $c['desc'] ),
			esc_html( $c['place'] )
		);
	}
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
		'<div class="ww" id="kd-ww" data-date="%s" data-ts="%d" aria-label="%s"><div class="ww-in">%s</div></div>',
		esc_attr( $today ),
		time(),
		esc_attr__( 'Wewaran hari ini', 'kabardewata' ),
		kd_wewaran_inner( $w ) // phpcs:ignore WordPress.Security.EscapeOutput
	);
	$offset = wp_timezone()->getOffset( new DateTimeImmutable( 'now' ) );
	?>
<script>(function(){var b=document.getElementById('kd-ww');if(!b||!window.fetch)return;var t=new Date(Date.now()+<?php echo (int) $offset; ?>*1000).toISOString().slice(0,10);var h=new Date(Date.now()+<?php echo (int) $offset; ?>*1000).getUTCHours();if(t===b.getAttribute('data-date')&&Date.now()/1000-(+b.getAttribute('data-ts'))<3600)return;fetch(<?php echo wp_json_encode( rest_url( 'kd/v1/wewaran' ) ); ?>+'?d='+t+'&h='+h).then(function(r){return r.ok?r.json():null}).then(function(j){if(j&&j.html){b.querySelector('.ww-in').innerHTML=j.html;b.setAttribute('data-date',t)}}).catch(function(){})})();</script>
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
