<?php
/**
 * Fallback template: every URL without a more specific template, including
 * all of the Angular routes. Renders the mixlist index inside the shell.
 *
 * @package Mixlists
 */

defined( 'ABSPATH' ) || exit;

$mixlists_posts = new WP_Query(
	array(
		'post_type'      => 'mixlist',
		'post_status'    => 'publish',
		'posts_per_page' => 200, // phpcs:ignore WordPress.WP.PostsPerPage.posts_per_page_posts_per_page -- bounded catalogue (~170 mixlists), no_found_rows.
		'orderby'        => 'menu_order',
		'order'          => 'ASC',
		'no_found_rows'  => true,
	)
);

get_header();
?>
<h1><?php bloginfo( 'name' ); ?></h1>
<p><?php bloginfo( 'description' ); ?></p>
<?php if ( $mixlists_posts->have_posts() ) : ?>
	<ol>
		<?php
		while ( $mixlists_posts->have_posts() ) :
			$mixlists_posts->the_post();
			?>
			<li>
				<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
				<?php if ( has_excerpt() ) : ?>
					— <?php echo esc_html( get_the_excerpt() ); ?>
				<?php endif; ?>
			</li>
		<?php endwhile; ?>
	</ol>
	<?php wp_reset_postdata(); ?>
<?php endif; ?>
<?php
get_footer();
