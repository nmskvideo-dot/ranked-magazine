<?php
/**
 * Links between articles for continuous reading.
 */

defined( 'ABSPATH' ) || exit;

function ranked_magazine_continuous_for_post( $story ) {
	return $story instanceof WP_Post && 'post' === $story->post_type && 'publish' === $story->post_status
		&& '' === $story->post_password && ranked_magazine_appearance()['continuous_reading'];
}

function ranked_magazine_continuous_view() {
	return is_singular( 'post' ) && ! is_preview() && ranked_magazine_continuous_for_post( get_queried_object() );
}

function ranked_magazine_discussion_view() {
	return '1' === get_query_var( 'rm-discussion' ) || (int) get_query_var( 'cpage' ) > 0 || isset( $_GET['replytocom'] );
}

function ranked_magazine_continuous_reading() {
	return ranked_magazine_continuous_view() && ! ranked_magazine_discussion_view();
}

add_filter(
	'query_vars',
	static function ( $vars ) {
		$vars[] = 'rm-discussion';
		return $vars;
	}
);

function ranked_magazine_discussion_link( $url, $story ) {
	return ranked_magazine_continuous_for_post( get_post( $story ) ) ? add_query_arg( 'rm-discussion', '1', $url ) : $url;
}
add_filter( 'get_comments_link', 'ranked_magazine_discussion_link', 10, 2 );

function ranked_magazine_comment_discussion_link( $url, $comment ) {
	return ranked_magazine_discussion_link( $url, $comment->comment_post_ID );
}
add_filter( 'get_comment_link', 'ranked_magazine_comment_discussion_link', 10, 2 );
add_filter( 'comment_post_redirect', 'ranked_magazine_comment_discussion_link', 10, 2 );

function ranked_magazine_next_reading_story( WP_Post $story ) {
	global $wpdb;

	// Sort by date and ID so articles with the same publication time are still visited exactly once.
	$query = new WP_Query();
	$before_story = static function ( $where, $candidate ) use ( $query, $story, $wpdb ) {
		if ( $candidate !== $query ) {
			return $where;
		}

		return $where . $wpdb->prepare(
			" AND ({$wpdb->posts}.post_date < %s OR ({$wpdb->posts}.post_date = %s AND {$wpdb->posts}.ID < %d))",
			$story->post_date,
			$story->post_date,
			$story->ID
		);
	};

	add_filter( 'posts_where', $before_story, 10, 2 );
	try {
		$stories = $query->query(
			array(
				'post_type'           => 'post',
				'post_status'         => 'publish',
				'has_password'        => false,
				'posts_per_page'      => 1,
				'orderby'             => array( 'date' => 'DESC', 'ID' => 'DESC' ),
				'ignore_sticky_posts' => true,
				'no_found_rows'       => true,
			)
		);
	} finally {
		remove_filter( 'posts_where', $before_story, 10 );
	}

	return $stories[0] ?? null;
}
