<?php
get_header();

$article_view = ranked_magazine_is_article_view();
$cover_layout = ranked_magazine_supports_featured_image_layout();
$sidebar_position = $article_view ? ranked_magazine_sidebar_position() : null;
$continuous_reading = ranked_magazine_continuous_reading();
?>
<main id="main" class="wrap mainc s35 magazine-inner">
	<div class="<?php echo $article_view ? 'magazine-single-layout' : 'magazine-page-layout'; ?>"<?php if ( $article_view ) : ?> data-sidebar-position="<?php echo esc_attr( $sidebar_position ); ?>"<?php endif; ?>>
		<div class="magazine-single-main">
			<?php while ( have_posts() ) : ?>
				<?php
				the_post();
				$unlocked = ! post_password_required();
				$image_id = $cover_layout && $unlocked ? get_post_thumbnail_id() : 0;
				$full_url = $image_id ? wp_get_attachment_image_url( $image_id, 'full' ) : '';
				$wide_cover = $full_url && ranked_magazine_appearance()['full_width_featured_image'];
				$cover_sizes = '(max-width: 600px) calc(100vw - 32px), (max-width: 860px) 42vw, 320px';
				if ( $wide_cover ) {
					$cover_sizes = '(max-width: 760px) calc(100vw - 32px), (max-width: 860px) calc(100vw - 48px), ';
					$cover_sizes .= ( ! $article_view || 'hidden' === $sidebar_position ) ? 'min(1352px, 100vw - 48px)' : 'min(1004px, 100vw - 396px)';
				}
				$preview  = $full_url ? wp_get_attachment_image(
					$image_id,
					$wide_cover ? 'full' : 'medium',
					false,
					array( 'sizes' => $cover_sizes )
				) : '';
				?>
				<article <?php post_class( 'magazine-article' ); ?><?php if ( $continuous_reading ) : ?> data-continuous-article="<?php echo esc_attr( get_the_ID() ); ?>"<?php endif; ?>>
					<header class="magazine-article-header">
						<h1><?php echo esc_html( ranked_magazine_story_title( get_post() ) ); ?></h1>
						<?php if ( $article_view ) { get_template_part( 'template-parts/story-meta' ); } ?>
					</header>
					<?php ranked_magazine_article_ad( 'below_title' ); ?>
					<?php if ( ! $cover_layout && has_post_thumbnail() && $unlocked ) : ?>
						<figure class="magazine-article-image"><?php the_post_thumbnail( 'large' ); ?></figure>
					<?php endif; ?>
					<div class="magazine-content<?php echo $article_view && $unlocked ? ' magazine-story-content' : ''; ?>">
						<?php if ( $preview ) : ?>
							<?php get_template_part( 'template-parts/single-image', null, array( 'preview' => $preview, 'full_url' => $full_url, 'wide' => $wide_cover ) ); ?>
						<?php endif; ?>
						<?php ranked_magazine_the_article_content( $preview ? $image_id : 0, $full_url ); ?>
						<?php wp_link_pages(); ?>
					</div>
					<?php ranked_magazine_article_ad( 'below_content' ); ?>
					<?php if ( $article_view && $unlocked ) { get_template_part( 'template-parts/story-social', null, array( 'discussion_link' => $continuous_reading ) ); } ?>
				</article>
				<?php if ( $article_view && $unlocked && ! ranked_magazine_continuous_view() ) { get_template_part( 'template-parts/related-news' ); } ?>
				<?php if ( ! $continuous_reading && ( comments_open() || get_comments_number() ) ) { comments_template(); } ?>
				<?php if ( $continuous_reading ) : ?>
					<?php $next_story = ranked_magazine_next_reading_story( get_post() ); ?>
					<div data-continuous-reading="<?php echo esc_attr( ranked_magazine_appearance()['continuous_reading_limit'] ); ?>">
						<div data-continuous-items></div>
						<div class="magazine-continuous-controls">
							<p class="sr-only" role="status" data-continuous-status data-error="<?php esc_attr_e( 'The next article could not be loaded. Use the link to open it.', 'ranked-magazine' ); ?>"></p>
							<?php if ( $next_story ) : ?>
								<a class="magazine-continuous-link" href="<?php echo esc_url( get_permalink( $next_story ) ); ?>" data-continuous-next><?php esc_html_e( 'Next article', 'ranked-magazine' ); ?></a>
							<?php endif; ?>
						</div>
					</div>
				<?php endif; ?>
			<?php endwhile; ?>
		</div>
		<?php if ( $article_view && 'hidden' !== $sidebar_position ) { get_sidebar( 'story' ); } ?>
	</div>
</main>
<?php if ( ranked_magazine_article_lightbox_enabled() ) : ?>
	<dialog class="magazine-lightbox" data-story-lightbox<?php if ( ranked_magazine_appearance()['linked_image_lightbox'] ) : ?> data-linked-images<?php endif; ?> aria-label="<?php esc_attr_e( 'Full-size image', 'ranked-magazine' ); ?>">
		<button type="button" class="magazine-lightbox-close" aria-label="<?php esc_attr_e( 'Close image', 'ranked-magazine' ); ?>" autofocus>×</button>
		<img alt="">
		<a class="magazine-lightbox-fallback" target="_blank" rel="noopener" hidden><?php esc_html_e( 'Open original image', 'ranked-magazine' ); ?></a>
	</dialog>
<?php endif; ?>
<?php get_footer(); ?>
