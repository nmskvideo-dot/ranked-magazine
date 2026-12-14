<?php
/**
 * Theme setup, editorial controls, and template helpers.
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/inc/appearance.php';
require_once __DIR__ . '/inc/advertising.php';
require_once __DIR__ . '/inc/sidebar-layout.php';
require_once __DIR__ . '/inc/video-schema.php';
require_once __DIR__ . '/inc/story-tools.php';
require_once __DIR__ . '/inc/story-widgets.php';
require_once __DIR__ . '/inc/front-end-assets.php';
require_once __DIR__ . '/inc/github-updates.php';
require_once __DIR__ . '/inc/continuous-reading.php';

const RANKED_MAGAZINE_FEATURED = 'ranked_magazine_featured_post';

function ranked_magazine_setup() {
	load_theme_textdomain( 'ranked-magazine', get_template_directory() . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );
	register_nav_menus(
		array(
			'primary'       => __( 'Primary menu', 'ranked-magazine' ),
			'footer'        => __( 'Footer menu', 'ranked-magazine' ),
			'footer_bottom' => __( 'Bottom footer menu', 'ranked-magazine' ),
		)
	);
}
add_action( 'after_setup_theme', 'ranked_magazine_setup' );

function ranked_magazine_is_article_view() {
	return is_singular( array( 'post', 'page' ) );
}

function ranked_magazine_assets() {
	$version = wp_get_theme()->get( 'Version' );
	$layout_dependencies = array();
	if ( ! ranked_magazine_uses_critical_css() || '' !== ranked_magazine_appearance()['critical_css_code'] ) {
		wp_enqueue_style( 'ranked-magazine-critical', get_theme_file_uri( 'assets/critical.css' ), array(), $version );
		$layout_dependencies[] = 'ranked-magazine-critical';
	}
	wp_enqueue_style( 'ranked-magazine-layout', get_theme_file_uri( 'assets/layout.css' ), $layout_dependencies, $version );
	wp_enqueue_style( 'ranked-magazine', get_stylesheet_uri(), array( 'ranked-magazine-layout' ), $version );
	wp_add_inline_style( 'ranked-magazine', ranked_magazine_accent_styles( ranked_magazine_appearance()['accent'] ) );
	wp_enqueue_script( 'ranked-magazine-appearance', get_theme_file_uri( 'assets/appearance.js' ), array(), $version, true );
	wp_enqueue_script( 'ranked-magazine-menu', get_theme_file_uri( 'assets/menu.js' ), array(), $version, true );
	wp_enqueue_script( 'ranked-magazine-image-fallback', get_theme_file_uri( 'assets/image-fallback.js' ), array(), $version, true );
	wp_add_inline_script(
		'ranked-magazine-image-fallback',
		'window.rankedMagazineImageFallback = ' . wp_json_encode( get_theme_file_uri( 'assets/post-placeholder.svg' ), JSON_HEX_TAG ) . ';',
		'before'
	);
	$continuous_reading = ranked_magazine_continuous_reading();
	if ( $continuous_reading || ( ranked_magazine_is_article_view() && has_post_thumbnail( get_queried_object_id() ) && ! post_password_required( get_queried_object_id() ) ) ) {
		wp_enqueue_script( 'ranked-magazine-story-image', get_theme_file_uri( 'assets/story-image.js' ), array(), $version, true );
	}
	if ( $continuous_reading ) {
		wp_enqueue_script( 'ranked-magazine-file-video', get_theme_file_uri( 'assets/file-video.js' ), array(), $version, true );
		wp_enqueue_script( 'ranked-magazine-continuous-reading', get_theme_file_uri( 'assets/continuous-reading.js' ), array( 'ranked-magazine-story-tools' ), $version, true );
	}
	if ( ranked_magazine_is_article_view() ) {
		wp_enqueue_script( 'ranked-magazine-story-tools', get_theme_file_uri( 'assets/story-tools.js' ), array(), $version, true );
		wp_enqueue_script( 'ranked-magazine-story-video', get_theme_file_uri( 'assets/story-video.js' ), array(), $version, true );
		if ( 'hidden' !== ranked_magazine_sidebar_position() && ranked_magazine_appearance()['sidebar_toc'] ) {
			wp_enqueue_script( 'ranked-magazine-story-toc', get_theme_file_uri( 'assets/story-toc.js' ), array(), $version, true );
		}
	}
	if ( is_singular() && ! $continuous_reading && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'ranked_magazine_assets' );

function ranked_magazine_register_sidebar() {
	register_sidebar(
		array(
			'name'          => __( 'Story sidebar', 'ranked-magazine' ),
			'id'            => 'ranked-magazine-story',
			'description'   => __( 'Widgets shown to the right of individual posts.', 'ranked-magazine' ),
			'before_widget' => '<section id="%1$s" class="magazine-story-widget %2$s">',
			'after_widget'  => '</section>',
			'before_title'  => '<h2 class="s93">',
			'after_title'   => '</h2>',
		)
	);
	for ( $column = 1; $column <= 3; ++$column ) {
		register_sidebar(
			array(
				/* translators: %d is the number of the footer widget column. */
				'name'          => sprintf( __( 'Footer column %d', 'ranked-magazine' ), $column ),
				'id'            => 'ranked-magazine-footer-' . $column,
				'description'   => __( 'Widgets shown in the site footer.', 'ranked-magazine' ),
				'before_widget' => '<section id="%1$s" class="magazine-footer-widget %2$s">',
				'after_widget'  => '</section>',
				'before_title'  => '<h2 class="s131">',
				'after_title'   => '</h2>',
			)
		);
	}
}
add_action( 'widgets_init', 'ranked_magazine_register_sidebar' );

function ranked_magazine_featured_box() {
	if ( current_user_can( 'edit_others_posts' ) ) {
		add_meta_box( 'ranked-magazine-featured', __( 'Featured story', 'ranked-magazine' ), 'ranked_magazine_render_featured_box', 'post', 'side' );
	}
}
add_action( 'add_meta_boxes_post', 'ranked_magazine_featured_box' );

function ranked_magazine_render_featured_box( $post ) {
	$selected = ranked_magazine_featured_selection();
	$is_featured = $selected && $selected->ID === $post->ID;
	$is_locked = $selected && ! $is_featured;
	$edit_link = $is_locked ? get_edit_post_link( $selected->ID ) : '';
	wp_nonce_field( 'ranked_magazine_featured_' . $post->ID, 'ranked_magazine_featured_nonce' );
	?>
	<label>
		<input type="checkbox" name="ranked_magazine_featured" value="1" aria-describedby="ranked-magazine-featured-help" <?php checked( $is_featured ); ?> <?php disabled( $is_locked ); ?>>
		<?php esc_html_e( 'Feature on the homepage', 'ranked-magazine' ); ?>
	</label>
	<p id="ranked-magazine-featured-help" class="description">
		<?php if ( $is_locked ) : ?>
			<?php esc_html_e( 'To feature this story, uncheck the current featured story and save it first.', 'ranked-magazine' ); ?>
		<?php else : ?>
			<?php esc_html_e( 'One story can be featured at a time. It appears here once it is public and published. Without a featured story, the homepage leads with the latest story.', 'ranked-magazine' ); ?>
		<?php endif; ?>
	</p>
	<?php if ( $edit_link ) : ?>
		<p><a href="<?php echo esc_url( $edit_link ); ?>"><?php echo esc_html( ranked_magazine_story_title( $selected ) ); ?></a></p>
	<?php endif; ?>
	<?php
}

function ranked_magazine_save_featured( $post_id ) {
	if (
		wp_is_post_autosave( $post_id ) || wp_is_post_revision( $post_id )
		|| ! current_user_can( 'edit_others_posts' ) || ! current_user_can( 'edit_post', $post_id )
		|| ! isset( $_POST['ranked_magazine_featured_nonce'] )
		|| ! is_string( $_POST['ranked_magazine_featured_nonce'] )
		|| ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['ranked_magazine_featured_nonce'] ) ), 'ranked_magazine_featured_' . $post_id )
	) {
		return;
	}

	if ( isset( $_POST['ranked_magazine_featured'] ) && '1' === $_POST['ranked_magazine_featured'] ) {
		$selected = ranked_magazine_featured_selection();
		if ( ! $selected && ! in_array( get_post_status( $post_id ), array( 'trash', 'auto-draft' ), true ) ) {
			update_option( RANKED_MAGAZINE_FEATURED, $post_id );
		}
	} else {
		ranked_magazine_clear_featured( $post_id );
	}
}
add_action( 'save_post_post', 'ranked_magazine_save_featured' );

function ranked_magazine_clear_featured( $post_id ) {
	if ( (int) get_option( RANKED_MAGAZINE_FEATURED ) === $post_id ) {
		delete_option( RANKED_MAGAZINE_FEATURED );
	}
}
add_action( 'trashed_post', 'ranked_magazine_clear_featured' );
add_action( 'deleted_post', 'ranked_magazine_clear_featured' );

function ranked_magazine_featured_selection() {
	$post_id = (int) get_option( RANKED_MAGAZINE_FEATURED );
	$story   = $post_id ? get_post( $post_id ) : null;
	return $story && 'post' === $story->post_type && ! in_array( $story->post_status, array( 'trash', 'auto-draft' ), true ) ? $story : null;
}

function ranked_magazine_get_featured() {
	$story = ranked_magazine_featured_selection();
	return $story && 'publish' === $story->post_status && '' === $story->post_password ? $story : null;
}

function ranked_magazine_featured_admin_orderby( $orderby, $query ) {
	if ( ! is_admin() || ! $query->is_main_query() || ! function_exists( 'get_current_screen' ) ) {
		return $orderby;
	}

	$screen = get_current_screen();
	if ( ! $screen || 'edit' !== $screen->base || 'post' !== $screen->post_type ) {
		return $orderby;
	}

	$selected = ranked_magazine_featured_selection();
	if ( ! $selected ) {
		return $orderby;
	}

	global $wpdb;
	$featured_first = $wpdb->prepare( "CASE WHEN {$wpdb->posts}.ID = %d THEN 0 ELSE 1 END", $selected->ID );
	return $orderby ? $featured_first . ', ' . $orderby : $featured_first;
}
add_filter( 'posts_orderby', 'ranked_magazine_featured_admin_orderby', 10, 2 );

function ranked_magazine_featured_post_state( $states, $post ) {
	if ( 'post' === $post->post_type && (int) get_option( RANKED_MAGAZINE_FEATURED ) === $post->ID && 'trash' !== $post->post_status ) {
		$states['ranked_magazine_featured'] = __( 'Featured story', 'ranked-magazine' );
	}
	return $states;
}
add_filter( 'display_post_states', 'ranked_magazine_featured_post_state', 10, 2 );

function ranked_magazine_story_title( $story ) {
	return get_the_title( $story ) ?: __( 'Untitled story', 'ranked-magazine' );
}

function ranked_magazine_news_article_schema() {
	if ( ! is_singular( 'post' ) || is_preview() ) {
		return;
	}

	$story = get_queried_object();
	if ( ! $story instanceof WP_Post || 'publish' !== $story->post_status || '' !== $story->post_password ) {
		return;
	}

	$url = wp_get_canonical_url( $story );
	if ( ! $url ) {
		return;
	}

	$schema = array(
		'@context'         => 'https://schema.org',
		'@type'            => 'NewsArticle',
		'headline'         => html_entity_decode( wp_strip_all_tags( ranked_magazine_story_title( $story ) ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ),
		'url'              => $url,
		'mainEntityOfPage' => array(
			'@type' => 'WebPage',
			'@id'   => $url,
		),
	);

	$published = get_post_time( DATE_W3C, false, $story );
	$modified  = get_post_modified_time( DATE_W3C, false, $story );
	if ( $published ) {
		$schema['datePublished'] = $published;
	}
	if ( $modified ) {
		$schema['dateModified'] = $modified;
	}

	$author_name = get_the_author_meta( 'display_name', $story->post_author );
	if ( '' !== $author_name ) {
		$schema['author'] = array(
			'@type' => 'Person',
			'name'  => $author_name,
			'url'   => get_author_posts_url( (int) $story->post_author ),
		);
	}

	$image_id = get_post_thumbnail_id( $story );
	$image    = $image_id ? wp_get_attachment_image_url( $image_id, 'full' ) : false;
	if ( $image ) {
		$schema['image'] = $image;
	}

	$videos = ranked_magazine_article_video_schema( $story->ID, $url );
	if ( $videos ) {
		$schema['video'] = $videos;
	}

	$json = wp_json_encode( $schema, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT );
	if ( false !== $json ) {
		echo '<script type="application/ld+json">' . $json . '</script>' . "\n";
	}
}
// Output after the content filters have found the videos used in this article.
add_action( 'wp_footer', 'ranked_magazine_news_article_schema', 5 );

function ranked_magazine_youtube_previews( $content ) {
	if ( ! ranked_magazine_is_article_view() || ! in_the_loop() || ! is_main_query() || ! class_exists( 'WP_HTML_Tag_Processor' ) ) {
		return $content;
	}

	// Skip comments and raw-text elements before matching actual iframe markup.
	$pattern = <<<'REGEX'
~<!--.*?-->(*SKIP)(*F)|<(script|style|textarea)\b[^>]*>.*?</\1\s*>(*SKIP)(*F)|<iframe\b(?:"[^"]*"|'[^']*'|[^"'<>])*+>.*?</iframe\s*>~is
REGEX;

	$updated_content = preg_replace_callback(
		$pattern,
		static function ( $matches ) {
			$iframe = new WP_HTML_Tag_Processor( $matches[0] );
			if ( ! $iframe->next_tag( 'IFRAME' ) ) {
				return $matches[0];
			}

			$source = $iframe->get_attribute( 'src' );
			if ( ! is_string( $source ) ) {
				return $matches[0];
			}

			$url  = wp_parse_url( $source );
			$host = strtolower( $url['host'] ?? '' );
			if (
				! in_array( $host, array( 'www.youtube.com', 'youtube.com', 'www.youtube-nocookie.com', 'youtube-nocookie.com' ), true )
				|| ! preg_match( '~^/embed/([A-Za-z0-9_-]{11})/?$~D', $url['path'] ?? '', $video )
			) {
				return $matches[0];
			}

			$embed_base = 'https://' . $host . '/embed/' . $video[1];
			$embed_url  = add_query_arg( 'autoplay', '1', $embed_base . ( isset( $url['query'] ) ? '?' . $url['query'] : '' ) );
			$watch_url = add_query_arg( 'v', $video[1], 'https://www.youtube.com/watch' );
			$start     = wp_parse_args( $url['query'] ?? '' )['start'] ?? '';
			if ( is_string( $start ) && ctype_digit( $start ) ) {
				$watch_url = add_query_arg( 't', $start, $watch_url );
			}

			$thumbnail    = 'https://i.ytimg.com/vi/' . $video[1] . '/hqdefault.jpg';
			$hd_thumbnail = 'https://i.ytimg.com/vi/' . $video[1] . '/maxresdefault.jpg';
			$title        = $iframe->get_attribute( 'title' );
			$title        = is_string( $title ) ? trim( $title ) : '';
			$label        = $title ? sprintf( __( 'Play video: %s', 'ranked-magazine' ), $title ) : __( 'Play YouTube video', 'ranked-magazine' );

			ranked_magazine_record_article_video(
				'youtube:' . $video[1],
				array(
					'id'        => $video[1],
					'embed_url' => $embed_base,
					'title'     => sanitize_text_field( $title ),
				)
			);

			return sprintf(
				'<a class="magazine-youtube magazine-youtube-preview" href="%1$s" data-player-src="%2$s" data-player-title="%3$s" aria-label="%4$s"><img src="%5$s" data-hd-src="%6$s" alt="" width="480" height="360" loading="lazy" decoding="async"><span class="magazine-youtube-play" aria-hidden="true"></span>%7$s</a>',
				esc_url( $watch_url ),
				esc_url( $embed_url ),
				esc_attr( $title ?: __( 'YouTube video', 'ranked-magazine' ) ),
				esc_attr( $label ),
				esc_url( $thumbnail ),
				esc_url( $hd_thumbnail ),
				$title ? '<span class="magazine-youtube-title" aria-hidden="true">' . esc_html( $title ) . '</span>' : ''
			);
		},
		$content
	);

	return $updated_content ?? $content;
}
add_filter( 'the_content', 'ranked_magazine_youtube_previews', 99 );

function ranked_magazine_can_format_file_video() {
	return ranked_magazine_is_article_view() && in_the_loop() && is_main_query() && class_exists( 'WP_HTML_Tag_Processor' );
}

function ranked_magazine_is_file_video_source( $source ) {
	if ( ! is_string( $source ) || ! esc_url( $source, array( 'http', 'https' ) ) ) {
		return false;
	}
	$file_type = wp_check_filetype( wp_parse_url( $source, PHP_URL_PATH ) ?: '' );
	return 0 === strpos( $file_type['type'] ?: '', 'video/' );
}

function ranked_magazine_video_shortcode( $attributes, $content = '' ) {
	if ( ! ranked_magazine_can_format_file_video() ) {
		return wp_video_shortcode( $attributes, $content );
	}

	$sources = (array) $attributes;
	$source  = $sources['src'] ?? '';
	if ( ! $source ) {
		foreach ( wp_get_video_extensions() as $extension ) {
			if ( ! empty( $sources[ $extension ] ) ) {
				$source = $sources[ $extension ];
				break;
			}
		}
	}
	if ( ! $source ) {
		$attachments = get_attached_media( 'video', get_the_ID() );
		$attachment  = reset( $attachments );
		$source      = $attachment ? wp_get_attachment_url( $attachment->ID ) : '';
	}
	if ( ! ranked_magazine_is_file_video_source( $source ) ) {
		return wp_video_shortcode( $attributes, $content );
	}

	// Keep core's sources and captions but use the native player for this call only.
	$native = static function () {
		return 'native';
	};
	add_filter( 'wp_video_shortcode_library', $native, PHP_INT_MAX );
	try {
		return wp_video_shortcode( $attributes, $content );
	} finally {
		remove_filter( 'wp_video_shortcode_library', $native, PHP_INT_MAX );
	}
}

function ranked_magazine_register_video_shortcode() {
	global $shortcode_tags;
	if ( 'wp_video_shortcode' === ( $shortcode_tags['video'] ?? '' ) ) {
		add_shortcode( 'video', 'ranked_magazine_video_shortcode' );
	}
}
add_action( 'init', 'ranked_magazine_register_video_shortcode' );

function ranked_magazine_file_video_preview( $html, $attachment_id = 0, $alignment = '' ) {
	if ( ! ranked_magazine_can_format_file_video() ) {
		return $html;
	}

	if ( ! preg_match( '~<video\b(?:"[^"]*"|\x27[^\x27]*\x27|[^"\x27<>])*+>.*?</video\s*>~is', $html, $video_markup ) ) {
		return $html;
	}

	$video = new WP_HTML_Tag_Processor( $video_markup[0] );
	if ( ! $video->next_tag( 'VIDEO' ) ) {
		return $html;
	}

	$source = $video->get_attribute( 'src' );
	$poster = $video->get_attribute( 'poster' );
	$width  = (int) $video->get_attribute( 'width' );
	$height = (int) $video->get_attribute( 'height' );
	$left   = 'left' === $alignment || $video->has_class( 'alignleft' );

	$video->remove_class( 'wp-video-shortcode' );
	$video->remove_attribute( 'autoplay' );
	$video->remove_attribute( 'width' );
	$video->remove_attribute( 'height' );
	$video->set_attribute( 'preload', 'none' );
	$video->set_attribute( 'controls', true );
	$video->set_attribute( 'playsinline', true );

	if ( ! $source && $video->next_tag( 'SOURCE' ) ) {
		$source = $video->get_attribute( 'src' );
	}

	if ( ! ranked_magazine_is_file_video_source( $source ) ) {
		return $html;
	}

	if ( $attachment_id && ( ! $width || ! $height ) ) {
		$metadata = wp_get_attachment_metadata( $attachment_id );
		$width    = (int) ( $metadata['width'] ?? 0 );
		$height   = (int) ( $metadata['height'] ?? 0 );
	}

	$poster = is_string( $poster ) ? esc_url( $poster ) : '';
	ranked_magazine_record_article_video(
		'file:' . remove_query_arg( '_', $source ),
		array(
			'source'        => $source,
			'poster'        => $poster ? html_entity_decode( $poster, ENT_QUOTES, 'UTF-8' ) : '',
			'attachment_id' => (int) $attachment_id,
		)
	);

	preg_match( '~<figcaption\b[^>]*>.*?</figcaption\s*>~is', $html, $caption );
	wp_enqueue_script(
		'ranked-magazine-file-video',
		get_theme_file_uri( 'assets/file-video.js' ),
		array(),
		wp_get_theme()->get( 'Version' ),
		true
	);

	ob_start();
	get_template_part(
		'template-parts/file-video',
		null,
		array(
			'source'   => $source,
			'poster'   => $poster,
			'portrait' => $width > 0 && $width < $height,
			'left'     => $left,
			'video'    => $video->get_updated_html(),
			'caption'  => $caption[0] ?? '',
		)
	);
	return ob_get_clean();
}
add_filter( 'wp_video_shortcode', 'ranked_magazine_file_video_preview' );

function ranked_magazine_file_video_block( $html, $block ) {
	return ranked_magazine_file_video_preview( $html, $block['attrs']['id'] ?? 0, $block['attrs']['align'] ?? '' );
}
add_filter( 'render_block_core/video', 'ranked_magazine_file_video_block', 10, 2 );

function ranked_magazine_story_excerpt( $story, $words ) {
	return wp_trim_words( wp_strip_all_tags( get_the_excerpt( $story ) ), $words );
}

function ranked_magazine_story_date( $story, $class = 's66' ) {
	?>
	<time class="<?php echo esc_attr( $class ); ?>" datetime="<?php echo esc_attr( get_the_date( DATE_W3C, $story ) ); ?>">
		<?php echo esc_html( get_the_date( '', $story ) ); ?>
	</time>
	<?php
}

function ranked_magazine_lead_image_sizes( $story ) {
	$metadata = wp_get_attachment_metadata( get_post_thumbnail_id( $story ) );
	$width    = (int) ( $metadata['width'] ?? 0 );
	$height   = (int) ( $metadata['height'] ?? 0 );
	$ratio    = $width && $height ? $width / $height : 1.5;

	// The tall lead image needs enough pixels for object-fit: cover.
	return sprintf(
		'(max-width: 760px) max(calc(100vw - 32px), %1$dpx), (max-width: 1100px) max(calc(100vw - 48px), %2$dpx), max(calc((min(100vw, 1400px) - 48px) * 0.584), %3$dpx)',
		(int) ceil( 260 * $ratio ),
		(int) ceil( 420 * $ratio ),
		(int) ceil( 580 * $ratio )
	);
}

function ranked_magazine_story_image( $story, $wrapper, $frame, $lead = false, $sizes = '' ) {
	$attributes = array( 'class' => 'ph-img' );
	if ( $sizes ) {
		$attributes['sizes'] = $sizes;
	}
	if ( $lead ) {
		$attributes['fetchpriority'] = 'high';
		$attributes['loading']       = 'eager';
		$attributes['sizes']         = ranked_magazine_lead_image_sizes( $story );
	}
	?>
	<a class="<?php echo esc_attr( $wrapper ); ?>" href="<?php echo esc_url( get_permalink( $story ) ); ?>" tabindex="-1" aria-hidden="true">
		<div class="ph <?php echo esc_attr( $frame ); ?>">
			<?php if ( has_post_thumbnail( $story ) ) : ?>
				<?php echo get_the_post_thumbnail( $story, $lead ? 'large' : 'medium_large', $attributes ); ?>
			<?php else : ?>
				<img class="ph-img" src="<?php echo esc_url( get_theme_file_uri( 'assets/post-placeholder.svg' ) ); ?>" alt="" width="1200" height="800"<?php if ( ! $lead ) : ?> loading="lazy"<?php endif; ?>>
			<?php endif; ?>
		</div>
	</a>
	<?php
}

function ranked_magazine_heading( $label ) {
	?>
	<div class="s70">
		<span class="s71" aria-hidden="true"></span>
		<h2 class="sh s72"><?php echo esc_html( $label ); ?></h2>
		<span class="s73" aria-hidden="true"></span>
	</div>
	<?php
}

function ranked_magazine_menu( $location, $class ) {
	if ( has_nav_menu( $location ) ) {
		wp_nav_menu(
			array(
				'theme_location' => $location,
				'container'      => false,
				'menu_class'     => $class,
				'menu_id'        => '',
				'depth'          => 0,
				'fallback_cb'    => false,
			)
		);
		return;
	}
	?>
	<ul class="<?php echo esc_attr( $class ); ?>">
		<?php if ( 'primary' === $location ) : ?>
			<li<?php echo is_front_page() ? ' class="current-menu-item"' : ''; ?>>
				<a href="<?php echo esc_url( home_url( '/' ) ); ?>"<?php echo is_front_page() ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'Home', 'ranked-magazine' ); ?></a>
			</li>
		<?php endif; ?>
		<?php foreach ( get_categories( array( 'number' => 'primary' === $location ? 6 : 8 ) ) as $category ) : ?>
			<li<?php echo is_category( $category->term_id ) ? ' class="current-menu-item"' : ''; ?>>
				<a href="<?php echo esc_url( get_category_link( $category ) ); ?>"><?php echo esc_html( $category->name ); ?></a>
			</li>
		<?php endforeach; ?>
	</ul>
	<?php
}
