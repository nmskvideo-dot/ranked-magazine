<?php
/**
 * First-paint styles and browser preferences.
 */

defined( 'ABSPATH' ) || exit;

function ranked_magazine_bootstrap_appearance() {
	$script = <<<'JS'
try {
	const root = document.documentElement;
	const mode = localStorage.getItem('ranked-magazine-color-mode');
	if (mode === 'light' || mode === 'dark') root.dataset.colorMode = mode;
	const scale = Number(localStorage.getItem('ranked-magazine-article-text-size'));
	if (scale >= .85 && scale <= 2) root.style.setProperty('--rm-article-font-scale', scale);
} catch {}
JS;
	wp_print_inline_script_tag( $script );
}
add_action( 'wp_head', 'ranked_magazine_bootstrap_appearance', 0 );

function ranked_magazine_uses_critical_css() {
	return ( is_front_page() || ranked_magazine_is_article_view() )
		&& ranked_magazine_appearance()['critical_css']
		&& '' !== ranked_magazine_critical_css();
}

function ranked_magazine_builtin_critical_css() {
	static $source;
	if ( null === $source ) {
		$path = get_theme_file_path( 'assets/critical.css' );
		$source = is_readable( $path ) ? (string) file_get_contents( $path ) : '';
	}
	return $source;
}

function ranked_magazine_critical_css() {
	$custom_css = ranked_magazine_appearance()['critical_css_code'];
	if ( '' !== $custom_css ) {
		return $custom_css;
	}

	static $css;
	if ( null === $css ) {
		$source = ranked_magazine_builtin_critical_css();

		// Preserve strings, escapes, and significant spaces in selectors and values.
		$tokens = <<<'REGEX'
~(?<literal>"(?:\\[\s\S]|[^"\\])*"|'(?:\\[\s\S]|[^'\\])*'|\\(?:[a-f0-9]{1,6}(?:\r\n|[ \t\r\n\f])?|[\s\S]))|(?<comment>/\*[\s\S]*?\*/)|[ \t\r\n\f]*(?<separator>[{};,])[ \t\r\n\f]*|[ \t\r\n\f]+~i
REGEX;
		$compact = preg_replace_callback(
			$tokens,
			static function ( $match ) {
				if ( ! empty( $match['literal'] ) ) {
					return $match['literal'];
				}
				if ( ! empty( $match['comment'] ) ) {
					return '/**/';
				}
				return $match['separator'] ?? ' ';
			},
			$source
		);
		$css = trim( $compact ?? $source );
	}
	return $css;
}

function ranked_magazine_print_critical_css() {
	if ( ! ranked_magazine_uses_critical_css() ) {
		return;
	}

	$css = ranked_magazine_critical_css();
	// The CSS comes from the theme stylesheet or a validated custom CSS setting.
	echo '<style id="ranked-magazine-critical-css">' . $css . "</style>\n";
}
add_action( 'wp_head', 'ranked_magazine_print_critical_css', 7 );

function ranked_magazine_defer_page_styles( $html, $handle, $href, $media ) {
	if (
		! ranked_magazine_uses_critical_css()
		|| ! in_array( $handle, array( 'ranked-magazine-critical', 'ranked-magazine-layout', 'ranked-magazine', 'ranked-magazine-fonts' ), true )
		|| 'all' !== $media
		|| ! class_exists( 'WP_HTML_Tag_Processor' )
	) {
		return $html;
	}

	$link = new WP_HTML_Tag_Processor( $html );
	if ( ! $link->next_tag( 'LINK' ) ) {
		return $html;
	}

	$link->set_attribute( 'media', 'print' );
	$link->set_attribute( 'data-rm-deferred', true );
	return $link->get_updated_html() . '<noscript>' . $html . '</noscript>' . "\n";
}
add_filter( 'style_loader_tag', 'ranked_magazine_defer_page_styles', 10, 4 );
