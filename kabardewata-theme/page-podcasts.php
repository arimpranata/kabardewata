<?php
/**
 * Halaman Podcast (slug: podcasts): 12 video podcast yang sedang ramai
 * di YouTube, diperbarui setiap 8 jam.
 *
 * @package Kabardewata
 */

get_header();
$kd_pod = kd_podcasts();
?>
<section class="pods">
	<?php kd_breadcrumb(); ?>
	<header class="pods-head">
		<h1><span class="flame" aria-hidden="true">🎧</span> <?php esc_html_e( 'Podcast Trending', 'kabardewata' ); ?></h1>
		<p>
			<?php esc_html_e( '12 episode podcast Indonesia yang paling ramai ditonton di YouTube, diperbarui setiap 8 jam.', 'kabardewata' ); ?>
			<?php
			if ( $kd_pod ) {
				/* translators: %s: tanggal pembaruan */
				echo '<b>' . esc_html( sprintf( __( 'Diperbarui %s.', 'kabardewata' ), kd_date_from_ts( (int) $kd_pod['time'] ) . ', ' . wp_date( 'H.i', (int) $kd_pod['time'] ) . kd_tz_label() ) ) . '</b>';
			}
			?>
		</p>
	</header>

	<?php if ( $kd_pod ) : ?>
		<div class="pod-grid">
			<?php kd_podcast_cards( $kd_pod['items'], 3 ); ?>
		</div>
		<p class="pods-note"><?php esc_html_e( 'Video diputar langsung dari YouTube. Saat Anda menekan putar, peramban Anda terhubung ke YouTube (Google) dan kebijakan privasi mereka berlaku.', 'kabardewata' ); ?></p>
		<?php kd_podcast_player_script(); ?>
	<?php else : ?>
		<p class="empty"><?php esc_html_e( 'Daftar podcast hari ini belum tersedia. Silakan coba lagi nanti.', 'kabardewata' ); ?></p>
	<?php endif; ?>
</section>
<?php
get_footer();
