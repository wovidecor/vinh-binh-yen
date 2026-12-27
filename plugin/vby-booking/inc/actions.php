<?php
/**
 * Hai nút trong email: "Khách đã cọc, giữ phòng" và "Hủy đơn".
 * Đường dẫn có chữ ký riêng cho từng đơn. Mở ra chỉ xem, phải bấm nút mới đổi trạng thái,
 * nên chương trình quét email không thể tự đổi.
 *
 * @package VBY_Booking
 */

defined( 'ABSPATH' ) || exit;

function vby_action_url( $id, $act ) {
	return add_query_arg( array( 'vby_don' => $id, 'viec' => $act, 'k' => vby_secret( "don-$id-$act-" . get_post_meta( $id, '_vby_ref', true ) ) ), home_url( '/' ) );
}

add_action(
	'template_redirect',
	function () {
		if ( ! isset( $_GET['vby_don'], $_GET['viec'], $_GET['k'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$id  = absint( $_GET['vby_don'] ); // phpcs:ignore WordPress.Security.NonceVerification
		$act = sanitize_key( wp_unslash( $_GET['viec'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$key = sanitize_text_field( wp_unslash( $_GET['k'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$ok  = 'vby_booking' === get_post_type( $id ) && in_array( $act, array( 'coc', 'huy' ), true ) && hash_equals( vby_secret( "don-$id-$act-" . get_post_meta( $id, '_vby_ref', true ) ), $key );
		nocache_headers();
		header( 'X-Robots-Tag: noindex' );
		header( 'Referrer-Policy: no-referrer' );
		if ( ! $ok ) {
			wp_die( 'Đường dẫn này không đúng hoặc đơn đã bị xóa.', 'Đơn đặt phòng', array( 'response' => 404 ) );
		}
		$msg = '';
		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			$err = vby_set_status( $id, $act );
			$msg = $err ? $err : ( 'coc' === $act ? 'Đã giữ phòng. Web đã khóa những ngày này.' : 'Đã hủy đơn.' );
		}
		$b    = vby_booking_data( $id );
		$name = array( 'cho' => 'Chờ xác nhận', 'coc' => 'Đã cọc', 'huy' => 'Đã hủy' )[ $b['status'] ];
		?><!doctype html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Đơn <?php echo esc_html( $b['ref'] ); ?></title>
<style>body{margin:0;background:#F3F8F6;color:#17353A;font:17px/1.6 system-ui,sans-serif}main{max-width:520px;margin:0 auto;padding:32px 20px}h1{font-size:26px;line-height:1.25;margin:0 0 6px}p{margin:0 0 10px}.m{padding:14px 16px;border-radius:6px;background:#D3EAE6;font-weight:600}.b{width:100%;min-height:56px;margin-top:14px;border:0;border-radius:6px;background:#17616A;color:#fff;font:600 17px system-ui,sans-serif;cursor:pointer}.b.x{background:#A3341F}</style></head><body><main>
<p><?php echo esc_html( $b['ref'] . ', ' . $name ); ?></p><h1><?php echo esc_html( $b['name'] ); ?></h1>
<p><?php echo esc_html( $b['room_name'] . ' (' . ( vby_units()[ $b['unit'] ] ?? '' ) . ')' ); ?><br><?php echo esc_html( vby_dmy( $b['from'] ) . ' – ' . vby_dmy( $b['to'] ) . ', ' . $b['guests'] ); ?><br>Tổng <?php echo esc_html( vby_vnd( $b['total'] ) ); ?>, cọc 50% là <?php echo esc_html( vby_vnd( round( $b['total'] / 2 ) ) ); ?></p>
		<?php if ( $msg ) : ?>
<p class="m" role="status"><?php echo esc_html( $msg ); ?></p>
		<?php elseif ( $b['status'] === $act ) : ?>
<p class="m">Đơn này đã ở trạng thái "<?php echo esc_html( $name ); ?>".</p>
		<?php else : ?>
<form method="post"><button class="b <?php echo 'huy' === $act ? 'x' : ''; ?>"><?php echo 'coc' === $act ? 'Khách đã cọc, giữ phòng' : 'Hủy đơn này'; ?></button></form>
		<?php endif; ?>
</main></body></html>
		<?php
		exit;
	},
	1
);
