<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // direct access: do nothing
}

	//new method to determine post's category level
	$curcat = get_the_category(get_the_ID());
	$curcat_slugs = wp_list_pluck($curcat, 'slug');

	$sumcat = array("summit-level-statements");
	$mincat = akseki_get_ministrial_categories();
	$dgcat = akseki_get_dg_categories();
	$cprcat = array("cpr-level");
	$somcat = akseki_get_som_categories();
	$wgcat = akseki_get_wg_categories();
	$otlcat = akseki_get_othlev_categories();
	$ottcat = akseki_get_ott_categories();

	if(array_intersect($sumcat, $curcat_slugs)){

		$cat_intersect = array_intersect($sumcat, $curcat_slugs);
		$cat_ancestor = "summit";
	}else if(array_intersect($mincat, $curcat_slugs)){
		//if Ministrial
		$cat_intersect = array_intersect($mincat, $curcat_slugs);	
		$cat_ancestor = "ministerial";
	}else if(array_intersect($dgcat, $curcat_slugs)){
		//if DG
		$cat_intersect = array_intersect($dgcat, $curcat_slugs);	
		$cat_ancestor = "som";
	}else if(array_intersect($cprcat, $curcat_slugs)){
		//if CPR
		$cat_intersect = array_intersect($cprcat, $curcat_slugs);	
		$cat_ancestor = "cpr";
	}else if(array_intersect($somcat, $curcat_slugs)){
		//if SOM
		$cat_intersect = array_intersect($somcat, $curcat_slugs);	
		$cat_ancestor = "som";
	}else if(array_intersect($wgcat, $curcat_slugs)){
		//if WG
		$cat_intersect = array_intersect($wgcat, $curcat_slugs);	
		$cat_ancestor = "wg";
	}else if(array_intersect($otlcat, $curcat_slugs)){
		//if Other Level
		$cat_intersect = array_intersect($otlcat, $curcat_slugs);	
		$cat_ancestor = "otl";
	}else if(array_intersect($ottcat, $curcat_slugs)){
		//if CPR
		$cat_intersect = array_intersect($ottcat, $curcat_slugs);	
		$cat_ancestor = "ott";
	}else{
		//do not display breadcrumb
		$cat_intersect = array("-1");
		$cat_ancestor = "other";
	}

	$cat_intersect = reset($cat_intersect);
	$the_curcat_obj = get_category_by_slug($cat_intersect);
	if(in_array("work-plans-and-plans-of-action",$curcat_slugs)){
		$the_curcat = 9;//work plan category ID
	}else{
		$the_curcat = $the_curcat_obj ? $the_curcat_obj->term_id : 0; // a post outside the statement categories
	}

	//if has tag "hasnocontent" redirect to its listing
	if(has_tag("hasnocontent") && $cat_ancestor !== "other"){
		$listing_page = get_category_link($the_curcat);
		echo('<script type="text/javascript">
				jQuery(function($) {
				  window.location.replace("'.$listing_page.'");
				});
			</script>');
	}

	//if has tag "hyperlinked" redirect to its source
	$the_source = get_post_custom_values("source");
	if(has_tag("hyperlinked")){
		if(!empty($the_source)){
			echo('<script type="text/javascript">jQuery(function($){window.location.replace("'.$the_source[0].'");});</script>');
		}
	}

?>

		<article id="post-<?php the_ID(); ?>" <?php post_class( 'apt-post akseki-detail-style1' ); ?>>
			<header class="apt-post-header">
				<?php
				$SMt = akseki_get_SM($post->ID);
				if($cat_ancestor !== "other"){
					if(empty($SMt)){
						$smornott = akseki_get_shortname(get_the_title(get_the_ID()),get_the_ID(), 7);
					}else{
						$smornott = $SMt;
					}
					echo('<h1 class="fj-title">'.$smornott.', '.get_the_date("Y").'</h1>');
					the_title( '<p class="fj-subtitle">', '</p>' );
				}else{
					the_title( '<h1 class="fj-title">', '</h1>' );
				}

				//category tags: only on descendants of the statements category
				if($cat_ancestor !== "other"){
					get_template_part( 'template-parts/sidebar', 'breadcrumb', $args = array('the_curcat'=>$the_curcat) );
				}
				?>
				<p class="akseki-meta fj-meta"><?php echo akseki_get_the_meta(get_the_ID());?></p>
			</header>

			<div class="apt-post-body">
				<div class="apt-post-main">
					<figure class="apt-post-figure">
						<a href="#" class="popup-image" aria-label="<?php esc_attr_e( 'Enlarge image', 'akseki-vi' ); ?>">
							<?php
								if(has_post_thumbnail()):
									echo the_post_thumbnail( 'medium_large' );
								else:
									echo apt_post_image_html( get_the_ID(), 'medium_large', '(max-width: 768px) 100vw, 768px', array( 'class' => 'wp-post-image', 'loading' => 'eager' ) ); // flags image when there is no photo
								endif;
							?>
						</a>
					</figure>

					<?php
					// Summit page: its outcome documents, each opening its PDF.
					// A document of a summit: a note leading to the summit page.
					$apt_summit = apt_summit_group( get_the_ID() );
					if ( $apt_summit && get_the_ID() === $apt_summit['main'] ) {
						$apt_docs = apt_summit_docs_html( $apt_summit, true );
						if ( $apt_docs ) {
							echo '<section class="apt-summit-box" aria-labelledby="apt-summit-docs-title"><h2 id="apt-summit-docs-title" class="apt-summit-box-title">' . esc_html__( 'Outcome documents', 'akseki-vi' ) . '</h2>' . $apt_docs . '</section>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside
						}
					} elseif ( $apt_summit ) {
						echo '<p class="apt-summit-note">' . esc_html__( 'Adopted at', 'akseki-vi' ) . ' <a href="' . esc_url( get_permalink( $apt_summit['main'] ) ) . '">' . esc_html( wp_strip_all_tags( get_the_title( $apt_summit['main'] ) ) ) . '</a>. <a class="apt-arrow" href="' . esc_url( get_permalink( $apt_summit['main'] ) ) . '">' . esc_html__( 'All outcome documents', 'akseki-vi' ) . '</a></p>';
					}
					?>
					<div class="entry-content">
						<?php
						the_content(
							sprintf(
								wp_kses(
									__( 'Continue reading<span class="screen-reader-text"> "%s"</span>' ),
									array(
										'span' => array(
											'class' => array(),
										),
									)
								),
								get_the_title()
							)
						);
						?>
					</div><!-- .entry-content -->
					<?php echo apt_public_sources_html( $the_source ); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?>
					<?php echo function_exists( 'apt_summit_nav_html' ) ? apt_summit_nav_html( get_the_ID() ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped inside ?>
					<style>
						#post-<?php the_ID(); ?> .wp-block-file object
						{
							display:none;
						}
						.entry-content .flickr-embed-frame
						{
						    display:block;
						    margin: 1em auto !important;
						}
					</style>
					<script>
						jQuery('#post-<?php the_ID(); ?> .wp-block-file a').attr("target", "_blank");
						jQuery('#post-<?php the_ID(); ?> .wp-block-file a').removeAttr("download");
						jQuery('#post-<?php the_ID(); ?> .wp-block-file a').text("Click for the full statement");
					</script>
				</div>

				<aside class="apt-post-aside sidebar-left" aria-label="<?php esc_attr_e( 'Related', 'akseki-vi' ); ?>">
				<?php
					//for CPR and SOM, note that documents are not for public viewing
					if($cat_ancestor == "cpr" or $cat_ancestor == "som" or $cat_ancestor == "othlev"){
					    $curcat_slug = implode(wp_list_pluck($curcat,'slug'));
						if($curcat_slug !== "apterr"){
							echo('<p class="sidebar-left-item docdl apt-post-note">Documents download is limited.</p>');
						}
					}

				$categories = get_the_category();
				if (!empty($categories)){

					//related by same category for multilevel
					if(in_array($cat_ancestor,["summit","som","wg","cpr","ministerial","otl","ott"]) or in_array("work-plans-and-plans-of-action",$curcat_slugs)){
						get_template_part( 'template-parts/sidebar', 'akseki_short-title', $args = array('current_category'=>$the_curcat) );
					}
					//related by same topic, only in multilevels
					if(in_array($cat_ancestor,["ministerial","som","wg","otl","ott"])){
						get_template_part( 'template-parts/sidebar', 'akseki_same-theme', $args = array('current_category'=>$the_curcat));
					}
				}

				//for logged-in editors only: all source entries of this post (web links
				//are also shown publicly under the text, see apt_public_sources_html())
				if(is_user_logged_in()){
					echo('<section class="apt-post-sources">');
					echo('<h2>Sources <span>visible to editors only</span></h2>');
					if(!empty($the_source)){
						echo('<ul>');
						foreach($the_source as $source){
							if(str_starts_with($source, 'http')){
								echo('<li><a class="apt-ext" target="_blank" rel="noopener" href="'.esc_url($source).'">'.esc_html($source).'</a></li>');
							}else{
								echo('<li>'.esc_html($source).'</li>');
							}
						}
						echo('</ul>');
					}else{
						echo('<p>No source recorded.</p>');
					}
					echo('</section>');
				}
				?>
				</aside>
			</div>
		</article><!-- #post-<?php the_ID(); ?> -->

<!-- Modal -->
<div class="modal fade bd-example-modal-lg" id="imagemodal" tabindex="-1" role="dialog" aria-labelledby="exampleModalCenterTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="mb-0"><?php echo get_the_title(); ?></h5>
        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
          <span aria-hidden="true">&times;</span>
        </button>
      </div>
      <div class="modal-body text-center">
        <img src="" id="imagepreview" class="img-fluid" alt="">
      </div>
      <!--div class="modal-footer">
        <p>text</p>
      </div-->
    </div>
  </div>
</div>

