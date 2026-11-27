<?php
/**
 * Pembaruan tema dari GitHub.
 *
 * Tema membaca rilis terbaru di GitHub (arimpranata/kabardewata). Bila
 * nomor versinya lebih tinggi dari tema yang terpasang, WordPress
 * menampilkan "Pembaruan tersedia" di Dasbor → Pembaruan dan di
 * Tampilan → Tema, persis seperti tema dari WordPress.org, dan pembaruan
 * otomatis bisa dinyalakan.
 *
 * Paket yang dipasang adalah berkas kabardewata.zip yang dilampirkan pada
 * rilis GitHub. Rilis itu dibuat otomatis oleh GitHub Actions
 * (.github/workflows/release.yml) setiap kali nomor Version di style.css
 * dinaikkan.
 *
 * Repositori privat: tambahkan di wp-config.php
 *     define( 'KD_GITHUB_TOKEN', 'token-baca-saja' );
 * (fine-grained token dengan izin Contents: Read-only).
 *
 * @package Kabardewata
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Repositori sumber pembaruan ("pemilik/nama").
 */
function kd_update_repo() {
	$repo = defined( 'KD_UPDATE_REPO' ) ? KD_UPDATE_REPO : 'arimpranata/kabardewata';
	return (string) apply_filters( 'kd_update_repo', $repo );
}

/**
 * Token GitHub opsional (untuk repositori privat).
 */
function kd_update_token() {
	return defined( 'KD_GITHUB_TOKEN' ) ? (string) KD_GITHUB_TOKEN : '';
}

/**
 * Data rilis terbaru, disimpan 6 jam (1 jam bila gagal).
 *
 * @param bool $force Abaikan simpanan.
 * @return array{version:string,package:string,url:string,notes:string}|null
 */
function kd_update_release( $force = false ) {
	$cached = $force ? false : get_site_transient( 'kd_gh_release' );
	if ( false !== $cached ) {
		return $cached ? $cached : null;
	}

	$headers = array(
		'Accept'               => 'application/vnd.github+json',
		'User-Agent'           => 'Kabardewata-Theme-Updater',
		'X-GitHub-Api-Version' => '2022-11-28',
	);
	if ( kd_update_token() ) {
		$headers['Authorization'] = 'Bearer ' . kd_update_token();
	}
	$res = wp_remote_get(
		'https://api.github.com/repos/' . kd_update_repo() . '/releases/latest',
		array(
			'timeout' => 10,
			'headers' => $headers,
		)
	);

	$data = null;
	if ( ! is_wp_error( $res ) && 200 === wp_remote_retrieve_response_code( $res ) ) {
		$json = json_decode( wp_remote_retrieve_body( $res ), true );
		if ( is_array( $json ) && ! empty( $json['tag_name'] ) && ! empty( $json['assets'] ) ) {
			foreach ( $json['assets'] as $asset ) {
				if ( isset( $asset['name'] ) && 'kabardewata.zip' === $asset['name'] ) {
					$data = array(
						'version' => ltrim( (string) $json['tag_name'], 'vV' ),
						// Repositori privat hanya bisa diunduh lewat URL API aset.
						'package' => kd_update_token() ? (string) $asset['url'] : (string) $asset['browser_download_url'],
						'url'     => isset( $json['html_url'] ) ? (string) $json['html_url'] : 'https://github.com/' . kd_update_repo(),
						'notes'   => isset( $json['body'] ) ? (string) $json['body'] : '',
					);
					break;
				}
			}
		}
	}

	set_site_transient( 'kd_gh_release', $data ? $data : 0, $data ? 6 * HOUR_IN_SECONDS : HOUR_IN_SECONDS );
	return $data;
}

/**
 * Masukkan info pembaruan tema ke daftar pembaruan WordPress.
 *
 * @param object $transient Data update_themes.
 */
function kd_update_check( $transient ) {
	if ( ! is_object( $transient ) ) {
		return $transient;
	}
	$slug  = get_template();
	$theme = wp_get_theme( $slug );
	if ( ! $theme->exists() || 'Kabardewata' !== $theme->get( 'Name' ) ) {
		return $transient;
	}
	$rel = kd_update_release();
	if ( ! $rel ) {
		return $transient;
	}
	$item = array(
		'theme'        => $slug,
		'new_version'  => $rel['version'],
		'url'          => $rel['url'],
		'package'      => $rel['package'],
		'requires'     => $theme->get( 'RequiresWP' ),
		'requires_php' => $theme->get( 'RequiresPHP' ),
	);
	if ( version_compare( $rel['version'], $theme->get( 'Version' ), '>' ) ) {
		$transient->response[ $slug ] = $item;
		unset( $transient->no_update[ $slug ] );
	} else {
		// Tetap didaftarkan supaya tombol "Aktifkan pembaruan otomatis" muncul.
		$transient->no_update[ $slug ] = $item;
		unset( $transient->response[ $slug ] );
	}
	return $transient;
}
add_filter( 'pre_set_site_transient_update_themes', 'kd_update_check' );

/**
 * Tombol "Periksa lagi" di Dasbor → Pembaruan juga memeriksa GitHub saat itu juga.
 */
function kd_update_force_check() {
	if ( isset( $_GET['force-check'] ) && current_user_can( 'update_themes' ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		delete_site_transient( 'kd_gh_release' );
	}
}
add_action( 'load-update-core.php', 'kd_update_force_check' );

/**
 * Token dan header unduhan untuk aset rilis di repositori privat.
 *
 * @param array  $args Argumen HTTP.
 * @param string $url  URL tujuan.
 */
function kd_update_http_args( $args, $url ) {
	$token = kd_update_token();
	if ( ! $token || 0 !== strpos( $url, 'https://api.github.com/repos/' . kd_update_repo() . '/releases/assets/' ) ) {
		return $args;
	}
	$args['headers']                  = isset( $args['headers'] ) ? (array) $args['headers'] : array();
	$args['headers']['Authorization'] = 'Bearer ' . $token;
	$args['headers']['Accept']        = 'application/octet-stream';
	$args['headers']['User-Agent']    = 'Kabardewata-Theme-Updater';
	return $args;
}
add_filter( 'http_request_args', 'kd_update_http_args', 10, 2 );

/**
 * Pastikan folder hasil ekstrak bernama sama dengan folder tema yang
 * terpasang, sehingga pengaturan dan menu tidak hilang.
 *
 * @param string      $source        Folder hasil ekstrak.
 * @param string      $remote_source Folder induk.
 * @param WP_Upgrader $upgrader      Upgrader.
 * @param array       $extra         Info tambahan.
 */
function kd_update_fix_folder( $source, $remote_source, $upgrader, $extra = array() ) {
	global $wp_filesystem;
	if ( empty( $extra['theme'] ) || get_template() !== $extra['theme'] || ! $wp_filesystem ) {
		return $source;
	}
	$want = trailingslashit( $remote_source ) . $extra['theme'] . '/';
	if ( untrailingslashit( $source ) === untrailingslashit( $want ) ) {
		return $source;
	}
	if ( $wp_filesystem->move( untrailingslashit( $source ), untrailingslashit( $want ), true ) ) {
		return $want;
	}
	return $source;
}
add_filter( 'upgrader_source_selection', 'kd_update_fix_folder', 10, 4 );
