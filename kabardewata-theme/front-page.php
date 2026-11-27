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
		<p><time datetime="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>"><?php echo esc_html( kd_date_from_ts( time() ) ); ?></time> — <?php echo esc_html( kd_home_intro() ); ?></p>
	<?php endif; ?>
</header>
<?php

if ( 1 === $kd_paged && $kd_main->have_posts() ) :
	?>
	<section class="top">
		<div class="slider" id="kd-slider" aria-roledescription="carousel" aria-label="<?php esc_attr_e( 'Berita utama', 'kabardewata' ); ?>">
			<div class="slides">
				<?php
				$kd_s = 0;
				while ( $kd_main->have_posts() && $kd_s < 5 ) {
					$kd_main->the_post();
					$kd_shown[] = get_the_ID();
					kd_card( 'lead', 0 === $kd_s );
					++$kd_s;
				}
				?>
			</div>
			<?php if ( $kd_s > 1 ) : ?>
				<button type="button" class="sl-nav sl-prev" aria-label="<?php esc_attr_e( 'Berita sebelumnya', 'kabardewata' ); ?>" hidden>‹</button>
				<button type="button" class="sl-nav sl-next" aria-label="<?php esc_attr_e( 'Berita berikutnya', 'kabardewata' ); ?>" hidden>›</button>
				<div class="sl-dots" aria-hidden="true">
					<?php
					for ( $kd_d = 0; $kd_d < $kd_s; $kd_d++ ) {
						echo '<i' . ( 0 === $kd_d ? ' class="on"' : '' ) . '></i>';
					}
					?>
				</div>
			<?php endif; ?>
		</div>
		<div class="top-side">
			<?php
			while ( $kd_main->have_posts() && $kd_i < 4 ) {
				$kd_main->the_post();
				$kd_shown[] = get_the_ID();
				kd_card( 'list', $kd_i < 1 );
				++$kd_i;
			}
			?>
		</div>
	</section>
	<?php if ( $kd_s > 1 ) : ?>
	<script>(function(){var r=document.getElementById('kd-slider');if(!r)return;var t=r.querySelector('.slides'),n=t.children.length,d=r.querySelectorAll('.sl-dots i'),i=0,h=null,m=window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches;function go(k,s){i=(k+n)%n;t.scrollTo({left:t.children[i].offsetLeft-t.offsetLeft,behavior:s===false||m?'auto':'smooth'})}function mark(){var k=Math.round(t.scrollLeft/t.clientWidth);if(k!==i&&k>=0&&k<n)i=k;for(var x=0;x<d.length;x++)d[x].className=x===i?'on':''}var st;t.addEventListener('scroll',function(){clearTimeout(st);st=setTimeout(mark,80)},{passive:true});function play(){stop();if(!m)h=setInterval(function(){if(!document.hidden)go(i+1)},5500)}function stop(){if(h){clearInterval(h);h=null}}r.querySelectorAll('.sl-nav').forEach(function(b){b.hidden=false;b.addEventListener('click',function(){go(i+(b.classList.contains('sl-next')?1:-1));play()})});['pointerdown','touchstart','focusin','mouseenter'].forEach(function(e){r.addEventListener(e,stop,{passive:true})});['mouseleave','focusout','touchend'].forEach(function(e){r.addEventListener(e,play,{passive:true})});play()})();</script>
	<?php endif; ?>
	<?php
	kd_viral_section();
endif;
?>

<div class="cols">
	<div class="col-main">
		<section>
			<h2 class="sec-title">
				<?php
				esc_html_e( 'Berita Bali Terbaru', 'kabardewata' );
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
				'posts_per_page'      => 4,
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
			<h2 class="sec-title"><a href="<?php echo esc_url( get_category_link( $kd_cat ) ); ?>"><?php echo esc_html( $kd_cat->name ); ?></a><a class="btn btn-ghost btn-sm" href="<?php echo esc_url( get_category_link( $kd_cat ) ); ?>"><?php esc_html_e( 'Semua', 'kabardewata' ); ?> <i>→</i></a></h2>
			<div class="grid swipe">
				<?php
				while ( $kd_q->have_posts() ) {
					$kd_q->the_post();
					$kd_shown[] = get_the_ID();
					kd_card( 'grid' );
				}
				wp_reset_postdata();
				?>
			</div>
		</section>
		<?php
	endforeach;
	kd_popular_section( $kd_shown );
endif;

get_footer();
