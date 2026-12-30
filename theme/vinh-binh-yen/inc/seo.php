<?php
/**
 * Mô tả trang, ảnh chia sẻ và dữ liệu có cấu trúc. Nhường chỗ khi đã cài Yoast hoặc Rank Math.
 *
 * @package VinhBinhYen
 */

defined( 'ABSPATH' ) || exit;

function vby_description() {
	if ( vby_is_en() ) {
		return is_singular( 'post' ) ? (string) get_post_meta( get_queried_object_id(), '_vby_excerpt_en', true ) : ( vby_en_pages()[ is_front_page() ? '' : vby_page_slug() ][2] ?? vby_en_pages()[''][2] );
	}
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
		$en   = vby_is_en();
		$url  = vby_alternates()[ $en ? 'en' : 'vi' ] ?? '';
		$img  = is_singular( 'post' ) && get_the_post_thumbnail_url() ? get_the_post_thumbnail_url( null, 'large' ) : vby_asset( 'img/facade.jpg' );
		$desc = vby_description();
		echo '<meta name="description" content="' . esc_attr( $desc ) . "\">\n";
		foreach ( array( 'og:type' => is_singular( 'post' ) ? 'article' : 'website', 'og:site_name' => $en ? 'Vinh Binh Yen Homestay' : 'Vịnh Bình Yên Homestay', 'og:locale' => $en ? 'en_US' : 'vi_VN', 'og:title' => wp_get_document_title(), 'og:description' => $desc, 'og:image' => $img, 'og:url' => $url ) as $k => $v ) {
			echo '<meta property="' . esc_attr( $k ) . '" content="' . esc_attr( $v ) . "\">\n";
		}
		echo '<meta name="twitter:card" content="summary_large_image">' . "\n";
		$graph = vby_schema();
		if ( $graph ) {
			echo '<script type="application/ld+json">' . wp_json_encode( array( '@context' => 'https://schema.org', '@graph' => $graph ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG ) . "</script>\n";
		}
	},
	5
);

/** Dữ liệu có cấu trúc: cơ sở lưu trú ở trang chủ, từng phòng, đường dẫn trang và bài viết. */
function vby_schema() {
	$en   = vby_is_en();
	$home = home_url( $en ? '/en/' : '/' );
	$id   = home_url( '/#homestay' );
	$alt  = vby_alternates();
	$url  = $alt[ $en ? 'en' : 'vi' ] ?? '';
	if ( is_front_page() ) {
		$am = $en ? array( 'Free WiFi', 'Air conditioning', 'Free parking', 'Shared kitchen', 'Washer-dryer', 'BBQ yard' ) : array( 'WiFi miễn phí', 'Điều hòa', 'Chỗ gửi xe miễn phí', 'Bếp chung', 'Máy giặt sấy', 'Sân BBQ' );
		return array(
			array(
				'@type'              => 'LodgingBusiness',
				'@id'                => $id,
				'name'               => $en ? 'Vinh Binh Yen Homestay' : 'Vịnh Bình Yên Homestay',
				'alternateName'      => $en ? 'Vịnh Bình Yên Homestay' : 'Vinh Binh Yen Homestay',
				'description'        => vby_description(),
				'url'                => $home,
				'image'              => array( vby_asset( 'img/facade.jpg' ), vby_asset( 'img/beach.jpg' ), vby_asset( 'img/viplounge.jpg' ) ),
				'telephone'          => vby_phone( 'tel' ),
				'email'              => vby_opt( 'email' ),
				'checkinTime'        => '14:00',
				'checkoutTime'       => '12:00',
				'numberOfRooms'      => 5,
				'priceRange'         => vby_price( 'single', 'day', $en ? 'en' : 'vi' ) . ' – ' . vby_price( 'vip2', 'day', $en ? 'en' : 'vi' ),
				'smokingAllowed'     => false,
				'availableLanguage'  => array( 'vi', 'en' ),
				'amenityFeature'     => array_map(
					function ( $n ) {
						return array( '@type' => 'LocationFeatureSpecification', 'name' => $n, 'value' => true );
					},
					$am
				),
				'address'            => array( '@type' => 'PostalAddress', 'streetAddress' => $en ? 'Vinh Hoa Hamlet, Song Cau Ward' : 'Thôn Vịnh Hòa, phường Sông Cầu', 'addressRegion' => $en ? 'Dak Lak' : 'Đắk Lắk', 'addressCountry' => 'VN' ),
				'sameAs'             => array( 'https://www.airbnb.com.vn/rooms/1486569382935756809', 'https://www.booking.com/hotel/vn/vinh-binh-yen-homestay-song-cau.vi.html', 'https://www.agoda.com/vinh-binh-yen-homestay-vinh-hoa-bay/hotel/song-cau-vn.html' ),
			),
		);
	}
	$out  = array();
	$name = preg_replace( '/ \| .*$/', '', wp_get_document_title() );
	if ( $url ) {
		$out[] = array(
			'@type'           => 'BreadcrumbList',
			'itemListElement' => array(
				array( '@type' => 'ListItem', 'position' => 1, 'name' => $en ? 'Home' : 'Trang chủ', 'item' => $home ),
				array( '@type' => 'ListItem', 'position' => 2, 'name' => $name, 'item' => $url ),
			),
		);
	}
	$room = vby_detail_room();
	if ( $room ) {
		$r     = array( 'single' => array( 12, 3, 'single' ), 'vip' => array( 40, 5, 'vip1' ), 'dorm' => array( 30, 6, 'dorm' ) )[ $room ];
		$out[] = array(
			'@type'            => 'HotelRoom',
			'name'             => $name,
			'description'      => vby_description(),
			'url'              => $url,
			'image'            => array_map(
				function ( $p ) {
					return vby_asset( 'img/' . $p[0] );
				},
				vby_gallery_data( $room )['main']
			),
			'floorSize'        => array( '@type' => 'QuantitativeValue', 'value' => $r[0], 'unitCode' => 'MTK' ),
			'occupancy'        => array( '@type' => 'QuantitativeValue', 'maxValue' => $r[1] ),
			'containedInPlace' => array( '@id' => $id ),
			'offers'           => array( '@type' => 'Offer', 'price' => vby_prices()[ $r[2] ]['day'], 'priceCurrency' => 'VND', 'url' => $alt ? home_url( $en ? '/en/book/' : '/dat-phong/' ) : $url ),
		);
	}
	if ( is_singular( 'post' ) ) {
		$p     = get_queried_object_id();
		$out[] = array(
			'@type'         => 'Article',
			'headline'      => $name,
			'datePublished' => get_the_date( DATE_W3C, $p ),
			'dateModified'  => get_the_modified_date( DATE_W3C, $p ),
			'image'         => get_the_post_thumbnail_url( $p, 'large' ) ? get_the_post_thumbnail_url( $p, 'large' ) : vby_asset( 'img/facade.jpg' ),
			'author'        => array( '@type' => 'Person', 'name' => 'Giang' ),
			'publisher'     => array( '@id' => $id ),
			'inLanguage'    => $en ? 'en' : 'vi',
		);
	}
	return $out;
}
