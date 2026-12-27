<?php
/**
 * Plugin Name: Vịnh Bình Yên – Đặt phòng
 * Description: Nhận đơn đặt phòng, lịch trống từ Airbnb/Booking.com/Agoda và app Lịch phòng, mã giảm giá, chống đơn giả, báo đơn qua email.
 * Version: 1.0.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Text Domain: vby-booking
 *
 * @package VBY_Booking
 */

defined( 'ABSPATH' ) || exit;

define( 'VBY_BOOKING_VERSION', '1.0.0' );
define( 'VBY_BOOKING_DIR', plugin_dir_path( __FILE__ ) );

require VBY_BOOKING_DIR . 'inc/data.php';
require VBY_BOOKING_DIR . 'inc/calendar.php';
require VBY_BOOKING_DIR . 'inc/coupons.php';
require VBY_BOOKING_DIR . 'inc/human.php';
require VBY_BOOKING_DIR . 'inc/mail.php';
require VBY_BOOKING_DIR . 'inc/booking.php';
require VBY_BOOKING_DIR . 'inc/actions.php';
if ( is_admin() ) {
	require VBY_BOOKING_DIR . 'inc/admin.php';
}

add_filter(
	'cron_schedules',
	function ( $s ) {
		$s['vby_15min'] = array(
			'interval' => 900,
			'display'  => 'Mỗi 15 phút (lịch phòng)',
		);
		return $s;
	}
);
add_action(
	'init',
	function () {
		if ( ! wp_next_scheduled( 'vby_refresh_calendars' ) ) {
			wp_schedule_event( time() + 60, 'vby_15min', 'vby_refresh_calendars' );
		}
	}
);
add_action( 'vby_refresh_calendars', 'vby_refresh_calendars' );
register_deactivation_hook(
	__FILE__,
	function () {
		wp_clear_scheduled_hook( 'vby_refresh_calendars' );
	}
);
