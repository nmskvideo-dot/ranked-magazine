<?php
$image_id = get_post_thumbnail_id();
$full_url = wp_get_attachment_image_url( $image_id, 'full' );
$preview  = wp_get_attachment_image(
	$image_id,
	'medium',
	false,
	array( 'sizes' => '(max-width: 600px) calc(100vw - 32px), (max-width: 860px) 42vw, 320px' )
);
if ( ! $preview || ! $full_url ) {
	return;
}
?>
<figure class="magazine-single-image">
	<a class="magazine-image-link" href="<?php echo esc_url( $full_url ); ?>" aria-label="<?php esc_attr_e( 'View featured image at full size', 'ranked-magazine' ); ?>">
		<?php echo $preview; ?>
	</a>
</figure>
<dialog class="magazine-lightbox" aria-label="<?php esc_attr_e( 'Featured image', 'ranked-magazine' ); ?>">
	<button type="button" class="magazine-lightbox-close" aria-label="<?php esc_attr_e( 'Close image', 'ranked-magazine' ); ?>" autofocus>×</button>
	<img alt="">
</dialog>
