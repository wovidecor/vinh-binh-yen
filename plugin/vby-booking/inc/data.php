<?php
/**
 * Dữ liệu chung: phòng, giá, thông tin liên hệ.
 *
 * @package VBY_Booking
 */

defined( 'ABSPATH' ) || exit;

/** Giá trị mặc định. Sửa trong wp-admin > Đặt phòng, không cần sửa ở đây. */
function vby_defaults() {
	return array(
		'email'            => 'giangqn2002@gmail.com',
		'phone'            => '0987468464',
		'turnstile_site'   => '',
		'turnstile_secret' => '',
		'calendars'        => array(), // Mỗi dòng: room, url, name.
		'blocks'           => array(), // Mỗi dòng: room, from, to, note.
		'coupons'          => array(), // Mỗi dòng: code, type, value, from, to, min, max, on.
		'prices'           => array(
			'single' => array( 'day' => 450000, 'end' => 550000, 'day_en' => 18, 'end_en' => 22 ),
			'vip1'   => array( 'day' => 1250000, 'end' => 1250000, 'day_en' => 50, 'end_en' => 50 ),
			'vip2'   => array( 'day' => 1450000, 'end' => 1450000, 'day_en' => 58, 'end_en' => 58 ),
			'dorm'   => array( 'day' => 950000, 'end' => 1050000, 'day_en' => 38, 'end_en' => 42 ),
		),
	);
}

/** Đọc một mục cài đặt. */
function vby_opt( $key ) {
	$all = wp_parse_args( (array) get_option( 'vby_settings', array() ), vby_defaults() );
	return $all[ $key ] ?? null;
}

/** Ghi một mục cài đặt. */
function vby_set_opt( $key, $value ) {
	$all         = (array) get_option( 'vby_settings', array() );
	$all[ $key ] = $value;
	update_option( 'vby_settings', $all );
}

/** Ba hạng phòng và các phòng thật bên trong. */
function vby_rooms() {
	return array(
		'single' => array( 'name' => 'Phòng Đơn 1 Giường 1m6', 'units' => array( 'don3', 'don1', 'don2' ), 'adults' => 2, 'babies' => 1 ),
		'vip'    => array( 'name' => 'Phòng VIP', 'units' => array( 'vip' ), 'adults' => 4, 'babies' => 1 ),
		'dorm'   => array( 'name' => 'Phòng Dorm 4 Giường 2 Toilet', 'units' => array( 'dorm' ), 'adults' => 4, 'babies' => 2 ),
	);
}

/** Tên từng phòng thật. */
function vby_units() {
	return array(
		'don1' => 'Phòng đơn 1',
		'don2' => 'Phòng đơn 2',
		'don3' => 'Phòng đơn 3',
		'vip'  => 'Phòng VIP',
		'dorm' => 'Phòng Dorm',
	);
}

function vby_vnd( $n ) {
	return number_format( (float) $n, 0, ',', '.' ) . '₫';
}

/** Giá in ra trang: vby_price( 'single', 'day' ) hoặc vby_price( 'single', 'day', 'en' ). */
function vby_price( $room, $kind = 'day', $lang = 'vi' ) {
	$prices = vby_prices();
	$p      = $prices[ $room ];
	return 'en' === $lang ? '$' . (float) $p[ $kind . '_en' ] : vby_vnd( $p[ $kind ] );
}

function vby_prices() {
	$saved = (array) vby_opt( 'prices' );
	$out   = array();
	foreach ( vby_defaults()['prices'] as $room => $def ) {
		$out[ $room ] = array_map( 'floatval', array_intersect_key( wp_parse_args( $saved[ $room ] ?? array(), $def ), $def ) );
	}
	return $out;
}

/** Số điện thoại theo từng cách viết. */
function vby_phone( $style = 'show' ) {
	$raw  = preg_replace( '/\D/', '', (string) vby_opt( 'phone' ) );
	$core = ltrim( preg_replace( '/^84(?=\d{9}$)/', '', $raw ), '0' );
	$bits = trim( preg_replace( '/^(\d{3})(\d{3})(\d+)$/', '$1 $2 $3', $core ) );
	switch ( $style ) {
		case 'raw':
			return '0' . $core;
		case 'wa':
			return '84' . $core;
		case 'tel':
			return '+84' . $core;
		case 'intl':
			return '+84 ' . $bits;
		default:
			return '0' . $bits;
	}
}

/** Ngày dạng Y-m-d, không phụ thuộc múi giờ máy chủ. */
function vby_today() {
	return ( new DateTimeImmutable( 'now', new DateTimeZone( 'Asia/Ho_Chi_Minh' ) ) )->format( 'Y-m-d' );
}
function vby_is_date( $s ) {
	$d = is_string( $s ) ? DateTimeImmutable::createFromFormat( '!Y-m-d', $s ) : false;
	return $d && $d->format( 'Y-m-d' ) === $s;
}
function vby_add_days( $date, $n ) {
	return ( new DateTimeImmutable( $date ) )->modify( sprintf( '%+d day', $n ) )->format( 'Y-m-d' );
}
function vby_nights( $from, $to ) {
	return (int) ( new DateTimeImmutable( $from ) )->diff( new DateTimeImmutable( $to ) )->format( '%r%a' );
}
function vby_dmy( $date ) {
	return implode( '/', array_reverse( explode( '-', $date ) ) );
}

/** Tổng tiền phòng. Cuối tuần là đêm thứ 6, thứ 7 và chủ nhật. */
function vby_cost( $room, $beds, $from, $to ) {
	$prices = vby_prices();
	$p      = $prices[ 'vip' === $room ? 'vip' . ( 2 === $beds ? 2 : 1 ) : $room ];
	$total  = 0;
	for ( $d = $from; $d < $to; $d = vby_add_days( $d, 1 ) ) {
		$total += (int) ( new DateTimeImmutable( $d ) )->format( 'N' ) >= 5 ? $p['end'] : $p['day'];
	}
	return (int) $total;
}
