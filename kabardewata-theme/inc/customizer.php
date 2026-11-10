<?php
/**
 * Pengaturan tema di Tampilan → Sesuaikan.
 *
 * @package Kabardewata
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Kode iklan: admin yang boleh menulis HTML bebas dapat menempel kode
 * apa adanya; selain itu disaring.
 *
 * @param string $val Nilai masukan.
 */
function kd_sanitize_ad( $val ) {
	$val = trim( (string) $val );
	return current_user_can( 'unfiltered_html' ) ? $val : wp_kses_post( $val );
}

/**
 * Checkbox.
 *
 * @param mixed $val Nilai masukan.
 */
function kd_sanitize_bool( $val ) {
	return (bool) $val;
}

/**
 * Daftar ID kategori dipisah koma.
 *
 * @param string $val Nilai masukan.
 */
function kd_sanitize_ids( $val ) {
	return implode( ',', array_filter( array_map( 'absint', explode( ',', (string) $val ) ) ) );
}

/**
 * Daftarkan pengaturan.
 *
 * @param WP_Customize_Manager $c Customizer.
 */
function kd_customize( $c ) {
	// --- Tampilan ---------------------------------------------------------
	$c->add_section(
		'kd_look',
		array(
			'title'    => __( 'Kabardewata: Tampilan & Kecepatan', 'kabardewata' ),
			'priority' => 30,
		)
	);

	foreach ( array(
		'kd_color_brand'  => array( __( 'Warna utama (header)', 'kabardewata' ), '#2b3fb5' ),
		'kd_color_accent' => array( __( 'Warna aksen (viral, penanda)', 'kabardewata' ), '#ff2d55' ),
		'kd_color_pop'    => array( __( 'Warna tombol & sorotan', 'kabardewata' ), '#d7ff3e' ),
	) as $id => $o ) {
		$c->add_setting(
			$id,
			array(
				'default'           => $o[1],
				'sanitize_callback' => 'sanitize_hex_color',
			)
		);
		$c->add_control(
			new WP_Customize_Color_Control(
				$c,
				$id,
				array(
					'label'   => $o[0],
					'section' => 'kd_look',
				)
			)
		);
	}

	$c->add_setting(
		'kd_home_cats',
		array(
			'default'           => '',
			'sanitize_callback' => 'kd_sanitize_ids',
		)
	);
	$c->add_control(
		'kd_home_cats',
		array(
			'label'       => __( 'Kanal di beranda', 'kabardewata' ),
			'description' => __( 'ID kategori dipisah koma, sesuai urutan tampil. Kosongkan untuk otomatis (4 kategori dengan artikel terbanyak).', 'kabardewata' ),
			'section'     => 'kd_look',
			'type'        => 'text',
		)
	);

	$c->add_setting(
		'kd_viral_cat',
		array(
			'default'           => 0,
			'sanitize_callback' => 'absint',
		)
	);
	$c->add_control(
		'kd_viral_cat',
		array(
			'label'       => __( 'Kategori section Viral', 'kabardewata' ),
			'description' => __( 'ID kategori untuk section "Lagi Viral" dan teks berjalan. Kosongkan (0) untuk memakai kategori dengan slug "viral". Section hanya tampil bila kategorinya berisi artikel.', 'kabardewata' ),
			'section'     => 'kd_look',
			'type'        => 'number',
		)
	);

	$c->add_setting(
		'kd_light_mode',
		array(
			'default'           => true,
			'sanitize_callback' => 'kd_sanitize_bool',
		)
	);
	$c->add_control(
		'kd_light_mode',
		array(
			'label'       => __( 'Mode ringan', 'kabardewata' ),
			'description' => __( 'Tidak memuat CSS/JS Elementor, Font Awesome, dan Google Fonts di beranda, arsip, dan artikel, serta menonaktifkan header/footer Elementor lama. Halaman yang dibangun dengan Elementor tetap berfungsi normal.', 'kabardewata' ),
			'section'     => 'kd_look',
			'type'        => 'checkbox',
		)
	);

	// --- Iklan ------------------------------------------------------------
	$c->add_section(
		'kd_ads',
		array(
			'title'       => __( 'Kabardewata: Iklan / AdSense', 'kabardewata' ),
			'description' => __( 'Tiap posisi boleh diisi ID slot AdSense (angka saja, mis. 1234567890) atau kode iklan/banner lengkap. Posisi yang kosong tidak ditampilkan.', 'kabardewata' ),
			'priority'    => 31,
		)
	);

	$c->add_setting(
		'kd_adsense_client',
		array(
			'default'           => '',
			'sanitize_callback' => 'sanitize_text_field',
		)
	);
	$c->add_control(
		'kd_adsense_client',
		array(
			'label'       => __( 'ID penerbit AdSense', 'kabardewata' ),
			'description' => __( 'Contoh: ca-pub-1234567890123456', 'kabardewata' ),
			'section'     => 'kd_ads',
			'type'        => 'text',
		)
	);

	$c->add_setting(
		'kd_adsense_load',
		array(
			'default'           => ! defined( 'GOOGLESITEKIT_VERSION' ),
			'sanitize_callback' => 'kd_sanitize_bool',
		)
	);
	$c->add_control(
		'kd_adsense_load',
		array(
			'label'       => __( 'Muat skrip AdSense dari tema', 'kabardewata' ),
			'description' => __( 'Matikan bila skrip AdSense sudah dipasang oleh Site Kit atau plugin lain, agar tidak ganda.', 'kabardewata' ),
			'section'     => 'kd_ads',
			'type'        => 'checkbox',
		)
	);

	$c->add_setting(
		'kd_ads_strict',
		array(
			'default'           => false,
			'sanitize_callback' => 'kd_sanitize_bool',
		)
	);
	$c->add_control(
		'kd_ads_strict',
		array(
			'label'       => __( 'Mode ketat: tahan skrip AdSense tema sampai pengunjung setuju', 'kabardewata' ),
			'description' => __( 'Hanya berlaku untuk skrip yang dimuat tema. Bila mati, skrip tetap dimuat dengan Consent Mode (tanpa cookie iklan sebelum ada persetujuan).', 'kabardewata' ),
			'section'     => 'kd_ads',
			'type'        => 'checkbox',
		)
	);

	foreach ( kd_ad_positions() as $pos => $label ) {
		$c->add_setting(
			'kd_ad_' . $pos,
			array(
				'default'           => '',
				'sanitize_callback' => 'kd_sanitize_ad',
			)
		);
		$c->add_control(
			'kd_ad_' . $pos,
			array(
				'label'   => $label,
				'section' => 'kd_ads',
				'type'    => 'textarea',
			)
		);
	}

	// --- Data pribadi -----------------------------------------------------
	$c->add_section(
		'kd_pdp',
		array(
			'title'       => __( 'Kabardewata: Data Pribadi (UU PDP)', 'kabardewata' ),
			'description' => __( 'Dipakai pada pemberitahuan di form komentar dan banner cookie. Halaman Kebijakan Privasi diatur di Pengaturan → Privasi.', 'kabardewata' ),
			'priority'    => 32,
		)
	);
	foreach ( array(
		'kd_pdp_controller' => array( __( 'Nama pengendali data (badan/perusahaan pengelola)', 'kabardewata' ), 'sanitize_text_field', 'text' ),
		'kd_pdp_contact'    => array( __( 'Email permintaan hak subjek data', 'kabardewata' ), 'sanitize_email', 'email' ),
		'kd_pdp_retention'  => array( __( 'Jangka waktu penyimpanan data komentar', 'kabardewata' ), 'sanitize_text_field', 'text' ),
	) as $id => $o ) {
		$c->add_setting(
			$id,
			array(
				'default'           => '',
				'sanitize_callback' => $o[1],
			)
		);
		$c->add_control(
			$id,
			array(
				'label'   => $o[0],
				'section' => 'kd_pdp',
				'type'    => $o[2],
			)
		);
	}
	$c->add_setting(
		'kd_cookie_banner',
		array(
			'default'           => true,
			'sanitize_callback' => 'kd_sanitize_bool',
		)
	);
	$c->add_control(
		'kd_cookie_banner',
		array(
			'label'       => __( 'Tampilkan banner pilihan cookie', 'kabardewata' ),
			'description' => __( 'Matikan hanya bila sudah memakai platform persetujuan (CMP) lain.', 'kabardewata' ),
			'section'     => 'kd_pdp',
			'type'        => 'checkbox',
		)
	);
}
add_action( 'customize_register', 'kd_customize' );
