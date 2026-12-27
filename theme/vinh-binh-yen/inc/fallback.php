<?php
/**
 * Giá trị dự phòng khi plugin "Vịnh Bình Yên – Đặt phòng" chưa bật, để trang không bị lỗi.
 *
 * @package VinhBinhYen
 */

defined( 'ABSPATH' ) || exit;

if ( ! function_exists( 'vby_opt' ) ) {
	function vby_opt( $key ) {
		return array( 'email' => 'giangqn2002@gmail.com', 'phone' => '0987468464' )[ $key ] ?? '';
	}
	function vby_prices() {
		return array(
			'single' => array( 'day' => 450000, 'end' => 550000, 'day_en' => 18, 'end_en' => 22 ),
			'vip1'   => array( 'day' => 1250000, 'end' => 1250000, 'day_en' => 50, 'end_en' => 50 ),
			'vip2'   => array( 'day' => 1450000, 'end' => 1450000, 'day_en' => 58, 'end_en' => 58 ),
			'dorm'   => array( 'day' => 950000, 'end' => 1050000, 'day_en' => 38, 'end_en' => 42 ),
		);
	}
	function vby_price( $room, $kind = 'day', $lang = 'vi' ) {
		$p = vby_prices()[ $room ];
		return 'en' === $lang ? '$' . $p[ $kind . '_en' ] : number_format( $p[ $kind ], 0, ',', '.' ) . '₫';
	}
	function vby_phone( $style = 'show' ) {
		return array( 'raw' => '0987468464', 'wa' => '84987468464', 'tel' => '+84987468464', 'intl' => '+84 987 468 464' )[ $style ] ?? '0987 468 464';
	}
	function vby_synced( $lang = 'vi' ) {
		return wp_date( 'd/m/Y' );
	}
	add_action(
		'admin_notices',
		function () {
			echo '<div class="notice notice-warning"><p>Hãy bật plugin <strong>Vịnh Bình Yên – Đặt phòng</strong> để web nhận đơn và hiện lịch trống.</p></div>';
		}
	);
}
