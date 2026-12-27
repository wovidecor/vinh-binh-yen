<?php
/**
 * Mã giảm giá.
 *
 * @package VBY_Booking
 */

defined( 'ABSPATH' ) || exit;

/** Kiểm tra một mã. Trả về mảng có ok, và error khi không dùng được. */
function vby_check_coupon( $code, $nights ) {
	$code = strtoupper( trim( (string) $code ) );
	foreach ( (array) vby_opt( 'coupons' ) as $c ) {
		if ( '' === $code || strtoupper( $c['code'] ) !== $code || empty( $c['on'] ) ) {
			continue;
		}
		$today = vby_today();
		if ( ( $c['from'] && $c['from'] > $today ) || ( $c['to'] && $c['to'] < $today ) ) {
			return array( 'ok' => false, 'error' => 'expired' );
		}
		$min = max( 1, (int) $c['min'] );
		if ( $nights < $min ) {
			return array( 'ok' => false, 'error' => 'min', 'min' => $min );
		}
		if ( (int) $c['max'] > 0 && vby_coupon_uses( $code ) >= (int) $c['max'] ) {
			return array( 'ok' => false, 'error' => 'used' );
		}
		return array( 'ok' => true, 'code' => $code, 'type' => 'amount' === $c['type'] ? 'amount' : 'percent', 'value' => (float) $c['value'], 'min' => $min );
	}
	return array( 'ok' => false, 'error' => 'notfound' );
}

/** Số đơn chưa hủy đã dùng mã. */
function vby_coupon_uses( $code ) {
	$q = new WP_Query(
		array(
			'post_type'      => 'vby_booking',
			'post_status'    => 'private',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array( 'key' => '_vby_coupon', 'value' => $code ),
				array( 'key' => '_vby_status', 'value' => 'huy', 'compare' => '!=' ),
			),
		)
	);
	return (int) $q->found_posts;
}

/** Số tiền giảm, làm tròn nghìn đồng, không vượt tiền phòng. */
function vby_discount( $coupon, $subtotal ) {
	$off = 'percent' === $coupon['type'] ? round( $subtotal * min( 100, $coupon['value'] ) / 100 / 1000 ) * 1000 : $coupon['value'];
	return (int) min( $subtotal, max( 0, $off ) );
}
