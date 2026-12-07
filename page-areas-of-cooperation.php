<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // direct access: do nothing
}
/**
 * Areas of Cooperation (page slug "areas-of-cooperation"): the page's own text
 * (its paragraphs only), then the areas grouped by pillar. The areas are the site's theme pages
 * (children of the Themes page, ID 5733), matched to a pillar by their
 * "tpc_pillar" field, so the list follows the content. Then the APT
 * Mechanisms section (template-parts/mechanisms-section.php).
 */
get_header();

/** Theme pages for a pillar slug, [ ID => title ], alphabetical. */
function apt_areas_for_pillar( $pillar_slug ) {
	$out   = array();
	$pages = get_pages( array( 'parent' => 5733, 'post_status' => 'publish', 'sort_column' => 'post_title' ) );
	foreach ( (array) $pages as $page ) {
		$key = get_post_meta( $page->ID, 'tpc_pillar', true );
		if ( $key && 0 === strpos( $pillar_slug, $key ) ) {
			$out[ $page->ID ] = $page->post_title;
		}
	}
	return $out;
}

/** The mechanisms working on an area (its "tpc_topics" categories), by their short names. */
function apt_area_mechanisms( $page_id ) {
	$names = array();
	$slugs = array_map( 'trim', explode( ',', (string) get_post_meta( $page_id, 'tpc_topics', true ) ) );
	foreach ( $slugs as $slug ) {
		$cat = ( '' !== $slug && 'cpr-level' !== $slug ) ? get_category_by_slug( $slug ) : null;
		if ( $cat ) {
			$names[] = html_entity_decode( $cat->name, ENT_QUOTES, 'UTF-8' );
		}
	}
	return array_values( array_unique( $names ) );
}
?>
	<main id="main" class="site-main">
		<div class="container" id="avi-content">
			<?php while ( have_posts() ) : the_post(); ?>
			<header class="apt-page-head">
				<h1><?php the_title(); ?></h1>
			</header>

			<?php
			// The page's own text: its paragraphs only. The old layout around them
			// (a two-column row with a "Latest Resources" card, its h5 heading and a
			// button to the retired Resources page) is left out.
			$apt_intro = apply_filters( 'the_content', get_the_content() );
			preg_match_all( '#<p\b[^>]*>.*?</p>#is', $apt_intro, $apt_intro_p );
			$apt_intro_p = array_filter( $apt_intro_p[0], function ( $p ) {
				// Text of its own, not only a link (the card's button gets wrapped in a <p>).
				$own = preg_replace( '#<a\b.*?</a>#is', '', $p );
				return '' !== trim( html_entity_decode( wp_strip_all_tags( $own ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ), " \t\n\r\0\x0B\xC2\xA0" );
			} );
			?>
			<div class="entry-content apt-areas-intro"><?php echo implode( "\n", $apt_intro_p ); // phpcs:ignore WordPress.Security.EscapeOutput -- the page content, through the_content filters ?></div>

			<section class="apt-areas" aria-labelledby="apt-areas-title">
				<h2 id="apt-areas-title" class="apt-areas-title"><?php esc_html_e( 'Areas by pillar', 'akseki-vi' ); ?></h2>
				<div class="apt-areas-grid">
					<?php foreach ( apt_pillars() as $key => $pillar ) :
						$areas = apt_areas_for_pillar( $pillar['slug'] );
						if ( ! $areas ) {
							continue;
						}
						?>
					<?php // Same card as the mechanisms below: the pillar as the label, each area with its mechanisms. ?>
					<div class="apt-mech-group pillar-<?php echo esc_attr( $key ); ?>">
						<h3 class="apt-mech-level"><?php echo esc_html( $pillar['title'] ); ?></h3>
						<ul class="apt-mech-list">
							<?php foreach ( $areas as $id => $title ) :
								$mechs = apt_area_mechanisms( $id );
								?>
							<li class="apt-mech-item">
								<span class="apt-mech-name"><a href="<?php echo esc_url( get_permalink( $id ) ); ?>"><?php echo esc_html( $title ); ?></a></span>
								<?php if ( $mechs ) : ?>
								<span class="apt-mech-full"><?php echo esc_html( implode( ' · ', $mechs ) ); ?></span>
								<?php endif; ?>
							</li>
							<?php endforeach; ?>
						</ul>
					</div>
					<?php endforeach; ?>
				</div>
			</section>

			<?php get_template_part( 'template-parts/mechanisms-section' ); ?>

			<nav class="apt-related-links" aria-label="<?php esc_attr_e( 'More about ASEAN Plus Three', 'akseki-vi' ); ?>">
				<a class="apt-pill apt-arrow" href="<?php echo esc_url( home_url( '/about-apt/' ) ); ?>"><?php esc_html_e( 'About ASEAN Plus Three', 'akseki-vi' ); ?></a>
				<a class="apt-pill apt-arrow" href="<?php echo esc_url( home_url( '/about-apt/history/' ) ); ?>"><?php esc_html_e( 'History', 'akseki-vi' ); ?></a>
			</nav>
			<?php endwhile; ?>
		</div>
	</main>
<?php
get_footer();
