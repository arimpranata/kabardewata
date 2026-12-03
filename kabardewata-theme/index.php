<?php
/**
 * Arsip kategori/tag/penulis/tanggal, hasil pencarian, dan indeks artikel.
 *
 * @package Kabardewata
 */

get_header();
?>
<div class="cols">
	<div class="col-main">
		<header class="arc-head">
			<?php if ( is_search() ) : ?>
				<h1 class="sec-title"><?php /* translators: %s: kata kunci */ echo esc_html( sprintf( __( 'Hasil pencarian: %s', 'kabardewata' ), get_search_query() ) ); ?></h1>
				<?php get_search_form(); ?>
			<?php elseif ( is_home() ) : ?>
				<h1 class="sec-title"><?php esc_html_e( 'Berita Terbaru', 'kabardewata' ); ?></h1>
			<?php elseif ( is_category() ) : ?>
				<nav class="crumb arc-crumb" aria-label="Breadcrumb">
					<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Beranda', 'kabardewata' ); ?></a>
					<?php
					foreach ( array_reverse( get_ancestors( get_queried_object_id(), 'category' ) ) as $kd_anc ) {
						echo ' › <a href="' . esc_url( get_category_link( $kd_anc ) ) . '">' . esc_html( get_cat_name( $kd_anc ) ) . '</a>';
					}
					?>
					› <h1><?php single_cat_title(); ?></h1>
				</nav>
			<?php else : ?>
				<h1 class="sec-title"><?php echo esc_html( wp_strip_all_tags( get_the_archive_title() ) ); ?></h1>
				<?php the_archive_description( '<div class="arc-desc">', '</div>' ); ?>
			<?php endif; ?>
		</header>

		<?php if ( have_posts() ) : ?>
			<div class="list">
				<?php
				$kd_n     = 0;
				$kd_shown = array();
				while ( have_posts() ) {
					the_post();
					$kd_shown[] = get_the_ID();
					if ( 0 === $kd_n && ! is_paged() ) {
						kd_card( 'lead', true );
					} else {
						kd_card( 'list' );
					}
					++$kd_n;
				}
				?>
			</div>
			<?php kd_pagination(); ?>
		<?php else : ?>
			<p class="empty"><?php esc_html_e( 'Tidak ada berita yang cocok. Coba kata kunci lain.', 'kabardewata' ); ?></p>
			<?php
			if ( ! is_search() ) {
				get_search_form();
			}
			?>
		<?php endif; ?>
	</div>
	<?php kd_sidebar( isset( $kd_shown ) ? $kd_shown : array() ); ?>
</div>
<?php
get_footer();
