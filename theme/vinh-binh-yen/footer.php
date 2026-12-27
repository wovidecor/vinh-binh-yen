<?php
/**
 * Cuối trang.
 *
 * @package VinhBinhYen
 */

defined( 'ABSPATH' ) || exit;
if ( ! is_front_page() ) {
	$vby_slug = vby_page_slug();
	if ( 'dat-phong' !== $vby_slug ) {
		vby_part( 'contact' );
	}
	vby_part( 'site-footer' );
	if ( 'dat-phong' !== $vby_slug ) {
		if ( ! vby_detail_room() ) {
			vby_part( 'calendar-modal' );
		}
		vby_part( 'chat' );
	}
}
?>
</div>
<?php wp_footer(); ?>
</body>
</html>
