<?php
/**
 * Halaman Podcast: 12 video podcast YouTube yang sedang ramai (8 di
 * beranda), diperbarui setiap 8 jam.
 *
 * Sumbernya feed publik tiap kanal (tanpa API key). Dari episode sepuluh
 * hari terakhir, dipilih 12 dengan laju tontonan tertinggi (jumlah
 * tontonan dibagi umur video), paling banyak dua per kanal; YouTube Shorts
 * dilewati. Gambar sampul disalin ke server sendiri, sehingga pengunjung
 * baru terhubung ke YouTube saat menekan putar.
 *
 * @package Kabardewata
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KD_PODCASTS_OPTION', 'kd_podcasts' );
define( 'KD_PODCASTS_COUNT', 12 );
define( 'KD_PODCASTS_HOME', 8 );
define( 'KD_PODCASTS_EVERY', 8 * HOUR_IN_SECONDS );

/**
 * Kanal bawaan (ID kanal YouTube | nama).
 */
function kd_podcast_default_channels() {
	return "UCYk4LJI0Pr6RBDWowMm-KUw | Deddy Corbuzier\n"
		. "UCapUP1gKtGuhEkyaaHwxlpw | Curhat Bang Denny Sumargo\n"
		. "UC0rzsIrAxF4kCsALP6J2EsA | Raditya Dika\n"
		. "UC1L5t_qRObt_njnkihXXIUA | VINDES\n"
		. "UC4V-NrmzhDFbrxw5UlL5opw | Gita Wirjawan\n"
		. "UC5kyULWIngxMEeXsivTydLQ | Helmy Yahya Bicara\n"
		. "UCpHsdx-LjZ2FC1xcdFzU6vg | Akbar Faizal Uncensored\n"
		. "UCljtbFceIltyTPrbaFlXEeg | Total Politik\n"
		. "UChsocc74PE5fUr5A1yaXlNw | Thinking About It\n"
		. "UCApnYWHihjy-ttzYe4oUs-Q | Malaka Project\n"
		. 'UCo8h2TY_uBkAVUIc14m_KCA | Najwa Shihab';
}

/**
 * Daftar kanal dari Sesuaikan: array ID => nama.
 */
function kd_podcast_channels() {
	$raw = trim( (string) get_theme_mod( 'kd_podcast_channels', '' ) );
	$raw = $raw ? $raw : kd_podcast_default_channels();
	$out = array();
	foreach ( preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
		$parts = array_map( 'trim', explode( '|', $line, 2 ) );
		if ( preg_match( '/^UC[A-Za-z0-9_-]{22}$/', $parts[0] ) ) {
			$out[ $parts[0] ] = isset( $parts[1] ) ? $parts[1] : '';
		}
	}
	return array_slice( $out, 0, 30, true );
}

/**
 * Slug halaman podcast.
 */
function kd_podcast_slug() {
	return apply_filters( 'kd_podcast_slug', 'podcasts' );
}

/**
 * Ambil episode terbaru satu kanal dari feed publiknya.
 *
 * @param string $channel_id ID kanal.
 * @param string $name       Nama kanal (cadangan).
 * @return array[]
 */
function kd_podcast_fetch_channel( $channel_id, $name ) {
	$res = wp_remote_get(
		'https://www.youtube.com/feeds/videos.xml?channel_id=' . rawurlencode( $channel_id ),
		array(
			'timeout'    => 8,
			'user-agent' => 'Mozilla/5.0 (compatible; WordPress feed reader)',
		)
	);
	if ( is_wp_error( $res ) || 200 !== wp_remote_retrieve_response_code( $res ) ) {
		return array();
	}
	$xml = wp_remote_retrieve_body( $res );
	if ( preg_match( '#<author>\s*<name>(.*?)</name>#s', $xml, $m ) && ! $name ) {
		$name = html_entity_decode( $m[1], ENT_QUOTES, 'UTF-8' );
	}

	$items = array();
	foreach ( array_slice( explode( '<entry>', $xml ), 1 ) as $entry ) {
		if ( ! preg_match( '#<yt:videoId>([A-Za-z0-9_-]{11})</yt:videoId>#', $entry, $id ) ) {
			continue;
		}
		// Lewati YouTube Shorts.
		if ( false !== strpos( $entry, '/shorts/' ) || false !== stripos( $entry, '#shorts' ) ) {
			continue;
		}
		preg_match( '#<title>(.*?)</title>#s', $entry, $title );
		preg_match( '#<published>(.*?)</published>#', $entry, $pub );
		preg_match( '#views="(\d+)"#', $entry, $views );
		$time = isset( $pub[1] ) ? strtotime( $pub[1] ) : 0;
		if ( ! $time || empty( $title[1] ) ) {
			continue;
		}
		$items[] = array(
			'id'        => $id[1],
			'title'     => sanitize_text_field( html_entity_decode( $title[1], ENT_QUOTES, 'UTF-8' ) ),
			'channel'   => sanitize_text_field( $name ),
			'published' => $time,
			'views'     => isset( $views[1] ) ? (int) $views[1] : 0,
		);
	}
	return $items;
}

/**
 * Salin gambar sampul ke server sendiri.
 *
 * @param string $video_id ID video.
 * @return string URL lokal, atau string kosong bila gagal.
 */
function kd_podcast_thumb( $video_id ) {
	$up  = wp_upload_dir();
	$dir = trailingslashit( $up['basedir'] ) . 'kd-podcasts';
	if ( ! wp_mkdir_p( $dir ) ) {
		return '';
	}
	$file = $dir . '/' . $video_id . '.jpg';
	if ( ! file_exists( $file ) ) {
		$body = '';
		foreach ( array( 'hq720', 'mqdefault' ) as $size ) {
			$res = wp_remote_get( "https://i.ytimg.com/vi/{$video_id}/{$size}.jpg", array( 'timeout' => 8 ) );
			if ( ! is_wp_error( $res ) && 200 === wp_remote_retrieve_response_code( $res ) && strlen( wp_remote_retrieve_body( $res ) ) > 2000 ) {
				$body = wp_remote_retrieve_body( $res );
				break;
			}
		}
		if ( ! $body || false === file_put_contents( $file, $body ) ) { // phpcs:ignore WordPress.WP.AlternativeFunctions
			return '';
		}
		$editor = wp_get_image_editor( $file );
		if ( ! is_wp_error( $editor ) ) {
			$editor->resize( 640, 360, true );
			$editor->set_quality( 78 );
			$editor->save( $file );
		}
	}
	return trailingslashit( $up['baseurl'] ) . 'kd-podcasts/' . $video_id . '.jpg';
}

/**
 * Susun ulang daftar hari ini.
 *
 * @return array Data tersimpan.
 */
function kd_podcasts_refresh() {
	$all = array();
	foreach ( kd_podcast_channels() as $id => $name ) {
		$all = array_merge( $all, kd_podcast_fetch_channel( $id, $name ) );
	}

	$old = get_option( KD_PODCASTS_OPTION, array() );
	if ( ! $all ) {
		// YouTube tidak terjangkau: pertahankan daftar lama dan coba lagi nanti.
		return is_array( $old ) ? $old : array();
	}

	$now    = time();
	$recent = array();
	foreach ( $all as $v ) {
		$age = $now - $v['published'];
		if ( $age > 10 * DAY_IN_SECONDS ) {
			continue;
		}
		$v['score'] = $v['views'] / max( 6, $age / HOUR_IN_SECONDS );
		$recent[]   = $v;
	}
	if ( count( $recent ) < KD_PODCASTS_COUNT ) {
		// Minggu sepi: pakai episode terbaru apa pun.
		foreach ( $all as $v ) {
			$v['score'] = $v['views'] / max( 6, ( $now - $v['published'] ) / HOUR_IN_SECONDS );
			$recent[]   = $v;
		}
	}
	usort(
		$recent,
		function ( $a, $b ) {
			return $b['score'] <=> $a['score'];
		}
	);

	$picked = array();
	$per    = array();
	$seen   = array();
	// Paling banyak dua episode per kanal; bila belum genap 12, batasnya
	// dilonggarkan menjadi tiga, lalu empat.
	foreach ( array( 2, 3, 4 ) as $cap ) {
		foreach ( $recent as $v ) {
			if ( count( $picked ) >= KD_PODCASTS_COUNT ) {
				break 2;
			}
			$c = $v['channel'];
			if ( isset( $seen[ $v['id'] ] ) || ( isset( $per[ $c ] ) && $per[ $c ] >= $cap ) ) {
				continue;
			}
			$thumb = kd_podcast_thumb( $v['id'] );
			if ( ! $thumb ) {
				continue;
			}
			unset( $v['score'] );
			$v['thumb']       = $thumb;
			$picked[]         = $v;
			$seen[ $v['id'] ] = 1;
			$per[ $c ]        = isset( $per[ $c ] ) ? $per[ $c ] + 1 : 1;
		}
	}
	// Urutan akhir tetap menurut laju tontonan.
	$rank = array_flip( wp_list_pluck( $recent, 'id' ) );
	usort(
		$picked,
		function ( $a, $b ) use ( $rank ) {
			return $rank[ $a['id'] ] <=> $rank[ $b['id'] ];
		}
	);
	if ( ! $picked ) {
		return is_array( $old ) ? $old : array();
	}

	$data = array(
		'date'  => wp_date( 'Y-m-d' ),
		'time'  => $now,
		'items' => $picked,
	);
	update_option( KD_PODCASTS_OPTION, $data, false );

	// Buang sampul lama.
	$up = wp_upload_dir();
	foreach ( (array) glob( trailingslashit( $up['basedir'] ) . 'kd-podcasts/*.jpg' ) as $f ) {
		if ( ! isset( $seen[ basename( $f, '.jpg' ) ] ) ) {
			wp_delete_file( $f );
		}
	}

	// Segarkan cache halaman podcast.
	$page = get_page_by_path( kd_podcast_slug() );
	if ( $page ) {
		clean_post_cache( $page->ID );
		do_action( 'litespeed_purge_post', $page->ID );
	}
	return $data;
}
add_action( 'kd_podcasts_refresh_event', 'kd_podcasts_refresh' );

/**
 * Interval WP-Cron "setiap 8 jam".
 *
 * @param array $s Jadwal.
 */
function kd_podcasts_interval( $s ) {
	$s['kd_8h'] = array(
		'interval' => KD_PODCASTS_EVERY,
		'display'  => __( 'Setiap 8 jam', 'kabardewata' ),
	);
	return $s;
}
add_filter( 'cron_schedules', 'kd_podcasts_interval' );

/**
 * Jadwal harian.
 */
function kd_podcasts_schedule() {
	// Jadwal harian dari versi sebelumnya diganti dengan jadwal 8 jam.
	if ( wp_next_scheduled( 'kd_podcasts_daily' ) ) {
		wp_clear_scheduled_hook( 'kd_podcasts_daily' );
	}
	if ( ! wp_next_scheduled( 'kd_podcasts_refresh_event' ) ) {
		wp_schedule_event( time() + 60, 'kd_8h', 'kd_podcasts_refresh_event' );
	}
}
add_action( 'init', 'kd_podcasts_schedule' );

/**
 * Lepas jadwal saat tema diganti.
 */
function kd_podcasts_unschedule() {
	wp_clear_scheduled_hook( 'kd_podcasts_daily' );
	wp_clear_scheduled_hook( 'kd_podcasts_refresh_event' );
}
add_action( 'switch_theme', 'kd_podcasts_unschedule' );

/**
 * Daftar untuk ditampilkan. Bila belum ada atau sudah lebih dari sehari
 * (mis. cron tidak jalan), disusun saat itu juga.
 */
function kd_podcasts() {
	$data  = get_option( KD_PODCASTS_OPTION, array() );
	$stale = empty( $data['items'] ) || empty( $data['time'] ) || ( time() - (int) $data['time'] ) > KD_PODCASTS_EVERY + HOUR_IN_SECONDS
		|| count( $data['items'] ) < min( KD_PODCASTS_COUNT, 7 );
	if ( $stale && ! get_transient( 'kd_podcasts_lock' ) ) {
		set_transient( 'kd_podcasts_lock', 1, 10 * MINUTE_IN_SECONDS );
		$data = kd_podcasts_refresh();
	}
	return is_array( $data ) && ! empty( $data['items'] ) ? $data : array();
}

/**
 * Kartu video podcast.
 *
 * @param array[] $items Daftar video.
 * @param int     $eager Jumlah sampul yang dimuat segera.
 * @param string  $tag   Tag judul (h2 di halaman Podcast, h3 di beranda).
 */
function kd_podcast_cards( $items, $eager = 0, $tag = 'h2' ) {
	foreach ( $items as $i => $v ) {
		printf(
			'<article class="pod"><a class="pod-play" href="%1$s" data-yt="%2$s" target="_blank" rel="noopener" aria-label="%3$s"><img src="%4$s" width="640" height="360" alt="" loading="%5$s" decoding="async"><span class="pod-num" aria-hidden="true">%6$d</span><span class="pod-btn" aria-hidden="true"></span></a><%7$s>%8$s</%7$s><p class="meta"><b>%9$s</b><span>%10$s</span>%11$s</p></article>',
			esc_url( 'https://www.youtube.com/watch?v=' . $v['id'] ),
			esc_attr( $v['id'] ),
			/* translators: %s: judul video */
			esc_attr( sprintf( __( 'Putar: %s', 'kabardewata' ), $v['title'] ) ),
			esc_url( $v['thumb'] ),
			$i < $eager ? 'eager' : 'lazy',
			(int) $i + 1,
			'h3' === $tag ? 'h3' : 'h2',
			esc_html( $v['title'] ),
			esc_html( $v['channel'] ),
			esc_html( kd_date_from_ts( (int) $v['published'] ) ),
			/* translators: %s: jumlah tontonan */
			empty( $v['views'] ) ? '' : '<span>' . esc_html( sprintf( __( '%s ditonton', 'kabardewata' ), kd_views_short( (int) $v['views'] ) ) ) . '</span>'
		);
	}
}

/**
 * Skrip pemutar: video baru dimuat dari YouTube saat sampulnya ditekan.
 * Dicetak sekali per halaman.
 */
function kd_podcast_player_script() {
	static $done = false;
	if ( $done ) {
		return;
	}
	$done = true;
	?>
<script>document.addEventListener('click',function(e){var a=e.target.closest('.pod-play[data-yt]');if(!a)return;e.preventDefault();var f=document.createElement('iframe');f.src='https://www.youtube-nocookie.com/embed/'+a.getAttribute('data-yt')+'?autoplay=1&rel=0';f.title=a.getAttribute('aria-label');f.allow='accelerometer; autoplay; encrypted-media; picture-in-picture; fullscreen';f.allowFullscreen=true;f.className='pod-frame';a.replaceWith(f)});</script>
	<?php
}

/**
 * Section "Podcast Trending" di beranda, di bawah Berita Terbaru.
 */
function kd_podcast_home_section() {
	if ( ! get_theme_mod( 'kd_podcast_home', true ) ) {
		return;
	}
	$data = kd_podcasts();
	if ( ! $data ) {
		return;
	}
	$page = get_page_by_path( kd_podcast_slug() );
	echo '<section class="block pods-home"><h2 class="sec-title"><span><span aria-hidden="true">🎧</span> ' . esc_html__( 'Podcast Trending', 'kabardewata' ) . '</span>';
	if ( $page && 'publish' === $page->post_status ) {
		echo '<a class="btn btn-ghost btn-sm" href="' . esc_url( get_permalink( $page ) ) . '">' . esc_html__( 'Semua', 'kabardewata' ) . ' <i>→</i></a>';
	}
	echo '</h2><div class="pod-grid pod-home">';
	kd_podcast_cards( array_slice( $data['items'], 0, KD_PODCASTS_HOME ), 0, 'h3' );
	echo '</div><p class="pods-note">' . esc_html__( 'Video diputar dari YouTube; peramban Anda baru terhubung ke YouTube saat menekan putar.', 'kabardewata' ) . '</p></section>';
	kd_podcast_player_script();
}
