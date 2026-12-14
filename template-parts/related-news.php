<?php
$current_id = get_the_ID();
$related    = array();

if ( is_singular( 'post' ) ) {
	foreach ( array( get_next_post(), get_previous_post() ) as $neighbor ) {
		if ( $neighbor instanceof WP_Post && $current_id !== $neighbor->ID && 'publish' === $neighbor->post_status && '' === $neighbor->post_password ) {
			$related[ $neighbor->ID ] = $neighbor;
		}
	}
}

$latest = get_posts(
	array(
		'post_type'        => 'post',
		'post_status'      => 'publish',
		'has_password'     => false,
		'posts_per_page'   => 3 - count( $related ),
		'post__not_in'     => array_merge( array( $current_id ), array_keys( $related ) ),
		'orderby'          => array( 'date' => 'DESC', 'ID' => 'DESC' ),
		'suppress_filters' => false,
	)
);
foreach ( $latest as $story ) {
	$related[ $story->ID ] = $story;
}

if ( ! $related ) {
	return;
}
$desktop_spacing = 'hidden' === ranked_magazine_sidebar_position() ? 92 : 440;
$related_sizes = sprintf( '(max-width: 600px) calc(100vw - 32px), (max-width: 760px) calc((100vw - 76px) / 3), (max-width: 860px) calc((100vw - 92px) / 3), calc((min(100vw, 1400px) - %dpx) / 3)', $desktop_spacing );
?>
<section class="magazine-related-news" data-homepage-photos="<?php echo esc_attr( ranked_magazine_appearance()['homepage_photos'] ); ?>">
	<?php ranked_magazine_heading( __( 'Related news', 'ranked-magazine' ) ); ?>
	<div class="magazine-related-grid">
		<?php foreach ( $related as $story ) : ?>
			<?php get_template_part( 'template-parts/story', null, array( 'story' => $story, 'variant' => 'grid', 'sizes' => $related_sizes ) ); ?>
		<?php endforeach; ?>
	</div>
</section>
