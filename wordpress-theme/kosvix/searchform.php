<?php
/** Search form. @package Kosvix */
?>
<form role="search" method="get" class="search-form" action="<?php echo esc_url( home_url( '/' ) ); ?>">
	<label class="screen-reader-text" for="kosvix-search"><?php esc_html_e( 'Kërko për:', 'kosvix' ); ?></label>
	<input id="kosvix-search" type="search" class="search-field" placeholder="<?php esc_attr_e( 'Kërko persona, vende, tema…', 'kosvix' ); ?>" value="<?php echo esc_attr( get_search_query() ); ?>" name="s">
	<button type="submit" class="search-submit"><?php esc_html_e( 'Kërko', 'kosvix' ); ?></button>
</form>
