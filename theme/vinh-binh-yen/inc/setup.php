<?php
/**
 * Lần đầu bật giao diện: tạo các trang, chuyên mục và ba bài viết. Chạy lại cũng không tạo trùng.
 *
 * @package VinhBinhYen
 */

defined( 'ABSPATH' ) || exit;

function vby_seed() {
	$pages = array(
		'trang-chu'  => 'Trang chủ',
		'phong-nghi' => 'Phòng nghỉ',
		'phong-don'  => 'Phòng Đơn 1 Giường 1m6',
		'phong-vip'  => 'Phòng VIP',
		'phong-dorm' => 'Phòng Dorm 4 Giường 2 Toilet',
		'dich-vu'    => 'Dịch vụ',
		'kham-pha'   => 'Khám phá & Blog',
		'hoi-dap'    => 'Hỏi đáp & Chỉ đường',
		'dat-phong'  => 'Đặt phòng',
	);
	foreach ( $pages as $slug => $title ) {
		$have = get_page_by_path( $slug );
		$id   = $have ? $have->ID : wp_insert_post( array( 'post_type' => 'page', 'post_status' => 'publish', 'post_name' => $slug, 'post_title' => $title, 'post_content' => '' ) );
		if ( 'trang-chu' === $slug ) {
			update_option( 'show_on_front', 'page' );
			update_option( 'page_on_front', $id );
		}
	}
	if ( ! get_option( 'permalink_structure' ) ) {
		global $wp_rewrite;
		$wp_rewrite->set_permalink_structure( '/%postname%/' );
	}
	flush_rewrite_rules();

	if ( get_option( 'vby_seeded' ) ) {
		return;
	}
	update_option( 'vby_seeded', 1, false );
	update_option( 'blogdescription', 'Homestay bên bờ biển Vịnh Hòa' );
	update_option( 'timezone_string', 'Asia/Ho_Chi_Minh' );
	$cat = array();
	foreach ( array( 'nhat-ky-chu-nha' => 'Nhật ký chủ nhà', 'cam-nang' => 'Cẩm nang quanh Vịnh Hòa' ) as $slug => $name ) {
		$t            = term_exists( $slug, 'category' );
		$t            = $t ? $t : wp_insert_term( $name, 'category', array( 'slug' => $slug ) );
		$cat[ $slug ] = is_wp_error( $t ) ? 0 : (int) $t['term_id'];
	}
	// Bài mẫu "Hello world!" và trang mẫu của WordPress.
	foreach ( array( get_page_by_path( 'hello-world', OBJECT, 'post' ), get_page_by_path( 'sample-page' ) ) as $sample ) {
		if ( $sample ) {
			wp_trash_post( $sample->ID );
		}
	}
	$read = function ( $f ) {
		return str_replace( '%IMG%', get_template_directory_uri() . '/assets/img', file_get_contents( get_template_directory() . '/inc/' . $f ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions
	};
	$posts = array(
		array( 'Ăn gì quanh Vịnh Hòa? Gợi ý quán ngon của dân bản địa', 'Where to eat in Vinh Hoa: a local food guide', 'Từ bánh hỏi lòng heo buổi sáng đến quán hải sản tươi ngon giá hợp lý ngay sát bờ vịnh.', 'From traditional morning noodles to breezy seafood spots right by the bay.', 'cam-nang', 'kitchen.jpg', 'Căn bếp gạch bông với kệ gia vị bên cửa sổ', '', '' ),
		array( 'Câu chuyện nhỏ phía sau mái nhà gỗ Vịnh Bình Yên', 'The little story behind Vinh Binh Yen wooden cottage', 'Những buổi sáng đón ghe cá về và hành trình tự tay trồng từng hàng dừa xanh trước hiên.', 'Morning visits to the fishing boats and planting every coconut palm by our porch.', 'nhat-ky-chu-nha', 'facade.jpg', 'Mặt tiền ghép gỗ nhiều màu của Vịnh Bình Yên, xe máy trước cổng', $read( 'story-vi.html' ), $read( 'story-en.html' ) ),
		array( '5 bãi biển hoang sơ quanh Vịnh Hòa đáng ghé thăm', '5 untouched beaches around Vinh Hoa worth visiting', 'Hướng dẫn đường đi đến Bãi Từ Nham, Bãi Nồm và thời điểm ánh sáng đẹp nhất trong ngày.', 'Directions to Tu Nham Beach, Bai Nom, and the best morning light for photos.', 'cam-nang', 'beach.jpg', 'Bãi biển Vịnh Hòa với sóng trắng và núi xanh', '', '' ),
	);
	foreach ( $posts as $i => $p ) {
		wp_insert_post(
			array(
				'post_title'    => $p[0],
				'post_excerpt'  => $p[2],
				'post_content'  => wp_slash( $p[7] ),
				'post_status'   => 'publish',
				'post_date'     => wp_date( 'Y-m-d H:i:s', time() - ( 3 - $i ) * 60 ),
				'post_category' => array( $cat[ $p[4] ] ),
				'meta_input'    => array( '_vby_title_en' => $p[1], '_vby_excerpt_en' => $p[3], '_vby_img' => $p[5], '_vby_img_alt' => $p[6], '_vby_content_en' => wp_slash( $p[8] ) ),
			)
		);
	}
}
add_action( 'after_switch_theme', 'vby_seed' );
