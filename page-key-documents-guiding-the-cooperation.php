<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // direct access: do nothing
}
/**
 * Key Documents Guiding the Cooperation (/resources/key-documents-guiding-the-cooperation/):
 * the three joint statements and anniversary declarations on East Asia cooperation, then the work plans,
 * agreements and other documents, each list from its category (as on the home
 * page), so new documents appear by themselves. The page's own text in the
 * editor is not shown.
 */
get_header();

// The joint statements and anniversary declarations, oldest first: post ID, what the occasion was,
// title, date and place.
$apt_kd_leaders = array(
	array( 780, '3rd APT Summit', 'Joint Statement on East Asia Cooperation', '28 November 1999, Manila' ),
	array( 784, '10th Anniversary of APT Cooperation', 'Second Joint Statement on East Asia Cooperation: Building on the Foundations of ASEAN Plus Three Cooperation', '20 November 2007, Singapore' ),
	array( 786, '20th Anniversary of APT Cooperation', 'Manila Declaration on the 20th Anniversary of ASEAN Plus Three Cooperation', '14 November 2017, Manila' ),
);
$apt_kd_sup = function ( $t ) { // raised ordinals: 20<sup>th</sup>
	return wp_kses( preg_replace( '/(\d)(st|nd|rd|th)\b/', '$1<sup>$2</sup>', esc_html( $t ) ), array( 'sup' => array() ) );
};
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

			<section class="apt-kd-leaders" aria-labelledby="apt-kd-leaders-title">
				<h2 id="apt-kd-leaders-title" class="apt-areas-title"><?php esc_html_e( 'APT Anniversary Declarations and Statements', 'akseki-vi' ); ?></h2>
				<ol class="apt-kd-milestones">
					<?php foreach ( $apt_kd_leaders as $d ) :
						if ( 'publish' !== get_post_status( $d[0] ) ) {
							continue;
						}
						?>
					<li class="apt-kd-milestone">
						<span class="apt-kd-occasion"><?php echo $apt_kd_sup( $d[1] ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?></span>
						<a class="apt-kd-title" href="<?php echo esc_url( get_permalink( $d[0] ) ); ?>"><?php echo $apt_kd_sup( $d[2] ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?></a>
						<span class="apt-kd-meta"><?php echo esc_html( $d[3] ); ?></span>
					</li>
					<?php endforeach; ?>
				</ol>
			</section>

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
