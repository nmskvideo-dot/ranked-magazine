<?php
/**
 * Editorial widgets for the article sidebar.
 */

defined( 'ABSPATH' ) || exit;

const RANKED_MAGAZINE_STORY_WIDGETS_READY = 'ranked_magazine_story_widgets_ready';
const RANKED_MAGAZINE_STORY_WIDGET_MAX    = 10;

function ranked_magazine_story_widget_types() {
	return array(
		'ranked_magazine_story_toc'     => array( 'setting' => 'sidebar_toc', 'name' => __( 'In this article', 'ranked-magazine' ) ),
		'ranked_magazine_story_topics'  => array( 'setting' => 'sidebar_topic', 'name' => __( 'More on this topic', 'ranked-magazine' ), 'default_count' => 3 ),
		'ranked_magazine_story_archive' => array( 'setting' => 'sidebar_archive', 'name' => __( 'From the archive', 'ranked-magazine' ), 'default_count' => 1 ),
	);
}

class Ranked_Magazine_Story_Widget extends WP_Widget {
	private $setting;

	public function __construct( $id, $type ) {
		$this->setting = $type['setting'];
		parent::__construct(
			$id,
			$type['name'],
			array(
				'classname'   => 'sidebar_toc' === $this->setting ? 'magazine-story-toc-widget' : 'magazine-editorial-widget',
				'description' => __( 'A content widget for the Story sidebar.', 'ranked-magazine' ),
			)
		);
	}

	public function widget( $args, $instance ) {
		$appearance = ranked_magazine_appearance();
		if ( ! ranked_magazine_is_article_view() || post_password_required() || ! $appearance[ $this->setting ] ) {
			return;
		}

		ob_start();
		switch ( $this->setting ) {
			case 'sidebar_toc':
				$title = $this->name;
				?>
				<nav class="magazine-story-toc" aria-label="<?php echo esc_attr( $title ); ?>" hidden>
					<?php echo $args['before_title'] . esc_html( $title ) . $args['after_title']; ?>
					<ol></ol>
				</nav>
				<?php
				break;
			case 'sidebar_topic':
				$this->render_topics( $args, $appearance['sidebar_topic_count'] );
				break;
			case 'sidebar_archive':
				$this->render_archive( $args, $appearance['sidebar_archive_count'] );
				break;
		}
		$content = ob_get_clean();
		if ( '' !== trim( $content ) ) {
			echo $args['before_widget'] . $content . $args['after_widget'];
		}
	}

	private function render_topics( $args, $limit ) {
		$post_id    = get_queried_object_id();
		$selected   = array();
		$tags       = wp_get_post_tags( $post_id, array( 'fields' => 'ids' ) );
		$categories = array_diff( wp_get_post_categories( $post_id ), array( (int) get_option( 'default_category' ) ) );
		$filters    = array(
			array( 'tag__in' => is_wp_error( $tags ) ? array() : $tags ),
			array( 'category__in' => $categories ),
			array( 'offset' => 5 ),
			array(),
		);

		$on_topic = false;
		foreach ( $filters as $filter ) {
			if ( $limit === count( $selected ) ) {
				break;
			}
			if ( $filter && ! reset( $filter ) ) {
				continue;
			}

			$matches = get_posts(
				$filter + array(
					'posts_per_page'   => $limit - count( $selected ),
					'post__not_in'     => array_merge( array( $post_id ), array_keys( $selected ) ),
					'post_status'      => 'publish',
					'has_password'     => false,
					'orderby'          => array( 'date' => 'DESC', 'ID' => 'DESC' ),
					'suppress_filters' => false,
				)
			);
			if ( $matches && ( isset( $filter['tag__in'] ) || isset( $filter['category__in'] ) ) ) {
				$on_topic = true;
			}
			foreach ( $matches as $story ) {
				$selected[ $story->ID ] = $story;
			}
		}

		if ( ! $selected ) {
			return;
		}
		$title = $on_topic ? $this->name : __( 'More stories', 'ranked-magazine' );
		echo $args['before_title'] . esc_html( $title ) . $args['after_title'];
		?>
		<ul class="magazine-topic-stories">
			<?php foreach ( $selected as $story ) : ?>
				<li>
					<a href="<?php echo esc_url( get_permalink( $story ) ); ?>">
						<?php echo get_the_post_thumbnail( $story, 'thumbnail', array( 'alt' => '', 'loading' => 'lazy' ) ); ?>
						<span><?php echo esc_html( ranked_magazine_story_title( $story ) ); ?></span>
					</a>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php
	}

	private function render_archive( $args, $limit ) {
		$query = array(
			'posts_per_page'   => max( 8, $limit ),
			'post__not_in'     => array( get_queried_object_id() ),
			'post_status'      => 'publish',
			'has_password'     => false,
			'orderby'          => array( 'date' => 'ASC', 'ID' => 'ASC' ),
			'suppress_filters' => false,
		);
		$older = get_posts(
			array( 'date_query' => array( array( 'before' => current_datetime()->modify( '-30 days' )->format( 'Y-m-d H:i:s' ) ) ) ) + $query
		);
		if ( count( $older ) < $limit ) {
			$older = get_posts( $query );
		}
		if ( ! $older ) {
			return;
		}

		$total = count( $older );
		$start = (int) wp_date( 'z' ) % $total;
		echo $args['before_title'] . esc_html( $this->name ) . $args['after_title'];
		?>
		<?php for ( $index = 0; $index < min( $limit, $total ); ++$index ) : ?>
			<?php
			$story   = $older[ ( $start + $index ) % $total ];
			$excerpt = ranked_magazine_story_excerpt( $story, 18 );
			?>
			<article class="magazine-archive-story">
				<?php if ( has_post_thumbnail( $story ) ) { ranked_magazine_story_image( $story, 's63', 's77', false, '(max-width: 760px) calc(100vw - 32px), (max-width: 860px) calc(100vw - 48px), 320px' ); } ?>
				<h3 class="s97"><a href="<?php echo esc_url( get_permalink( $story ) ); ?>"><?php echo esc_html( ranked_magazine_story_title( $story ) ); ?></a></h3>
				<?php ranked_magazine_story_date( $story ); ?>
				<?php if ( '' !== $excerpt ) : ?><p><?php echo esc_html( $excerpt ); ?></p><?php endif; ?>
			</article>
		<?php endfor; ?>
		<?php
	}
}

function ranked_magazine_register_story_widgets() {
	$initialize = ! get_option( RANKED_MAGAZINE_STORY_WIDGETS_READY ) && ! is_customize_preview();
	foreach ( ranked_magazine_story_widget_types() as $id => $type ) {
		$widget = new Ranked_Magazine_Story_Widget( $id, $type );
		register_widget( $widget );
		if ( ! $initialize ) {
			continue;
		}

		// Widget instances need to exist before the core widget factory registers them.
		$settings = $widget->get_settings();
		foreach ( $settings as $instance ) {
			if ( ! empty( $instance['ranked_magazine_default'] ) ) {
				continue 2;
			}
		}
		$numbers = array_map( 'intval', array_keys( (array) $settings ) );
		$number  = max( array_merge( array( 1 ), $numbers ) ) + 1;
		$settings[ $number ] = array( 'ranked_magazine_default' => true );
		$widget->save_settings( $settings );
	}
}
add_action( 'widgets_init', 'ranked_magazine_register_story_widgets' );

function ranked_magazine_place_story_widgets() {
	if ( get_option( RANKED_MAGAZINE_STORY_WIDGETS_READY ) || is_customize_preview() ) {
		return;
	}

	global $wp_widget_factory;
	$areas   = wp_get_sidebars_widgets();
	$sidebar = 'ranked-magazine-story';
	$current = $areas[ $sidebar ] ?? array();
	$first   = array();

	foreach ( array_keys( ranked_magazine_story_widget_types() ) as $id ) {
		foreach ( $current as $widget_id ) {
			if ( preg_replace( '/-\d+$/', '', $widget_id ) === $id ) {
				$first[] = $widget_id;
				continue 2;
			}
		}

		$widget = $wp_widget_factory->get_widget_object( $id );
		if ( ! $widget ) {
			return;
		}
		foreach ( $widget->get_settings() as $number => $instance ) {
			if ( ! empty( $instance['ranked_magazine_default'] ) ) {
				$first[] = $id . '-' . $number;
				continue 2;
			}
		}
		return;
	}

	$areas[ $sidebar ] = array_values( array_unique( array_merge( $first, $current ) ) );
	if ( isset( $areas['wp_inactive_widgets'] ) ) {
		$areas['wp_inactive_widgets'] = array_values( array_diff( $areas['wp_inactive_widgets'], $first ) );
	}
	wp_set_sidebars_widgets( $areas );
	update_option( RANKED_MAGAZINE_STORY_WIDGETS_READY, true );
}
// Run after WordPress has remapped widget areas on a theme switch.
add_action( 'init', 'ranked_magazine_place_story_widgets', 110 );
