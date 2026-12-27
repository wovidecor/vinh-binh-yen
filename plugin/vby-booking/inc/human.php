<?php
/**
 * Chống máy tự động và đơn giả.
 *
 * Có khóa Cloudflare Turnstile thì dùng Turnstile. Chưa có thì dùng câu đố chọn hình,
 * máy chủ ra đề và chấm: mỗi đề có chữ ký, hết hạn sau 20 phút và chỉ dùng một lần.
 *
 * @package VBY_Booking
 */

defined( 'ABSPATH' ) || exit;

const VBY_MAX_PER_PHONE = 3;  // Số đơn tối đa một số điện thoại gửi trong ngày.
const VBY_MAX_PER_IP    = 6;  // Số lần gửi tối đa từ một mạng trong một giờ.
const VBY_MAX_PER_DAY   = 40; // Tổng số đơn web nhận trong ngày.

function vby_use_turnstile() {
	return vby_opt( 'turnstile_site' ) && vby_opt( 'turnstile_secret' );
}

function vby_new_challenge() {
	$order = array( 0, 1, 2, 3 );
	shuffle( $order );
	$ask   = wp_rand( 0, 3 );
	$nonce = wp_generate_password( 16, false );
	$at    = time();
	return array(
		'id'    => "$nonce.$at." . hash_hmac( 'sha256', "$nonce|$at|$ask", wp_salt( 'nonce' ) ),
		'ask'   => $ask,
		'order' => $order,
	);
}

/** Chấm phần xác minh của một đơn. */
function vby_is_human( $data ) {
	if ( vby_use_turnstile() ) {
		$token = (string) ( $data['token'] ?? '' );
		if ( '' === $token ) {
			return false;
		}
		$res = wp_remote_post(
			'https://challenges.cloudflare.com/turnstile/v0/siteverify',
			array(
				'timeout' => 10,
				'body'    => array( 'secret' => vby_opt( 'turnstile_secret' ), 'response' => $token ),
			)
		);
		$out = is_wp_error( $res ) ? array() : json_decode( wp_remote_retrieve_body( $res ), true );
		return ! empty( $out['success'] );
	}
	$bits = explode( '.', (string) ( $data['pic'] ?? '' ) );
	if ( 3 !== count( $bits ) || ! ctype_digit( $bits[1] ) || ! ctype_alnum( $bits[0] ) ) {
		return false;
	}
	$age  = time() - (int) $bits[1];
	$good = hash_hmac( 'sha256', $bits[0] . '|' . $bits[1] . '|' . (int) ( $data['pick'] ?? -1 ), wp_salt( 'nonce' ) );
	if ( $age < 2 || $age > 1200 || ! hash_equals( $good, $bits[2] ) || get_transient( 'vby_used_' . $bits[0] ) ) {
		return false;
	}
	set_transient( 'vby_used_' . $bits[0], 1, 1300 );
	return true;
}

/** Đếm lần gửi theo mạng. Chỉ lưu mã băm, không lưu địa chỉ IP. */
function vby_ip_over_limit() {
	$ip  = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ?? '' ) );
	$key = 'vby_ip_' . substr( hash_hmac( 'sha256', $ip, wp_salt( 'nonce' ) ), 0, 20 );
	$n   = (int) get_transient( $key );
	set_transient( $key, $n + 1, HOUR_IN_SECONDS );
	return $n >= VBY_MAX_PER_IP;
}

/** 0987..., +84987..., 84987... thành 0987...; số nước ngoài giữ dấu +. Sai thì trả về chuỗi rỗng. */
function vby_clean_phone( $s ) {
	$x = preg_replace( '/[\s.\-()]/', '', (string) $s );
	if ( preg_match( '/^(\+84|84)\d{9}$/', $x ) ) {
		$x = '0' . preg_replace( '/^\+?84/', '', $x );
	}
	if ( preg_match( '/^(\d)\1+$/', substr( str_replace( '+', '', $x ), 1 ) ) ) {
		return '';
	}
	if ( preg_match( '/^0[35789]\d{8}$/', $x ) ) {
		return $x;
	}
	return preg_match( '/^\+(?!84)[1-9]\d{7,14}$/', $x ) ? $x : '';
}
