<?php
$appearance = ranked_magazine_appearance();
$logo_width = $appearance['logo_width'];
$logo_sizes = sprintf( '(max-width: 760px) min(%1$dpx, calc(100vw - 32px)), min(%1$dpx, 60vw)', $logo_width );
?>
<!doctype html>
<html <?php language_attributes(); ?> data-color-mode="<?php echo esc_attr( $appearance['mode'] ); ?>">
<head>
	<meta charset="<?php bloginfo( 'charset' ); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<?php wp_head(); ?>
	<?php
	// Site-wide snippets are saved only by users with the unfiltered_html capability.
	echo $appearance['head_html'];
	?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#main"><?php esc_html_e( 'Skip to content', 'ranked-magazine' ); ?></a>
<div class="s1">
	<header>
		<div class="wrap hdr-top s2">
			<div class="s3"><time class="hide-m s4" datetime="<?php echo esc_attr( wp_date( 'Y-m-d' ) ); ?>"><?php echo esc_html( wp_date( 'l, j F Y' ) ); ?></time></div>
			<a class="logo s5 magazine-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>" style="--rm-logo-width: <?php echo esc_attr( $logo_width ); ?>px">
				<?php foreach ( array( 'light', 'dark' ) as $mode ) : ?>
					<?php
					$logo_id = $appearance[ 'logo_' . $mode ];
					$logo    = $logo_id ? wp_get_attachment_image(
						$logo_id,
						'large',
						false,
						array(
							'class' => 'magazine-brand-image',
							'alt'   => '',
							'sizes' => $logo_sizes,
						)
					) : '';
					?>
					<span data-brand-mode="<?php echo esc_attr( $mode ); ?>">
						<?php if ( $logo ) : ?>
							<?php echo $logo; ?>
						<?php else : ?>
							<?php bloginfo( 'name' ); ?><span class="s6" aria-hidden="true">.</span>
						<?php endif; ?>
					</span>
				<?php endforeach; ?>
			</a>
		</div>
		<div class="s9">
			<div class="wrap s10">
				<button type="button" aria-expanded="false" aria-controls="site-menu" class="icon-btn burger s11">
					<span class="icon-open" aria-hidden="true">☰</span>
					<span class="icon-close" aria-hidden="true">×</span>
					<span><?php esc_html_e( 'Menu', 'ranked-magazine' ); ?></span>
				</button>
				<nav class="mainnav" aria-label="<?php esc_attr_e( 'Primary menu', 'ranked-magazine' ); ?>" data-submenu-label="<?php esc_attr_e( 'Submenu for %s', 'ranked-magazine' ); ?>">
					<?php ranked_magazine_menu( 'primary', 'magazine-nav s12' ); ?>
				</nav>
				<div class="s15 magazine-header-actions">
					<button type="button" class="icon-btn magazine-mode-toggle s16" aria-pressed="false" title="<?php esc_attr_e( 'Toggle light or dark mode', 'ranked-magazine' ); ?>" hidden>
						<span class="magazine-mode-moon" aria-hidden="true"></span>
						<span class="magazine-mode-sun" aria-hidden="true">☀︎</span>
						<span class="sr-only"><?php esc_html_e( 'Dark mode', 'ranked-magazine' ); ?></span>
					</button>
					<button type="button" class="icon-btn search-toggle s17" aria-expanded="false" aria-controls="site-search">
						<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="7"></circle><path d="M20 20l-4-4"></path></svg>
						<span class="sr-only"><?php esc_html_e( 'Search', 'ranked-magazine' ); ?></span>
					</button>
					<div id="site-search" class="magazine-search-popover" hidden>
						<?php get_search_form(); ?>
					</div>
				</div>
			</div>
		</div>
		<div id="site-menu" class="s18" hidden>
			<nav class="wrap menu-g s19" aria-label="<?php esc_attr_e( 'Site menu', 'ranked-magazine' ); ?>" data-submenu-label="<?php esc_attr_e( 'Submenu for %s', 'ranked-magazine' ); ?>">
				<?php ranked_magazine_menu( 'primary', 'magazine-nav menu-links s20' ); ?>
			</nav>
		</div>
	</header>
