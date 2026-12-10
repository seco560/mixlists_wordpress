<?php
/**
 * Template for WordPress Pages (e.g. About). Picked by the template
 * hierarchy over index.php, and renders the page itself as the fallback;
 * Angular then shows the same page via core's /wp/v2/pages endpoint.
 *
 * @package Mixlists
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<article>
		<h1><?php the_title(); ?></h1>
		<?php the_content(); ?>
	</article>
	<?php
endwhile;

get_footer();
