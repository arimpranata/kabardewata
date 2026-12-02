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
 * Lebar logo mobile: 0 (ukuran asli) atau 30–100 persen.
 *
 * @param mixed $val Nilai masukan.
 */
function kd_sanitize_logo_width( $val ) {
	$val = absint( $val );
	return $val ? min( 100, max( 30, $val ) ) : 0;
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
	// --- Logo di mobile (di bagian Identitas Situs, dekat pengaturan logo) ---
	$c->add_setting(
		'kd_logo_mobile',
		array(
			'default'           => 0,
			'sanitize_callback' => 'kd_sanitize_logo_width',
		)
	);
	$c->add_control(
		'kd_logo_mobile',
		array(
			'label'       => __( 'Lebar logo di mobile (% lebar layar)', 'kabardewata' ),
			'description' => __( '0 = ukuran asli (tinggi 32px). Isi 30–100 untuk melebarkan logo, misalnya 60. Hanya berlaku di layar di bawah 960px.', 'kabardewata' ),
			'section'     => 'title_tagline',
			'type'        => 'number',
			'priority'    => 9,
			'input_attrs' => array(
				'min'  => 0,
				'max'  => 100,
				'step' => 5,
			),
		)
	);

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

	// --- Wewaran ---------------------------------------------------------
	$c->add_setting(
		'kd_wewaran_show',
		array(
			'default'           => true,
			'sanitize_callback' => 'kd_sanitize_bool',
		)
	);
	$c->add_control(
		'kd_wewaran_show',
		array(
			'label'       => __( 'Tampilkan bilah Wewaran hari ini di atas menu', 'kabardewata' ),
			'description' => __( 'Wewaran dan rahinan dari kalenderbali.org (setiap hari), cuaca dari BMKG.', 'kabardewata' ),
			'section'     => 'kd_ads',
			'type'        => 'checkbox',
		)
	);

	foreach ( array(
		'kd_cuaca_adm4'  => array( __( 'Kode wilayah cuaca BMKG (adm4)', 'kabardewata' ), '51.71.03.1005', __( 'Kode kelurahan/desa dari data BMKG. Bawaan: Dauh Puri, Denpasar Barat.', 'kabardewata' ) ),
		'kd_cuaca_label' => array( __( 'Nama lokasi cuaca', 'kabardewata' ), 'Denpasar', '' ),
	) as $id => $o ) {
		$c->add_setting(
			$id,
			array(
				'default'           => $o[1],
				'sanitize_callback' => 'sanitize_text_field',
			)
		);
		$c->add_control(
			$id,
			array(
				'label'       => $o[0],
				'description' => $o[2],
				'section'     => 'kd_ads',
				'type'        => 'text',
			)
		);
	}

	// --- Banner iklan ----------------------------------------------------
	$c->add_section(
		'kd_ads',
		array(
			'title'       => __( 'Kabardewata: Banner Iklan', 'kabardewata' ),
			'description' => __( 'Banner langsung tanpa jaringan iklan. Kosongkan URL gambar untuk memakai visual bawaan tema.', 'kabardewata' ),
			'priority'    => 31,
		)
	);
	foreach ( kd_banners() as $pos => $b ) {
		$c->add_setting(
			'kd_banner_' . $pos,
			array(
				'default'           => true,
				'sanitize_callback' => 'kd_sanitize_bool',
			)
		);
		$c->add_control(
			'kd_banner_' . $pos,
			array(
				/* translators: 1: posisi banner, 2: nama pengiklan */
				'label'   => sprintf( __( '%1$s (%2$s)', 'kabardewata' ), $b['label'], $b['name'] ),
				'section' => 'kd_ads',
				'type'    => 'checkbox',
			)
		);
		foreach ( array(
			'url' => __( 'Tautan tujuan', 'kabardewata' ),
			'img' => __( 'URL gambar pengganti (opsional)', 'kabardewata' ),
		) as $key => $label ) {
			$c->add_setting(
				'kd_banner_' . $pos . '_' . $key,
				array(
					'default'           => '',
					'sanitize_callback' => 'esc_url_raw',
				)
			);
			$c->add_control(
				'kd_banner_' . $pos . '_' . $key,
				array(
					'label'       => $label,
					'section'     => 'kd_ads',
					'type'        => 'url',
					'input_attrs' => array( 'placeholder' => 'url' === $key ? $b['url'] : '' ),
				)
			);
		}
	}
	$c->add_setting(
		'kd_block_adsense',
		array(
			'default'           => true,
			'sanitize_callback' => 'kd_sanitize_bool',
		)
	);
	$c->add_control(
		'kd_block_adsense',
		array(
			'label'       => __( 'Matikan Google AdSense', 'kabardewata' ),
			'description' => __( 'Memblokir skrip AdSense dari Site Kit atau plugin lain di seluruh situs.', 'kabardewata' ),
			'section'     => 'kd_ads',
			'type'        => 'checkbox',
		)
	);

	// --- Pembaca & viral --------------------------------------------------
	$c->add_section(
		'kd_views',
		array(
			'title'    => __( 'Kabardewata: Pembaca & Viral', 'kabardewata' ),
			'priority' => 31,
		)
	);
	foreach ( array(
		'kd_views_show' => __( 'Tampilkan jumlah pembaca di setiap berita', 'kabardewata' ),
		'kd_viral_auto' => __( 'Masukkan berita ke kategori Viral secara otomatis', 'kabardewata' ),
	) as $id => $label ) {
		$c->add_setting(
			$id,
			array(
				'default'           => true,
				'sanitize_callback' => 'kd_sanitize_bool',
			)
		);
		$c->add_control(
			$id,
			array(
				'label'   => $label,
				'section' => 'kd_views',
				'type'    => 'checkbox',
			)
		);
	}
	$c->add_setting(
		'kd_viral_min',
		array(
			'default'           => 500,
			'sanitize_callback' => 'absint',
		)
	);
	$c->add_control(
		'kd_viral_min',
		array(
			'label'   => __( 'Jumlah pembaca untuk masuk Viral', 'kabardewata' ),
			'section' => 'kd_views',
			'type'    => 'number',
		)
	);

	// --- Podcast ---------------------------------------------------------
	$c->add_section(
		'kd_podcast',
		array(
			'title'       => __( 'Kabardewata: Podcast', 'kabardewata' ),
			'description' => __( 'Halaman berslug "podcasts" menampilkan 12 episode yang paling ramai dari kanal di bawah ini (8 di beranda), diperbarui setiap 8 jam.', 'kabardewata' ),
			'priority'    => 31,
		)
	);
	$c->add_setting(
		'kd_podcast_channels',
		array(
			'default'           => kd_podcast_default_channels(),
			'sanitize_callback' => 'sanitize_textarea_field',
		)
	);
	$c->add_control(
		'kd_podcast_channels',
		array(
			'label'       => __( 'Kanal YouTube', 'kabardewata' ),
			'description' => __( 'Satu kanal per baris: ID kanal (diawali UC), lalu tanda | dan nama kanal.', 'kabardewata' ),
			'section'     => 'kd_podcast',
			'type'        => 'textarea',
		)
	);

	$c->add_setting(
		'kd_podcast_home',
		array(
			'default'           => true,
			'sanitize_callback' => 'kd_sanitize_bool',
		)
	);
	$c->add_control(
		'kd_podcast_home',
		array(
			'label'   => __( 'Tampilkan Podcast Trending di beranda', 'kabardewata' ),
			'section' => 'kd_podcast',
			'type'    => 'checkbox',
		)
	);

	// --- Media sosial ----------------------------------------------------
	$c->add_section(
		'kd_social',
		array(
			'title'       => __( 'Kabardewata: Media Sosial', 'kabardewata' ),
			'description' => __( 'Tautan "Ikuti kami" di footer dan sameAs di data terstruktur. Kosongkan untuk menyembunyikan.', 'kabardewata' ),
			'priority'    => 31,
		)
	);
	foreach ( array(
		'kd_social_instagram' => array( __( 'URL Instagram', 'kabardewata' ), KD_SOCIAL_INSTAGRAM ),
		'kd_social_facebook'  => array( __( 'URL halaman Facebook', 'kabardewata' ), KD_SOCIAL_FACEBOOK ),
	) as $id => $o ) {
		$c->add_setting(
			$id,
			array(
				'default'           => $o[1],
				'sanitize_callback' => 'esc_url_raw',
			)
		);
		$c->add_control(
			$id,
			array(
				'label'   => $o[0],
				'section' => 'kd_social',
				'type'    => 'url',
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
