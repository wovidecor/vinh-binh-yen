<?php
/**
 * Đơn đặt phòng: kiểu nội dung, API cho trang Đặt phòng, kiểm tra và lưu đơn.
 *
 * @package VBY_Booking
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'init',
	function () {
		$caps = array_fill_keys( array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts' ), 'manage_options' );
		register_post_type(
			'vby_booking',
			array(
				'labels'          => array(
					'name'               => 'Đơn đặt phòng',
					'singular_name'      => 'Đơn đặt phòng',
					'menu_name'          => 'Đặt phòng',
					'all_items'          => 'Đơn đặt phòng',
					'edit_item'          => 'Đơn đặt phòng',
					'search_items'       => 'Tìm đơn',
					'not_found'          => 'Chưa có đơn nào.',
					'not_found_in_trash' => 'Thùng rác trống.',
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_rest'    => false,
				'menu_icon'       => 'dashicons-calendar-alt',
				'menu_position'   => 3,
				'supports'        => array( 'title' ),
				'capabilities'    => $caps + array( 'create_posts' => 'do_not_allow' ),
				'map_meta_cap'    => false,
			)
		);
	}
);

/** Thông tin đơn chỉ quản trị viên xem được, nên không cho trình duyệt hay API lộ ra. */
add_action(
	'rest_api_init',
	function () {
		$open = array( 'permission_callback' => '__return_true' );
		register_rest_route( 'vby/v1', '/busy', $open + array( 'methods' => 'GET', 'callback' => 'vby_api_busy' ) );
		register_rest_route( 'vby/v1', '/coupon', $open + array( 'methods' => 'GET', 'callback' => 'vby_api_coupon' ) );
		register_rest_route( 'vby/v1', '/challenge', $open + array( 'methods' => 'GET', 'callback' => 'vby_api_challenge' ) );
		register_rest_route( 'vby/v1', '/booking', $open + array( 'methods' => 'POST', 'callback' => 'vby_api_booking' ) );
	}
);

function vby_json( $data, $status = 200 ) {
	$r = new WP_REST_Response( $data, $status );
	$r->header( 'Cache-Control', 'no-store, max-age=0' );
	return $r;
}
function vby_api_busy() {
	return vby_json( array( 'busy' => vby_busy(), 'stale' => vby_stale() ) );
}
function vby_api_challenge() {
	return vby_json( vby_new_challenge() );
}
function vby_api_coupon( WP_REST_Request $q ) {
	$a = $q->get_param( 'a' );
	$b = $q->get_param( 'b' );
	if ( ! vby_is_date( $a ) || ! vby_is_date( $b ) || vby_nights( $a, $b ) < 1 ) {
		return vby_json( array( 'ok' => false, 'error' => 'dates' ) );
	}
	return vby_json( vby_check_coupon( $q->get_param( 'code' ), vby_nights( $a, $b ) ) );
}

/** Kiểm tra dữ liệu khách gửi. Trả về mã lỗi hoặc chuỗi rỗng. */
function vby_validate( $d ) {
	if ( ! is_array( $d ) || ! empty( $d['website'] ) ) {
		return 'invalid'; // Ô ẩn "website": người thật không thấy, máy mới điền.
	}
	$rooms = vby_rooms();
	$room  = $d['room'] ?? '';
	if ( ! is_string( $room ) || ! isset( $rooms[ $room ] ) || ! vby_is_date( $d['checkin'] ?? null ) || ! vby_is_date( $d['checkout'] ?? null ) ) {
		return 'invalid';
	}
	$n = vby_nights( $d['checkin'], $d['checkout'] );
	if ( $d['checkin'] < vby_today() || $n < 1 || $n > 30 || $d['checkin'] > vby_add_days( vby_today(), 400 ) ) {
		return 'dates';
	}
	if ( 'vip' === $room && ! in_array( $d['beds'] ?? 0, array( 1, 2 ), true ) ) {
		return 'invalid';
	}
	$max = 'vip' === $room && 1 === $d['beds'] ? 2 : $rooms[ $room ]['adults'];
	$ad  = $d['guests'] ?? 0;
	$bb  = $d['babies'] ?? 0;
	if ( ! is_int( $ad ) || $ad < 1 || $ad > $max || ! is_int( $bb ) || $bb < 0 || $bb > $rooms[ $room ]['babies'] ) {
		return 'invalid';
	}
	foreach ( array( 'name', 'phone', 'note', 'email', 'coupon' ) as $k ) {
		if ( isset( $d[ $k ] ) && ! is_string( $d[ $k ] ) ) {
			return 'invalid';
		}
	}
	$name = trim( $d['name'] ?? '' );
	if ( mb_strlen( $name ) < 2 || mb_strlen( $name ) > 80 ) {
		return 'name';
	}
	if ( '' === vby_clean_phone( $d['phone'] ?? '' ) ) {
		return 'phone';
	}
	if ( ! empty( $d['email'] ) && ! is_email( $d['email'] ) ) {
		return 'mail';
	}
	return mb_strlen( $d['note'] ?? '' ) > 500 ? 'invalid' : '';
}

/** Đếm đơn hôm nay: tất cả, hoặc của một số điện thoại. */
function vby_count_today( $phone = '' ) {
	$args = array(
		'post_type'      => 'vby_booking',
		'post_status'    => array( 'private', 'trash' ),
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'date_query'     => array( array( 'after' => '24 hours ago' ) ),
	);
	if ( $phone ) {
		$args['meta_query'] = array( array( 'key' => '_vby_phone', 'value' => $phone ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	return (int) ( new WP_Query( $args ) )->found_posts;
}

/** Khóa ngắn để hai khách không giành cùng một phòng trong một lúc. */
function vby_lock() {
	for ( $i = 0; $i < 40; $i++ ) {
		if ( add_option( 'vby_lock', time(), '', false ) ) {
			return true;
		}
		wp_cache_delete( 'vby_lock', 'options' );
		wp_cache_delete( 'notoptions', 'options' );
		if ( time() - (int) get_option( 'vby_lock', 0 ) > 30 ) {
			delete_option( 'vby_lock' );
		}
		usleep( 150000 );
	}
	return false;
}

/** Nhận đơn từ trang Đặt phòng. */
function vby_api_booking( WP_REST_Request $q ) {
	$d   = $q->get_json_params();
	$err = vby_validate( $d );
	if ( $err ) {
		return vby_json( array( 'ok' => false, 'error' => $err ), 400 );
	}
	if ( vby_ip_over_limit() ) {
		return vby_json( array( 'ok' => false, 'error' => 'limit' ), 429 );
	}
	if ( ! vby_is_human( $d ) ) {
		return vby_json( array( 'ok' => false, 'error' => 'human' ), 400 );
	}
	$phone = vby_clean_phone( $d['phone'] );
	if ( vby_count_today( $phone ) >= VBY_MAX_PER_PHONE || vby_count_today() >= VBY_MAX_PER_DAY ) {
		return vby_json( array( 'ok' => false, 'error' => 'limit' ), 429 );
	}
	$busy = vby_busy( true ); // Tải lịch kênh mới nhất trước khi khóa, vì việc này có thể mất vài giây.
	if ( ! vby_lock() ) {
		return vby_json( array( 'ok' => false, 'error' => 'server' ), 503 );
	}
	try {
		$beds = 'vip' === $d['room'] ? $d['beds'] : 1;
		$unit = vby_free_unit( $d['room'], $d['checkin'], $d['checkout'], $busy );
		if ( ! $unit ) {
			return vby_json( array( 'ok' => false, 'error' => 'full' ), 409 );
		}
		$sub  = vby_cost( $d['room'], $beds, $d['checkin'], $d['checkout'] );
		$off  = 0;
		$code = '';
		if ( ! empty( $d['coupon'] ) ) {
			$c = vby_check_coupon( $d['coupon'], vby_nights( $d['checkin'], $d['checkout'] ) );
			if ( ! $c['ok'] ) {
				return vby_json( array( 'ok' => false, 'error' => 'coupon' ), 400 );
			}
			$code = $c['code'];
			$off  = vby_discount( $c, $sub );
		}
		$ref  = 'VBY-' . ( new DateTimeImmutable( vby_today() ) )->format( 'dm' ) . '-' . strtoupper( wp_generate_password( 4, false ) );
		$meta = array(
			'ref'      => $ref,
			'status'   => 'cho',
			'room'     => $d['room'],
			'beds'     => $beds,
			'unit'     => $unit,
			'from'     => $d['checkin'],
			'to'       => $d['checkout'],
			'adults'   => $d['guests'],
			'babies'   => $d['babies'] ?? 0,
			'name'     => sanitize_text_field( $d['name'] ),
			'phone'    => $phone,
			'email'    => sanitize_email( $d['email'] ?? '' ),
			'note'     => sanitize_textarea_field( $d['note'] ?? '' ),
			'coupon'   => $code,
			'subtotal' => $sub,
			'discount' => $off,
			'total'    => $sub - $off,
			'lang'     => 'en' === ( $d['lang'] ?? '' ) ? 'en' : 'vi',
		);
		$post = array( 'post_type' => 'vby_booking', 'post_status' => 'private', 'post_title' => $ref . ' – ' . $meta['name'], 'meta_input' => array() );
		foreach ( $meta as $k => $v ) {
			$post['meta_input'][ '_vby_' . $k ] = is_string( $v ) ? wp_slash( $v ) : $v;
		}
		$post['post_title'] = wp_slash( $post['post_title'] );
		$id                 = wp_insert_post( $post, true );
		if ( is_wp_error( $id ) ) {
			return vby_json( array( 'ok' => false, 'error' => 'server' ), 500 );
		}
	} finally {
		delete_option( 'vby_lock' );
	}
	$warn = array();
	$n    = vby_count_today( $phone );
	if ( $n > 1 ) {
		$warn[] = "Số điện thoại này đã gửi $n đơn trong 24 giờ qua.";
	}
	$bad = vby_calendar_cache()['bad'];
	if ( $bad ) {
		$warn[] = 'Chưa đọc được lịch: ' . implode( ', ', $bad ) . '. Chị kiểm tra kênh này trước khi nhận cọc.';
	}
	if ( vby_pending_same_dates( $id ) ) {
		$warn[] = 'Có đơn web khác đang chờ cho cùng phòng, trùng ngày.';
	}
	vby_mail_owner( $id, $warn );
	return vby_json( array( 'ok' => true, 'ref' => $ref, 'total' => $sub - $off ) );
}

/** Có đơn chờ nào khác cùng phòng và trùng ngày không. */
function vby_pending_same_dates( $id ) {
	$b = vby_booking_data( $id );
	return (bool) get_posts(
		array(
			'post_type'      => 'vby_booking',
			'post_status'    => 'private',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'post__not_in'   => array( $id ),
			'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery
				array( 'key' => '_vby_status', 'value' => 'cho' ),
				array( 'key' => '_vby_unit', 'value' => $b['unit'] ),
				array( 'key' => '_vby_from', 'value' => $b['to'], 'compare' => '<' ),
				array( 'key' => '_vby_to', 'value' => $b['from'], 'compare' => '>' ),
			),
		)
	);
}

/**
 * Đổi trạng thái đơn: cho (chờ), coc (đã cọc, khóa phòng), huy (hủy).
 * Trả về chuỗi rỗng khi xong, hoặc câu giải thích khi không đổi được.
 */
function vby_set_status( $id, $status ) {
	$b = vby_booking_data( $id );
	if ( $b['status'] === $status ) {
		return '';
	}
	if ( 'coc' === $status ) {
		$busy = vby_busy( true );
		$unit = vby_free_unit( $b['room'], $b['from'], $b['to'], $busy );
		foreach ( $busy as $x ) {
			if ( $x[0] === $b['unit'] && $x[1] < $b['to'] && $b['from'] < $x[2] ) {
				if ( ! $unit ) {
					return 'Phòng này đã có khách khác trong những ngày đó. Chị kiểm tra lịch rồi báo lại cho khách.';
				}
				update_post_meta( $id, '_vby_unit', $unit );
			}
		}
	}
	update_post_meta( $id, '_vby_status', $status );
	vby_mail_owner( $id );
	if ( 'coc' === $status ) {
		vby_mail_guest( $id );
	}
	return '';
}
