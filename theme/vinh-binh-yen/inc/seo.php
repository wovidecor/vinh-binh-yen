<?php
/**
 * Mô tả trang, ảnh chia sẻ và dữ liệu có cấu trúc. Nhường chỗ khi đã cài Yoast hoặc Rank Math.
 *
 * @package VinhBinhYen
 */

defined( 'ABSPATH' ) || exit;

function vby_description() {
	$d = array(
		''            => 'Homestay gỗ 5 phòng ở Vịnh Hòa, Sông Cầu, vài bước ra biển. Xem lịch trống và đặt phòng trực tiếp.',
		'phong-nghi'  => 'Phòng đơn, phòng VIP có bồn tắm gỗ và phòng dorm 4 giường tại Vịnh Bình Yên. Giá, tiện nghi và lịch trống.',
		'phong-don'   => 'Phòng đơn 12 m², giường 1m6, phòng tắm riêng, cho 2 người lớn và 1 em bé dưới 3 tuổi.',
		'phong-vip'   => 'Phòng VIP 40 m², 1 hoặc 2 giường, bồn tắm gỗ, tối đa 4 người lớn và 1 em bé dưới 3 tuổi.',
		'phong-dorm'  => 'Phòng dorm 30 m², 4 giường, 2 toilet riêng, cho nhóm 4 người lớn và 2 em bé dưới 3 tuổi.',
		'dich-vu'     => 'BBQ sân vườn, hải sản từ ghe sáng, thuê xe máy, đưa đón sân bay, chèo SUP và câu mực đêm ở Vịnh Hòa.',
		'kham-pha'    => 'Cẩm nang quanh Vịnh Hòa: bãi biển, Nhất Tự Sơn, Vịnh Xuân Đài và nhật ký của chủ nhà.',
		'hoi-dap'     => 'Giờ nhận trả phòng, đặt cọc, hủy phòng và đường đến homestay Vịnh Bình Yên.',
		'dat-phong'   => 'Chọn phòng, kiểm tra ngày trống và gửi yêu cầu đặt phòng tại Vịnh Bình Yên.',
	);
	return is_singular( 'post' ) ? wp_strip_all_tags( get_the_excerpt() ) : ( $d[ vby_page_slug() ] ?? $d[''] );
}

add_action(
	'wp_head',
	function () {
		if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) ) {
			return;
		}
		$url  = is_front_page() ? home_url( '/' ) : ( is_singular() ? get_permalink() : '' );
		$img  = is_singular( 'post' ) && get_the_post_thumbnail_url() ? get_the_post_thumbnail_url( null, 'large' ) : vby_asset( 'img/facade.jpg' );
		$desc = vby_description();
		echo '<meta name="description" content="' . esc_attr( $desc ) . "\">\n";
		foreach ( array( 'og:type' => is_singular( 'post' ) ? 'article' : 'website', 'og:site_name' => 'Vịnh Bình Yên Homestay', 'og:title' => wp_get_document_title(), 'og:description' => $desc, 'og:image' => $img, 'og:url' => $url ) as $k => $v ) {
			echo '<meta property="' . esc_attr( $k ) . '" content="' . esc_attr( $v ) . "\">\n";
		}
		if ( ! is_front_page() ) {
			return;
		}
		$p    = vby_prices();
		$data = array(
			'@context'      => 'https://schema.org',
			'@type'         => 'LodgingBusiness',
			'name'          => 'Vịnh Bình Yên Homestay',
			'url'           => home_url( '/' ),
			'image'         => vby_asset( 'img/facade.jpg' ),
			'telephone'     => vby_phone( 'tel' ),
			'email'         => vby_opt( 'email' ),
			'checkinTime'   => '14:00',
			'checkoutTime'  => '12:00',
			'numberOfRooms' => 5,
			'priceRange'    => vby_price( 'single' ) . ' – ' . vby_price( 'vip2' ),
			'address'       => array( '@type' => 'PostalAddress', 'streetAddress' => 'Thôn Vịnh Hòa, phường Sông Cầu', 'addressRegion' => 'Đắk Lắk', 'addressCountry' => 'VN' ),
			'sameAs'        => array( 'https://www.airbnb.com.vn/rooms/1486569382935756809', 'https://www.booking.com/hotel/vn/vinh-binh-yen-homestay-song-cau.vi.html', 'https://www.agoda.com/vinh-binh-yen-homestay-vinh-hoa-bay/hotel/song-cau-vn.html' ),
		);
		echo '<script type="application/ld+json">' . wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . "</script>\n";
	},
	5
);
