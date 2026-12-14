<?php get_header(); ?>
<main id="main" class="wrap mainc s35 magazine-inner">
	<header class="archive-heading">
		<?php if ( is_search() ) : ?>
			<h1><?php printf( esc_html__( 'Search results for “%s”', 'ranked-magazine' ), esc_html( get_search_query( false ) ) ); ?></h1>
			<?php get_search_form(); ?>
		<?php elseif ( is_404() ) : ?>
			<h1><?php esc_html_e( 'Page not found', 'ranked-magazine' ); ?></h1>
			<?php get_search_form(); ?>
		<?php elseif ( is_archive() ) : ?>
			<?php the_archive_title( '<h1>', '</h1>' ); ?>
			<?php the_archive_description( '<div>', '</div>' ); ?>
		<?php else : ?>
			<h1><?php esc_html_e( 'Latest news', 'ranked-magazine' ); ?></h1>
		<?php endif; ?>
	</header>

	<?php if ( have_posts() ) : ?>
		<?php if ( is_archive() ) : ?>
			<?php get_template_part( 'template-parts/news-feed' ); ?>
		<?php else : ?>
			<?php get_template_part( 'template-parts/archive-grid' ); ?>
			<?php the_posts_pagination(); ?>
		<?php endif; ?>
	<?php elseif ( ! is_404() ) : ?>
		<p><?php esc_html_e( 'No stories found.', 'ranked-magazine' ); ?></p>
	<?php endif; ?>
</main>
<?php get_footer(); ?>
