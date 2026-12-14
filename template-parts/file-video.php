<?php
$classes = array( 'magazine-file-video' );
if ( $args['portrait'] ) {
	$classes[] = 'is-portrait';
}
if ( $args['left'] ) {
	$classes[] = 'is-left';
}
?>
<figure class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>">
	<a class="magazine-file-video-preview" href="<?php echo esc_url( $args['source'] ); ?>" aria-label="<?php esc_attr_e( 'Play video', 'ranked-magazine' ); ?>">
		<?php if ( $args['poster'] ) : ?>
			<img class="magazine-file-video-poster" src="<?php echo esc_url( $args['poster'] ); ?>" alt="" loading="lazy" decoding="async">
		<?php else : ?>
			<video class="magazine-file-video-poster" muted playsinline preload="none" aria-hidden="true" tabindex="-1"></video>
		<?php endif; ?>
		<span class="magazine-file-video-play" aria-hidden="true"></span>
	</a>
	<?php echo $args['caption']; ?>
	<template><?php echo $args['video']; ?></template>
	<dialog class="magazine-lightbox magazine-file-video-dialog" aria-label="<?php esc_attr_e( 'Video player', 'ranked-magazine' ); ?>">
		<button type="button" class="magazine-lightbox-close" aria-label="<?php esc_attr_e( 'Close video', 'ranked-magazine' ); ?>" autofocus>×</button>
	</dialog>
</figure>
