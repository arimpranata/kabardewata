<?php
/**
 * Pelindungan data pribadi (UU 27/2022 tentang PDP).
 *
 * Titik data di tema ini:
 *  1. Form komentar  — nama, email, isi komentar, alamat IP (dicatat WordPress).
 *  2. Cookie/skrip iklan dan statistik pihak ketiga (Google AdSense/Analytics).
 *
 * Yang dikerjakan berkas ini:
 *  - Pemberitahuan 7 unsur Pasal 21 (1) + kotak persetujuan yang tidak
 *    tercentang (Pasal 20 (2) a, Pasal 22) di form komentar.
 *  - Bukti persetujuan direkam sebagai meta komentar (Pasal 24).
 *  - Google Consent Mode v2 dengan nilai awal "ditolak" dan banner pilihan
 *    per tujuan (statistik / iklan personal).
 *
 * @package Kabardewata
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Naikkan versi ini setiap kali teks pemberitahuan diubah; persetujuan lama
// tetap tercatat dengan versinya, dan banner cookie akan muncul kembali.
define( 'KD_PDP_VERSION', '2026-11-v1' );

/**
 * Nama pengendali data.
 */
function kd_pdp_controller() {
	$name = trim( (string) get_theme_mod( 'kd_pdp_controller', '' ) );
	return $name ? $name : get_bloginfo( 'name' );
}

/**
 * URL Kebijakan Privasi.
 */
function kd_pdp_policy_url() {
	$url = get_privacy_policy_url();
	return $url ? $url : home_url( '/kebijakan-privasi/' );
}

/**
 * Kalimat kontak pengendali.
 */
function kd_pdp_contact_html() {
	$mail = sanitize_email( get_theme_mod( 'kd_pdp_contact', '' ) );
	if ( $mail ) {
		return sprintf( '<a href="mailto:%1$s">%1$s</a>', esc_html( antispambot( $mail ) ) );
	}
	return sprintf( '<a href="%s">%s</a>', esc_url( kd_pdp_policy_url() ), esc_html__( 'kontak pada Kebijakan Privasi', 'kabardewata' ) );
}

/* -------------------------------------------------------------------------
 * 1. Form komentar
 * ---------------------------------------------------------------------- */

/**
 * Blok pemberitahuan + persetujuan untuk form komentar.
 */
function kd_pdp_comment_snippet() {
	$who       = esc_html( kd_pdp_controller() );
	$policy    = esc_url( kd_pdp_policy_url() );
	$retention = trim( (string) get_theme_mod( 'kd_pdp_retention', '' ) );
	$retention = esc_html( $retention ? $retention : __( 'Selama komentar ditayangkan, atau sampai Anda meminta penghapusan.', 'kabardewata' ) );

	ob_start();
	?>
	<div class="pdp">
		<p><?php echo $who; // phpcs:ignore ?> memproses nama, alamat email, dan isi komentar Anda untuk menayangkan komentar di artikel ini. <a href="<?php echo $policy; // phpcs:ignore ?>">Kebijakan Privasi</a></p>
		<details>
			<summary>Rincian pemrosesan data pribadi</summary>
			<dl>
				<dt>Dasar pemrosesan</dt>
				<dd>Persetujuan Anda (Pasal 20 ayat (2) huruf a UU No. 27 Tahun 2022).</dd>
				<dt>Tujuan</dt>
				<dd>Menayangkan komentar, menghubungi Anda bila komentar perlu diklarifikasi, dan mencegah spam.</dd>
				<dt>Jenis dan rincian data</dt>
				<dd>Nama, alamat email, isi komentar, waktu kirim; alamat IP dan jenis peramban dicatat otomatis. Nama dan isi komentar tampil untuk publik; email dan alamat IP tidak ditampilkan.</dd>
				<dt>Jangka waktu penyimpanan</dt>
				<dd><?php echo $retention; // phpcs:ignore ?></dd>
				<dt>Jangka waktu pemrosesan</dt>
				<dd>Sejak komentar dikirim sampai dihapus atau persetujuan ditarik.</dd>
				<dt>Penerima</dt>
				<dd>Pengelola situs dan penyedia hosting situs ini sebagai prosesor. Data tidak dijual kepada pihak lain.</dd>
				<dt>Hak Anda</dt>
				<dd>Mengakses, memperbaiki, menghapus, membatasi pemrosesan, dan menarik persetujuan kapan saja. Permintaan ditanggapi paling lambat 3 x 24 jam melalui <?php echo kd_pdp_contact_html(); // phpcs:ignore ?>.</dd>
			</dl>
		</details>
		<label>
			<input type="checkbox" name="pdp_consent_komentar" value="1" required>
			Saya setuju data di atas diproses untuk menayangkan komentar saya.
		</label>
		<input type="hidden" name="pdp_context" value="komentar">
		<input type="hidden" name="pdp_notice_version" value="<?php echo esc_attr( KD_PDP_VERSION ); ?>">
		<p class="pdp-note">Komentar dari anak di bawah 18 tahun memerlukan persetujuan orang tua atau wali.</p>
	</div>
	<?php
	return ob_get_clean();
}

/**
 * Form komentar: hanya data yang perlu (tanpa kolom situs web), label
 * berbahasa Indonesia, dan blok persetujuan di atas tombol kirim.
 *
 * @param array $defaults Pengaturan bawaan form komentar.
 */
function kd_pdp_comment_form( $defaults ) {
	$defaults['title_reply']          = __( 'Tulis Komentar', 'kabardewata' );
	$defaults['label_submit']         = __( 'Kirim Komentar', 'kabardewata' );
	$defaults['comment_notes_before'] = '<p class="comment-notes">' . esc_html__( 'Email tidak ditampilkan. Kolom bertanda * wajib diisi.', 'kabardewata' ) . '</p>';
	$defaults['comment_field']        = '<p class="comment-form-comment"><label for="comment">' . esc_html__( 'Komentar *', 'kabardewata' ) . '</label><textarea id="comment" name="comment" rows="5" maxlength="65525" required></textarea></p>';
	$defaults['submit_field']         = kd_pdp_comment_snippet() . '<p class="form-submit">%1$s %2$s</p>';
	return $defaults;
}
add_filter( 'comment_form_defaults', 'kd_pdp_comment_form' );

/**
 * Kolom komentar untuk tamu.
 *
 * @param array $fields Kolom bawaan.
 */
function kd_pdp_comment_fields( $fields ) {
	$commenter = wp_get_current_commenter();

	// Minimisasi data (Pasal 16 (2) a): alamat situs web tidak diminta.
	unset( $fields['url'] );

	$fields['author'] = '<p class="comment-form-author"><label for="author">' . esc_html__( 'Nama *', 'kabardewata' ) . '</label><input id="author" name="author" type="text" value="' . esc_attr( $commenter['comment_author'] ) . '" maxlength="245" autocomplete="name" required></p>';
	$fields['email']  = '<p class="comment-form-email"><label for="email">' . esc_html__( 'Email *', 'kabardewata' ) . '</label><input id="email" name="email" type="email" value="' . esc_attr( $commenter['comment_author_email'] ) . '" maxlength="100" autocomplete="email" required></p>';

	if ( isset( $fields['cookies'] ) ) {
		// Pilihan terpisah, tidak tercentang otomatis.
		$fields['cookies'] = '<p class="comment-form-cookies-consent"><input id="wp-comment-cookies-consent" name="wp-comment-cookies-consent" type="checkbox" value="yes"><label for="wp-comment-cookies-consent">' . esc_html__( 'Simpan nama dan email saya di peramban ini untuk komentar berikutnya (opsional).', 'kabardewata' ) . '</label></p>';
	}
	return $fields;
}
add_filter( 'comment_form_default_fields', 'kd_pdp_comment_fields' );

/**
 * Tolak komentar tanpa persetujuan (pemeriksaan di server; atribut
 * `required` di peramban saja tidak cukup).
 *
 * @param array $data Data komentar.
 */
function kd_pdp_require_consent( $data ) {
	$type = isset( $data['comment_type'] ) ? $data['comment_type'] : '';
	if ( in_array( $type, array( 'pingback', 'trackback' ), true ) || is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ( defined( 'WP_CLI' ) && WP_CLI ) ) {
		return $data;
	}
	// phpcs:ignore WordPress.Security.NonceVerification
	if ( empty( $_POST['pdp_consent_komentar'] ) ) {
		wp_die(
			esc_html__( 'Komentar belum terkirim: centang kotak persetujuan pemrosesan data pribadi terlebih dahulu.', 'kabardewata' ),
			esc_html__( 'Persetujuan diperlukan', 'kabardewata' ),
			array(
				'response'  => 400,
				'back_link' => true,
			)
		);
	}
	return $data;
}
add_filter( 'preprocess_comment', 'kd_pdp_require_consent' );

/**
 * Rekam bukti persetujuan: waktu, versi teks, tujuan (Pasal 24).
 *
 * @param int $comment_id ID komentar.
 */
function kd_pdp_record_consent( $comment_id ) {
	// phpcs:ignore WordPress.Security.NonceVerification
	if ( empty( $_POST['pdp_consent_komentar'] ) ) {
		return;
	}
	add_comment_meta(
		$comment_id,
		'kd_pdp_consent',
		array(
			'tujuan' => 'komentar',
			'versi'  => KD_PDP_VERSION,
			'waktu'  => gmdate( 'c' ),
		),
		true
	);
}
add_action( 'comment_post', 'kd_pdp_record_consent' );

/* -------------------------------------------------------------------------
 * 2. Cookie iklan dan statistik
 * ---------------------------------------------------------------------- */

/**
 * Banner cookie aktif?
 */
function kd_cookie_banner_on() {
	return (bool) get_theme_mod( 'kd_cookie_banner', true ) && ! is_customize_preview();
}

/**
 * Consent Mode v2: semua izin "ditolak" sampai pengunjung memilih. Dicetak
 * paling awal di <head> supaya berlaku juga untuk skrip dari Site Kit.
 */
function kd_consent_default() {
	if ( ! kd_cookie_banner_on() ) {
		return;
	}
	?>
<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments)}window.kdConsent=(function(){try{var c=JSON.parse(localStorage.getItem('kd_consent'));return c&&c.v==='<?php echo esc_js( KD_PDP_VERSION ); ?>'?c:null}catch(e){return null}})();(function(c){var a=c&&c.ads?'granted':'denied',s=c&&c.stats?'granted':'denied';gtag('consent','default',{ad_storage:a,ad_user_data:a,ad_personalization:a,analytics_storage:s,wait_for_update:500})})(window.kdConsent);</script>
	<?php
}
add_action( 'wp_head', 'kd_consent_default', 0 );

/**
 * Banner pilihan cookie + skrip kecilnya (±1 KB, tanpa pustaka).
 */
function kd_cookie_banner() {
	if ( ! kd_cookie_banner_on() ) {
		return;
	}
	?>
<div class="cookie" id="kd-cookie" role="dialog" aria-label="Pilihan cookie" hidden>
	<b>Pilihan cookie 🍪</b>
	<p><?php echo esc_html( kd_pdp_controller() ); ?> dan mitra (Google) memakai cookie untuk statistik pengunjung dan iklan. Tanpa persetujuan Anda, cookie tersebut tidak dipasang dan iklan tampil tanpa personalisasi. <a href="<?php echo esc_url( kd_pdp_policy_url() ); ?>">Kebijakan Privasi</a></p>
	<details>
		<summary>Atur per tujuan</summary>
		<label><input type="checkbox" name="pdp_consent_statistik" value="1"> Statistik pengunjung (Google Analytics)</label>
		<label><input type="checkbox" name="pdp_consent_iklan" value="1"> Iklan yang dipersonalisasi (Google AdSense). Data dapat diproses di luar Indonesia.</label>
		<button type="button" class="btn btn-ghost btn-sm" data-c="save">Simpan pilihan</button>
	</details>
	<div class="cookie-btns">
		<button type="button" class="btn btn-ghost" data-c="none">Tolak</button>
		<button type="button" class="btn" data-c="all">Setuju semua</button>
	</div>
</div>
<script>(function(){var V='<?php echo esc_js( KD_PDP_VERSION ); ?>',b=document.getElementById('kd-cookie');if(!b)return;function q(n){return b.querySelector('[name='+n+']')}function save(a,s){try{localStorage.setItem('kd_consent',JSON.stringify({v:V,ads:!!a,stats:!!s,t:new Date().toISOString()}))}catch(e){}var x=a?'granted':'denied';gtag('consent','update',{ad_storage:x,ad_user_data:x,ad_personalization:x,analytics_storage:s?'granted':'denied'});b.hidden=true;if(a&&window.kdLoadAds)kdLoadAds()}if(!window.kdConsent)b.hidden=false;else{q('pdp_consent_iklan').checked=!!kdConsent.ads;q('pdp_consent_statistik').checked=!!kdConsent.stats}b.addEventListener('click',function(e){var t=e.target.closest('[data-c]');if(!t)return;var m=t.getAttribute('data-c');if(m==='all')save(1,1);else if(m==='none')save(0,0);else save(q('pdp_consent_iklan').checked,q('pdp_consent_statistik').checked)});document.addEventListener('click',function(e){if(e.target.closest('[data-cookie-open]')){e.preventDefault();b.hidden=false}})})();</script>
	<?php
}
add_action( 'wp_footer', 'kd_cookie_banner', 5 );
