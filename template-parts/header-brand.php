<?php
$appearance = ranked_magazine_appearance();
$compact    = ! empty( $args['compact'] );
$logo_width = $appearance['logo_width'];
$logo_sizes = $compact
	? '(max-width: 400px) 42vw, 168px'
	: sprintf( '(max-width: 760px) min(%1$dpx, calc(100vw - 32px)), min(%1$dpx, 60vw)', $logo_width );
?>
<a class="<?php echo $compact ? 'magazine-brand magazine-compact-brand' : 'logo s5 magazine-brand'; ?>" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"<?php if ( $compact ) : ?> hidden<?php else : ?> style="--rm-logo-width: <?php echo esc_attr( $logo_width ); ?>px"<?php endif; ?>>
	<?php foreach ( array( 'light', 'dark' ) as $mode ) : ?>
		<?php
		$logo_id    = $appearance[ 'logo_' . $mode ];
		$size       = $compact ? 'medium' : 'large';
		$attributes = array( 'class' => $compact ? 'magazine-compact-brand-image' : 'magazine-brand-image', 'alt' => '', 'sizes' => $logo_sizes );
		if ( $compact ) {
			$attributes['loading'] = 'lazy';
		}
		$logo = ranked_magazine_logo_image( $logo_id, $size, $attributes );
		?>
		<span data-brand-mode="<?php echo esc_attr( $mode ); ?>">
			<?php if ( $logo ) : ?>
				<?php echo $logo; ?>
			<?php else : ?>
				<?php bloginfo( 'name' ); ?><span class="s6" aria-hidden="true">.</span>
			<?php endif; ?>
		</span>
	<?php endforeach; ?>
</a>
