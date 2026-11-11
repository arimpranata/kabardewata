<?php
/**
 * Membuang beban bawaan WordPress dan plugin page-builder dari halaman berita.
 *
 * @package Kabardewata
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Beban bawaan WordPress yang tidak dipakai situs berita.
 */
function kd_core_cleanup() {
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_head', 'wp_generator' );
	remove_action( 'wp_head', 'wlwmanifest_link' );
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wp_shortlink_wp_head' );
	remove_action( 'wp_head', 'wp_oembed_add_host_js' );
	remove_action( 'wp_head', 'rest_output_link_wp_head' );
	remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
	remove_action( 'wp_body_open', 'wp_global_styles_render_svg_filters' );
	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
	remove_action( 'wp_footer', 'wp_enqueue_global_styles', 1 );
	add_filter( 'emoji_svg_url', '__return_false' );
}
add_action( 'init', 'kd_core_cleanup' );

/**
 * Apakah halaman ini dibangun dengan Elementor (mis. halaman Tentang/Kontak)?
 * Halaman seperti itu tetap mendapat aset Elementor secara utuh.
 */
function kd_is_builder_view() {
	// phpcs:ignore WordPress.Security.NonceVerification
	if ( is_customize_preview() || isset( $_GET['elementor-preview'] ) || isset( $_GET['elementor_library'] ) ) {
		return true;
	}
	if ( is_front_page() || ! is_singular() ) {
		return false;
	}
	// Halaman Podcast dirender tema, apa pun isi page builder-nya.
	if ( function_exists( 'kd_podcast_slug' ) && is_page( kd_podcast_slug() ) ) {
		return false;
	}
	if ( is_singular( 'elementor_library' ) ) {
		return true;
	}
	return 'builder' === get_post_meta( get_queried_object_id(), '_elementor_edit_mode', true );
}

/**
 * Mode ringan aktif untuk tampilan ini?
 */
function kd_light_mode() {
	static $on = null;
	if ( null === $on ) {
		$on = get_theme_mod( 'kd_light_mode', true ) && ! is_admin() && ! kd_is_builder_view();
	}
	return $on;
}

/**
 * Sumber aset yang dibuang pada mode ringan.
 *
 * @param string $src URL aset.
 */
function kd_is_heavy_src( $src ) {
	if ( ! $src ) {
		return false;
	}
	$needles = apply_filters(
		'kd_heavy_assets',
		array(
			'/plugins/elementor/',
			'/plugins/elementor-pro/',
			'/plugins/pro-elements/',
			'/plugins/header-footer-elementor/',
			'/plugins/font-awesome/',
			'/uploads/elementor/',
			'/uploads/font-awesome/',
			'use.fontawesome.com',
			'kit.fontawesome.com',
			'fonts.googleapis.com',
		)
	);
	foreach ( $needles as $n ) {
		if ( false !== strpos( $src, $n ) ) {
			return true;
		}
	}
	return false;
}

/**
 * Lepas aset page-builder dari antrean (termasuk dependensinya seperti jQuery).
 */
function kd_dequeue_heavy() {
	if ( ! kd_light_mode() ) {
		return;
	}

	foreach ( array( wp_styles(), wp_scripts() ) as $deps ) {
		foreach ( (array) $deps->queue as $handle ) {
			if ( isset( $deps->registered[ $handle ] ) && kd_is_heavy_src( $deps->registered[ $handle ]->src ) ) {
				$deps->dequeue( $handle );
			}
		}
	}

	// jQuery hanya dipertahankan bila masih ada skrip lain yang membutuhkannya.
	if ( ! apply_filters( 'kd_keep_jquery', false ) ) {
		$scripts = wp_scripts();
		$needed  = false;
		foreach ( (array) $scripts->queue as $handle ) {
			if ( in_array( $handle, array( 'jquery', 'jquery-core', 'jquery-migrate' ), true ) ) {
				continue;
			}
			$scripts->all_deps( array( $handle ), true );
		}
		foreach ( array( 'jquery', 'jquery-core' ) as $jq ) {
			if ( in_array( $jq, (array) $scripts->to_do, true ) && ! in_array( $jq, (array) $scripts->done, true ) ) {
				$needed = true;
			}
		}
		$scripts->to_do = array();
		if ( ! $needed ) {
			wp_dequeue_script( 'jquery' );
			wp_dequeue_script( 'jquery-core' );
			wp_dequeue_script( 'jquery-migrate' );
		}
	}

	wp_dequeue_style( 'classic-theme-styles' );
	wp_dequeue_style( 'global-styles' );
	wp_dequeue_style( 'wp-block-library-theme' );

	if ( ! is_singular() ) {
		wp_dequeue_style( 'wp-block-library' );
	}
}
add_action( 'wp_enqueue_scripts', 'kd_dequeue_heavy', 9999 );
add_action( 'wp_print_styles', 'kd_dequeue_heavy', 9999 );
add_action( 'wp_print_footer_scripts', 'kd_dequeue_heavy', 1 );

/**
 * Jaring pengaman: aset berat yang didaftarkan terlambat tidak ikut tercetak.
 *
 * @param string $tag    Tag HTML.
 * @param string $handle Nama aset.
 * @param string $src    URL aset.
 */
function kd_strip_heavy_tag( $tag, $handle, $src ) {
	return ( kd_light_mode() && kd_is_heavy_src( $src ) ) ? '' : $tag;
}
add_filter( 'style_loader_tag', 'kd_strip_heavy_tag', 10, 3 );
add_filter( 'script_loader_tag', 'kd_strip_heavy_tag', 10, 3 );

/**
 * Header, footer, dan templat artikel dikerjakan tema ini. Dengan mendaftarkan
 * lokasi Theme Builder tanpa pernah memanggilnya, templat Elementor lama
 * tidak menimpa tampilan tema (matikan "Mode ringan" untuk mengembalikannya).
 *
 * @param object $manager Locations manager Elementor Pro.
 */
function kd_elementor_locations( $manager ) {
	if ( get_theme_mod( 'kd_light_mode', true ) && method_exists( $manager, 'register_all_core_location' ) ) {
		$manager->register_all_core_location();
	}
}
add_action( 'elementor/theme/register_locations', 'kd_elementor_locations' );

/**
 * Header/footer buatan plugin "Header Footer Elementor" juga dimatikan.
 */
function kd_disable_hfe() {
	if ( get_theme_mod( 'kd_light_mode', true ) ) {
		add_filter( 'hfe_header_enabled', '__return_false' );
		add_filter( 'hfe_footer_enabled', '__return_false' );
		add_filter( 'hfe_before_footer_enabled', '__return_false' );
	}
}
add_action( 'after_setup_theme', 'kd_disable_hfe' );

/**
 * Jaring pengaman kedua: bila plugin tetap mengganti berkas templat untuk
 * beranda/arsip/artikel, kembalikan ke templat milik tema.
 *
 * @param string $template Berkas templat.
 */
function kd_remember_template( $template ) {
	$GLOBALS['kd_template'] = $template;
	return $template;
}
add_filter( 'template_include', 'kd_remember_template', 0 );

/**
 * Pulihkan templat tema.
 *
 * @param string $template Berkas templat.
 */
function kd_restore_template( $template ) {
	if ( ! empty( $GLOBALS['kd_template'] ) && $template !== $GLOBALS['kd_template'] && kd_light_mode() && ! is_embed() ) {
		return $GLOBALS['kd_template'];
	}
	return $template;
}
add_filter( 'template_include', 'kd_restore_template', PHP_INT_MAX );
