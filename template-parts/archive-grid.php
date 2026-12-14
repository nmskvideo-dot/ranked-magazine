<?php
$news_stories = $args['stories'] ?? null;
$render = static function ( $story ) {
	get_template_part( 'template-parts/story', null, array( 'story' => $story, 'variant' => 'excerpt', 'heading' => 'h2' ) );
};
?>
<div class="g4 s123"<?php if ( ! empty( $args['news_feed'] ) ) : ?> data-news-items<?php endif; ?><?php if ( array() === $news_stories ) : ?> hidden<?php endif; ?>>
	<?php
	if ( null === $news_stories ) {
		while ( have_posts() ) {
			the_post();
			$render( get_post() );
		}
	} else {
		foreach ( $news_stories as $story ) {
			$render( $story );
		}
	}
	?>
</div>
