<?php
/**
 * Halaman tidak ditemukan. Sengaja tanpa iklan (kebijakan AdSense).
 *
 * @package Kabardewata
 */

get_header();
?>
<section class="nf">
	<h1>404</h1>
	<h2><?php esc_html_e( 'Waduh, halamannya nggak ketemu', 'kabardewata' ); ?></h2>
	<p><?php esc_html_e( 'Tautan mungkin sudah berubah atau berita telah dipindahkan. Coba cari di bawah ini.', 'kabardewata' ); ?></p>
	<?php get_search_form(); ?>
</section>
<section class="block">
	<h2 class="sec-title"><?php esc_html_e( 'Berita Terbaru', 'kabardewata' ); ?></h2>
	<div class="grid">
		<?php
		$kd_q = new WP_Query(
			array(
				'posts_per_page'      => 4,
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			)
		);
		while ( $kd_q->have_posts() ) {
			$kd_q->the_post();
			kd_card( 'grid' );
		}
		wp_reset_postdata();
		?>
	</div>
</section>
<?php
get_footer();
