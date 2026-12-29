<?php
/**
 * Optional ad placements on published articles.
 */

defined( 'ABSPATH' ) || exit;

const RANKED_MAGAZINE_ADVERTISING = 'ranked_magazine_advertising';

function ranked_magazine_can_edit_snippets() {
	return current_user_can( 'manage_options' ) && current_user_can( 'unfiltered_html' );
}

function ranked_magazine_ad_settings( $input ) {
	$settings = array();
	foreach ( array( 'below_title', 'within_content', 'below_content' ) as $placement ) {
		$code = $input[ $placement ]['code'] ?? '';
		$days = filter_var( $input[ $placement ]['days'] ?? 0, FILTER_VALIDATE_INT, array(
			'options' => array( 'min_range' => 0, 'max_range' => intdiv( PHP_INT_MAX, DAY_IN_SECONDS ) ),
		) );
		$settings[ $placement ] = array(
			'code' => is_string( $code ) ? trim( $code ) : '',
			'days' => $days ?: 0,
		);
	}
	$paragraph = filter_var( $input['within_content']['paragraph'] ?? 3, FILTER_VALIDATE_INT, array( 'options' => array( 'min_range' => 1 ) ) );
	$settings['within_content']['paragraph'] = $paragraph ?: 3;
	return $settings;
}

function ranked_magazine_save_ads( $input ) {
	if ( ! ranked_magazine_can_edit_snippets() ) {
		return get_option( RANKED_MAGAZINE_ADVERTISING, array() );
	}
	return ranked_magazine_ad_settings( is_array( $input ) ? $input : array() );
}

function ranked_magazine_register_ads() {
	register_setting(
		RANKED_MAGAZINE_ADVERTISING,
		RANKED_MAGAZINE_ADVERTISING,
		array( 'type' => 'array', 'sanitize_callback' => 'ranked_magazine_save_ads' )
	);
}
add_action( 'admin_init', 'ranked_magazine_register_ads' );

function ranked_magazine_ads_form() {
	$settings = ranked_magazine_ad_settings( get_option( RANKED_MAGAZINE_ADVERTISING, array() ) );
	$labels = array(
		'below_title'   => __( 'Below the post title', 'ranked-magazine' ),
		'within_content' => __( 'Inside the post content', 'ranked-magazine' ),
		'below_content' => __( 'Below the post content', 'ranked-magazine' ),
	);
	?>
	<p><?php esc_html_e( 'Add ad code from a provider you trust. Leave a code field empty to hide that placement.', 'ranked-magazine' ); ?></p>
	<form action="options.php" method="post">
		<?php settings_fields( RANKED_MAGAZINE_ADVERTISING ); ?>
		<?php foreach ( $labels as $placement => $label ) : ?>
			<?php $id = 'ranked-magazine-ad-' . $placement; ?>
			<h2><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $label ); ?></label></h2>
			<textarea class="large-text code" id="<?php echo esc_attr( $id ); ?>" name="ranked_magazine_advertising[<?php echo esc_attr( $placement ); ?>][code]" rows="7" spellcheck="false"><?php echo esc_textarea( $settings[ $placement ]['code'] ); ?></textarea>
			<?php if ( 'within_content' === $placement ) : ?>
				<p>
					<label for="<?php echo esc_attr( $id . '-paragraph' ); ?>"><?php esc_html_e( 'Show after paragraph', 'ranked-magazine' ); ?></label>
					<input type="number" class="small-text" id="<?php echo esc_attr( $id . '-paragraph' ); ?>" name="ranked_magazine_advertising[within_content][paragraph]" min="1" step="1" value="<?php echo esc_attr( $settings[ $placement ]['paragraph'] ); ?>" aria-describedby="<?php echo esc_attr( $id . '-paragraph-help' ); ?>">
				</p>
				<p class="description" id="<?php echo esc_attr( $id . '-paragraph-help' ); ?>"><?php esc_html_e( 'The ad is skipped if the post has fewer paragraphs.', 'ranked-magazine' ); ?></p>
			<?php endif; ?>
			<p>
				<label for="<?php echo esc_attr( $id . '-days' ); ?>"><?php esc_html_e( 'Days after publication', 'ranked-magazine' ); ?></label>
				<input type="number" class="small-text" id="<?php echo esc_attr( $id . '-days' ); ?>" name="ranked_magazine_advertising[<?php echo esc_attr( $placement ); ?>][days]" min="0" step="1" value="<?php echo esc_attr( $settings[ $placement ]['days'] ); ?>" aria-describedby="<?php echo esc_attr( $id . '-help' ); ?>">
			</p>
			<p class="description" id="<?php echo esc_attr( $id . '-help' ); ?>"><?php esc_html_e( 'Enter 0 to show the ad as soon as the post is published.', 'ranked-magazine' ); ?></p>
		<?php endforeach; ?>
		<?php submit_button(); ?>
	</form>
	<?php
}

function ranked_magazine_visible_ad( $placement ) {
	$post = get_post();
	if ( ! is_singular( 'post' ) || is_preview() || ! $post || 'publish' !== $post->post_status || '' !== $post->post_password ) {
		return null;
	}

	$ads = ranked_magazine_ad_settings( get_option( RANKED_MAGAZINE_ADVERTISING, array() ) );
	$ad  = $ads[ $placement ];
	if ( '' === $ad['code'] ) {
		return null;
	}

	$published = get_post_timestamp( $post );
	if ( false === $published || time() - $published < $ad['days'] * DAY_IN_SECONDS ) {
		return null;
	}

	return $ad;
}

function ranked_magazine_ad_markup( $ad ) {
	// Ad markup is saved only by users with the unfiltered_html capability.
	return '<div class="magazine-article-ad">' . $ad['code'] . '</div>';
}

function ranked_magazine_article_ad( $placement ) {
	$ad = ranked_magazine_visible_ad( $placement );
	if ( $ad ) {
		echo ranked_magazine_ad_markup( $ad );
	}
}

if ( class_exists( 'WP_HTML_Tag_Processor' ) ) {
	class Ranked_Magazine_Ad_Paragraphs extends WP_HTML_Tag_Processor {
		public function end_of_paragraph( $number ) {
			$excluded = array( 'BLOCKQUOTE', 'FIGURE', 'TABLE', 'OL', 'UL', 'FORM', 'ASIDE', 'TEMPLATE' );
			$open = array();
			while ( $this->next_tag( array( 'tag_closers' => 'visit' ) ) ) {
				$tag = $this->get_tag();
				$closing = $this->is_tag_closer();
				if ( in_array( $tag, $excluded, true ) ) {
					$open[ $tag ] = max( 0, ( $open[ $tag ] ?? 0 ) + ( $closing ? -1 : 1 ) );
				} elseif ( 'P' === $tag && $closing && ! array_filter( $open ) && 0 === --$number ) {
					if ( $this->set_bookmark( 'paragraph_end' ) ) {
						$span = $this->bookmarks['paragraph_end'];
						return $span->start + $span->length;
					}
					break;
				}
			}
			return null;
		}
	}
}

function ranked_magazine_the_article_content( $image_id = 0, $full_url = '' ) {
	$ad = ranked_magazine_visible_ad( 'within_content' );
	$insert_ad         = $ad && class_exists( 'Ranked_Magazine_Ad_Paragraphs' );
	$normalize_content = ranked_magazine_supports_featured_image_layout() && ! post_password_required() && class_exists( 'Ranked_Magazine_Article_Headings' );
	if ( ! $insert_ad && ! $normalize_content ) {
		the_content();
		return;
	}

	ob_start();
	the_content();
	$content = ob_get_clean();
	if ( $normalize_content && is_singular( 'post' ) && false !== stripos( $content, '<h1' ) ) {
		$headings = new Ranked_Magazine_Article_Headings( $content );
		$content  = $headings->normalize( $content, ranked_magazine_story_title( get_post() ) );
	}
	if ( $normalize_content && false !== stripos( $content, '<img' ) ) {
		if ( $image_id && $full_url ) {
			$images  = new Ranked_Magazine_Article_Images( $content );
			$content = $images->without_featured_image( $content, $image_id, $full_url );
		}
		$images  = new Ranked_Magazine_Article_Images( $content );
		$content = $images->link_to_image_files();
	}
	if ( $insert_ad ) {
		$paragraphs = new Ranked_Magazine_Ad_Paragraphs( $content );
		$offset     = $paragraphs->end_of_paragraph( $ad['paragraph'] );
		if ( null !== $offset ) {
			$content = substr_replace( $content, ranked_magazine_ad_markup( $ad ), $offset, 0 );
		}
	}
	echo $content;
}
