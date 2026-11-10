<?php
/**
 * Halaman statis (Tentang, Redaksi, Kebijakan Privasi, dll.).
 *
 * @package Kabardewata
 */

get_header();
the_post();
$kd_builder = kd_is_builder_view();
?>
<article <?php post_class( $kd_builder ? 'page-builder' : 'post page-narrow' ); ?>>
	<?php if ( ! $kd_builder ) : ?>
		<?php kd_breadcrumb(); ?>
		<header class="post-head"><h1><?php the_title(); ?></h1></header>
	<?php endif; ?>
	<div class="entry"><?php the_content(); ?></div>
	<?php
	if ( comments_open() || get_comments_number() ) {
		comments_template();
	}
	?>
</article>
<?php
get_footer();
