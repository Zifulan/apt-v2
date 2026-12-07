<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // direct access: do nothing
}
/**
 * Home hero: title and flags, the latest news carousel, quick links.
 */
?>
<section class="apt-hero" aria-labelledby="apt-hero-title">
	<div class="apt-hero-main">
		<div class="apt-hero-intro">
			<h1 class="apt-hero-title" id="apt-hero-title">ASEAN <span>Plus Three</span></h1>
			<?php echo apt_flag_lineup_html( 'apt-hero-flags' ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?>
		</div>

		<?php get_template_part( 'template-parts/front-news_carousel' ); ?>

		<?php /* Quick links: under the flags on wide screens, after the news on phones. */ ?>
		<nav class="apt-quicklinks" aria-label="Quick links">
			<span class="apt-quicklinks-label">Quick links:</span>
			<a class="apt-arrow" href="<?php echo esc_url( home_url( '/overview-of-asean-plus-three-cooperation/' ) ); ?>">Overview</a>
			<a class="apt-arrow" href="#front-resources">Key Documents</a>
			<a class="apt-arrow" href="#front-events">Upcoming Agenda</a>
		</nav>
	</div>

</section>
