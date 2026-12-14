<?php
$featured = ranked_magazine_get_featured();
$sections = array( 'top' => 3, 'brief' => 4, 'latest' => 4, 'wide' => 6, 'more' => 5, 'headlines' => 3, 'focus' => 3 );
$first_page_size = array_sum( $sections ) + ( $featured ? 0 : 1 );
$archive_page_size = 12;
$max_page = 2 + intdiv( PHP_INT_MAX - $first_page_size, $archive_page_size );
$page = filter_var( $_GET['news_page'] ?? 1, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1, 'max_range' => $max_page ) ) ) ?: 1;
$first_page = 1 === $page;
$news = new WP_Query(
	array(
		'post_type'           => 'post',
		'post_status'         => 'publish',
		'has_password'        => false,
		'ignore_sticky_posts' => true,
		'post__not_in'        => $featured ? array( $featured->ID ) : array(),
		'orderby'             => array( 'date' => 'DESC', 'ID' => 'DESC' ),
		'posts_per_page'      => $first_page ? $first_page_size : $archive_page_size,
		'offset'              => $first_page ? 0 : $first_page_size + ( $page - 2 ) * $archive_page_size,
	)
);
$total_pages = 1 + (int) ceil( max( 0, $news->found_posts - $first_page_size ) / $archive_page_size );
$stories     = $news->posts;
$missing_page = ! $first_page && ! $stories;
if ( $missing_page ) {
	$wp_query->set_404();
	status_header( 404 );
	nocache_headers();
}

get_header();

$appearance = ranked_magazine_appearance();
$render_card = static function ( $story, $variant = 'grid', $sizes = null ) {
	get_template_part( 'template-parts/story', null, array( 'story' => $story, 'variant' => $variant, 'sizes' => $sizes ) );
};
?>
<main id="main" class="wrap mainc s35<?php echo $first_page ? '' : ' magazine-inner'; ?>" data-homepage-photos="<?php echo esc_attr( $appearance['homepage_photos'] ); ?>"<?php if ( $first_page && $appearance['homepage_title_clamp'] ) : ?> data-homepage-title-clamp<?php endif; ?>>
	<?php if ( $first_page ) : ?>
		<h1 class="sr-only"><?php esc_html_e( 'Latest news', 'ranked-magazine' ); ?></h1>
	<?php else : ?>
		<header class="archive-heading">
			<h1><?php $missing_page ? esc_html_e( 'Page not found', 'ranked-magazine' ) : esc_html_e( 'Older stories', 'ranked-magazine' ); ?></h1>
		</header>
	<?php endif; ?>

	<?php if ( $first_page && ( $featured || $stories ) ) : ?>
		<?php
		$lead       = $featured ?: array_shift( $stories );
		$lead_title = ranked_magazine_story_title( $lead );
		$long_title = mb_strlen( html_entity_decode( $lead_title, ENT_QUOTES | ENT_HTML5, 'UTF-8' ), 'UTF-8' ) > 72;
		$top        = array_splice( $stories, 0, $sections['top'] );
		$brief      = array_splice( $stories, 0, $sections['brief'] );
		$latest     = array_splice( $stories, 0, $sections['latest'] );
		$wide       = array_splice( $stories, 0, $sections['wide'] );
		$more       = array_splice( $stories, 0, $sections['more'] );
		$headlines  = array_splice( $stories, 0, $sections['headlines'] );
		$focus      = array_splice( $stories, 0, $sections['focus'] );
		$topics     = get_categories( array( 'number' => 10 ) );
		?>
		<div class="top s48<?php echo $top ? '' : ' magazine-top-solo'; ?>">
			<article class="post feat s49<?php echo $long_title ? ' magazine-featured-long' : ''; ?>" data-story-id="<?php echo esc_attr( $lead->ID ); ?>">
				<div class="feat-box s50">
					<span class="s52"><span class="pulse s53" aria-hidden="true"></span><?php esc_html_e( 'Featured', 'ranked-magazine' ); ?></span>
					<h2 class="feat-t s54"><a class="tl s55" href="<?php echo esc_url( get_permalink( $lead ) ); ?>"><?php echo esc_html( $lead_title ); ?></a></h2>
					<?php $excerpt = ranked_magazine_story_excerpt( $lead, $long_title ? 22 : 34 ); ?>
					<?php if ( '' !== $excerpt ) : ?><p class="s56"><?php echo esc_html( $excerpt ); ?></p><?php endif; ?>
					<?php ranked_magazine_story_date( $lead, 's57' ); ?>
					<a class="btn btn-red s58" href="<?php echo esc_url( get_permalink( $lead ) ); ?>"><?php esc_html_e( 'Read the story', 'ranked-magazine' ); ?> <span aria-hidden="true">→</span></a>
				</div>
				<?php ranked_magazine_story_image( $lead, 'feat-ph s59', 's60', true ); ?>
			</article>
			<?php if ( $top ) : ?>
				<div class="side3 s61">
					<?php foreach ( $top as $index => $story ) { $render_card( $story, $index ? 'compact' : 'top' ); } ?>
				</div>
			<?php endif; ?>
		</div>

		<?php if ( $brief ) : ?>
			<section class="trend s36 magazine-brief" aria-labelledby="brief-title">
				<div class="s37"><h2 id="brief-title" class="s39"><?php esc_html_e( 'In brief', 'ranked-magazine' ); ?></h2></div>
				<div class="tr4 s40">
					<?php foreach ( $brief as $story ) { $render_card( $story, 'brief' ); } ?>
				</div>
			</section>
		<?php endif; ?>

		<?php if ( $latest ) : ?>
			<section>
				<?php ranked_magazine_heading( __( 'Latest news', 'ranked-magazine' ) ); ?>
				<div class="g4 s76"><?php foreach ( $latest as $story ) { $render_card( $story ); } ?></div>
			</section>
		<?php endif; ?>

		<?php if ( $wide ) : ?>
			<section>
				<?php ranked_magazine_heading( __( 'Don’t miss', 'ranked-magazine' ) ); ?>
				<?php $render_card( array_shift( $wide ), 'wide' ); ?>
				<?php if ( $wide ) : ?>
					<?php $wide_grid_sizes = '(max-width: 760px) calc((100vw - 48px) / 2), (max-width: 1200px) calc((100vw - 96px) / 3), calc((min(100vw, 1400px) - 144px) / 5)'; ?>
					<div class="g5 s84"><?php foreach ( $wide as $story ) { $render_card( $story, 'grid', $wide_grid_sizes ); } ?></div>
				<?php endif; ?>
			</section>
		<?php endif; ?>

		<?php if ( $more ) : ?>
			<div class="layout s87">
				<section class="s88">
					<?php ranked_magazine_heading( __( 'More news', 'ranked-magazine' ) ); ?>
					<?php foreach ( $more as $story ) { $render_card( $story, 'row' ); } ?>
				</section>
				<?php if ( $headlines || $topics ) : ?>
					<aside class="side s92">
						<?php if ( $headlines ) : ?>
							<section class="s85">
								<h2 class="s93"><?php esc_html_e( 'More headlines', 'ranked-magazine' ); ?><span class="s94" aria-hidden="true"></span></h2>
								<?php foreach ( $headlines as $story ) { $render_card( $story, 'headline' ); } ?>
							</section>
						<?php endif; ?>
						<?php if ( $topics ) : ?>
							<section class="s107">
								<h2 class="s93"><?php esc_html_e( 'Topics', 'ranked-magazine' ); ?><span class="s94" aria-hidden="true"></span></h2>
								<div class="s108">
									<?php foreach ( $topics as $topic ) : ?>
										<a class="tag s109" href="<?php echo esc_url( get_category_link( $topic ) ); ?>"><?php echo esc_html( $topic->name ); ?></a>
									<?php endforeach; ?>
								</div>
							</section>
						<?php endif; ?>
					</aside>
				<?php endif; ?>
			</div>
		<?php endif; ?>

		<?php if ( $focus ) : ?>
			<section class="dark-band s110">
				<div class="s111"><h2 class="s112"><?php esc_html_e( 'In focus', 'ranked-magazine' ); ?><span class="s113" aria-hidden="true"></span></h2></div>
				<div class="over s114">
					<?php foreach ( $focus as $story ) { $render_card( $story, 'focus' ); } ?>
				</div>
			</section>
		<?php endif; ?>
	<?php endif; ?>

	<?php if ( $missing_page || ( ! $featured && ! $news->posts ) ) : ?>
		<p><?php esc_html_e( 'No stories to display.', 'ranked-magazine' ); ?></p>
		<?php if ( $missing_page ) : ?>
			<a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Home', 'ranked-magazine' ); ?></a>
		<?php endif; ?>
	<?php elseif ( $total_pages > 1 ) : ?>
		<?php get_template_part( 'template-parts/news-feed', null, array( 'stories' => $stories, 'page' => $page, 'total' => $total_pages ) ); ?>
	<?php endif; ?>
</main>
<?php get_footer(); ?>
