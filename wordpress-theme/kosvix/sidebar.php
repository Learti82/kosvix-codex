<aside aria-label="<?php esc_attr_e( 'Përmbajtje anësore', 'kosvix' ); ?>">
	<?php if ( is_active_sidebar( 'archive-sidebar' ) ) : dynamic_sidebar( 'archive-sidebar' ); else : ?>
		<section class="sidebar-box"><h2><?php esc_html_e( 'Rubrikat', 'kosvix' ); ?></h2><ul><?php wp_list_categories( array( 'title_li' => '', 'orderby' => 'count', 'order' => 'DESC', 'number' => 12 ) ); ?></ul></section>
		<section class="sidebar-box"><h2><?php esc_html_e( 'Temat', 'kosvix' ); ?></h2><?php wp_tag_cloud( array( 'taxonomy' => 'topic', 'smallest' => 12, 'largest' => 18, 'unit' => 'px' ) ); ?></section>
	<?php endif; ?>
</aside>
