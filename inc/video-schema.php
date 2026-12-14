<?php
/**
 * Structured data for videos actually rendered in an article.
 */

defined( 'ABSPATH' ) || exit;

function ranked_magazine_record_article_video( $key, $video ) {
	global $ranked_magazine_rendered_videos;
	$ranked_magazine_rendered_videos[ get_the_ID() ][ $key ] = $video;
}

function ranked_magazine_youtube_oembed_metadata( $video_id ) {
	$cache_key = 'ranked_magazine_youtube_' . $video_id;
	$cached    = get_transient( $cache_key );
	if ( is_array( $cached ) ) {
		return $cached;
	}

	$url = add_query_arg(
		array(
			'url'    => 'https://www.youtube.com/watch?v=' . $video_id,
			'format' => 'json',
		),
		'https://www.youtube.com/oembed'
	);
	$response = wp_safe_remote_get( $url, array( 'timeout' => 2, 'limit_response_size' => 16384 ) );
	$metadata = array();
	if ( 200 === (int) wp_remote_retrieve_response_code( $response ) ) {
		$data = json_decode( wp_remote_retrieve_body( $response ), true );
		if ( is_array( $data ) ) {
			$metadata['title']     = is_string( $data['title'] ?? null ) ? sanitize_text_field( $data['title'] ) : '';
			$metadata['thumbnail'] = is_string( $data['thumbnail_url'] ?? null ) ? esc_url_raw( $data['thumbnail_url'], array( 'https' ) ) : '';
		}
	}

	set_transient( $cache_key, $metadata, $metadata ? WEEK_IN_SECONDS : HOUR_IN_SECONDS );
	return $metadata;
}

function ranked_magazine_youtube_video_schema( $video ) {
	$metadata = ranked_magazine_youtube_oembed_metadata( $video['id'] );
	$schema   = array(
		'@type'    => 'VideoObject',
		'embedUrl' => $video['embed_url'],
	);

	$title = ( $metadata['title'] ?? '' ) ?: $video['title'];
	if ( '' !== $title ) {
		$schema['name'] = $title;
	}
	if ( ! empty( $metadata['thumbnail'] ) ) {
		$schema['thumbnailUrl'] = $metadata['thumbnail'];
	}
	return $schema;
}

function ranked_magazine_file_video_schema( $video, $article_url ) {
	$source        = WP_Http::make_absolute_url( remove_query_arg( '_', $video['source'] ), $article_url );
	$attachment_id = $video['attachment_id'] ?: attachment_url_to_postid( $source );
	$attachment    = $attachment_id && wp_attachment_is( 'video', $attachment_id ) ? get_post( $attachment_id ) : null;
	$file_url      = $attachment ? wp_get_attachment_url( $attachment->ID ) : '';
	$schema        = array(
		'@type'      => 'VideoObject',
		'contentUrl' => $file_url ?: $source,
	);

	$poster = $video['poster'];
	if ( $attachment ) {
		$title  = trim( wp_strip_all_tags( html_entity_decode( get_the_title( $attachment ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) ) );
		$date   = get_post_time( DATE_W3C, false, $attachment );
		$meta   = wp_get_attachment_metadata( $attachment->ID );
		$length = (int) ( $meta['length'] ?? 0 );

		if ( '' !== $title ) {
			$schema['name'] = $title;
		}
		if ( $date ) {
			$schema['uploadDate'] = $date;
		}
		if ( $length > 0 ) {
			$schema['duration'] = sprintf( 'PT%dH%dM%dS', intdiv( $length, 3600 ), intdiv( $length % 3600, 60 ), $length % 60 );
		}
		if ( ! $poster && has_post_thumbnail( $attachment ) ) {
			$poster = get_the_post_thumbnail_url( $attachment, 'full' );
		}
	}
	if ( $poster ) {
		$schema['thumbnailUrl'] = WP_Http::make_absolute_url( $poster, $article_url );
	}
	return $schema;
}

function ranked_magazine_article_video_schema( $post_id, $article_url ) {
	global $ranked_magazine_rendered_videos;
	$objects = array();
	foreach ( $ranked_magazine_rendered_videos[ $post_id ] ?? array() as $video ) {
		$objects[] = isset( $video['embed_url'] )
			? ranked_magazine_youtube_video_schema( $video )
			: ranked_magazine_file_video_schema( $video, $article_url );
	}
	return $objects;
}
