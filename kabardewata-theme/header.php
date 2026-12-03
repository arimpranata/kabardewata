<?php
/**
 * Header situs.
 *
 * @package Kabardewata
 */

?><!doctype html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<?php wp_head(); ?>
</head>
<body id="top" <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php if ( is_singular( 'post' ) ) : ?><div class="progress" aria-hidden="true"></div><?php endif; ?>
<a class="skip" href="#main"><?php esc_html_e( 'Langsung ke konten', 'kabardewata' ); ?></a>
<?php kd_wewaran_bar(); ?>
<header class="hdr">
	<div class="wrap hdr-in">
		<?php
		// H1 beranda kini berupa teks "Berita Bali Terkini" di front-page.php.
		$kd_tag = 'div';
		echo '<' . $kd_tag . ' class="logo">'; // phpcs:ignore WordPress.Security.EscapeOutput
		if ( has_custom_logo() ) {
			the_custom_logo();
		} else {
			printf(
				'<a href="%s" rel="home"><img src="%s" width="872" height="132" alt="%s"></a>',
				esc_url( home_url( '/' ) ),
				esc_url( get_theme_file_uri( 'assets/logo.png' ) ),
				esc_attr( get_bloginfo( 'name' ) )
			);
		}
		echo '</' . $kd_tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
		?>
		<details class="pop pop-search" name="kd-pop">
			<summary aria-label="<?php esc_attr_e( 'Cari berita', 'kabardewata' ); ?>"><?php echo kd_icon( 'search' ); // phpcs:ignore ?></summary>
			<div class="pop-panel"><?php get_search_form(); ?></div>
		</details>
		<details class="pop pop-menu" name="kd-pop">
			<summary aria-label="<?php esc_attr_e( 'Menu', 'kabardewata' ); ?>"><?php echo kd_icon( 'menu' ); // phpcs:ignore ?></summary>
			<div class="pop-panel">
				<nav aria-label="<?php esc_attr_e( 'Semua kanal', 'kabardewata' ); ?>">
					<?php
					wp_nav_menu(
						array(
							'theme_location' => 'primary',
							'container'      => false,
							'depth'          => 2,
							'fallback_cb'    => 'kd_menu_fallback',
						)
					);
					?>
				</nav>
			</div>
		</details>
	</div>
</header>
<nav class="strip" id="kd-strip" aria-label="<?php esc_attr_e( 'Kanal', 'kabardewata' ); ?>">
	<div class="wrap">
		<a class="strip-home<?php echo is_front_page() ? ' on' : ''; ?>" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php esc_attr_e( 'Beranda', 'kabardewata' ); ?>"><?php echo kd_icon( 'home' ); // phpcs:ignore ?></a>
		<?php
		$kd_viral = kd_viral_cat();
		if ( $kd_viral && kd_viral_posts() ) {
			printf( '<a class="strip-viral%s" href="%s">🔥 %s</a>', is_category( $kd_viral->term_id ) ? ' on' : '', esc_url( get_category_link( $kd_viral ) ), esc_html( $kd_viral->name ) );
		}
		$kd_loker = kd_loker_cat();
		if ( $kd_loker ) {
			printf( '<a href="%s"%s>%s</a>', esc_url( get_category_link( $kd_loker ) ), is_category( $kd_loker->term_id ) ? ' class="on" aria-current="page"' : '', esc_html( $kd_loker->name ) );
		}
		foreach ( kd_top_cats( 10 ) as $kd_cat ) {
			if ( ( $kd_viral && $kd_cat->term_id === $kd_viral->term_id ) || ( $kd_loker && $kd_cat->term_id === $kd_loker->term_id ) ) {
				continue;
			}
			printf(
				'<a href="%s"%s>%s</a>',
				esc_url( get_category_link( $kd_cat ) ),
				( is_category( $kd_cat->term_id ) || ( is_singular( 'post' ) && has_category( $kd_cat->term_id ) && kd_primary_cat() && kd_primary_cat()->term_id === $kd_cat->term_id ) ) ? ' class="on" aria-current="page"' : '',
				esc_html( $kd_cat->name )
			);
		}
		?>
	</div>
	<span class="strip-hint strip-hint-l" aria-hidden="true">‹</span><span class="strip-hint strip-hint-r" aria-hidden="true">›</span>
</nav>
<script>(function(){var n=document.getElementById('kd-strip');if(!n)return;var w=n.querySelector('.wrap');function u(){var m=w.scrollWidth-w.clientWidth;n.classList.toggle('can-l',w.scrollLeft>4);n.classList.toggle('can-r',w.scrollLeft<m-4)}w.addEventListener('scroll',u,{passive:true});addEventListener('resize',u);u();n.querySelectorAll('.strip-hint').forEach(function(b){b.addEventListener('click',function(){w.scrollBy({left:(b.classList.contains('strip-hint-l')?-1:1)*w.clientWidth*.6,behavior:'smooth'})})});var k='kd-strip-nudge',s;try{s=sessionStorage.getItem(k)}catch(e){}if(!s&&w.scrollWidth>w.clientWidth+40&&!(window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches)){setTimeout(function(){w.scrollBy({left:60,behavior:'smooth'});setTimeout(function(){w.scrollBy({left:-60,behavior:'smooth'})},550)},900);try{sessionStorage.setItem(k,'1')}catch(e){}}})();</script>
<main id="main" class="wrap">
