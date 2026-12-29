<?php
$full_url = $args['full_url'] ?? '';
$preview  = $args['preview'] ?? '';
if ( ! $preview || ! $full_url ) {
	return;
}
?>
<figure class="magazine-single-image<?php echo ! empty( $args['wide'] ) ? ' magazine-single-image--wide' : ''; ?>">
	<a class="magazine-image-link" href="<?php echo esc_url( $full_url ); ?>" aria-label="<?php esc_attr_e( 'View featured image at full size', 'ranked-magazine' ); ?>">
		<?php echo $preview; ?>
	</a>
</figure>
