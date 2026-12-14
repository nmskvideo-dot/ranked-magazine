<?php
$share    = ranked_magazine_story_share_links( get_post() );
$networks = array(
	'facebook' => array(
		'label' => 'Facebook',
		'path'  => 'M14 21v-8h2.7l.4-3H14V8.1c0-.9.3-1.5 1.6-1.5H17V4c-.4-.1-1.2-.2-2.3-.2C12.3 3.8 11 5.2 11 7.9V10H8.4v3H11v8z',
	),
	'telegram' => array(
		'label' => 'Telegram',
		'path'  => 'M21.5 4 3.7 10.9c-.9.4-.9.9-.1 1.2l4.6 1.4 10.7-6.7c.5-.3.9-.1.5.2l-8.6 7.8-.3 4.7c.5 0 .8-.2 1-.5l2.2-2.2 4.8 3.5c.9.5 1.4.2 1.6-.8l2.7-14.1c.3-1.1-.4-1.6-1.3-1.4z',
	),
	'whatsapp' => array(
		'label' => 'WhatsApp',
		'path'  => 'M12 2a9.8 9.8 0 0 0-8.5 14.7L2 22l5.4-1.4A10 10 0 1 0 12 2zm0 1.7a8.3 8.3 0 1 1-4.2 15.5l-.3-.2-3.1.8.9-3-.2-.4A8.2 8.2 0 0 1 12 3.7zM9.5 7.5h-.6c-.3 0-.6.2-.8.4-.4.4-.7 1-.7 1.8 0 1.8 1.8 4.2 4.2 5.5 1.6.9 2.8 1.1 3.6.9.5-.1 1.3-.7 1.5-1.2.2-.5.2-.9.1-1-.1-.2-1.9-1-2.2-1.1-.3-.1-.5-.1-.7.2l-.7 1c-.1.1-.3.2-.5.1-1.6-.7-2.7-1.6-3.3-3-.1-.2 0-.4.1-.5l.6-.7c.1-.2.2-.4.1-.6l-.6-1.5c-.1-.3-.2-.3-.5-.3z',
	),
	'x'        => array(
		'label' => 'X',
		'path'  => 'M17.3 3h3.2l-7 8 8.2 10h-6.4l-5-6.6L4.6 21H1.4l7.5-8.6L1 3h6.6l4.5 6zm-1.2 16h1.8L6.6 4.9H4.7z',
	),
	'viber'    => array(
		'label' => 'Viber',
		'path'  => 'M12 2C6 2 3 4.8 3 10.3c0 4 1.5 6.5 4.5 7.6V22l4.2-3.3h.3c6 0 9-2.8 9-8.4C21 4.8 18 2 12 2zm0 1.7c5.1 0 7.3 2 7.3 6.6 0 4.7-2.2 6.7-7.3 6.7h-.9l-1.9 1.5v-2l-.6-.2c-2.7-.8-3.9-2.7-3.9-6 0-4.6 2.2-6.6 7.3-6.6zm-2.3 2.8c-.5-.4-1.2-.1-1.8.5-.6.6-.4 1.4-.1 2.1 1.2 2.6 3.1 4.5 5.8 5.6.6.3 1.4.4 2-.2.5-.5.8-1.1.5-1.6l-1.8-1.3c-.4-.3-.8-.1-1.1.3l-.4.5c-1.2-.5-2.4-1.7-2.9-2.9l.6-.4c.4-.3.5-.8.3-1.2L9.7 6.5zM12 6v1c2.5 0 4 1.5 4 4h1c0-3.1-1.9-5-5-5zm0 2v1c1.3 0 2 .7 2 2h1c0-1.9-1.1-3-3-3z',
	),
);
?>
<div class="magazine-article-share">
	<span class="magazine-article-share-label"><?php esc_html_e( 'Share this article', 'ranked-magazine' ); ?></span>
	<div class="magazine-social-links" role="group" aria-label="<?php esc_attr_e( 'Share this article', 'ranked-magazine' ); ?>">
		<?php foreach ( $networks as $key => $network ) : ?>
			<a href="<?php echo esc_url( $share[ $key ], 'viber' === $key ? array( 'viber' ) : array( 'https' ) ); ?>" aria-label="<?php echo esc_attr( $network['label'] ); ?>"<?php if ( 'viber' !== $key ) : ?> target="_blank" rel="noopener noreferrer"<?php endif; ?>>
				<svg aria-hidden="true" width="18" height="18" viewBox="0 0 24 24" fill="currentColor"><path d="<?php echo esc_attr( $network['path'] ); ?>"></path></svg>
				<span class="magazine-social-link-label"><?php echo esc_html( $network['label'] ); ?></span>
			</a>
		<?php endforeach; ?>
	</div>
	<?php if ( ! empty( $args['discussion_link'] ) && ( comments_open() || get_comments_number() ) ) : ?>
		<a class="magazine-continuous-link magazine-continuous-comments" href="<?php echo esc_url( get_comments_link() ); ?>"><?php echo comments_open() ? esc_html__( 'Read or leave comments', 'ranked-magazine' ) : esc_html__( 'Read comments', 'ranked-magazine' ); ?></a>
	<?php endif; ?>
</div>
