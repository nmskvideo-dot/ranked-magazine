<?php
get_header();

$article_view = ranked_magazine_is_article_view();
$sidebar_position = $article_view ? ranked_magazine_sidebar_position() : null;
?>
<main id="main" class="wrap mainc s35 magazine-inner">
	<div class="<?php echo $article_view ? 'magazine-single-layout' : 'magazine-page-layout'; ?>"<?php if ( $article_view ) : ?> data-sidebar-position="<?php echo esc_attr( $sidebar_position ); ?>"<?php endif; ?>>
		<div class="magazine-single-main">
			<?php while ( have_posts() ) : ?>
				<?php
				the_post();
				$unlocked = ! post_password_required();
				?>
				<article <?php post_class( 'magazine-article' ); ?>>
					<header class="magazine-article-header">
						<h1><?php echo esc_html( ranked_magazine_story_title( get_post() ) ); ?></h1>
						<?php if ( $article_view ) { get_template_part( 'template-parts/story-meta' ); } ?>
					</header>
					<?php ranked_magazine_article_ad( 'below_title' ); ?>
					<?php if ( ! $article_view && has_post_thumbnail() && $unlocked ) : ?>
						<figure class="magazine-article-image"><?php the_post_thumbnail( 'large' ); ?></figure>
					<?php endif; ?>
					<div class="magazine-content<?php echo $article_view && $unlocked ? ' magazine-story-content' : ''; ?>">
						<?php if ( $article_view && has_post_thumbnail() && $unlocked ) : ?>
							<?php get_template_part( 'template-parts/single-image' ); ?>
						<?php endif; ?>
						<?php ranked_magazine_the_article_content(); ?>
						<?php wp_link_pages(); ?>
					</div>
					<?php ranked_magazine_article_ad( 'below_content' ); ?>
					<?php if ( $article_view && $unlocked ) { get_template_part( 'template-parts/story-social' ); } ?>
				</article>
				<?php if ( $article_view && $unlocked ) { get_template_part( 'template-parts/related-news' ); } ?>
				<?php if ( comments_open() || get_comments_number() ) { comments_template(); } ?>
			<?php endwhile; ?>
		</div>
		<?php if ( $article_view && 'hidden' !== $sidebar_position ) { get_sidebar( 'story' ); } ?>
	</div>
</main>
<?php get_footer(); ?>
