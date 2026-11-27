<?php
/**
 * Halaman artikel.
 *
 * @package Kabardewata
 */

get_header();
the_post();
$kd_id = get_the_ID();
?>
<div class="cols">
	<article <?php post_class( 'col-main post' ); ?>>
		<?php kd_breadcrumb(); ?>
		<header class="post-head">
			<?php echo kd_cat_label( true ); // phpcs:ignore ?>
			<h1><?php the_title(); ?></h1>
			<div class="byline">
				<span><?php esc_html_e( 'Oleh', 'kabardewata' ); ?> <a href="<?php echo esc_url( get_author_posts_url( get_the_author_meta( 'ID' ) ) ); ?>" rel="author"><?php the_author(); ?></a></span>
				<?php echo kd_time( null, true ); // phpcs:ignore ?>
				<?php echo kd_views_label( null, true ); // phpcs:ignore ?>
			</div>
		</header>

		<?php $kd_ext = has_post_thumbnail() ? '' : kd_arsip_img(); ?>
		<?php if ( $kd_ext ) : ?>
			<figure class="hero"><?php echo kd_arsip_img_tag( $kd_ext, true, get_the_title() ); // phpcs:ignore ?></figure>
		<?php elseif ( has_post_thumbnail() ) : ?>
			<figure class="hero">
				<?php
				the_post_thumbnail(
					'large',
					array(
						'sizes'         => '(max-width:760px) 100vw, 720px',
						'loading'       => 'eager',
						'fetchpriority' => 'high',
						'decoding'      => 'async',
					)
				);
				$kd_cap = get_the_post_thumbnail_caption();
				if ( $kd_cap ) {
					echo '<figcaption>' . wp_kses_post( $kd_cap ) . '</figcaption>';
				}
				?>
			</figure>
		<?php endif; ?>

		<div class="entry">
			<?php
			the_content();
			wp_link_pages(
				array(
					'before' => '<nav class="pager">',
					'after'  => '</nav>',
				)
			);
			?>
		</div>

		<?php
		the_tags( '<div class="tags"><span>' . esc_html__( 'Topik:', 'kabardewata' ) . '</span> ', ' ', '</div>' );
		kd_share();

		$kd_rel = kd_related_ids( $kd_id );
		if ( $kd_rel ) :
			$kd_q = new WP_Query(
				array(
					'post__in'            => array_slice( $kd_rel, 0, 6 ),
					'orderby'             => 'post__in',
					'posts_per_page'      => 6,
					'ignore_sticky_posts' => true,
					'no_found_rows'       => true,
				)
			);
			?>
			<section class="block">
				<h2 class="sec-title"><?php esc_html_e( 'Berita Terkait', 'kabardewata' ); ?></h2>
				<div class="grid grid-3 swipe">
					<?php
					while ( $kd_q->have_posts() ) {
						$kd_q->the_post();
						kd_card( 'grid' );
					}
					wp_reset_postdata();
					?>
				</div>
			</section>
			<?php
		endif;

		if ( comments_open() || get_comments_number() ) {
			comments_template();
		}
		?>
	</article>
	<?php kd_sidebar( array_merge( array( $kd_id ), (array) $kd_rel ) ); ?>
</div>
<?php
get_footer();
