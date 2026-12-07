<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // direct access: do nothing
}
/**
 * Photo gallery page (template-parts/apt-gallery.php).
 */
get_header();
?>
<main id="main" class="site-main">
	<div class="container" id="avi-content">
		<?php get_template_part( 'template-parts/apt-gallery' ); ?>
	</div>
</main>
<?php
get_footer();
