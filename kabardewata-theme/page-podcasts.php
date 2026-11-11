<?php
/**
 * Halaman Podcast (slug: podcasts): enam video podcast yang sedang ramai
 * di YouTube, diganti setiap hari.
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
			<?php esc_html_e( 'Enam episode podcast Indonesia yang paling ramai ditonton di YouTube, diperbarui setiap hari.', 'kabardewata' ); ?>
			<?php
			if ( $kd_pod ) {
				/* translators: %s: tanggal pembaruan */
				echo '<b>' . esc_html( sprintf( __( 'Pilihan %s.', 'kabardewata' ), kd_date_from_ts( (int) $kd_pod['time'] ) ) ) . '</b>';
			}
			?>
		</p>
	</header>

	<?php if ( $kd_pod ) : ?>
		<div class="pod-grid">
			<?php foreach ( $kd_pod['items'] as $kd_i => $kd_v ) : ?>
				<article class="pod">
					<a class="pod-play" href="<?php echo esc_url( 'https://www.youtube.com/watch?v=' . $kd_v['id'] ); ?>" data-yt="<?php echo esc_attr( $kd_v['id'] ); ?>" target="_blank" rel="noopener" aria-label="<?php echo esc_attr( sprintf( /* translators: %s: judul video */ __( 'Putar: %s', 'kabardewata' ), $kd_v['title'] ) ); ?>">
						<img src="<?php echo esc_url( $kd_v['thumb'] ); ?>" width="640" height="360" alt="" loading="<?php echo $kd_i < 2 ? 'eager' : 'lazy'; ?>" decoding="async">
						<span class="pod-num" aria-hidden="true"><?php echo (int) $kd_i + 1; ?></span>
						<span class="pod-btn" aria-hidden="true"></span>
					</a>
					<h2><?php echo esc_html( $kd_v['title'] ); ?></h2>
					<p class="meta">
						<b><?php echo esc_html( $kd_v['channel'] ); ?></b>
						<span><?php echo esc_html( kd_date_from_ts( (int) $kd_v['published'] ) ); ?></span>
						<?php if ( ! empty( $kd_v['views'] ) ) : ?>
							<span><?php /* translators: %s: jumlah tontonan */ echo esc_html( sprintf( __( '%s ditonton', 'kabardewata' ), kd_views_short( (int) $kd_v['views'] ) ) ); ?></span>
						<?php endif; ?>
					</p>
				</article>
			<?php endforeach; ?>
		</div>
		<p class="pods-note"><?php esc_html_e( 'Video diputar langsung dari YouTube. Saat Anda menekan putar, peramban Anda terhubung ke YouTube (Google) dan kebijakan privasi mereka berlaku.', 'kabardewata' ); ?></p>
		<script>document.addEventListener('click',function(e){var a=e.target.closest('.pod-play[data-yt]');if(!a)return;e.preventDefault();var f=document.createElement('iframe');f.src='https://www.youtube-nocookie.com/embed/'+a.getAttribute('data-yt')+'?autoplay=1&rel=0';f.title=a.getAttribute('aria-label');f.allow='accelerometer; autoplay; encrypted-media; picture-in-picture; fullscreen';f.allowFullscreen=true;f.className='pod-frame';a.replaceWith(f)});</script>
	<?php else : ?>
		<p class="empty"><?php esc_html_e( 'Daftar podcast hari ini belum tersedia. Silakan coba lagi nanti.', 'kabardewata' ); ?></p>
	<?php endif; ?>
</section>
<?php
get_footer();
