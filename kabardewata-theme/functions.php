<?php
/**
 * Kabardewata — tema berita ringan.
 *
 * @package Kabardewata
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'KD_VERSION', '3.1.0' );
define( 'KD_SOCIAL_INSTAGRAM', 'https://www.instagram.com/kabardewata.kol/' );
define( 'KD_SOCIAL_FACEBOOK', 'https://www.facebook.com/kabardewata' );

require get_template_directory() . '/inc/cleanup.php';
require get_template_directory() . '/inc/ads.php';
require get_template_directory() . '/inc/wewaran.php';
require get_template_directory() . '/inc/loker.php';
require get_template_directory() . '/inc/views.php';
require get_template_directory() . '/inc/podcasts.php';
require get_template_directory() . '/inc/arsip.php';
require get_template_directory() . '/inc/privacy.php';
require get_template_directory() . '/inc/customizer.php';
require get_template_directory() . '/inc/template-tags.php';
require get_template_directory() . '/inc/seo.php';
require get_template_directory() . '/inc/mobile.php';
require get_template_directory() . '/inc/updater.php';

/**
 * Dukungan tema, menu, dan sidebar.
 */
function kd_setup() {
	load_theme_textdomain( 'kabardewata', get_template_directory() . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	add_theme_support(
		'custom-logo',
		array(
			'height'      => 74,
			'width'       => 250,
			'flex-width'  => true,
			'flex-height' => true,
		)
	);

	// Nama lokasi sengaja sama dengan tema sebelumnya (Astra) agar menu
	// yang sudah ada langsung terpasang saat tema diaktifkan.
	register_nav_menus(
		array(
			'primary'     => __( 'Menu utama (kanal berita)', 'kabardewata' ),
			'footer_menu' => __( 'Menu footer (Tentang, Redaksi, Kebijakan Privasi…)', 'kabardewata' ),
		)
	);
}
add_action( 'after_setup_theme', 'kd_setup' );

/**
 * Lebar konten untuk embed.
 */
function kd_content_width() {
	$GLOBALS['content_width'] = 720;
}
add_action( 'after_setup_theme', 'kd_content_width', 0 );

/**
 * Area widget opsional di sidebar.
 */
function kd_widgets_init() {
	register_sidebar(
		array(
			'name'          => __( 'Sidebar', 'kabardewata' ),
			'id'            => 'sidebar-1',
			'description'   => __( 'Tampil di kolom samping (desktop) dan di bawah konten (mobile).', 'kabardewata' ),
			'before_widget' => '<section class="widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="sec-title">',
			'after_title'   => '</h2>',
		)
	);
}
add_action( 'widgets_init', 'kd_widgets_init' );

/**
 * CSS tema dicetak inline di <head>: satu request lebih sedikit dan tidak
 * ada stylesheet yang menahan render di koneksi mobile.
 */
function kd_inline_css() {
	$file = get_template_directory() . '/style.css';
	$key  = 'kd_css_' . KD_VERSION . '_' . filemtime( $file );
	$css  = get_transient( $key );

	if ( false === $css ) {
		$css = file_get_contents( $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions
		$css = preg_replace( '#/\*.*?\*/#s', '', $css );
		$css = preg_replace( '/\s+/', ' ', $css );
		$css = preg_replace( '/\s*([{};:,>])\s*/', '$1', $css );
		$css = str_replace( ';}', '}', trim( $css ) );
		set_transient( $key, $css, WEEK_IN_SECONDS );
	}

	$accent = sanitize_hex_color( get_theme_mod( 'kd_color_accent' ) );
	$brand  = sanitize_hex_color( get_theme_mod( 'kd_color_brand' ) );
	if ( $brand ) {
		$css .= ':root{--brand:' . $brand . '}';
	}
	if ( $accent ) {
		$css .= ':root{--accent:' . $accent . '}';
	}
	$pop = sanitize_hex_color( get_theme_mod( 'kd_color_pop' ) );
	if ( $pop ) {
		$css .= ':root{--pop:' . $pop . '}';
	}

	$logo_w = (int) get_theme_mod( 'kd_logo_mobile', 0 );
	if ( $logo_w ) {
		$logo_w = min( 100, max( 30, $logo_w ) );
		$css   .= '@media (max-width:959px){.hdr-in{height:auto;padding-top:10px;padding-bottom:10px}.logo{flex:0 0 min(' . $logo_w . 'vw,100%);max-width:min(' . $logo_w . 'vw,100%);text-align:center}.logo a{display:block}.logo img{width:100%;height:auto;margin:0 auto}}';
	}

	echo '<style id="kd-css">' . $css . "</style>\n"; // phpcs:ignore WordPress.Security.EscapeOutput
}
add_action( 'wp_head', 'kd_inline_css', 5 );

/**
 * Skrip: tema tidak memuat berkas JavaScript sendiri; animasi murni CSS.
 */
function kd_scripts() {
	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) && get_comments_number() ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'kd_scripts' );

/**
 * Warna status bar browser mobile.
 */
function kd_theme_color() {
	echo '<meta name="theme-color" content="#0d0e14">' . "\n";
}
add_action( 'wp_head', 'kd_theme_color', 1 );

/**
 * Jumlah artikel per halaman arsip/pencarian.
 *
 * @param WP_Query $q Query utama.
 */
function kd_pre_get_posts( $q ) {
	if ( is_admin() || ! $q->is_main_query() ) {
		return;
	}
	if ( $q->is_archive() || $q->is_search() || $q->is_home() ) {
		$q->set( 'posts_per_page', 15 );
	}
	if ( $q->is_search() ) {
		$q->set( 'post_type', 'post' );
	}
}
add_action( 'pre_get_posts', 'kd_pre_get_posts' );

/**
 * Ringkasan pendek.
 */
function kd_excerpt_length() {
	return 22;
}
add_filter( 'excerpt_length', 'kd_excerpt_length' );

/**
 * Akhiran ringkasan.
 */
function kd_excerpt_more() {
	return '…';
}
add_filter( 'excerpt_more', 'kd_excerpt_more' );

/**
 * Ukuran gambar yang dikirim ke browser mengikuti lebar kolom, bukan
 * lebar layar — hemat kuota di mobile.
 *
 * @param string       $sizes Nilai atribut sizes.
 * @param array|string $size  Ukuran gambar.
 */
function kd_image_sizes( $sizes, $size ) {
	if ( is_singular() && in_the_loop() ) {
		return '(max-width:760px) 100vw, 720px';
	}
	return $sizes;
}
add_filter( 'wp_calculate_image_sizes', 'kd_image_sizes', 10, 2 );

/**
 * Alamat kategori yang sudah dihapus atau digabung diarahkan ke penggantinya,
 * sebelum WordPress menebak artikel dengan slug yang mirip.
 */
function kd_redirect_old_categories() {
	if ( ! is_404() ) {
		return;
	}
	$map  = apply_filters(
		'kd_category_redirects',
		array(
			'berita'          => '/',
			'category/berita' => '/',
			'usaha'           => '/bisnis/',
			'category/usaha'  => '/bisnis/',
		)
	);
	$path = trim( (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? wp_unslash( $_SERVER['REQUEST_URI'] ) : '', PHP_URL_PATH ), '/' ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	if ( isset( $map[ $path ] ) ) {
		wp_safe_redirect( home_url( $map[ $path ] ), 301 );
		exit;
	}
}
add_action( 'template_redirect', 'kd_redirect_old_categories', 1 );

/**
 * Judul arsip berbahasa Indonesia, apa pun bahasa situsnya:
 * "Kategori: Ekonomi", bukan "Category: Ekonomi".
 *
 * @param string $prefix Awalan bawaan.
 */
function kd_archive_prefix( $prefix ) {
	if ( is_category() ) {
		return __( 'Kategori:', 'kabardewata' );
	}
	if ( is_tag() ) {
		return __( 'Topik:', 'kabardewata' );
	}
	if ( is_author() ) {
		return __( 'Penulis:', 'kabardewata' );
	}
	if ( is_date() ) {
		return __( 'Arsip:', 'kabardewata' );
	}
	return $prefix;
}
add_filter( 'get_the_archive_title_prefix', 'kd_archive_prefix' );

/**
 * Favicon bawaan tema, dipakai bila Ikon Situs belum diatur di
 * Tampilan → Sesuaikan → Identitas Situs.
 */
function kd_default_favicon() {
	if ( has_site_icon() ) {
		return;
	}
	printf(
		'<link rel="icon" href="%1$s" sizes="any">' . "\n" . '<link rel="icon" href="%2$s" type="image/png" sizes="512x512">' . "\n" . '<link rel="apple-touch-icon" href="%3$s">' . "\n",
		esc_url( get_theme_file_uri( 'assets/favicon.ico' ) ),
		esc_url( get_theme_file_uri( 'assets/icon-512.png' ) ),
		esc_url( get_theme_file_uri( 'assets/apple-touch-icon.png' ) )
	);
}
add_action( 'wp_head', 'kd_default_favicon', 2 );

/**
 * Halaman publik ditandai berbahasa Indonesia (lang="id-ID", og:locale
 * id_ID, inLanguage di schema), walaupun bahasa dasbor WordPress masih
 * Inggris. Bila Bahasa Situs di Pengaturan → Umum sudah Indonesia, filter
 * ini tidak mengubah apa pun.
 *
 * @param string $locale Locale aktif.
 */
function kd_front_locale( $locale ) {
	if ( is_admin() || wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return $locale;
	}
	return apply_filters( 'kd_front_locale', 'id_ID' );
}
add_filter( 'locale', 'kd_front_locale' );
