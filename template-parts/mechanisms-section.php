<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // direct access: do nothing
}
/**
 * Areas of Cooperation: the APT Mechanisms section (#mechanisms). Every
 * mechanism in the ASEAN Secretariat's APT Mechanisms List, by pillar and
 * level, each linked to its category page with its latest meeting. Built from
 * apt_mech_reference() (inc/mechanisms.php), so it follows that list and the
 * site's categories.
 */
if ( ! function_exists( 'apt_mechpage_rows' ) ) {
	return; // inc/mechanisms.php not uploaded
}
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
foreach ( $apt_rows as $r ) {
	$apt_counts[ $r[0]['level'] ] += $r[0]['count'];
}
?>
<section class="apt-mechs" id="mechanisms" aria-labelledby="apt-mechs-title">
	<h2 id="apt-mechs-title" class="apt-areas-title"><?php esc_html_e( 'Mechanisms by pillar', 'akseki-vi' ); ?></h2>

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
		<h3 class="apt-mech-pillar-title"><?php echo esc_html( $pillar['title'] ); ?></h3>
		<div class="apt-mech-levels">
		<?php foreach ( $apt_level_names as $lk => $lname ) :
			$items = array_filter( $apt_rows, function ( $r ) use ( $pk, $lk ) { return $r[0]['pillar'] === $pk && $r[0]['level'] === $lk; } );
			if ( ! $items ) {
				continue;
			}
			?>
			<div class="apt-mech-group">
				<h4 class="apt-mech-level"><?php echo esc_html( $lname ); ?></h4>
				<ul class="apt-mech-list">
					<?php foreach ( $items as $r ) { echo apt_mechpage_item( $r ); } // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?>
				</ul>
			</div>
		<?php endforeach; ?>
		</div>
	</section>
	<?php endforeach; ?>

	<section class="apt-mech-pillar pillar-other" id="mech-other">
		<h3 class="apt-mech-pillar-title">Other Tracks</h3>
		<div class="apt-mech-levels">
		<?php foreach ( array( 'tr15' => 'Track 1.5', 'tr2' => 'Track 2' ) as $tk => $tname ) :
			$items = array_filter( $apt_rows, function ( $r ) use ( $tk ) { return $r[0]['pillar'] === $tk; } );
			if ( ! $items ) {
				continue;
			}
			?>
			<div class="apt-mech-group">
				<h4 class="apt-mech-level"><?php echo esc_html( $tname ); ?></h4>
				<ul class="apt-mech-list">
					<?php foreach ( $items as $r ) { echo apt_mechpage_item( $r ); } // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?>
				</ul>
			</div>
		<?php endforeach; ?>
		</div>
	</section>

	<p class="apt-mech-source"><?php echo esc_html( 'Source: ' . APT_MECH_EDITION . ', ASEAN Secretariat.' ); ?></p>
</section>
