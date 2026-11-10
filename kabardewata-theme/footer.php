<?php
/**
 * Footer situs.
 *
 * @package Kabardewata
 */

?>
</main>
<footer class="ftr">
	<div class="wrap">
		<div class="ftr-brand">
			<img src="<?php echo esc_url( get_theme_file_uri( 'assets/logo.png' ) ); ?>" width="150" height="44" alt="<?php bloginfo( 'name' ); ?>" loading="lazy">
			<p><?php bloginfo( 'description' ); ?></p>
		</div>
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
		<p class="copy">© <?php echo esc_html( gmdate( 'Y' ) ); ?> <?php bloginfo( 'name' ); ?>. <?php esc_html_e( 'Hak cipta dilindungi.', 'kabardewata' ); ?></p>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
