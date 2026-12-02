<?php
/**
 * Footer situs.
 *
 * @package Kabardewata
 */

?>
</main>
<?php kd_banner_rails(); ?>
<footer class="ftr">
	<div class="wrap" style="position:relative">
		<a class="totop" href="#top" aria-label="<?php esc_attr_e( 'Kembali ke atas', 'kabardewata' ); ?>">↑</a>
		<div class="ftr-brand">
			<?php
			$kd_logo = (int) get_theme_mod( 'custom_logo' );
			$kd_src  = $kd_logo ? wp_get_attachment_image_url( $kd_logo, 'medium' ) : '';
			?>
			<img src="<?php echo esc_url( $kd_src ? $kd_src : get_theme_file_uri( 'assets/logo.png' ) ); ?>" width="211" height="32" alt="<?php bloginfo( 'name' ); ?>" loading="lazy">
			<p><?php bloginfo( 'description' ); ?></p>
			<p class="ftr-about"><?php echo esc_html( kd_home_about() ); ?></p>
			<?php kd_social_follow(); ?>
		</div>
		<div class="ftr-nav">
		<p class="ftr-h"><?php esc_html_e( 'Kanal', 'kabardewata' ); ?></p>
		<nav class="ftr-cats" aria-label="<?php esc_attr_e( 'Kanal', 'kabardewata' ); ?>">
			<?php
			foreach ( kd_top_cats( 12 ) as $kd_cat ) {
				printf( '<a href="%s">%s</a>', esc_url( get_category_link( $kd_cat ) ), esc_html( $kd_cat->name ) );
			}
			?>
		</nav>
		<?php
		wp_nav_menu(
			array(
				'theme_location'  => 'footer_menu',
				'container'       => 'nav',
				'container_class' => 'ftr-menu',
				'depth'           => 1,
				'fallback_cb'     => false,
			)
		);
		?>
		</div>
		<div class="ftr-links">
			<a href="<?php echo esc_url( kd_pdp_policy_url() ); ?>"><?php esc_html_e( 'Kebijakan Privasi', 'kabardewata' ); ?></a>
			<?php if ( kd_cookie_banner_on() ) : ?>
				<a href="#" data-cookie-open><?php esc_html_e( 'Pengaturan cookie', 'kabardewata' ); ?></a>
			<?php endif; ?>
		</div>
		<p class="copy">© <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>. <?php esc_html_e( 'Hak cipta dilindungi.', 'kabardewata' ); ?></p>
	</div>
</footer>
<?php kd_mobile_nav(); ?>
<?php wp_footer(); ?>
</body>
</html>
