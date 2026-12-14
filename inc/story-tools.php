<?php
/**
 * Metadata for the article toolbar.
 */

defined( 'ABSPATH' ) || exit;

function ranked_magazine_reading_time( $post ) {
	$text = strip_shortcodes( $post->post_content );
	$text = preg_replace( '~</(?:p|li|h[1-6]|div|figcaption|blockquote)\s*>|<br\b[^>]*>~i', ' ', $text );
	$text = html_entity_decode( wp_strip_all_tags( $text, true ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$text = preg_replace( '~https?://[^\s<>]+~iu', ' ', $text ) ?? $text;

	$words = preg_match_all( "~[\p{L}\p{M}\p{N}]+(?:['’ʼ-][\p{L}\p{M}\p{N}]+)*~u", $text );
	return $words ? (int) ceil( $words / 200 ) : 0;
}

function ranked_magazine_story_share_links( $story ) {
	$url   = wp_get_canonical_url( $story ) ?: get_permalink( $story );
	$title = html_entity_decode( wp_strip_all_tags( ranked_magazine_story_title( $story ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$link  = rawurlencode( $url );
	$text  = rawurlencode( $title );

	return array(
		'url'      => $url,
		'title'    => $title,
		'email'    => 'mailto:?subject=' . $text . '&body=' . $link,
		'facebook' => 'https://www.facebook.com/sharer/sharer.php?u=' . $link,
		'telegram' => 'https://t.me/share/url?url=' . $link . '&text=' . $text,
		'whatsapp' => 'https://wa.me/?text=' . rawurlencode( $title . ' ' . $url ),
		'viber'    => 'viber://forward?text=' . rawurlencode( $url . ' ' . $title ),
		'x'        => 'https://twitter.com/intent/tweet?url=' . $link . '&text=' . $text,
	);
}
