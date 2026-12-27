<?php
/**
 * Email báo đơn cho chủ nhà và email xác nhận cho khách.
 *
 * Tiêu đề luôn có [VBY-WEB] và thân thư có dòng VBYDATA:...:END để app
 * "Lịch phòng Vịnh Bình Yên" đọc được đơn. Đừng đổi hai chỗ này.
 *
 * @package VBY_Booking
 */

defined( 'ABSPATH' ) || exit;

/** Mọi thông tin của một đơn. */
function vby_booking_data( $id ) {
	$out = array( 'id' => $id );
	foreach ( array( 'ref', 'status', 'room', 'beds', 'unit', 'from', 'to', 'adults', 'babies', 'name', 'phone', 'email', 'note', 'coupon', 'subtotal', 'discount', 'total', 'lang', 'mail' ) as $k ) {
		$out[ $k ] = get_post_meta( $id, '_vby_' . $k, true );
	}
	$out['room_name'] = vby_rooms()[ $out['room'] ]['name'] . ( 'vip' === $out['room'] ? ', ' . $out['beds'] . ' giường' : '' );
	$out['nights']    = vby_nights( $out['from'], $out['to'] );
	$out['guests']    = $out['adults'] . ' người lớn' . ( $out['babies'] ? ', ' . $out['babies'] . ' em bé dưới 3 tuổi' : '' );
	return $out;
}

/** App chỉ mở đường dẫn https. */
function vby_home_is_https() {
	return 0 === strpos( home_url( '/' ), 'https://' );
}

/** Dữ liệu gọn cho app Lịch phòng. */
function vby_app_data( $b ) {
	$open = 'huy' !== $b['status'] && vby_home_is_https();
	$json = wp_json_encode(
		array(
			'v' => 1,
			'r' => $b['ref'],
			's' => $b['status'],
			'u' => 'vip' === $b['room'] ? 'vip' . $b['beds'] : $b['unit'],
			'f' => $b['from'],
			't' => $b['to'],
			'a' => (int) $b['adults'],
			'k' => (int) $b['babies'],
			'm' => (int) $b['total'],
			'n' => $b['name'],
			'p' => $b['phone'],
			'e' => $b['email'],
			'c' => $open && 'cho' === $b['status'] ? vby_action_url( $b['id'], 'coc' ) : '',
			'x' => $open ? vby_action_url( $b['id'], 'huy' ) : '',
			'g' => trim( $b['note'] . ( $b['coupon'] ? "\nMã giảm giá " . $b['coupon'] . ': -' . vby_vnd( $b['discount'] ) : '' ) ),
		),
		JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
	);
	return 'VBYDATA:' . chunk_split( base64_encode( $json ), 64, "\n" ) . ':END';
}

/** Gửi thư HTML kèm bản chữ thường. */
function vby_mail( $to, $subject, $html, $text, $reply = '' ) {
	$alt = function ( $mailer ) use ( $text ) {
		$mailer->AltBody = $text; // phpcs:ignore WordPress.NamingConventions.ValidVariableName
	};
	add_action( 'phpmailer_init', $alt );
	$headers = array( 'Content-Type: text/html; charset=UTF-8' );
	if ( $reply ) {
		$headers[] = 'Reply-To: ' . $reply;
	}
	$ok = wp_mail( $to, $subject, $html, $headers );
	remove_action( 'phpmailer_init', $alt );
	return $ok;
}

function vby_mail_row( $k, $v, $bold = false ) {
	return '<tr><td style="padding: 11px 16px 11px 0; border-top: 1px solid #C9DAD7; color: #41595E; vertical-align: top">' . esc_html( $k ) . '</td><td style="padding: 11px 0; border-top: 1px solid #C9DAD7; text-align: right; font-weight: ' . ( $bold ? 700 : 500 ) . '">' . nl2br( esc_html( $v ) ) . '</td></tr>';
}
function vby_mail_button( $url, $label, $solid ) {
	return '<a href="' . esc_url( $url, array( 'https', 'http', 'tel' ) ) . '" style="display: inline-block; margin: 0 8px 8px 0; padding: 13px 20px; border-radius: 4px; border: 1px solid #17616A; background: ' . ( $solid ? '#17616A; color: #ffffff' : '#ffffff; color: #17616A' ) . '; font-weight: 600; text-decoration: none">' . esc_html( $label ) . '</a>';
}

/** Báo cho chủ nhà: đơn mới, đã cọc hoặc đã hủy. */
function vby_mail_owner( $id, $warnings = array() ) {
	$b     = vby_booking_data( $id );
	$label = array( 'cho' => 'Đơn mới', 'coc' => 'Đã cọc', 'huy' => 'Đã hủy' )[ $b['status'] ];
	$dates = vby_dmy( $b['from'] ) . ' – ' . vby_dmy( $b['to'] );
	$wa    = ltrim( preg_replace( '/^0/', '84', $b['phone'] ), '+' );
	$rows  = array(
		array( 'Nhận phòng', vby_dmy( $b['from'] ) . ', từ 14:00' ),
		array( 'Trả phòng', vby_dmy( $b['to'] ) . ', trước 12:00' ),
		array( 'Số đêm', (string) $b['nights'] ),
		array( 'Số khách', $b['guests'] ),
		array( 'Phòng xếp cho khách', vby_units()[ $b['unit'] ] ?? '' ),
		array( 'Email khách', $b['email'] ? $b['email'] : 'Không có' ),
		array( 'Yêu cầu đặc biệt', $b['note'] ? $b['note'] : 'Không có' ),
		array( 'Giá phòng', vby_vnd( $b['subtotal'] ) ),
	);
	if ( $b['coupon'] ) {
		$rows[] = array( 'Mã giảm giá ' . $b['coupon'], '−' . vby_vnd( $b['discount'] ) );
	}
	$rows[] = array( 'Tổng tiền', vby_vnd( $b['total'] ), true );
	$rows[] = array( 'Cọc 50%', vby_vnd( round( $b['total'] / 2 ) ), true );

	$html  = '<div style="max-width: 600px; margin: 0 auto; font-family: Arial, sans-serif; font-size: 16px; line-height: 1.55; color: #17353A; background: #ffffff">';
	$html .= '<div style="padding: 22px 28px; background: #0C3B44; color: #ffffff"><div style="font-size: 14px; color: #CFE3E1">' . esc_html( $label . ' ' . $b['ref'] ) . '</div><div style="margin-top: 4px; font-size: 24px; font-weight: 700; line-height: 1.3">' . esc_html( $b['room_name'] ) . '</div></div><div style="padding: 24px 28px 28px">';
	$html .= '<p style="margin: 0 0 4px; font-size: 20px; font-weight: 700">' . esc_html( $b['name'] ) . '</p><p style="margin: 0 0 18px; font-size: 18px">' . esc_html( $b['phone'] ) . '</p>';
	$html .= '<div>' . vby_mail_button( 'tel:' . $b['phone'], 'Gọi khách', false ) . vby_mail_button( 'https://zalo.me/' . ltrim( $b['phone'], '+' ), 'Mở Zalo', false ) . vby_mail_button( 'https://wa.me/' . $wa, 'Mở WhatsApp', false ) . '</div>';
	if ( 'cho' === $b['status'] ) {
		$html .= '<div style="margin-top: 6px">' . vby_mail_button( vby_action_url( $id, 'coc' ), 'Khách đã cọc, giữ phòng', true ) . vby_mail_button( vby_action_url( $id, 'huy' ), 'Hủy đơn', false ) . '</div>';
	}
	foreach ( $warnings as $w ) {
		$html .= '<p style="margin: 10px 0 0; padding: 12px 16px; background: #FBEFD6">' . esc_html( $w ) . '</p>';
	}
	$html .= '<table style="width: 100%; margin-top: 18px; border-collapse: collapse; font-size: 16px">';
	$text  = "$label {$b['ref']}\n{$b['room_name']}\n{$b['name']}, {$b['phone']}\n\n";
	foreach ( $rows as $r ) {
		$html .= vby_mail_row( $r[0], $r[1], ! empty( $r[2] ) );
		$text .= "$r[0]: $r[1]\n";
	}
	$foot  = array(
		'cho' => 'Đơn đang chờ xác nhận, phòng chưa bị khóa. Khi khách đã cọc, chị bấm "Khách đã cọc, giữ phòng" để web khóa ngày.' . ( $b['email'] ? ' Trả lời thư này là trả lời thẳng cho khách.' : '' ),
		'coc' => 'Web đã khóa những ngày này. Chị kiểm tra Airbnb, Booking.com và Agoda đã đóng ngày tương ứng.',
		'huy' => 'Đơn đã hủy, web mở lại những ngày này.',
	)[ $b['status'] ];
	$html .= '</table><p style="margin: 20px 0 0; font-size: 15px; color: #41595E">' . esc_html( $foot ) . '</p>';
	$data  = vby_app_data( $b );
	$html .= '<p style="margin: 24px 0 0; font-size: 11px; line-height: 1.4; color: #6B8286; word-break: break-all">Mã cho app Lịch phòng, chị không cần đọc.<br>' . nl2br( esc_html( $data ) ) . '</p></div></div>';
	$text .= "\n$foot\n\n$data\n";

	$ok = vby_mail(
		vby_opt( 'email' ),
		"[VBY-WEB] $label {$b['ref']}: {$b['room_name']}, $dates, " . preg_replace( '/[\r\n]+/', ' ', $b['name'] ),
		$html,
		$text,
		$b['email'] ? $b['email'] : ''
	);
	update_post_meta( $id, '_vby_mail', $ok ? 'ok' : 'loi' );
	return $ok;
}

/** Gửi khách thư xác nhận khi chủ nhà bấm "Đã cọc". Chỉ gửi khi khách có để email. */
function vby_mail_guest( $id ) {
	$b = vby_booking_data( $id );
	if ( ! is_email( $b['email'] ) || 'coc' !== $b['status'] ) {
		return false;
	}
	$en   = 'en' === $b['lang'];
	$room = $en ? array( 'single' => 'Single Room (1.6m bed)', 'vip' => 'VIP Room, ' . $b['beds'] . ( 2 === (int) $b['beds'] ? ' beds' : ' bed' ), 'dorm' => 'Dorm (4 beds, 2 toilets)' )[ $b['room'] ] : $b['room_name'];
	$rows = $en ? array(
		array( 'Reference', $b['ref'] ),
		array( 'Room', $room ),
		array( 'Check-in', vby_dmy( $b['from'] ) . ', from 14:00' ),
		array( 'Check-out', vby_dmy( $b['to'] ) . ', before 12:00' ),
		array( 'Total', vby_vnd( $b['total'] ), true ),
	) : array(
		array( 'Mã đơn', $b['ref'] ),
		array( 'Phòng', $room ),
		array( 'Nhận phòng', vby_dmy( $b['from'] ) . ', từ 14:00' ),
		array( 'Trả phòng', vby_dmy( $b['to'] ) . ', trước 12:00' ),
		array( 'Tổng tiền', vby_vnd( $b['total'] ), true ),
	);
	$head = $en ? 'Your room at Vinh Binh Yen is confirmed' : 'Vịnh Bình Yên đã giữ phòng cho bạn';
	$end  = $en ? 'We have received your deposit. Vinh Hoa Hamlet, Song Cau Ward, Dak Lak Province, Vietnam. Call, Zalo or WhatsApp: ' . vby_phone( 'intl' ) . '.' : 'Tụi mình đã nhận tiền cọc. Địa chỉ: Thôn Vịnh Hòa, phường Sông Cầu, tỉnh Đắk Lắk. Gọi, Zalo hoặc WhatsApp: ' . vby_phone() . '.';
	$html = '<div style="max-width: 600px; margin: 0 auto; font-family: Arial, sans-serif; font-size: 16px; line-height: 1.55; color: #17353A"><div style="padding: 24px 28px; background: #0C3B44; color: #ffffff; font-size: 24px; font-weight: 700; line-height: 1.3">' . esc_html( $head ) . '</div><div style="padding: 24px 28px"><table style="width: 100%; border-collapse: collapse">';
	$text = "$head\n\n";
	foreach ( $rows as $r ) {
		$html .= vby_mail_row( $r[0], $r[1], ! empty( $r[2] ) );
		$text .= "$r[0]: $r[1]\n";
	}
	$html .= '</table><p style="margin: 20px 0 0">' . esc_html( $end ) . '</p></div></div>';
	return vby_mail( $b['email'], $head . ' (' . $b['ref'] . ')', $html, $text . "\n$end\n", vby_opt( 'email' ) );
}
