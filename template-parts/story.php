<?php
$story    = $args['story'];
$variant  = $args['variant'];
$layouts  = array(
	'top'      => array( 's62', 's65', 's63', 's64' ),
	'compact'  => array( 's67', 's69', 's63', 's68' ),
	'brief'    => array( 'tr magazine-brief-story', 's44', '', '' ),
	'grid'     => array( 's62', 's78', 's63', 's77' ),
	'wide'     => array( 'wide s79', 'wide-t s82', 'wide-ph s80', 's60' ),
	'row'      => array( 'row s89', 's90', 's63', 's77' ),
	'headline' => array( 'magazine-headline', 's97', '', '' ),
	'focus'    => array( 's115', 's119', 'magazine-focus-image', 's60' ),
	'excerpt'  => array( 's62', 's78', 's63', 's77' ),
);
list( $card_class, $title_class, $image_class, $frame_class ) = $layouts[ $variant ];
$body_class = array( 'wide' => 'wide-box s81', 'row' => 's62', 'focus' => 'ovt s118' );
$has_excerpt = in_array( $variant, array( 'wide', 'row', 'excerpt' ), true );
$heading = ! empty( $args['heading'] ) && 'h2' === $args['heading'] ? 'h2' : 'h3';
$grid_sizes = '(max-width: 760px) calc(100vw - 32px), (max-width: 1100px) calc((100vw - 76px) / 2), calc((min(100vw, 1400px) - 132px) / 4)';
$default_sizes = array(
	'top'     => '(max-width: 760px) calc(100vw - 32px), (max-width: 1100px) calc((100vw - 96px) / 3), calc((min(100vw, 1400px) - 80px) / 3.15)',
	'compact' => '(max-width: 760px) 110px, (max-width: 1100px) calc((100vw - 96px) / 3), 120px',
	'grid'    => $grid_sizes,
	'excerpt' => $grid_sizes,
	'row'     => '(max-width: 760px) calc(100vw - 32px), 300px',
	'wide'    => '(max-width: 760px) max(calc(100vw - 32px), 360px), (max-width: 1100px) max(calc(100vw - 48px), 540px), max(calc((min(100vw, 1400px) - 48px) / 2), 600px)',
);
$sizes = $args['sizes'] ?? $default_sizes[ $variant ] ?? '';
?>
<article <?php post_class( $card_class, $story->ID ); ?> data-story-id="<?php echo esc_attr( $story->ID ); ?>">
	<?php if ( $image_class ) { ranked_magazine_story_image( $story, $image_class, $frame_class, false, $sizes ); } ?>
	<?php if ( 'focus' === $variant ) : ?><span class="s116" aria-hidden="true"></span><?php endif; ?>
	<div class="<?php echo esc_attr( $body_class[ $variant ] ?? 's43' ); ?>">
		<<?php echo $heading; ?> class="<?php echo esc_attr( $title_class ); ?>">
			<a class="tl <?php echo 'focus' === $variant ? 's55' : 's45'; ?>" href="<?php echo esc_url( get_permalink( $story ) ); ?>"><?php echo esc_html( ranked_magazine_story_title( $story ) ); ?></a>
		</<?php echo $heading; ?>>
		<?php if ( $has_excerpt ) : ?>
			<?php $excerpt = ranked_magazine_story_excerpt( $story, 22 ); ?>
			<?php if ( '' !== $excerpt ) : ?><p class="s124"><?php echo esc_html( $excerpt ); ?></p><?php endif; ?>
		<?php endif; ?>
		<?php ranked_magazine_story_date( $story, 'focus' === $variant ? 's120' : 's46' ); ?>
	</div>
</article>
