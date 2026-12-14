<?php
$story        = get_post();
$protected    = post_password_required( $story );
$reading_time = $protected ? 0 : ranked_magazine_reading_time( $story );
$share        = ranked_magazine_story_share_links( $story );
?>
<div class="magazine-story-meta">
	<div class="magazine-story-byline">
		<?php ranked_magazine_story_date( $story ); ?>
		<?php if ( $reading_time ) : ?>
			<span class="magazine-reading-time">
				<svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><circle cx="12" cy="12" r="9"></circle><path d="M12 7v5l3 2"></path></svg>
				<?php
				/* translators: %s is the estimated reading time in minutes. */
				printf( esc_html( _n( '%s min read', '%s min read', $reading_time, 'ranked-magazine' ) ), esc_html( number_format_i18n( $reading_time ) ) );
				?>
			</span>
		<?php endif; ?>
	</div>
	<div class="magazine-story-tools">
		<details class="magazine-story-share" data-share-url="<?php echo esc_url( $share['url'] ); ?>" data-share-title="<?php echo esc_attr( $share['title'] ); ?>">
			<summary class="magazine-story-control" aria-label="<?php esc_attr_e( 'Share article', 'ranked-magazine' ); ?>" title="<?php esc_attr_e( 'Share article', 'ranked-magazine' ); ?>">
				<svg aria-hidden="true" width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M13 5l7 6-7 6v-4c-4 0-6.5 1.5-9 5v-2c0-5 3.5-7 9-7z"></path></svg>
			</summary>
			<div class="magazine-share-panel">
				<p class="magazine-share-title"><?php esc_html_e( 'Share this article', 'ranked-magazine' ); ?></p>
				<button type="button" data-native-share hidden><?php esc_html_e( 'Share options', 'ranked-magazine' ); ?></button>
				<button type="button" data-copy-link hidden><?php esc_html_e( 'Copy link', 'ranked-magazine' ); ?></button>
				<a href="<?php echo esc_url( $share['email'] ); ?>"><?php esc_html_e( 'Email', 'ranked-magazine' ); ?></a>
				<a href="<?php echo esc_url( $share['telegram'] ); ?>" target="_blank" rel="noopener noreferrer">Telegram</a>
				<a href="<?php echo esc_url( $share['whatsapp'] ); ?>" target="_blank" rel="noopener noreferrer">WhatsApp</a>
				<input type="url" class="magazine-share-url" value="<?php echo esc_url( $share['url'] ); ?>" aria-label="<?php esc_attr_e( 'Article link', 'ranked-magazine' ); ?>" readonly hidden>
				<p class="magazine-share-status" role="status" data-copied="<?php esc_attr_e( 'Link copied.', 'ranked-magazine' ); ?>" data-manual="<?php esc_attr_e( 'Link selected. Copy it from the field above.', 'ranked-magazine' ); ?>"></p>
			</div>
		</details>
		<?php if ( ! $protected ) : ?>
			<div class="magazine-text-size" role="group" aria-label="<?php esc_attr_e( 'Article text size', 'ranked-magazine' ); ?>" hidden>
				<button type="button" class="magazine-story-control" data-font-step="-1" aria-label="<?php esc_attr_e( 'Decrease article text size', 'ranked-magazine' ); ?>" title="<?php esc_attr_e( 'Decrease article text size', 'ranked-magazine' ); ?>">A−</button>
				<button type="button" class="magazine-story-control" data-font-step="1" aria-label="<?php esc_attr_e( 'Increase article text size', 'ranked-magazine' ); ?>" title="<?php esc_attr_e( 'Increase article text size', 'ranked-magazine' ); ?>">A+</button>
				<?php /* translators: %s is the selected text size, such as 125%. */ ?>
				<span class="sr-only" role="status" data-size-message="<?php esc_attr_e( 'Article text size: %s', 'ranked-magazine' ); ?>"></span>
			</div>
		<?php endif; ?>
	</div>
</div>
