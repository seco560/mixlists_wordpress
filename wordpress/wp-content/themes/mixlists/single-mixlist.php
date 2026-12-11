<?php
/**
 * One mixlist (/mixlists/{slug}), picked by the template hierarchy
 * (single-{post_type}.php). The server-rendered fallback: title, description
 * and story, which Angular replaces with the full page (tracks, audio features chart).
 *
 * @package Mixlists
 */

defined( 'ABSPATH' ) || exit;

get_header();

while ( have_posts() ) :
	the_post();
	?>
	<article>
		<p><a href="<?php echo esc_url( home_url( '/mixlists' ) ); ?>"><?php esc_html_e( 'All mixlists', 'mixlists' ); ?></a></p>
		<h1><?php the_title(); ?></h1>
		<?php if ( has_excerpt() ) : ?>
			<p><?php echo esc_html( get_the_excerpt() ); ?></p>
		<?php endif; ?>
		<p><time datetime="<?php echo esc_attr( get_the_date( 'c' ) ); ?>"><?php echo esc_html( get_the_date() ); ?></time></p>
		<?php the_content(); ?>
	</article>
	<?php
endwhile;

get_footer();
