<?php
/**
 * Sidebar placement in the WordPress Customizer.
 */

defined( 'ABSPATH' ) || exit;

function ranked_magazine_sanitize_sidebar_position( $position ) {
	return in_array( $position, array( 'right', 'left', 'hidden' ), true ) ? $position : 'right';
}

function ranked_magazine_sidebar_position() {
	$key = is_page() ? 'ranked_magazine_page_sidebar' : 'ranked_magazine_post_sidebar';
	return ranked_magazine_sanitize_sidebar_position( get_theme_mod( $key, 'right' ) );
}

function ranked_magazine_customize_sidebar_layout( $customizer ) {
	$customizer->add_section(
		'ranked_magazine_sidebar_layout',
		array(
			'title' => __( 'Sidebar layout', 'ranked-magazine' ),
		)
	);

	$controls = array(
		'ranked_magazine_post_sidebar' => __( 'Sidebar on posts', 'ranked-magazine' ),
		'ranked_magazine_page_sidebar' => __( 'Sidebar on pages', 'ranked-magazine' ),
	);
	$positions = array(
		'right'  => __( 'Right', 'ranked-magazine' ),
		'left'   => __( 'Left', 'ranked-magazine' ),
		'hidden' => __( 'Hidden', 'ranked-magazine' ),
	);
	foreach ( $controls as $key => $label ) {
		$customizer->add_setting( $key, array(
			'default'           => 'right',
			'sanitize_callback' => 'ranked_magazine_sanitize_sidebar_position',
		) );
		$customizer->add_control( $key, array(
			'section' => 'ranked_magazine_sidebar_layout',
			'label'   => $label,
			'type'    => 'select',
			'choices' => $positions,
		) );
	}
}
add_action( 'customize_register', 'ranked_magazine_customize_sidebar_layout' );
