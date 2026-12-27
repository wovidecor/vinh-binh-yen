<?php
/**
 * Không tìm thấy trang.
 *
 * @package VinhBinhYen
 */

defined( 'ABSPATH' ) || exit;
get_header();
?>
<main style="max-width: 760px; margin: 0 auto; padding: calc(var(--hdr-h) + 72px) 24px 96px; text-align: center"><h1 style="margin: 0; <?php echo esc_attr( VBY_SERIF ); ?>; font-size: clamp(38px, 4.8vw, 60px); line-height: 1.1; color: #0C3B44"><?php echo vby_t( 'Trang này không có ở đây', 'This page is not here' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></h1><p style="margin: 16px 0 26px"><?php echo vby_t( 'Đường dẫn có thể đã đổi. Bạn về trang chủ hoặc xem các phòng nhé.', 'The link may have changed. Head home or see our rooms.' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></p><p><a href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php echo vby_t( 'Trang chủ', 'Home' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a> · <a href="<?php echo esc_url( home_url( '/phong-nghi/' ) ); ?>"><?php echo vby_t( 'Phòng nghỉ', 'Rooms' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a></p></main>
<?php
get_footer();
