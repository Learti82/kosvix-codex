<?php
/**
 * Site footer.
 *
 * @package Kosvix
 */
?>
<footer class="site-footer">
	<div class="site-wrap">
		<div class="footer-grid">
			<div>
				<img class="footer-logo" src="<?php echo esc_url( KOSVIX_URI . '/assets/images/kosvix-logo.png' ); ?>" alt="KOSVIX">
				<p class="footer-about"><?php esc_html_e( 'Media digjitale për Kosovën: e shpejtë, e verifikueshme dhe transparente për përdorimin e inteligjencës artificiale.', 'kosvix' ); ?></p>
			</div>
			<div><h2 class="footer-heading"><?php esc_html_e( 'Rubrikat', 'kosvix' ); ?></h2><?php wp_nav_menu( array( 'theme_location' => 'footer', 'container' => false, 'menu_class' => 'footer-menu', 'fallback_cb' => false ) ); ?></div>
			<div><h2 class="footer-heading"><?php esc_html_e( 'KOSVIX', 'kosvix' ); ?></h2><ul class="footer-menu"><li><a href="<?php echo esc_url( home_url( '/rreth-nesh/' ) ); ?>"><?php esc_html_e( 'Rreth nesh', 'kosvix' ); ?></a></li><li><a href="<?php echo esc_url( home_url( '/politika-editoriale/' ) ); ?>"><?php esc_html_e( 'Politika editoriale', 'kosvix' ); ?></a></li><li><a href="<?php echo esc_url( home_url( '/korrigjimet/' ) ); ?>"><?php esc_html_e( 'Korrigjimet', 'kosvix' ); ?></a></li><li><a href="<?php echo esc_url( home_url( '/kontakti/' ) ); ?>"><?php esc_html_e( 'Kontakti', 'kosvix' ); ?></a></li></ul></div>
			<div><h2 class="footer-heading"><?php esc_html_e( 'Transparenca', 'kosvix' ); ?></h2><ul class="footer-menu"><li><a href="<?php echo esc_url( home_url( '/si-perdorim-ai/' ) ); ?>"><?php esc_html_e( 'Si përdorim AI', 'kosvix' ); ?></a></li><li><a href="<?php echo esc_url( home_url( '/burimet/' ) ); ?>"><?php esc_html_e( 'Standardi i burimeve', 'kosvix' ); ?></a></li><li><a href="<?php echo esc_url( home_url( '/privatesia/' ) ); ?>"><?php esc_html_e( 'Privatësia', 'kosvix' ); ?></a></li></ul></div>
		</div>
		<div class="footer-bottom"><span>© <?php echo esc_html( wp_date( 'Y' ) ); ?> KOSVIX. <?php esc_html_e( 'Të gjitha të drejtat e rezervuara.', 'kosvix' ); ?></span><?php if ( has_nav_menu( 'legal' ) ) : wp_nav_menu( array( 'theme_location' => 'legal', 'container' => false, 'menu_class' => 'footer-legal', 'fallback_cb' => false, 'depth' => 1 ) ); else : ?><span><?php esc_html_e( 'Nëse është e pasigurt, nuk publikohet.', 'kosvix' ); ?></span><?php endif; ?></div>
	</div>
</footer>
<?php wp_footer(); ?>
</body>
</html>
