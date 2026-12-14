<form class="magazine-search" role="search" method="get" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label>
		<span><?php esc_html_e( 'Search the site', 'ranked-magazine' ); ?></span>
		<input type="search" name="s" value="<?php echo esc_attr( get_search_query( false ) ); ?>" required>
	</label>
	<button type="submit"><?php esc_html_e( 'Search', 'ranked-magazine' ); ?></button>
</form>
