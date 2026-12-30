<?php
/**
 * Ảnh chị tải lên từ wp-admin: tự thu nhỏ, đổi sang WebP và chia ba cỡ, để trang có nhiều ảnh vẫn nhẹ.
 *
 * Ảnh gốc từ máy ảnh hoặc điện thoại không giữ lại trên web. Bản gốc nên lưu ở Google Drive.
 *
 * @package VinhBinhYen
 */

defined( 'ABSPATH' ) || exit;

// Cạnh dài lớn nhất 1600px: đủ nét khi mở lớn trên máy tính.
add_filter(
	'big_image_size_threshold',
	function () {
		return 1600;
	}
);
add_filter(
	'image_editor_output_format',
	function ( $f ) {
		return array_merge( (array) $f, array( 'image/jpeg' => 'image/webp', 'image/heic' => 'image/webp', 'image/heif' => 'image/webp' ) );
	}
);
add_filter(
	'wp_editor_set_quality',
	function ( $q, $mime ) {
		return 'image/webp' === $mime ? 78 : $q;
	},
	10,
	2
);
// Chỉ tạo các cỡ web thật sự dùng.
add_filter(
	'intermediate_image_sizes_advanced',
	function ( $s ) {
		return array(
			'thumbnail' => array( 'width' => 150, 'height' => 150, 'crop' => true ),
			'medium'    => array( 'width' => 640, 'height' => 0, 'crop' => false ),
			'large'     => array( 'width' => 960, 'height' => 0, 'crop' => false ),
		);
	}
);
// Bỏ file gốc nặng sau khi đã có bản 1600px.
add_filter(
	'wp_generate_attachment_metadata',
	function ( $meta, $id ) {
		if ( ! empty( $meta['original_image'] ) ) {
			$old = wp_get_original_image_path( $id );
			if ( $old && $old !== get_attached_file( $id ) && is_file( $old ) ) {
				wp_delete_file( $old );
				unset( $meta['original_image'] );
			}
		}
		return $meta;
	},
	99,
	2
);

/** Ảnh trong bài tiếng Việt, dùng lại cho bài tiếng Anh khi phần tiếng Anh chưa chèn ảnh. */
function vby_post_photos( $id ) {
	$out = '';
	foreach ( parse_blocks( (string) get_post_field( 'post_content', $id ) ) as $b ) {
		if ( in_array( $b['blockName'], array( 'core/gallery', 'core/image' ), true ) ) {
			$out .= preg_replace( '#<figcaption.*?</figcaption>#s', '', render_block( $b ) );
		}
	}
	return wp_filter_content_tags( $out );
}

// Một số app chỉnh ảnh trên điện thoại ghi đoạn mã vào phần chú thích của ảnh. Không đưa đoạn đó lên bài viết.
add_filter(
	'wp_read_image_metadata',
	function ( $m ) {
		foreach ( array( 'caption', 'title' ) as $k ) {
			if ( isset( $m[ $k ] ) && '{' === substr( ltrim( (string) $m[ $k ] ), 0, 1 ) ) {
				$m[ $k ] = '';
			}
		}
		return $m;
	}
);

// Ảnh trong thư viện chỉ chiếm nửa màn hình điện thoại, nên trình duyệt chọn bản nhỏ.
add_filter(
	'render_block_core/gallery',
	function ( $html ) {
		return preg_replace( '#<img (?![^>]*\bsizes=)#', '<img sizes="(max-width: 720px) 50vw, 340px" ', $html );
	}
);
