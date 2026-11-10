<?php
/**
 * Form pencarian.
 *
 * @package Kabardewata
 */

?>
<form role="search" method="get" class="search" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<input type="search" name="s" value="<?php echo esc_attr( get_search_query() ); ?>" placeholder="<?php esc_attr_e( 'Cari berita…', 'kabardewata' ); ?>" aria-label="<?php esc_attr_e( 'Cari berita', 'kabardewata' ); ?>" required>
	<button type="submit"><?php esc_html_e( 'Cari', 'kabardewata' ); ?></button>
</form>
