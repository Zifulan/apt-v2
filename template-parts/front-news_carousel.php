<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // direct access: do nothing
}
/**
 * Home: the latest news carousel, in the hero beside the title (newest first;
 * a summit is one of the cards, so the top of the page is never out of date).
 */
?>
<div class="apt-carousel" role="region" aria-roledescription="carousel" aria-label="Latest news and activities" data-autoplay="7000">
	<div class="apt-carousel-controls">
		<button type="button" class="apt-carousel-btn" data-direction="previous" aria-label="Previous slide">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M11 6l-6 6 6 6"/></svg>
		</button>
		<button type="button" class="apt-carousel-btn" data-direction="next" aria-label="Next slide">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
		</button>
		<button type="button" class="apt-carousel-btn apt-carousel-pause">
			<svg class="apt-icon-pause" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><rect x="7" y="5" width="3.5" height="14" rx="1"/><rect x="13.5" y="5" width="3.5" height="14" rx="1"/></svg>
			<svg class="apt-icon-play" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M8 5.5v13a1 1 0 0 0 1.5.86l10.5-6.5a1 1 0 0 0 0-1.72L9.5 4.64A1 1 0 0 0 8 5.5z"/></svg>
			<span class="screen-reader-text">Pause the slides</span>
		</button>
	</div>
	<div class="apt-carousel-track" tabindex="0" role="group" aria-label="Slides">
	<?php
	$descats = get_categories(array('child_of' => 7));
	$descats_arr = wp_list_pluck($descats, 'slug');
	$latest_args = [
		'post_type' => 'post',
		'post_status' => 'publish',
		'order'=>'DESC',
		'posts_per_page' => 12,
		'category_name'=> implode( ',', $descats_arr ),
	];										
	$latest_query = new WP_Query( $latest_args ); 
	
	if ( $latest_query->have_posts() ) :
		$key = 1;
		$total = count( array_filter( $latest_query->posts, function ( $p ) { return apt_summit_main( $p->ID ) === (int) $p->ID; } ) );
		while ( $latest_query->have_posts() ) : $latest_query->the_post();
			if ( apt_summit_main( get_the_ID() ) !== get_the_ID() ) {
				continue; // a summit's documents: the summit page stands for them
			}
			// h2: the cards follow the page's h1. The first card is the page's
			// main image: loaded first, never lazily.
			$card = apt_news_card_html( 'h2', 1 === $key ? array( 'loading' => 'eager', 'fetchpriority' => 'high' ) : array() );
			$short = akseki_get_shortname( get_the_title(), get_the_ID(), 0 );
			$latest_card = '
				<div class="apt-slide" role="group" aria-roledescription="slide" aria-label="'.$key.' of '.$total.'" data-marker-name="'.esc_attr('Go to slide '.$key.': '.wp_strip_all_tags($short)).'">
					'.$card.'
				</div>';
			echo($latest_card);
			++$key;
		endwhile;
	endif;
	wp_reset_postdata();
	?>
	</div>
	<p class="screen-reader-text apt-carousel-status" role="status" aria-live="polite"></p>
	<nav class="apt-carousel-markers" aria-label="Choose a slide"></nav>
</div>
