<?php
/**
 * Opening half of the app shell, shared by every template via get_header().
 * Everything inside <app-root> is the server-rendered fallback, which
 * Angular replaces on boot; crawlers and no-JS visitors still get content.
 *
 * @package Mixlists
 */

defined( 'ABSPATH' ) || exit;

// A protected post's excerpt is core's "There is no excerpt…" notice: use the tagline instead.
$mixlists_description = is_singular() && has_excerpt() && ! post_password_required() ? get_the_excerpt() : get_bloginfo( 'description' );
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="description" content="<?php echo esc_attr( $mixlists_description ); ?>">
	<?php /* Link previews in chat apps and social sites (Open Graph; Twitter/X reads it too). */ ?>
	<meta property="og:site_name" content="<?php bloginfo( 'name' ); ?>">
	<meta property="og:type" content="<?php echo is_singular( 'mixlist' ) ? 'article' : 'website'; ?>">
	<meta property="og:title" content="<?php echo esc_attr( is_singular() ? single_post_title( '', false ) : get_bloginfo( 'name' ) ); ?>">
	<meta property="og:description" content="<?php echo esc_attr( $mixlists_description ); ?>">
	<?php if ( is_singular() ) : ?>
		<meta property="og:url" content="<?php echo esc_url( get_permalink() ); ?>">
	<?php endif; ?>
	<?php if ( has_site_icon() ) : ?>
		<meta property="og:image" content="<?php echo esc_url( get_site_icon_url( 512 ) ); ?>">
	<?php endif; ?>
	<meta name="twitter:card" content="summary">
	<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<app-root>
	<div class="mixlists-fallback">
		<header>
			<p class="site-name"><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php bloginfo( 'name' ); ?></a></p>
			<nav aria-label="<?php esc_attr_e( 'Main', 'mixlists' ); ?>">
				<a href="<?php echo esc_url( home_url( '/mixlists' ) ); ?>"><?php esc_html_e( 'Mixlists', 'mixlists' ); ?></a>
				<a href="<?php echo esc_url( home_url( '/about' ) ); ?>"><?php esc_html_e( 'About', 'mixlists' ); ?></a>
			</nav>
		</header>
		<?php if ( null === mixlists_theme_asset( 'main', 'js' ) && current_user_can( 'switch_themes' ) ) : ?>
			<p><strong><?php esc_html_e( 'The Angular app has not been built yet. Run `npm run build:wp` in frontend/.', 'mixlists' ); ?></strong></p>
		<?php endif; ?>
		<main>
