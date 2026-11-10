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
<meta name="viewport" content="width=device-width,initial-scale=1">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip" href="#main"><?php esc_html_e( 'Langsung ke konten', 'kabardewata' ); ?></a>
<header class="hdr">
	<div class="wrap hdr-in">
		<?php
		$kd_tag = is_front_page() && ! is_paged() ? 'h1' : 'div';
		echo '<' . $kd_tag . ' class="logo">'; // phpcs:ignore WordPress.Security.EscapeOutput
		if ( has_custom_logo() ) {
			the_custom_logo();
		} else {
			printf(
				'<a href="%s" rel="home"><img src="%s" width="250" height="74" alt="%s"></a>',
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
<nav class="strip" aria-label="<?php esc_attr_e( 'Kanal', 'kabardewata' ); ?>">
	<div class="wrap">
		<a class="strip-home<?php echo is_front_page() ? ' on' : ''; ?>" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php esc_attr_e( 'Beranda', 'kabardewata' ); ?>"><?php echo kd_icon( 'home' ); // phpcs:ignore ?></a>
		<?php
		foreach ( kd_top_cats( 10 ) as $kd_cat ) {
			printf(
				'<a href="%s"%s>%s</a>',
				esc_url( get_category_link( $kd_cat ) ),
				( is_category( $kd_cat->term_id ) || ( is_singular( 'post' ) && has_category( $kd_cat->term_id ) && kd_primary_cat() && kd_primary_cat()->term_id === $kd_cat->term_id ) ) ? ' class="on" aria-current="page"' : '',
				esc_html( $kd_cat->name )
			);
		}
		?>
	</div>
</nav>
<?php kd_ad( 'header' ); ?>
<main id="main" class="wrap">
