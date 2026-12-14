<?php
$sidebar_id = 'ranked-magazine-story';
$areas      = wp_get_sidebars_widgets();
$widget_ids = $areas[ $sidebar_id ] ?? array();
$widget_types = array_map(
	static function ( $widget_id ) {
		return preg_replace( '/-\d+$/', '', $widget_id );
	},
	$widget_ids
);
$custom_widgets = array_diff( $widget_types, array_keys( ranked_magazine_story_widget_types() ) );
?>
<aside class="magazine-story-sidebar" aria-label="<?php esc_attr_e( 'Story sidebar', 'ranked-magazine' ); ?>">
	<?php if ( is_active_sidebar( $sidebar_id ) ) : ?>
		<?php dynamic_sidebar( $sidebar_id ); ?>
	<?php endif; ?>
	<?php if ( ! $custom_widgets ) : ?>
		<?php
		$recent = get_posts(
			array(
				'numberposts' => 5,
				'exclude'     => array( get_queried_object_id() ),
			)
		);
		?>
		<section class="magazine-story-widget">
			<h2 class="s93"><?php esc_html_e( 'Search', 'ranked-magazine' ); ?></h2>
			<?php get_search_form(); ?>
		</section>
		<?php if ( $recent ) : ?>
			<section class="magazine-story-widget">
				<h2 class="s93"><?php esc_html_e( 'Latest news', 'ranked-magazine' ); ?></h2>
				<ul>
					<?php foreach ( $recent as $story ) : ?>
						<li><a href="<?php echo esc_url( get_permalink( $story ) ); ?>"><?php echo esc_html( ranked_magazine_story_title( $story ) ); ?></a></li>
					<?php endforeach; ?>
				</ul>
			</section>
		<?php endif; ?>
		<section class="magazine-story-widget">
			<h2 class="s93"><?php esc_html_e( 'Categories', 'ranked-magazine' ); ?></h2>
			<ul><?php wp_list_categories( array( 'title_li' => '' ) ); ?></ul>
		</section>
	<?php endif; ?>
</aside>
