<?php
/**
 * APT Mechanisms (/about-apt/mechanisms/, page slug "mechanisms"): every mechanism in the ASEAN
 * Secretariat's APT Mechanisms List, by pillar and level, each linked to its
 * category page with its latest meeting. Built from apt_mech_reference()
 * (inc/mechanisms.php), so it follows that list and the site's categories;
 * the page's own text (if any) is shown above.
 */
get_header();

$apt_rows   = apt_mechpage_rows();
$apt_levels = apt_mech_levels();
$apt_level_names = array(
	'minister' => 'Ministerial',
	'som'      => 'Senior Officials (SOM)',
	'dg'       => 'Directors-General',
	'cpr'      => 'Committee of Permanent Representatives',
	'wg'       => 'Working and Expert Groups',
);

// Counts per level (a row can stand for several mechanisms, e.g. the 5 ABMI task forces).
$apt_counts = array_fill_keys( array_keys( $apt_levels ), 0 );
$apt_total  = 0;
foreach ( $apt_rows as $r ) {
	$apt_counts[ $r[0]['level'] ] += $r[0]['count'];
	$apt_total += $r[0]['count'];
}

/** One mechanism, as a list item. */
function apt_mechpage_item( $r ) {
	list( $ref, $cat_id, $latest ) = $r;
	$count = isset( $r[3] ) ? (int) $r[3] : 0;
	$ext   = apt_mech_external();
	$name  = esc_html( $ref['label'] );
	if ( isset( $ext[ $ref['label'] ] ) ) {
		$name = '<a class="apt-ext" href="' . esc_url( $ext[ $ref['label'] ][0] ) . '" rel="external">' . $name . '<span class="sr-only"> (AMRO website)</span></a>';
	} elseif ( $cat_id && $count ) {
		$name = '<a href="' . esc_url( get_category_link( $cat_id ) ) . '">' . $name . '</a>';
	}
	$out  = '<li class="apt-mech-item"><span class="apt-mech-name">' . $name . '</span>';
	$out .= '<span class="apt-mech-full">' . esc_html( $ref['full'] ) . '</span>';
	if ( $latest ) {
		$out .= '<span class="apt-mech-latest">Latest: ' . esc_html( wp_strip_all_tags( akseki_get_shortname( get_the_title( $latest ), $latest, 0 ) ) ) . ' · ' . esc_html( get_the_date( 'j M Y', $latest ) ) . '</span>';
	}
	return $out . '</li>';
}
?>
	<main id="main" class="site-main">
		<div class="container" id="avi-content">
			<?php while ( have_posts() ) : the_post(); ?>
			<header class="apt-page-head">
				<h1><?php the_title(); ?></h1>
				<p><?php echo esc_html( sprintf( 'ASEAN Plus Three cooperation runs through %d mechanisms, from the APT Summit to working groups and Track 1.5 and Track 2 networks.', $apt_total ) ); ?></p>
			</header>

			<?php if ( '' !== trim( get_the_content() ) ) : ?>
			<div class="entry-content apt-mech-intro"><?php the_content(); ?></div>
			<?php endif; ?>

			<ul class="apt-mech-stats" aria-label="Mechanisms by level">
				<?php foreach ( $apt_levels as $k => $l ) : ?>
				<li><strong><?php echo (int) $apt_counts[ $k ]; ?></strong> <?php echo esc_html( $l[1] ); ?></li>
				<?php endforeach; ?>
			</ul>

			<nav class="apt-mech-jump" aria-label="Pillars">
				<?php foreach ( apt_pillars() as $k => $p ) : ?>
				<a class="apt-tag pillar-<?php echo esc_attr( $k ); ?>" href="#mech-<?php echo esc_attr( $k ); ?>"><?php echo esc_html( $p['title'] ); ?></a>
				<?php endforeach; ?>
				<a class="apt-tag pillar-other" href="#mech-other">Other Tracks</a>
			</nav>

			<?php // The Summit: one line above the pillars. ?>
			<?php foreach ( $apt_rows as $r ) : if ( 'leader' !== $r[0]['level'] ) { continue; } ?>
			<section class="apt-mech-summit" aria-label="Summit">
				<span class="apt-mech-level">Leaders</span>
				<ul class="apt-mech-list"><?php echo apt_mechpage_item( $r ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?></ul>
			</section>
			<?php endforeach; ?>

			<?php foreach ( apt_pillars() as $pk => $pillar ) : ?>
			<section class="apt-mech-pillar pillar-<?php echo esc_attr( $pk ); ?>" id="mech-<?php echo esc_attr( $pk ); ?>">
				<h2 class="apt-mech-pillar-title"><?php echo esc_html( $pillar['title'] ); ?></h2>
				<div class="apt-mech-levels">
				<?php foreach ( $apt_level_names as $lk => $lname ) :
					$items = array_filter( $apt_rows, function ( $r ) use ( $pk, $lk ) { return $r[0]['pillar'] === $pk && $r[0]['level'] === $lk; } );
					if ( ! $items ) {
						continue;
					}
					?>
					<div class="apt-mech-group">
						<h3 class="apt-mech-level"><?php echo esc_html( $lname ); ?></h3>
						<ul class="apt-mech-list">
							<?php foreach ( $items as $r ) { echo apt_mechpage_item( $r ); } // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?>
						</ul>
					</div>
				<?php endforeach; ?>
				</div>
			</section>
			<?php endforeach; ?>

			<section class="apt-mech-pillar pillar-other" id="mech-other">
				<h2 class="apt-mech-pillar-title">Other Tracks</h2>
				<div class="apt-mech-levels">
				<?php foreach ( array( 'tr15' => 'Track 1.5', 'tr2' => 'Track 2' ) as $tk => $tname ) :
					$items = array_filter( $apt_rows, function ( $r ) use ( $tk ) { return $r[0]['pillar'] === $tk; } );
					if ( ! $items ) {
						continue;
					}
					?>
					<div class="apt-mech-group">
						<h3 class="apt-mech-level"><?php echo esc_html( $tname ); ?></h3>
						<ul class="apt-mech-list">
							<?php foreach ( $items as $r ) { echo apt_mechpage_item( $r ); } // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?>
						</ul>
					</div>
				<?php endforeach; ?>
				</div>
			</section>

			<p class="apt-mech-source"><?php echo esc_html( 'Source: ' . APT_MECH_EDITION . ', ASEAN Secretariat.' ); ?></p>

			<nav class="apt-related-links" aria-label="<?php esc_attr_e( 'More about ASEAN Plus Three', 'akseki-vi' ); ?>">
				<a class="apt-pill apt-arrow" href="<?php echo esc_url( home_url( '/about-apt/' ) ); ?>"><?php esc_html_e( 'About ASEAN Plus Three', 'akseki-vi' ); ?></a>
				<a class="apt-pill apt-arrow" href="<?php echo esc_url( home_url( '/about-apt/areas-of-cooperation/' ) ); ?>"><?php esc_html_e( 'Areas of Cooperation', 'akseki-vi' ); ?></a>
				<a class="apt-pill apt-arrow" href="<?php echo esc_url( home_url( '/about-apt/history/' ) ); ?>"><?php esc_html_e( 'History', 'akseki-vi' ); ?></a>
			</nav>
			<?php endwhile; ?>
		</div>
	</main>
<?php
get_footer();
