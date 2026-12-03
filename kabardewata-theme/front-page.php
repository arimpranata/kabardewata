<?php
/**
 * Beranda berita. Dipakai baik saat "Beranda" diatur ke artikel terbaru
 * maupun ke halaman statis, sehingga beranda tidak bergantung page builder.
 *
 * @package Kabardewata
 */

get_header();

$kd_paged = max( 1, (int) get_query_var( 'paged' ), (int) get_query_var( 'page' ) );
$kd_main  = new WP_Query(
	array(
		'post_type'           => 'post',
		'posts_per_page'      => 15,
		'paged'               => $kd_paged,
		'ignore_sticky_posts' => true,
	)
);
$kd_shown = array();
$kd_i     = 0;
?>
<header class="home-head">
	<h1><?php echo esc_html( kd_home_h1() ); ?><?php if ( $kd_paged > 1 ) { /* translators: %d: nomor halaman */ echo ' <small>' . esc_html( sprintf( __( 'Halaman %d', 'kabardewata' ), $kd_paged ) ) . '</small>'; } ?></h1>
	<?php if ( 1 === $kd_paged ) : ?>
		<p><time datetime="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>"><?php echo esc_html( kd_date_from_ts( time() ) ); ?></time> <span><?php echo esc_html( kd_home_intro() ); ?></span></p>
	<?php endif; ?>
</header>
<?php

if ( 1 === $kd_paged && $kd_main->have_posts() ) :
	?>
	<section class="top" aria-label="<?php esc_attr_e( 'Berita utama', 'kabardewata' ); ?>">
		<div class="top-lead">
			<?php
			$kd_main->the_post();
			$kd_shown[] = get_the_ID();
			kd_card( 'lead', true );
			?>
		</div>
		<div class="top-side">
			<?php
			while ( $kd_main->have_posts() && $kd_i < 2 ) {
				$kd_main->the_post();
				$kd_shown[] = get_the_ID();
				kd_card( 'grid', true );
				++$kd_i;
			}
			?>
		</div>
		<?php
		$kd_shown = array_merge( $kd_shown, kd_loker_box( $kd_shown ) );
		kd_trending_list( 5, 'top-trend' );
		?>
	</section>
	<?php
	kd_viral_section();
endif;
?>

<div class="cols">
	<div class="col-main">
		<section>
			<h2 class="sec-title">
				<?php
				esc_html_e( 'Artikel Terbit Terbaru', 'kabardewata' );
				if ( $kd_paged > 1 ) {
					/* translators: %d: nomor halaman */
					echo ' <small>' . esc_html( sprintf( __( 'Halaman %d', 'kabardewata' ), $kd_paged ) ) . '</small>';
				}
				?>
			</h2>
			<div class="list">
				<?php
				$kd_n = 0;
				while ( $kd_main->have_posts() ) {
					$kd_main->the_post();
					$kd_shown[] = get_the_ID();
					kd_card( 'list', 1 !== $kd_paged && $kd_n < 2 );
					if ( 1 === $kd_paged && 5 === $kd_n ) {
						kd_follow_cta();
					}
					++$kd_n;
				}
				wp_reset_postdata();
				if ( ! $kd_n && ! $kd_shown ) {
					echo '<p>' . esc_html__( 'Belum ada berita.', 'kabardewata' ) . '</p>';
				}
				?>
			</div>
			<?php kd_pagination( $kd_main, $kd_paged ); ?>
		</section>
		<?php
		if ( 1 === $kd_paged ) {
			kd_podcast_home_section();
		}
		?>
	</div>
	<?php kd_sidebar( $kd_shown ); ?>
</div>

<?php
if ( 1 === $kd_paged ) :
	$kd_ids = array_filter( array_map( 'absint', explode( ',', (string) get_theme_mod( 'kd_home_cats', '' ) ) ) );
	if ( ! $kd_ids ) {
		$kd_ids = wp_list_pluck( kd_top_cats( 4 ), 'term_id' );
	}
	$kd_b = 0;
	foreach ( $kd_ids as $kd_id ) :
		$kd_cat = get_category( $kd_id );
		if ( ! $kd_cat || is_wp_error( $kd_cat ) ) {
			continue;
		}
		$kd_q = new WP_Query(
			array(
				'cat'                 => $kd_id,
				'posts_per_page'      => 5,
				'post__not_in'        => $kd_shown,
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			)
		);
		if ( ! $kd_q->have_posts() ) {
			continue;
		}
		?>
		<section class="block">
			<h2 class="sec-title"><a href="<?php echo esc_url( get_category_link( $kd_cat ) ); ?>"><?php echo esc_html( $kd_cat->name ); ?></a><a class="more" href="<?php echo esc_url( get_category_link( $kd_cat ) ); ?>"><?php esc_html_e( 'Lihat semua', 'kabardewata' ); ?> <i>→</i></a></h2>
			<div class="feat<?php echo 0 === $kd_b % 2 ? '' : ' feat-r'; ?>">
				<?php
				$kd_f = 0;
				while ( $kd_q->have_posts() ) {
					$kd_q->the_post();
					$kd_shown[] = get_the_ID();
					kd_card( 0 === $kd_f ? 'feature' : 'grid' );
					++$kd_f;
				}
				++$kd_b;
				wp_reset_postdata();
				?>
			</div>
		</section>
		<?php
	endforeach;
	kd_popular_section( $kd_shown );
endif;

get_footer();
