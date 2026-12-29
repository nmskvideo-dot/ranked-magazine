<?php
/**
 * Appearance settings shared by the admin and the public theme.
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/typography.php';

const RANKED_MAGAZINE_APPEARANCE = 'ranked_magazine_appearance';
const RANKED_MAGAZINE_LOGO_WIDTH = 400;
const RANKED_MAGAZINE_LOGO_MAX_WIDTH = 1400;
const RANKED_MAGAZINE_READING_LIMITS = array( 20, 40, 60, 80, 100 );

function ranked_magazine_sanitize_appearance( $input ) {
	$input  = is_array( $input ) ? $input : array();
	$accent = isset( $input['accent'] ) && is_string( $input['accent'] ) ? sanitize_hex_color( $input['accent'] ) : '';
	if ( $accent && 4 === strlen( $accent ) ) {
		$accent = '#' . $accent[1] . $accent[1] . $accent[2] . $accent[2] . $accent[3] . $accent[3];
	}
	$reading_limit = filter_var( $input['continuous_reading_limit'] ?? 20, FILTER_VALIDATE_INT );

	$appearance = array(
		'accent'               => $accent ?: '#ea580c',
		'mode'                 => 'dark' === ( $input['mode'] ?? 'light' ) ? 'dark' : 'light',
		'homepage_photos'      => 'grayscale' === ( $input['homepage_photos'] ?? 'color' ) ? 'grayscale' : 'color',
		'homepage_title_clamp' => in_array( $input['homepage_title_clamp'] ?? true, array( true, 1, '1' ), true ),
		'critical_css'         => in_array( $input['critical_css'] ?? false, array( true, 1, '1' ), true ),
		'critical_css_code'    => ranked_magazine_valid_critical_css( $input['critical_css_code'] ?? '' ) ? trim( $input['critical_css_code'] ?? '' ) : '',
		'scroll_top'           => in_array( $input['scroll_top'] ?? true, array( true, 1, '1' ), true ),
		'continuous_reading'   => in_array( $input['continuous_reading'] ?? false, array( true, 1, '1' ), true ),
		'continuous_reading_limit' => in_array( $reading_limit, RANKED_MAGAZINE_READING_LIMITS, true ) ? $reading_limit : 20,
		'full_width_featured_image' => in_array( $input['full_width_featured_image'] ?? false, array( true, 1, '1' ), true ),
		'linked_image_lightbox' => in_array( $input['linked_image_lightbox'] ?? false, array( true, 1, '1' ), true ),
	);
	$typography               = $input['typography'] ?? '';
	$appearance['typography'] = is_string( $typography ) && isset( ranked_magazine_font_pairs()[ $typography ] ) ? $typography : 'system';
	$logo_width = filter_var( $input['logo_width'] ?? null, FILTER_VALIDATE_INT, array(
		'options' => array( 'min_range' => 1, 'max_range' => RANKED_MAGAZINE_LOGO_MAX_WIDTH ),
	) );
	$appearance['logo_width'] = $logo_width ?: RANKED_MAGAZINE_LOGO_WIDTH;
	foreach ( array( 'footer_copyright', 'footer_right_text' ) as $key ) {
		$appearance[ $key ] = is_string( $input[ $key ] ?? null ) ? sanitize_text_field( $input[ $key ] ) : '';
	}
	foreach ( array( 'head_html', 'footer_html' ) as $key ) {
		$appearance[ $key ] = is_string( $input[ $key ] ?? null ) ? trim( $input[ $key ] ) : '';
	}
	foreach ( array( 'logo_light', 'logo_dark' ) as $key ) {
		$value              = $input[ $key ] ?? '';
		$image_id           = is_scalar( $value ) && ctype_digit( (string) $value ) ? (int) $value : 0;
		$appearance[ $key ] = $image_id && wp_attachment_is_image( $image_id ) ? $image_id : 0;
	}
	foreach ( ranked_magazine_story_widget_types() as $type ) {
		$key                = $type['setting'];
		$appearance[ $key ] = in_array( $input[ $key ] ?? true, array( true, 1, '1' ), true );
		if ( isset( $type['default_count'] ) ) {
			$count_key                = $key . '_count';
			$count                    = filter_var( $input[ $count_key ] ?? $type['default_count'], FILTER_VALIDATE_INT );
			$appearance[ $count_key ] = false === $count ? $type['default_count'] : max( 1, min( RANKED_MAGAZINE_STORY_WIDGET_MAX, $count ) );
		}
	}
	return $appearance;
}

function ranked_magazine_appearance() {
	return ranked_magazine_sanitize_appearance( get_option( RANKED_MAGAZINE_APPEARANCE, array() ) );
}

function ranked_magazine_valid_critical_css( $code ) {
	return is_string( $code ) && ! preg_match( '~</?style~i', $code );
}

function ranked_magazine_save_appearance( $input ) {
	$appearance = ranked_magazine_sanitize_appearance( $input );
	$can_edit_snippets = ranked_magazine_can_edit_snippets();
	foreach ( array( 'head_html', 'footer_html' ) as $key ) {
		if ( ! $can_edit_snippets || ! isset( $input[ $key ] ) ) {
			$appearance[ $key ] = ranked_magazine_appearance()[ $key ];
		}
	}
	if ( ! current_user_can( 'edit_css' ) || ! isset( $input['critical_css_code'] ) ) {
		$appearance['critical_css_code'] = ranked_magazine_appearance()['critical_css_code'];
	} elseif ( ! ranked_magazine_valid_critical_css( $input['critical_css_code'] ) ) {
		$appearance['critical_css_code'] = ranked_magazine_appearance()['critical_css_code'];
		add_settings_error( RANKED_MAGAZINE_APPEARANCE, 'invalid_critical_css', __( 'Enter CSS without style tags. The previous Critical CSS was kept.', 'ranked-magazine' ) );
	} else {
		$code = str_replace( array( "\r\n", "\r" ), "\n", $appearance['critical_css_code'] );
		$default = str_replace( array( "\r\n", "\r" ), "\n", trim( ranked_magazine_builtin_critical_css() ) );
		$appearance['critical_css_code'] = $code === $default ? '' : $code;
	}
	return $appearance;
}

function ranked_magazine_logo_image( $logo_id, $size, $attributes ) {
	if ( ! $logo_id ) {
		return '';
	}

	$original_png = 'image/png' === get_post_mime_type( $logo_id ) ? wp_get_original_image_url( $logo_id ) : false;
	if ( $original_png ) {
		// Some generated thumbnails introduce a matte into transparent logos.
		$size                 = 'full';
		$attributes['src']    = $original_png;
		$attributes['srcset'] = $original_png;
		unset( $attributes['sizes'] );
	}

	return wp_get_attachment_image( $logo_id, $size, false, $attributes );
}

function ranked_magazine_default_copyright() {
	return '© ' . wp_date( 'Y' ) . ' ' . get_bloginfo( 'name' );
}

function ranked_magazine_register_appearance() {
	register_setting(
		RANKED_MAGAZINE_APPEARANCE,
		RANKED_MAGAZINE_APPEARANCE,
		array( 'type' => 'array', 'sanitize_callback' => 'ranked_magazine_save_appearance' )
	);
}
add_action( 'admin_init', 'ranked_magazine_register_appearance' );

function ranked_magazine_appearance_capability() {
	return 'edit_theme_options';
}
add_filter( 'option_page_capability_' . RANKED_MAGAZINE_APPEARANCE, 'ranked_magazine_appearance_capability' );

function ranked_magazine_add_appearance_page() {
	$page_hook = add_theme_page(
		__( 'Ranked Magazine settings', 'ranked-magazine' ),
		__( 'Ranked Magazine', 'ranked-magazine' ),
		ranked_magazine_appearance_capability(),
		'ranked-magazine',
		'ranked_magazine_appearance_page'
	);
	if ( $page_hook ) {
		add_action( 'load-' . $page_hook, 'ranked_magazine_enqueue_logo_picker' );
	}
}
add_action( 'admin_menu', 'ranked_magazine_add_appearance_page' );

function ranked_magazine_enqueue_logo_picker() {
	if ( isset( $_GET['tab'] ) && 'advertising' === $_GET['tab'] && ranked_magazine_can_edit_snippets() ) {
		return;
	}
	wp_enqueue_media();
	wp_enqueue_script(
		'ranked-magazine-logo-picker',
		get_theme_file_uri( 'assets/logo-picker.js' ),
		array( 'media-views' ),
		wp_get_theme()->get( 'Version' ),
		true
	);
}

function ranked_magazine_logo_setting( $mode, $label, $image_id ) {
	$field_id = 'ranked-magazine-logo-' . $mode;
	$preview  = $image_id ? wp_get_attachment_image_url( $image_id, 'medium' ) : '';
	?>
	<tr>
		<th scope="row" id="<?php echo esc_attr( $field_id . '-label' ); ?>"><?php echo esc_html( $label ); ?></th>
		<td>
			<div data-ranked-logo data-title="<?php echo esc_attr( $label ); ?>" data-select-label="<?php esc_attr_e( 'Use this image', 'ranked-magazine' ); ?>" role="group" aria-labelledby="<?php echo esc_attr( $field_id . '-label' ); ?>">
				<input type="hidden" name="ranked_magazine_appearance[logo_<?php echo esc_attr( $mode ); ?>]" value="<?php echo esc_attr( $image_id ?: '' ); ?>">
				<p class="description">
					<img data-logo-preview alt="<?php echo esc_attr( $label ); ?>" style="max-width:220px;max-height:72px;width:auto;height:auto;padding:8px;border-radius:4px;background:<?php echo 'dark' === $mode ? '#101821' : '#fff'; ?>;" <?php if ( $preview ) : ?>src="<?php echo esc_url( $preview ); ?>"<?php else : ?>hidden<?php endif; ?>>
				</p>
				<button type="button" class="button" data-choose-logo><?php esc_html_e( 'Choose or upload image', 'ranked-magazine' ); ?></button>
				<button type="button" class="button" data-remove-logo <?php disabled( ! $image_id ); ?>><?php esc_html_e( 'Remove logo', 'ranked-magazine' ); ?></button>
			</div>
		</td>
	</tr>
	<?php
}

function ranked_magazine_appearance_page() {
	if ( ! current_user_can( ranked_magazine_appearance_capability() ) ) {
		wp_die( esc_html__( 'You do not have permission to edit theme settings.', 'ranked-magazine' ) );
	}

	$appearance = ranked_magazine_appearance();
	$can_edit_snippets = ranked_magazine_can_edit_snippets();
	$show_ads = isset( $_GET['tab'] ) && 'advertising' === $_GET['tab'] && $can_edit_snippets;
	$settings_url = admin_url( 'themes.php?page=ranked-magazine' );
	?>
	<div class="wrap">
		<h1><?php esc_html_e( 'Ranked Magazine settings', 'ranked-magazine' ); ?></h1>
		<?php if ( $can_edit_snippets ) : ?>
			<nav class="nav-tab-wrapper" aria-label="<?php esc_attr_e( 'Ranked Magazine settings', 'ranked-magazine' ); ?>">
				<a class="nav-tab<?php echo $show_ads ? '' : ' nav-tab-active'; ?>" href="<?php echo esc_url( $settings_url ); ?>"<?php echo $show_ads ? '' : ' aria-current="page"'; ?>><?php esc_html_e( 'Appearance', 'ranked-magazine' ); ?></a>
				<a class="nav-tab<?php echo $show_ads ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', 'advertising', $settings_url ) ); ?>"<?php echo $show_ads ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'Advertising', 'ranked-magazine' ); ?></a>
			</nav>
		<?php endif; ?>
		<?php settings_errors(); ?>
		<?php if ( $show_ads ) : ?>
			<?php ranked_magazine_ads_form(); ?>
		</div>
			<?php return; ?>
		<?php endif; ?>
		<form action="options.php" method="post">
			<?php settings_fields( RANKED_MAGAZINE_APPEARANCE ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="ranked-magazine-accent"><?php esc_html_e( 'Accent color', 'ranked-magazine' ); ?></label></th>
					<td>
						<input type="text" id="ranked-magazine-accent" name="ranked_magazine_appearance[accent]" class="code" size="8" maxlength="7" pattern="#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6})" placeholder="#e74c3c" value="<?php echo esc_attr( $appearance['accent'] ); ?>" spellcheck="false" autocapitalize="off">
						<input type="color" id="ranked-magazine-accent-picker" value="<?php echo esc_attr( $appearance['accent'] ); ?>" aria-label="<?php esc_attr_e( 'Accent color', 'ranked-magazine' ); ?>" hidden>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ranked-magazine-default-mode"><?php esc_html_e( 'Default color mode', 'ranked-magazine' ); ?></label></th>
					<td>
						<select id="ranked-magazine-default-mode" name="ranked_magazine_appearance[mode]" aria-describedby="ranked-magazine-mode-description">
							<option value="light" <?php selected( $appearance['mode'], 'light' ); ?>><?php esc_html_e( 'Light', 'ranked-magazine' ); ?></option>
							<option value="dark" <?php selected( $appearance['mode'], 'dark' ); ?>><?php esc_html_e( 'Dark', 'ranked-magazine' ); ?></option>
						</select>
						<p class="description" id="ranked-magazine-mode-description"><?php esc_html_e( 'Used for visitors who have not chosen a mode in their browser.', 'ranked-magazine' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ranked-magazine-homepage-photos"><?php esc_html_e( 'Homepage photos', 'ranked-magazine' ); ?></label></th>
					<td>
						<select id="ranked-magazine-homepage-photos" name="ranked_magazine_appearance[homepage_photos]">
							<option value="color" <?php selected( $appearance['homepage_photos'], 'color' ); ?>><?php esc_html_e( 'Color', 'ranked-magazine' ); ?></option>
							<option value="grayscale" <?php selected( $appearance['homepage_photos'], 'grayscale' ); ?>><?php esc_html_e( 'Black and white', 'ranked-magazine' ); ?></option>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ranked-magazine-homepage-title-clamp"><?php esc_html_e( 'Homepage headlines', 'ranked-magazine' ); ?></label></th>
					<td>
						<input type="hidden" name="ranked_magazine_appearance[homepage_title_clamp]" value="0">
						<label>
							<input type="checkbox" id="ranked-magazine-homepage-title-clamp" name="ranked_magazine_appearance[homepage_title_clamp]" value="1" <?php checked( $appearance['homepage_title_clamp'] ); ?>>
							<?php esc_html_e( 'Limit headlines to three lines with an ellipsis.', 'ranked-magazine' ); ?>
						</label>
					</td>
				</tr>
				<?php ranked_magazine_logo_setting( 'light', __( 'Light mode logo', 'ranked-magazine' ), $appearance['logo_light'] ); ?>
				<?php ranked_magazine_logo_setting( 'dark', __( 'Dark mode logo', 'ranked-magazine' ), $appearance['logo_dark'] ); ?>
				<tr>
					<th scope="row"><label for="ranked-magazine-logo-width"><?php esc_html_e( 'Header logo width (px)', 'ranked-magazine' ); ?></label></th>
					<td>
						<input type="number" class="small-text" id="ranked-magazine-logo-width" name="ranked_magazine_appearance[logo_width]" min="1" max="<?php echo esc_attr( RANKED_MAGAZINE_LOGO_MAX_WIDTH ); ?>" value="<?php echo esc_attr( $appearance['logo_width'] ); ?>" aria-describedby="ranked-magazine-logo-width-help">
						<p class="description" id="ranked-magazine-logo-width-help"><?php esc_html_e( 'Applies to both color modes. The logo scales down on narrow screens.', 'ranked-magazine' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ranked-magazine-footer-copyright"><?php esc_html_e( 'Footer copyright text', 'ranked-magazine' ); ?></label></th>
					<td>
						<input type="text" class="regular-text" id="ranked-magazine-footer-copyright" name="ranked_magazine_appearance[footer_copyright]" value="<?php echo esc_attr( $appearance['footer_copyright'] ); ?>" placeholder="<?php echo esc_attr( ranked_magazine_default_copyright() ); ?>" aria-describedby="ranked-magazine-footer-copyright-help">
						<p class="description" id="ranked-magazine-footer-copyright-help">
							<?php
							/* translators: %s is the {year} placeholder. */
							printf( esc_html__( 'Use %s to insert the current year.', 'ranked-magazine' ), '<code>{year}</code>' );
							?>
							<?php esc_html_e( 'Leave blank to display the current year and site name.', 'ranked-magazine' ); ?>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ranked-magazine-footer-right-text"><?php esc_html_e( 'Footer text (right column)', 'ranked-magazine' ); ?></label></th>
					<td>
						<input type="text" class="regular-text" id="ranked-magazine-footer-right-text" name="ranked_magazine_appearance[footer_right_text]" value="<?php echo esc_attr( $appearance['footer_right_text'] ); ?>" aria-describedby="ranked-magazine-footer-right-help">
						<p class="description" id="ranked-magazine-footer-right-help"><?php esc_html_e( 'Assign a menu to the Bottom footer menu location to show links here.', 'ranked-magazine' ); ?> <a href="<?php echo esc_url( admin_url( 'nav-menus.php?action=locations' ) ); ?>"><?php esc_html_e( 'Manage menu locations', 'ranked-magazine' ); ?></a></p>
					</td>
				</tr>
				<?php ranked_magazine_font_setting( $appearance['typography'] ); ?>
				<?php if ( $can_edit_snippets ) : ?>
					<?php
					$snippets = array(
						'head_html' => array(
							'label' => __( 'Site-wide HTML in <head>', 'ranked-magazine' ),
							'help'  => __( 'Paste trusted code to add before the closing head tag on every public page.', 'ranked-magazine' ),
						),
						'footer_html' => array(
							'label' => __( 'Site-wide footer HTML', 'ranked-magazine' ),
							'help'  => __( 'Paste trusted HTML or scripts, such as a site counter. The code is added before the closing body tag on every public page.', 'ranked-magazine' ),
						),
					);
					?>
					<?php foreach ( $snippets as $key => $snippet ) : ?>
						<?php $id = 'ranked-magazine-' . str_replace( '_', '-', $key ); ?>
						<tr>
							<th scope="row"><label for="<?php echo esc_attr( $id ); ?>"><?php echo esc_html( $snippet['label'] ); ?></label></th>
							<td>
								<textarea class="large-text code" id="<?php echo esc_attr( $id ); ?>" name="ranked_magazine_appearance[<?php echo esc_attr( $key ); ?>]" rows="6" spellcheck="false" aria-describedby="<?php echo esc_attr( $id . '-help' ); ?>"><?php echo esc_textarea( $appearance[ $key ] ); ?></textarea>
								<p class="description" id="<?php echo esc_attr( $id . '-help' ); ?>"><?php echo esc_html( $snippet['help'] ); ?></p>
							</td>
						</tr>
					<?php endforeach; ?>
				<?php endif; ?>
				<tr>
					<th scope="row"><label for="ranked-magazine-critical-css"><?php esc_html_e( 'Critical CSS', 'ranked-magazine' ); ?></label></th>
					<td>
						<input type="hidden" name="ranked_magazine_appearance[critical_css]" value="0">
						<label>
							<input type="checkbox" id="ranked-magazine-critical-css" name="ranked_magazine_appearance[critical_css]" value="1" <?php checked( $appearance['critical_css'] ); ?>>
							<?php esc_html_e( 'Load first-screen styles directly in the page HTML', 'ranked-magazine' ); ?>
						</label>
						<?php if ( current_user_can( 'edit_css' ) ) : ?>
							<p><label for="ranked-magazine-critical-css-code"><?php esc_html_e( 'Critical CSS code', 'ranked-magazine' ); ?></label></p>
							<textarea class="large-text code" id="ranked-magazine-critical-css-code" name="ranked_magazine_appearance[critical_css_code]" rows="12" spellcheck="false" aria-describedby="ranked-magazine-critical-css-code-help"><?php echo esc_textarea( '' !== $appearance['critical_css_code'] ? $appearance['critical_css_code'] : ranked_magazine_builtin_critical_css() ); ?></textarea>
							<p class="description" id="ranked-magazine-critical-css-code-help"><?php esc_html_e( 'The editor starts with the theme’s CSS. Clear the field and save to restore it. The code is used only when Critical CSS is enabled.', 'ranked-magazine' ); ?></p>
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Back to top', 'ranked-magazine' ); ?></th>
					<td>
						<label>
							<input type="hidden" name="ranked_magazine_appearance[scroll_top]" value="0">
							<input type="checkbox" name="ranked_magazine_appearance[scroll_top]" value="1" <?php checked( $appearance['scroll_top'] ); ?>>
							<?php esc_html_e( 'Show the Back to top button after scrolling down', 'ranked-magazine' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ranked-magazine-full-width-featured-image"><?php esc_html_e( 'Featured image', 'ranked-magazine' ); ?></label></th>
					<td>
						<input type="hidden" name="ranked_magazine_appearance[full_width_featured_image]" value="0">
						<label>
							<input type="checkbox" id="ranked-magazine-full-width-featured-image" name="ranked_magazine_appearance[full_width_featured_image]" value="1" <?php checked( $appearance['full_width_featured_image'] ); ?>>
							<?php esc_html_e( 'Show the featured image at full width above the text on posts, pages and custom post types', 'ranked-magazine' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ranked-magazine-linked-image-lightbox"><?php esc_html_e( 'Linked images', 'ranked-magazine' ); ?></label></th>
					<td>
						<input type="hidden" name="ranked_magazine_appearance[linked_image_lightbox]" value="0">
						<label>
							<input type="checkbox" id="ranked-magazine-linked-image-lightbox" name="ranked_magazine_appearance[linked_image_lightbox]" value="1" <?php checked( $appearance['linked_image_lightbox'] ); ?>>
							<?php esc_html_e( 'Open links to image files in a lightbox', 'ranked-magazine' ); ?>
						</label>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="ranked-magazine-continuous-reading"><?php esc_html_e( 'Continuous reading', 'ranked-magazine' ); ?></label></th>
					<td>
						<input type="hidden" name="ranked_magazine_appearance[continuous_reading]" value="0">
						<label>
							<input type="checkbox" id="ranked-magazine-continuous-reading" name="ranked_magazine_appearance[continuous_reading]" value="1" aria-describedby="ranked-magazine-continuous-reading-help" <?php checked( $appearance['continuous_reading'] ); ?>>
							<?php esc_html_e( 'Automatically load older articles as readers scroll', 'ranked-magazine' ); ?>
						</label>
						<p class="description" id="ranked-magazine-continuous-reading-help"><?php esc_html_e( 'Replaces Related news. Each article links to its own comments.', 'ranked-magazine' ); ?></p>
						<p>
							<label for="ranked-magazine-continuous-reading-limit"><?php esc_html_e( 'Additional articles', 'ranked-magazine' ); ?></label>
							<select id="ranked-magazine-continuous-reading-limit" name="ranked_magazine_appearance[continuous_reading_limit]">
								<?php foreach ( RANKED_MAGAZINE_READING_LIMITS as $limit ) : ?>
									<option value="<?php echo esc_attr( $limit ); ?>" <?php selected( $appearance['continuous_reading_limit'], $limit ); ?>><?php echo esc_html( number_format_i18n( $limit ) ); ?></option>
								<?php endforeach; ?>
							</select>
						</p>
					</td>
				</tr>
				<tr>
					<th scope="row" id="ranked-magazine-story-widget-label"><?php esc_html_e( 'Story sidebar', 'ranked-magazine' ); ?></th>
					<td>
						<fieldset aria-labelledby="ranked-magazine-story-widget-label">
							<?php foreach ( ranked_magazine_story_widget_types() as $type ) : ?>
								<?php $key = $type['setting']; ?>
								<label>
									<input type="hidden" name="ranked_magazine_appearance[<?php echo esc_attr( $key ); ?>]" value="0">
									<input type="checkbox" name="ranked_magazine_appearance[<?php echo esc_attr( $key ); ?>]" value="1" <?php checked( $appearance[ $key ] ); ?>>
									<?php echo esc_html( $type['name'] ); ?>
								</label>
								<?php if ( isset( $type['default_count'] ) ) : ?>
									<?php $count_key = $key . '_count'; ?>
									<label>
										<span class="screen-reader-text">
											<?php
											/* translators: %s is the widget name. */
											printf( esc_html__( 'Number of stories for %s', 'ranked-magazine' ), esc_html( $type['name'] ) );
											?>
										</span>
										<input class="small-text" type="number" name="ranked_magazine_appearance[<?php echo esc_attr( $count_key ); ?>]" min="1" max="<?php echo esc_attr( RANKED_MAGAZINE_STORY_WIDGET_MAX ); ?>" step="1" value="<?php echo esc_attr( $appearance[ $count_key ] ); ?>">
										<span aria-hidden="true"><?php esc_html_e( 'stories', 'ranked-magazine' ); ?></span>
									</label>
								<?php endif; ?>
								<br>
							<?php endforeach; ?>
							<p class="description"><?php esc_html_e( 'Arrange these widgets under Appearance → Widgets. The article contents appear only when the story has H2 or H3 headings.', 'ranked-magazine' ); ?></p>
						</fieldset>
					</td>
				</tr>
			</table>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}

function ranked_magazine_color_luminance( $channels ) {
	$linear = array_map(
		static function ( $channel ) {
			$value = $channel / 255;
			return $value <= 0.04045 ? $value / 12.92 : ( ( $value + 0.055 ) / 1.055 ) ** 2.4;
		},
		$channels
	);
	return 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];
}

function ranked_magazine_contrasting_accent( $color, $background, $toward ) {
	$background_luminance = ranked_magazine_color_luminance( $background );
	for ( $step = 0; $step <= 20; ++$step ) {
		$candidate = array_map(
			static function ( $channel ) use ( $step, $toward ) {
				return (int) round( $channel + ( $toward - $channel ) * $step / 20 );
			},
			$color
		);
		$luminance = ranked_magazine_color_luminance( $candidate );
		$contrast  = ( max( $background_luminance, $luminance ) + 0.05 ) / ( min( $background_luminance, $luminance ) + 0.05 );
		if ( $contrast >= 4.5 ) {
			return sprintf( '#%02x%02x%02x', ...$candidate );
		}
	}
	return 0 === $toward ? '#000000' : '#ffffff';
}

function ranked_magazine_accent_styles( $accent ) {
	$channels    = array_map( 'hexdec', str_split( substr( $accent, 1 ), 2 ) );
	$luminance   = ranked_magazine_color_luminance( $channels );
	$light_ink   = ranked_magazine_contrasting_accent( $channels, array( 232, 238, 244 ), 0 );
	$dark_ink    = ranked_magazine_contrasting_accent( $channels, array( 34, 51, 72 ), 255 );
	$on_accent   = $luminance >= 0.179 ? '#000000' : '#ffffff';
	$hover_toward = '#000000' === $on_accent ? '#ffffff' : '#000000';

	return sprintf(
		':root{--rm-accent:%1$s;--rm-accent-on-light:%2$s;--rm-accent-on-dark:%3$s;--rm-on-accent:%4$s;--rm-accent-hover:color-mix(in srgb,%1$s 88%%,%5$s)}',
		$accent,
		$light_ink,
		$dark_ink,
		$on_accent,
		$hover_toward
	);
}
