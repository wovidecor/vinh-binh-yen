<?php
/**
 * Màn hình quản lý trong wp-admin > Đặt phòng.
 *
 * @package VBY_Booking
 */

defined( 'ABSPATH' ) || exit;

/* ---------- Danh sách đơn ---------- */

function vby_status_label( $s ) {
	$map = array( 'cho' => array( 'Chờ xác nhận', '#8a4a08', '#fcefdc' ), 'coc' => array( 'Đã cọc', '#0c5c4c', '#d3eae6' ), 'huy' => array( 'Đã hủy', '#5e6b6c', '#e6e9e9' ) );
	$x   = $map[ $s ] ?? $map['cho'];
	return '<span style="display:inline-block;padding:3px 10px;border-radius:4px;font-weight:600;color:' . $x[1] . ';background:' . $x[2] . '">' . esc_html( $x[0] ) . '</span>';
}
function vby_admin_link( $id, $act ) {
	return wp_nonce_url( admin_url( "admin-post.php?action=vby_status&don=$id&viec=$act" ), "vby-$id-$act" );
}

add_filter(
	'manage_vby_booking_posts_columns',
	function () {
		return array( 'cb' => '<input type="checkbox">', 'title' => 'Đơn', 'vby_status' => 'Trạng thái', 'vby_room' => 'Phòng', 'vby_dates' => 'Ngày ở', 'vby_guest' => 'Liên hệ', 'vby_total' => 'Tổng tiền', 'vby_do' => 'Việc cần làm' );
	}
);
add_action(
	'manage_vby_booking_posts_custom_column',
	function ( $col, $id ) {
		$b = vby_booking_data( $id );
		if ( 'vby_status' === $col ) {
			echo vby_status_label( $b['status'] ); // phpcs:ignore WordPress.Security.EscapeOutput
			if ( 'loi' === $b['mail'] ) {
				echo '<br><span style="color:#a3341f">Email báo đơn chưa gửi được</span>';
			}
		} elseif ( 'vby_room' === $col ) {
			echo esc_html( $b['room_name'] ) . '<br>' . esc_html( vby_units()[ $b['unit'] ] ?? '' );
		} elseif ( 'vby_dates' === $col ) {
			echo esc_html( vby_dmy( $b['from'] ) . ' – ' . vby_dmy( $b['to'] ) ) . '<br>' . esc_html( $b['nights'] . ' đêm, ' . $b['guests'] );
		} elseif ( 'vby_guest' === $col ) {
			echo esc_html( $b['name'] ) . '<br><a href="' . esc_url( 'tel:' . $b['phone'], array( 'tel' ) ) . '">' . esc_html( $b['phone'] ) . '</a> · <a target="_blank" rel="noopener" href="' . esc_url( 'https://zalo.me/' . ltrim( $b['phone'], '+' ) ) . '">Zalo</a>';
			if ( $b['email'] ) {
				echo '<br><a href="' . esc_url( 'mailto:' . $b['email'] ) . '">' . esc_html( $b['email'] ) . '</a>';
			}
			if ( $b['note'] ) {
				echo '<br><em>' . esc_html( $b['note'] ) . '</em>';
			}
		} elseif ( 'vby_total' === $col ) {
			echo '<strong>' . esc_html( vby_vnd( $b['total'] ) ) . '</strong>' . ( $b['coupon'] ? '<br>' . esc_html( $b['coupon'] . ' −' . vby_vnd( $b['discount'] ) ) : '' );
		} elseif ( 'vby_do' === $col ) {
			if ( 'coc' !== $b['status'] ) {
				echo '<a class="button button-primary" href="' . esc_url( vby_admin_link( $id, 'coc' ) ) . '">Đã cọc, giữ phòng</a> ';
			}
			if ( 'huy' !== $b['status'] ) {
				echo '<a class="button" href="' . esc_url( vby_admin_link( $id, 'huy' ) ) . '">Hủy đơn</a>';
			}
		}
	},
	10,
	2
);
add_filter(
	'post_row_actions',
	function ( $actions, $post ) {
		return 'vby_booking' === $post->post_type ? array_intersect_key( $actions, array( 'trash' => 1, 'untrash' => 1, 'delete' => 1 ) ) : $actions;
	},
	10,
	2
);
add_action(
	'admin_post_vby_status',
	function () {
		$id  = absint( $_GET['don'] ?? 0 );
		$act = sanitize_key( $_GET['viec'] ?? '' );
		check_admin_referer( "vby-$id-$act" );
		if ( ! current_user_can( 'manage_options' ) || 'vby_booking' !== get_post_type( $id ) || ! in_array( $act, array( 'coc', 'huy' ), true ) ) {
			wp_die( 'Không thực hiện được.' );
		}
		$err = vby_set_status( $id, $act );
		set_transient( 'vby_notice_' . get_current_user_id(), $err ? array( 'error', $err ) : array( 'success', 'Đã cập nhật đơn.' ), 60 );
		wp_safe_redirect( admin_url( 'edit.php?post_type=vby_booking' ) );
		exit;
	}
);
add_action(
	'admin_notices',
	function () {
		$n = get_transient( 'vby_notice_' . get_current_user_id() );
		if ( $n ) {
			delete_transient( 'vby_notice_' . get_current_user_id() );
			echo '<div class="notice notice-' . esc_attr( $n[0] ) . ' is-dismissible"><p>' . esc_html( $n[1] ) . '</p></div>';
		}
	}
);
/** Số đơn đang chờ hiện cạnh tên menu. */
add_action(
	'admin_menu',
	function () {
		global $menu;
		$n = count( get_posts( array( 'post_type' => 'vby_booking', 'post_status' => 'private', 'posts_per_page' => 99, 'fields' => 'ids', 'meta_key' => '_vby_status', 'meta_value' => 'cho' ) ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
		foreach ( (array) $menu as $i => $m ) {
			if ( $n && 'edit.php?post_type=vby_booking' === $m[2] ) {
				$menu[ $i ][0] .= ' <span class="awaiting-mod">' . (int) $n . '</span>'; // phpcs:ignore WordPress.WP.GlobalVariablesOverride
			}
		}
		add_submenu_page( 'edit.php?post_type=vby_booking', 'Giá phòng', 'Giá phòng', 'manage_options', 'vby-prices', 'vby_page_prices' );
		add_submenu_page( 'edit.php?post_type=vby_booking', 'Mã giảm giá', 'Mã giảm giá', 'manage_options', 'vby-coupons', 'vby_page_coupons' );
		add_submenu_page( 'edit.php?post_type=vby_booking', 'Lịch các kênh', 'Lịch các kênh', 'manage_options', 'vby-calendars', 'vby_page_calendars' );
		add_submenu_page( 'edit.php?post_type=vby_booking', 'Cài đặt', 'Cài đặt', 'manage_options', 'vby-settings', 'vby_page_settings' );
	},
	99
);

/* ---------- Khung chung của các trang cài đặt ---------- */

function vby_page_open( $title, $intro ) {
	echo '<div class="wrap"><h1>' . esc_html( $title ) . '</h1><p style="max-width:760px;font-size:14px">' . esc_html( $intro ) . '</p>';
	if ( isset( $_GET['luu'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification
		echo '<div class="notice notice-success is-dismissible"><p>Đã lưu.</p></div>';
	}
	echo '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">';
}
function vby_page_close( $action ) {
	echo '<input type="hidden" name="action" value="' . esc_attr( $action ) . '">';
	wp_nonce_field( $action );
	submit_button( 'Lưu thay đổi' );
	echo '</form></div>';
}
/** Chỉ quản trị viên, đúng mã xác nhận, rồi lưu và quay lại trang. */
function vby_handle( $action, $page, $save ) {
	add_action(
		'admin_post_' . $action,
		function () use ( $action, $page, $save ) {
			check_admin_referer( $action );
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_die( 'Không thực hiện được.' );
			}
			$save( wp_unslash( $_POST ) );
			wp_safe_redirect( admin_url( "edit.php?post_type=vby_booking&page=$page&luu=1" ) );
			exit;
		}
	);
}
/** Bảng nhiều dòng, luôn chừa vài dòng trống để thêm. */
function vby_rows( $name, $cols, $rows, $blank = 3 ) {
	echo '<table class="widefat striped" style="max-width:1180px"><thead><tr>';
	foreach ( $cols as $c ) {
		echo '<th>' . esc_html( $c['label'] ) . '</th>';
	}
	echo '</tr></thead><tbody>';
	$rows = array_merge( array_values( (array) $rows ), array_fill( 0, $blank, array() ) );
	foreach ( $rows as $i => $r ) {
		echo '<tr>';
		foreach ( $cols as $k => $c ) {
			$v  = $r[ $k ] ?? ( $c['default'] ?? '' );
			$id = $name . '[' . $i . '][' . $k . ']';
			echo '<td>';
			if ( isset( $c['options'] ) ) {
				echo '<select aria-label="' . esc_attr( $c['label'] ) . '" name="' . esc_attr( $id ) . '">';
				foreach ( $c['options'] as $ov => $ol ) {
					echo '<option value="' . esc_attr( $ov ) . '" ' . selected( (string) $v, (string) $ov, false ) . '>' . esc_html( $ol ) . '</option>';
				}
				echo '</select>';
			} else {
				echo '<input aria-label="' . esc_attr( $c['label'] ) . '" type="' . esc_attr( $c['type'] ?? 'text' ) . '" name="' . esc_attr( $id ) . '" value="' . esc_attr( $v ) . '" placeholder="' . esc_attr( $c['hint'] ?? '' ) . '" style="width:100%">';
			}
			echo '</td>';
		}
		echo '</tr>';
	}
	echo '</tbody></table><p class="description">Để trống ô đầu tiên của dòng nào thì dòng đó được xóa khi lưu.</p>';
}
function vby_clean_date( $s ) {
	return vby_is_date( $s ) ? $s : '';
}

/* ---------- Giá phòng ---------- */

function vby_page_prices() {
	vby_page_open( 'Giá phòng', 'Sửa giá ở đây, mọi trang trên web và phần tính tiền đổi theo. Cuối tuần là đêm thứ 6, thứ 7 và chủ nhật.' );
	$names = array( 'single' => 'Phòng Đơn', 'vip1' => 'Phòng VIP, 1 giường', 'vip2' => 'Phòng VIP, 2 giường', 'dorm' => 'Phòng Dorm' );
	echo '<table class="widefat striped" style="max-width:900px"><thead><tr><th>Phòng</th><th>Ngày thường (₫)</th><th>Cuối tuần (₫)</th><th>Ngày thường ($)</th><th>Cuối tuần ($)</th></tr></thead><tbody>';
	foreach ( vby_prices() as $room => $p ) {
		echo '<tr><td><strong>' . esc_html( $names[ $room ] ) . '</strong></td>';
		foreach ( array( 'day', 'end', 'day_en', 'end_en' ) as $k ) {
			echo '<td><input type="number" min="0" step="' . ( strpos( $k, '_en' ) ? '1' : '1000' ) . '" aria-label="' . esc_attr( $names[ $room ] . ' ' . $k ) . '" name="prices[' . esc_attr( $room ) . '][' . esc_attr( $k ) . ']" value="' . esc_attr( $p[ $k ] ) . '"></td>';
		}
		echo '</tr>';
	}
	echo '</tbody></table>';
	vby_page_close( 'vby_save_prices' );
}
vby_handle(
	'vby_save_prices',
	'vby-prices',
	function ( $in ) {
		$out = vby_prices();
		foreach ( $out as $room => $p ) {
			foreach ( $p as $k => $v ) {
				$n = (float) ( $in['prices'][ $room ][ $k ] ?? $v );
				if ( $n > 0 ) {
					$out[ $room ][ $k ] = $n;
				}
			}
		}
		vby_set_opt( 'prices', $out );
	}
);

/* ---------- Mã giảm giá ---------- */

function vby_page_coupons() {
	vby_page_open( 'Mã giảm giá', 'Khách nhập mã ở trang Đặt phòng. Mã để "Tắt" thì khách không dùng được.' );
	$rows = array_map(
		function ( $c ) {
			$c['uses'] = vby_coupon_uses( $c['code'] );
			return $c;
		},
		(array) vby_opt( 'coupons' )
	);
	vby_rows(
		'rows',
		array(
			'code'  => array( 'label' => 'Mã', 'hint' => 'HE2027' ),
			'type'  => array( 'label' => 'Kiểu giảm', 'options' => array( 'percent' => 'Phần trăm (%)', 'amount' => 'Số tiền (₫)' ) ),
			'value' => array( 'label' => 'Giảm bao nhiêu', 'type' => 'number' ),
			'from'  => array( 'label' => 'Dùng từ ngày', 'type' => 'date' ),
			'to'    => array( 'label' => 'Đến hết ngày', 'type' => 'date' ),
			'min'   => array( 'label' => 'Số đêm tối thiểu', 'type' => 'number', 'default' => '1' ),
			'max'   => array( 'label' => 'Số lượt (0 là không giới hạn)', 'type' => 'number', 'default' => '0' ),
			'on'    => array( 'label' => 'Trạng thái', 'options' => array( '1' => 'Bật', '0' => 'Tắt' ), 'default' => '1' ),
		),
		$rows
	);
	foreach ( $rows as $r ) {
		echo '<p>' . esc_html( $r['code'] . ': đã dùng ' . $r['uses'] . ' lượt.' ) . '</p>';
	}
	vby_page_close( 'vby_save_coupons' );
}
vby_handle(
	'vby_save_coupons',
	'vby-coupons',
	function ( $in ) {
		$out = array();
		foreach ( (array) ( $in['rows'] ?? array() ) as $r ) {
			$code = strtoupper( preg_replace( '/[^A-Za-z0-9_-]/', '', (string) ( $r['code'] ?? '' ) ) );
			$val  = (float) ( $r['value'] ?? 0 );
			if ( '' === $code || $val <= 0 ) {
				continue;
			}
			$type  = 'amount' === $r['type'] ? 'amount' : 'percent';
			$out[] = array( 'code' => substr( $code, 0, 24 ), 'type' => $type, 'value' => 'percent' === $type ? min( 100, $val ) : $val, 'from' => vby_clean_date( $r['from'] ), 'to' => vby_clean_date( $r['to'] ), 'min' => max( 1, (int) $r['min'] ), 'max' => max( 0, (int) $r['max'] ), 'on' => '1' === $r['on'] ? 1 : 0 );
		}
		vby_set_opt( 'coupons', $out );
	}
);

/* ---------- Lịch các kênh ---------- */

function vby_page_calendars() {
	vby_page_open( 'Lịch các kênh', 'Dán đường dẫn lịch (.ics) của từng phòng trên Airbnb, Booking.com, Agoda. Web tự đọc lại 15 phút một lần, và đọc ngay trước khi nhận đơn.' );
	$opts = array( 'app' => 'App Lịch phòng (mọi phòng)' ) + vby_units() + array( 'can' => 'Nguyên căn' );
	echo '<h2>Lịch web đọc vào</h2>';
	vby_rows( 'cal', array( 'url' => array( 'label' => 'Đường dẫn lịch', 'hint' => 'https://...ics' ), 'room' => array( 'label' => 'Của phòng', 'options' => $opts ), 'name' => array( 'label' => 'Ghi chú', 'hint' => 'Airbnb phòng đơn 1' ) ), vby_opt( 'calendars' ), 4 );
	$cache = (array) get_option( 'vby_calendar_cache', array() );
	if ( vby_opt( 'calendars' ) && ! empty( $cache['at'] ) ) {
		echo '<p>Đọc lần gần nhất: ' . esc_html( vby_synced() ) . '. ' . esc_html( $cache['bad'] ? 'Chưa đọc được: ' . implode( ', ', $cache['bad'] ) . '.' : 'Mọi lịch đều đọc được.' ) . '</p>';
	}
	echo '<h2>Khóa ngày bằng tay</h2><p>Dùng khi khách đặt qua điện thoại hoặc khi sửa phòng.</p>';
	vby_rows( 'blk', array( 'from' => array( 'label' => 'Từ ngày', 'type' => 'date' ), 'to' => array( 'label' => 'Đến ngày trả phòng', 'type' => 'date' ), 'room' => array( 'label' => 'Phòng', 'options' => vby_units() + array( 'can' => 'Nguyên căn' ) ), 'note' => array( 'label' => 'Ghi chú' ) ), vby_opt( 'blocks' ) );
	echo '<h2>Lịch web cho các kênh đọc</h2><p>Dán vào mục nhập lịch của Airbnb, Booking.com, Agoda để các kênh tự đóng ngày khi web có đơn đã cọc. Không có tên khách trong lịch này.</p><table class="widefat striped" style="max-width:1180px"><tbody>';
	foreach ( vby_units() + array( 'can' => 'Nguyên căn' ) as $u => $n ) {
		echo '<tr><td style="width:160px"><strong>' . esc_html( $n ) . '</strong></td><td><input readonly style="width:100%" aria-label="' . esc_attr( 'Lịch ' . $n ) . '" value="' . esc_attr( vby_ics_url( $u ) ) . '" onclick="this.select()"></td></tr>';
	}
	echo '</tbody></table>';
	vby_page_close( 'vby_save_calendars' );
}
vby_handle(
	'vby_save_calendars',
	'vby-calendars',
	function ( $in ) {
		$cal = array();
		foreach ( (array) ( $in['cal'] ?? array() ) as $r ) {
			$url = esc_url_raw( preg_replace( '/^webcal:/i', 'https:', trim( (string) ( $r['url'] ?? '' ) ) ), array( 'https', 'http' ) );
			if ( $url && ( 'app' === $r['room'] || vby_units_of( $r['room'] ) ) ) {
				$cal[] = array( 'room' => sanitize_key( $r['room'] ), 'url' => $url, 'name' => sanitize_text_field( $r['name'] ) );
			}
		}
		$blk = array();
		foreach ( (array) ( $in['blk'] ?? array() ) as $r ) {
			if ( vby_is_date( $r['from'] ?? '' ) && vby_is_date( $r['to'] ?? '' ) && $r['to'] > $r['from'] && vby_units_of( $r['room'] ) ) {
				$blk[] = array( 'room' => sanitize_key( $r['room'] ), 'from' => $r['from'], 'to' => $r['to'], 'note' => sanitize_text_field( $r['note'] ) );
			}
		}
		vby_set_opt( 'calendars', $cal );
		vby_set_opt( 'blocks', $blk );
		vby_refresh_calendars();
	}
);

/* ---------- Cài đặt ---------- */

function vby_page_settings() {
	vby_page_open( 'Cài đặt đặt phòng', 'Số điện thoại dùng chung cho gọi, Zalo và WhatsApp trên toàn bộ web.' );
	$f = array(
		'email'            => array( 'Email nhận đơn', 'email', 'App Lịch phòng cũng đọc đơn từ hộp thư này.' ),
		'phone'            => array( 'Số điện thoại', 'text', '' ),
		'turnstile_site'   => array( 'Turnstile Site Key', 'text', 'Lấy miễn phí ở dash.cloudflare.com, mục Turnstile. Chưa có thì web dùng câu đố chọn hình.' ),
		'turnstile_secret' => array( 'Turnstile Secret Key', 'password', '' ),
	);
	echo '<table class="form-table"><tbody>';
	foreach ( $f as $k => $x ) {
		echo '<tr><th><label for="' . esc_attr( $k ) . '">' . esc_html( $x[0] ) . '</label></th><td><input class="regular-text" autocomplete="off" type="' . esc_attr( $x[1] ) . '" id="' . esc_attr( $k ) . '" name="' . esc_attr( $k ) . '" value="' . esc_attr( vby_opt( $k ) ) . '"><p class="description">' . esc_html( $x[2] ) . '</p></td></tr>';
	}
	echo '</tbody></table>';
	vby_page_close( 'vby_save_settings' );
	echo '<div class="wrap"><h2>Gửi thử email</h2><form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '"><input type="hidden" name="action" value="vby_test_mail">';
	wp_nonce_field( 'vby_test_mail' );
	submit_button( 'Gửi một thư thử', 'secondary' );
	echo '</form></div>';
}
vby_handle(
	'vby_save_settings',
	'vby-settings',
	function ( $in ) {
		if ( is_email( $in['email'] ?? '' ) ) {
			vby_set_opt( 'email', sanitize_email( $in['email'] ) );
		}
		if ( strlen( preg_replace( '/\D/', '', $in['phone'] ?? '' ) ) >= 9 ) {
			vby_set_opt( 'phone', preg_replace( '/[^\d+]/', '', $in['phone'] ) );
		}
		vby_set_opt( 'turnstile_site', sanitize_text_field( $in['turnstile_site'] ?? '' ) );
		vby_set_opt( 'turnstile_secret', sanitize_text_field( $in['turnstile_secret'] ?? '' ) );
	}
);
add_action(
	'admin_post_vby_test_mail',
	function () {
		check_admin_referer( 'vby_test_mail' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Không thực hiện được.' );
		}
		$to = vby_opt( 'email' );
		$ok = vby_mail( $to, 'Thư thử từ website Vịnh Bình Yên', '<p>Website gửi được email tới địa chỉ này.</p>', 'Website gửi được email tới địa chỉ này.' );
		set_transient( 'vby_notice_' . get_current_user_id(), $ok ? array( 'success', "Đã gửi thư thử tới $to. Chị xem cả mục Thư rác." ) : array( 'error', 'Máy chủ chưa gửi được email. Chị cài thêm plugin WP Mail SMTP và nối với Gmail.' ), 60 );
		wp_safe_redirect( admin_url( 'edit.php?post_type=vby_booking&page=vby-settings' ) );
		exit;
	}
);
