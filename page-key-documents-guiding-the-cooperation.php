<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // direct access: do nothing
}
/**
 * Key Documents Guiding the Cooperation (/resources/key-documents-guiding-the-cooperation/):
 * the work plans, agreements and declarations, and other documents, each list from its category
 * (as on the home page), so new documents appear by themselves. The joint statements and anniversary
 * declarations (posts 780, 784, 786) are filed under the agreements category like the rest. The page's
 * own text in the editor is not shown.
 */
get_header();

// The lists: anchor, category ID.
$apt_kd_lists = array(
	'work-plans'      => 9,
	'agreements'      => 8,
	'other-documents' => 45,
);
?>
	<main id="main" class="site-main">
		<div class="container" id="avi-content">
			<?php while ( have_posts() ) : the_post(); ?>
			<header class="apt-page-head">
				<h1><?php the_title(); ?></h1>
			</header>

			<div class="resource-cards-grid apt-kd-lists">
				<?php foreach ( $apt_kd_lists as $anchor => $cat ) : ?>
				<section class="resource-content-card" id="<?php echo esc_attr( $anchor ); ?>" aria-labelledby="apt-kd-<?php echo esc_attr( $anchor ); ?>">
					<h2 class="resource-content-title" id="apt-kd-<?php echo esc_attr( $anchor ); ?>"><?php echo esc_html( get_cat_name( $cat ) ); ?></h2>
					<div class="resource-content-body">
						<?php echo do_shortcode( '[catlist id=' . (int) $cat . ']' ); ?>
					</div>
				</section>
				<?php endforeach; ?>
			</div>
			<?php endwhile; ?>
		</div>
	</main>
<?php
get_footer();
