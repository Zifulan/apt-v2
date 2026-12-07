<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // direct access: do nothing
}
/**
 * Home: Key Documents (the work plans, agreements and other documents that
 * guide the cooperation), then the latest statement in each pillar, quoted.
 */
$apt_kd_page = get_page_by_path( 'resources/key-documents-guiding-the-cooperation' );
?>
<section class="modern-resources-section apt-section" id="front-resources">
	<div class="container">
		<div class="apt-section-head">
			<h2 class="apt-section-title">Key Documents</h2>
			<?php if ( $apt_kd_page ) : ?>
			<a class="apt-pill apt-pill--light apt-arrow" href="<?php echo esc_url( get_permalink( $apt_kd_page ) ); ?>">All key documents</a>
			<?php endif; ?>
		</div>

		<div class="resources-accordion apt-panel">
			<div class="resource-accordion-content">
					<div class="resource-cards-grid">
						<div class="resource-content-card">
							<h3 class="resource-content-title"><?php echo esc_html( get_cat_name( 9 ) ); ?></h3>
							<div class="resource-content-body">
								<?php echo do_shortcode( '[catlist id=9]' ); ?>
							</div>
						</div>
						<div class="resource-content-card">
							<h3 class="resource-content-title"><?php echo esc_html( get_cat_name( 8 ) ); ?></h3>
							<div class="resource-content-body">
								<?php echo do_shortcode( '[catlist id=8]' ); ?>
							</div>
						</div>
						<div class="resource-content-card">
							<h3 class="resource-content-title"><?php echo esc_html( get_cat_name( 45 ) ); ?></h3>
							<div class="resource-content-body">
								<?php echo do_shortcode( '[catlist id=45]' ); ?>
							</div>
						</div>
					</div>
			</div>
		</div>
	</div>
</section>

<?php
/*
 * Latest statement in each pillar, quoted word for word and cited: the post's
 * Excerpt when it is word for word in the statement, otherwise its opening
 * sentences (apt_statement_quote() in functions.php). Pillar names follow
 * the ASEC Overview headings.
 */
$apt_pillar_quotes = apt_pillar_quotes();
if ( $apt_pillar_quotes ) :
	?>
<section class="apt-section apt-pillars-section" id="front-pillars" aria-labelledby="front-pillars-title">
	<div class="container">
		<div class="apt-section-head">
			<h2 class="apt-section-title" id="front-pillars-title">Latest Statements by Pillar</h2>
			<a class="apt-pill apt-pill--light apt-arrow" href="<?php echo esc_url( get_category_link( 7 ) ); ?>">All statements</a>
		</div>
		<div class="resources-accordion apt-panel">
			<div class="resource-accordion-content">
				<ul class="resource-cards-grid apt-pillar-cards">
					<?php foreach ( $apt_pillar_quotes as $key => $item ) : ?>
					<li class="resource-content-card apt-pillar-card pillar-<?php echo esc_attr( $key ); ?>">
						<h3 class="resource-content-title apt-pillar-name"><?php echo esc_html( $item['pillar'] ); ?></h3>
						<figure class="apt-pillar-quote">
							<blockquote cite="<?php echo esc_url( $item['url'] ); ?>">
								<p>&ldquo;<?php echo esc_html( $item['quote'] ); ?>&rdquo;</p>
							</blockquote>
							<figcaption>
								<cite><a href="<?php echo esc_url( $item['url'] ); ?>"><?php echo esc_html( $item['title'] ); ?></a></cite>,
								<?php echo esc_html( $item['date'] ); ?>
							</figcaption>
						</figure>
						<?php if ( $item['more'] ) : ?>
						<a class="apt-arrow apt-pillar-more" href="<?php echo esc_url( $item['more'] ); ?>">More statements<span class="sr-only"> on <?php echo esc_html( $item['pillar'] ); ?></span></a>
						<?php endif; ?>
					</li>
					<?php endforeach; ?>
				</ul>
			</div>
		</div>
	</div>
</section>
<?php endif; ?>
