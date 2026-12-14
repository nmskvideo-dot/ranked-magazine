<?php
/**
 * Curated type pairs for the public theme.
 */

defined( 'ABSPATH' ) || exit;

function ranked_magazine_font_pairs() {
	$source_sans = array( 'Source Sans 3', 'ital,wght@0,400..800;1,400..800' );
	return array(
		'playfair-source' => array(
			'script'  => 'uk',
			'heading' => array( 'Playfair Display', 'wght@600..800' ),
			'body'    => $source_sans,
		),
		'lora-source'     => array(
			'script'  => 'uk',
			'heading' => array( 'Lora', 'wght@600..700' ),
			'body'    => $source_sans,
		),
		'noto'            => array(
			'script'  => 'uk',
			'heading' => array( 'Noto Serif', 'wght@600..800' ),
			'body'    => array( 'Noto Sans', 'ital,wght@0,400..800;1,400..800' ),
		),
		'dm'              => array(
			'script'  => 'latin',
			'heading' => array( 'DM Serif Display', '' ),
			'body'    => array( 'DM Sans', 'ital,wght@0,400..800;1,400..800' ),
		),
		'baskerville-work' => array(
			'script'  => 'latin',
			'heading' => array( 'Libre Baskerville', 'wght@600..700' ),
			'body'    => array( 'Work Sans', 'ital,wght@0,400..800;1,400..800' ),
		),
	);
}

function ranked_magazine_font_setting( $selected ) {
	$groups = array(
		'uk'    => __( 'Ukrainian Cyrillic and Latin', 'ranked-magazine' ),
		'latin' => __( 'Latin only', 'ranked-magazine' ),
	);
	$pairs = ranked_magazine_font_pairs();
	?>
	<tr>
		<th scope="row"><label for="ranked-magazine-typography"><?php esc_html_e( 'Font pairing', 'ranked-magazine' ); ?></label></th>
		<td>
			<select id="ranked-magazine-typography" name="ranked_magazine_appearance[typography]" aria-describedby="ranked-magazine-typography-description">
				<option value="system" <?php selected( $selected, 'system' ); ?>><?php esc_html_e( 'Current system font stack', 'ranked-magazine' ); ?></option>
				<?php foreach ( $groups as $script => $group_label ) : ?>
					<optgroup label="<?php echo esc_attr( $group_label ); ?>">
						<?php foreach ( $pairs as $key => $pair ) : ?>
							<?php if ( $script !== $pair['script'] ) { continue; } ?>
							<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $selected, $key ); ?>>
								<?php echo esc_html( $pair['heading'][0] . ' + ' . $pair['body'][0] ); ?>
							</option>
						<?php endforeach; ?>
					</optgroup>
				<?php endforeach; ?>
			</select>
			<p class="description" id="ranked-magazine-typography-description"><?php esc_html_e( 'Each pair lists the heading font first and the body font second. For articles in Ukrainian, choose a pair from the Ukrainian Cyrillic and Latin group.', 'ranked-magazine' ); ?></p>
		</td>
	</tr>
	<?php
}

function ranked_magazine_enqueue_typography() {
	$pairs = ranked_magazine_font_pairs();
	$key   = ranked_magazine_appearance()['typography'];
	if ( ! isset( $pairs[ $key ] ) ) {
		return;
	}

	$pair     = $pairs[ $key ];
	$families = array();
	foreach ( array( 'heading', 'body' ) as $role ) {
		list( $name, $axes ) = $pair[ $role ];
		$families[] = 'family=' . urlencode( $name ) . ( $axes ? ':' . $axes : '' );
	}
	wp_enqueue_style(
		'ranked-magazine-fonts',
		'https://fonts.googleapis.com/css2?' . implode( '&', $families ) . '&display=swap',
		array(),
		null
	);
	wp_add_inline_style(
		'ranked-magazine',
		sprintf(
			':root{--rm-heading-font:"%1$s",Georgia,serif;--rm-body-font:"%2$s",system-ui,sans-serif}',
			$pair['heading'][0],
			$pair['body'][0]
		)
	);
}
add_action( 'wp_enqueue_scripts', 'ranked_magazine_enqueue_typography', 11 );

function ranked_magazine_font_resource_hints( $urls, $relation_type ) {
	if ( 'preconnect' === $relation_type && wp_style_is( 'ranked-magazine-fonts', 'enqueued' ) ) {
		$urls[] = 'https://fonts.googleapis.com';
		$urls[] = array( 'href' => 'https://fonts.gstatic.com', 'crossorigin' => 'anonymous' );
	}
	return $urls;
}
add_filter( 'wp_resource_hints', 'ranked_magazine_font_resource_hints', 10, 2 );
