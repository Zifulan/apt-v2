<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit; // direct access: do nothing
}
get_header();
?>
<script type="text/javascript">	

	//smooth scrolling

	jQuery(function($) {			

		$('.smoothscroll').click(function(){

			$('html, body').animate({

				scrollTop: $( $(this).attr('href') ).offset().top

			}, 500);

			return false;

		});			

	});

</script>	
	
<main id="main" class="site-main">	
	<div class="topic-head mt-4" id="page-events-2">

		<div class="container">

			<h1>Agenda</h1>

		</div>

	</div>
	<?php get_template_part("template-parts/sidebar-agenda"); ?>

</main>

		

<?php
get_footer();
?>