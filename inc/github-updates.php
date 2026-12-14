<?php
/**
 * WordPress updates from the official Ranked Magazine GitHub releases.
 */

defined( 'ABSPATH' ) || exit;

const RANKED_MAGAZINE_UPDATE_URI = 'https://github.com/nmskvideo-dot/ranked-magazine';
const RANKED_MAGAZINE_RELEASE_API = 'https://api.github.com/repos/nmskvideo-dot/ranked-magazine/releases/latest';

function ranked_magazine_github_update( $update, $theme_data, $stylesheet ) {
	if ( 'ranked-magazine' !== $stylesheet || RANKED_MAGAZINE_UPDATE_URI !== ( $theme_data['UpdateURI'] ?? '' ) ) {
		return $update;
	}

	// Report the installed version even without a release so WordPress shows its auto-update switch.
	$installed = $theme_data['Version'];
	$current   = array(
		'theme'   => $stylesheet,
		'version' => $installed,
		'url'     => RANKED_MAGAZINE_UPDATE_URI . '/releases',
		'package' => '',
	);

	$response = wp_safe_remote_get(
		RANKED_MAGAZINE_RELEASE_API,
		array(
			'timeout'     => 5,
			'redirection' => 0,
			'headers'     => array( 'Accept' => 'application/vnd.github+json' ),
		)
	);
	if ( is_wp_error( $response ) || 200 !== wp_remote_retrieve_response_code( $response ) ) {
		return $current;
	}

	$release = json_decode( wp_remote_retrieve_body( $response ), true );
	$tag     = $release['tag_name'] ?? '';
	if (
		! is_string( $tag ) || ! preg_match( '/\Av([0-9]+\.[0-9]+\.[0-9]+)\z/', $tag, $matches )
		|| ! empty( $release['draft'] ) || ! empty( $release['prerelease'] )
		|| ! version_compare( $matches[1], $installed, '>' ) || ! is_array( $release['assets'] ?? null )
	) {
		return $current;
	}

	$release_page = RANKED_MAGAZINE_UPDATE_URI . '/releases/tag/' . $tag;
	$package      = RANKED_MAGAZINE_UPDATE_URI . '/releases/download/' . $tag . '/ranked-magazine.zip';
	foreach ( $release['assets'] as $asset ) {
		if (
			'ranked-magazine.zip' === ( $asset['name'] ?? '' )
			&& 'uploaded' === ( $asset['state'] ?? '' )
			&& $package === ( $asset['browser_download_url'] ?? '' )
		) {
			return array(
				'theme'   => $stylesheet,
				'version' => $matches[1],
				'url'     => $release_page,
				'package' => $package,
			);
		}
	}

	return $current;
}
add_filter( 'update_themes_github.com', 'ranked_magazine_github_update', 10, 3 );

function ranked_magazine_validate_update_directory( $source, $remote_source, $upgrader, $hook_extra ) {
	if (
		is_wp_error( $source ) || ! ( $upgrader instanceof Theme_Upgrader )
		|| 'ranked-magazine' !== ( $hook_extra['theme'] ?? '' )
	) {
		return $source;
	}

	global $wp_filesystem;

	// The upgrader uses the source basename as the destination directory.
	$expected = trailingslashit( $remote_source ) . 'ranked-magazine/';
	if (
		$expected !== $source || ! $wp_filesystem->is_file( $source . 'style.css' )
		|| ! $wp_filesystem->is_file( $source . 'functions.php' ) || ! $wp_filesystem->is_file( $source . 'index.php' )
	) {
		return new WP_Error(
			'ranked_magazine_invalid_update_directory',
			__( 'The update package must contain the theme in a single ranked-magazine folder.', 'ranked-magazine' )
		);
	}

	return $source;
}
add_filter( 'upgrader_source_selection', 'ranked_magazine_validate_update_directory', 9, 4 );
