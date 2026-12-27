<?php
/**
 * Lịch trống: gộp đơn web đã cọc, ngày tự khóa và lịch iCal của các kênh.
 *
 * @package VBY_Booking
 */

defined( 'ABSPATH' ) || exit;

/** Mã phòng trong ô chọn -> các phòng thật bị khóa. */
function vby_units_of( $code ) {
	$code = strtolower( trim( (string) $code ) );
	if ( 'can' === $code ) {
		return array_keys( vby_units() );
	}
	if ( 'vip1' === $code || 'vip2' === $code ) {
		return array( 'vip' );
	}
	return isset( vby_units()[ $code ] ) ? array( $code ) : array();
}

/** Đọc nội dung .ics thành danh sách [ từ, đến, tiêu đề ]. */
function vby_parse_ics( $text ) {
	$out  = array();
	$text = preg_replace( '/\r?\n[ \t]/', '', $text );
	foreach ( array_slice( explode( 'BEGIN:VEVENT', $text ), 1 ) as $ev ) {
		if ( preg_match( '/^STATUS:CANCELLED/mi', $ev ) || ! preg_match( '/^DTSTART[^:\r\n]*:(\d{4})(\d{2})(\d{2})/mi', $ev, $a ) ) {
			continue;
		}
		$from = "$a[1]-$a[2]-$a[3]";
		$to   = preg_match( '/^DTEND[^:\r\n]*:(\d{4})(\d{2})(\d{2})/mi', $ev, $b ) ? "$b[1]-$b[2]-$b[3]" : '';
		if ( ! vby_is_date( $from ) ) {
			continue;
		}
		if ( ! vby_is_date( $to ) || $to <= $from ) {
			$to = vby_add_days( $from, 1 );
		}
		$out[] = array( $from, $to, preg_match( '/^SUMMARY[^:\r\n]*:([^\r\n]*)/mi', $ev, $s ) ? trim( $s[1] ) : '' );
	}
	return $out;
}

/** Tải lại mọi lịch kênh. Kênh lỗi thì giữ bản đọc được gần nhất và đánh dấu. */
function vby_refresh_calendars() {
	$old   = (array) get_option( 'vby_calendar_cache', array() );
	$feeds = array();
	$bad   = array();
	$today = vby_today();
	foreach ( (array) vby_opt( 'calendars' ) as $row ) {
		$key  = md5( $row['room'] . '|' . $row['url'] );
		$res  = wp_safe_remote_get(
			$row['url'],
			array(
				'timeout'     => 8,
				'redirection' => 3,
				'user-agent'  => 'VinhBinhYen-Calendar/1.0',
			)
		);
		$body = is_wp_error( $res ) || 200 !== wp_remote_retrieve_response_code( $res ) ? '' : wp_remote_retrieve_body( $res );
		if ( false === strpos( $body, 'BEGIN:VCALENDAR' ) ) {
			$bad[] = $row['name'] ? $row['name'] : $row['room'];
			if ( isset( $old['feeds'][ $key ] ) ) {
				$feeds[ $key ] = $old['feeds'][ $key ];
			}
			continue;
		}
		$busy = array();
		foreach ( vby_parse_ics( $body ) as $ev ) {
			// Lịch do app Lịch phòng ghi: mã phòng nằm trong tiêu đề, dạng [VBY-BUSY:don1].
			if ( 'app' === $row['room'] ) {
				$units = preg_match( '/\[VBY-BUSY:(\w+)\]/', $ev[2], $m ) ? vby_units_of( $m[1] ) : array();
			} else {
				$units = vby_units_of( $row['room'] );
			}
			foreach ( $units as $u ) {
				if ( $ev[1] > $today ) {
					$busy[] = array( $u, $ev[0], $ev[1] );
				}
			}
		}
		$feeds[ $key ] = $busy;
	}
	$cache = array(
		'at'    => time(),
		'feeds' => $feeds,
		'bad'   => array_values( array_unique( $bad ) ),
	);
	update_option( 'vby_calendar_cache', $cache, false );
	return $cache;
}

/** Bản lịch đang dùng; quá 15 phút thì tải lại. */
function vby_calendar_cache( $force = false ) {
	$cache = (array) get_option( 'vby_calendar_cache', array() );
	if ( ! vby_opt( 'calendars' ) ) {
		return array( 'at' => time(), 'feeds' => array(), 'bad' => array() );
	}
	$age = time() - (int) ( $cache['at'] ?? 0 );
	if ( $force ? $age > 45 : $age > 900 ) {
		$cache = vby_refresh_calendars();
	}
	return $cache;
}

/** Các khoảng bận, chỉ gồm mã phòng và ngày. Không có tên khách. */
function vby_busy( $force = false ) {
	$today = vby_today();
	$cache = vby_calendar_cache( $force );
	$busy  = array();
	foreach ( $cache['feeds'] as $rows ) {
		$busy = array_merge( $busy, $rows );
	}
	foreach ( (array) vby_opt( 'blocks' ) as $b ) {
		foreach ( vby_units_of( $b['room'] ) as $u ) {
			$busy[] = array( $u, $b['from'], $b['to'] );
		}
	}
	foreach ( vby_confirmed_bookings() as $b ) {
		$busy[] = $b;
	}
	$busy = array_filter(
		$busy,
		function ( $b ) use ( $today ) {
			return $b[2] > $today;
		}
	);
	return array_values( array_unique( $busy, SORT_REGULAR ) );
}

/** Đơn web đã cọc, còn hiệu lực. */
function vby_confirmed_bookings() {
	$ids = get_posts(
		array(
			'post_type'      => 'vby_booking',
			'post_status'    => 'private',
			'posts_per_page' => 500,
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array( 'key' => '_vby_status', 'value' => 'coc' ),
				array( 'key' => '_vby_to', 'value' => vby_today(), 'compare' => '>' ),
			),
		)
	);
	return array_map(
		function ( $id ) {
			return array( get_post_meta( $id, '_vby_unit', true ), get_post_meta( $id, '_vby_from', true ), get_post_meta( $id, '_vby_to', true ) );
		},
		$ids
	);
}

/** Có lịch kênh nào đang không đọc được không. */
function vby_stale() {
	return ! empty( vby_calendar_cache()['bad'] );
}

/** Phòng thật đầu tiên còn trống trong khoảng ngày, hoặc chuỗi rỗng. */
function vby_free_unit( $room, $from, $to, $busy ) {
	foreach ( vby_rooms()[ $room ]['units'] as $u ) {
		$hit = array_filter(
			$busy,
			function ( $b ) use ( $u, $from, $to ) {
				return $b[0] === $u && $b[1] < $to && $from < $b[2];
			}
		);
		if ( ! $hit ) {
			return $u;
		}
	}
	return '';
}

/** Giờ cập nhật lịch, in ở chân trang. */
function vby_synced( $lang = 'vi' ) {
	$cache = (array) get_option( 'vby_calendar_cache', array() );
	$at    = vby_opt( 'calendars' ) ? (int) ( $cache['at'] ?? time() ) : time();
	return wp_date( 'en' === $lang ? 'j M Y, H:i' : 'H:i, d/m/Y', $at, new DateTimeZone( 'Asia/Ho_Chi_Minh' ) );
}

/** Khóa bí mật cho đường dẫn xuất lịch và các nút trong email. */
function vby_secret( $what ) {
	return substr( hash_hmac( 'sha256', $what, wp_salt( 'auth' ) ), 0, 32 );
}
function vby_ics_url( $unit ) {
	return add_query_arg( array( 'vby_ics' => $unit, 'k' => vby_secret( 'ics-' . $unit ) ), home_url( '/' ) );
}

/** Xuất lịch để Airbnb, Booking.com, Agoda tự khóa ngày khi web có đơn đã cọc. */
add_action(
	'template_redirect',
	function () {
		if ( ! isset( $_GET['vby_ics'], $_GET['k'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
			return;
		}
		$unit = sanitize_key( wp_unslash( $_GET['vby_ics'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		$key  = sanitize_text_field( wp_unslash( $_GET['k'] ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! hash_equals( vby_secret( 'ics-' . $unit ), $key ) || ! ( 'can' === $unit || vby_units_of( $unit ) ) ) {
			status_header( 404 );
			exit;
		}
		$lines = array( 'BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Vinh Binh Yen//Dat phong//VI', 'CALSCALE:GREGORIAN' );
		foreach ( vby_confirmed_bookings() as $b ) {
			if ( ! in_array( $b[0], vby_units_of( $unit ), true ) ) {
				continue;
			}
			$lines[] = 'BEGIN:VEVENT';
			$lines[] = 'UID:' . md5( implode( '|', $b ) ) . '@vinhbinhyen';
			$lines[] = 'DTSTAMP:' . gmdate( 'Ymd\THis\Z' );
			$lines[] = 'DTSTART;VALUE=DATE:' . str_replace( '-', '', $b[1] );
			$lines[] = 'DTEND;VALUE=DATE:' . str_replace( '-', '', $b[2] );
			$lines[] = 'SUMMARY:Reserved (website)';
			$lines[] = 'END:VEVENT';
		}
		$lines[] = 'END:VCALENDAR';
		nocache_headers();
		header( 'Content-Type: text/calendar; charset=utf-8' );
		echo implode( "\r\n", $lines ) . "\r\n"; // phpcs:ignore WordPress.Security.EscapeOutput
		exit;
	},
	0
);
