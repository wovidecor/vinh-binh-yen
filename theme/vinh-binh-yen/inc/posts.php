<?php
/**
 * Bài viết: thẻ bài trên trang chủ, trang Khám phá, và bản tiếng Anh của từng bài.
 *
 * @package VinhBinhYen
 */

defined( 'ABSPATH' ) || exit;

const VBY_SERIF = "font-family: 'Cormorant Garamond', serif; font-weight: 600";

/** In cặp chữ Việt – Anh. Thiếu bản tiếng Anh thì dùng tiếng Việt. */
function vby_t( $vi, $en = '' ) {
	$en = '' === trim( (string) $en ) ? $vi : $en;
	return '<span lang="vi">' . esc_html( $vi ) . '</span><span lang="en">' . esc_html( $en ) . '</span>';
}
function vby_post_title( $id ) {
	return vby_t( html_entity_decode( get_the_title( $id ), ENT_QUOTES ), get_post_meta( $id, '_vby_title_en', true ) );
}
function vby_post_excerpt( $id ) {
	return vby_t( html_entity_decode( wp_strip_all_tags( get_the_excerpt( $id ) ), ENT_QUOTES ), get_post_meta( $id, '_vby_excerpt_en', true ) );
}
function vby_is_host( $id ) {
	return has_category( 'nhat-ky-chu-nha', $id );
}
function vby_post_cat( $id ) {
	return vby_is_host( $id ) ? vby_t( 'Nhật ký chủ nhà', 'Host’s Journal' ) : vby_t( 'Cẩm nang quanh Vịnh Hòa', 'Local Guide' );
}
/** Bài mới có tiêu đề và tóm tắt, chưa có nội dung: hiện thẻ nhưng chưa cho bấm vào. */
function vby_post_ready( $id ) {
	return '' !== trim( (string) ( vby_is_en() ? get_post_meta( $id, '_vby_content_en', true ) : get_post_field( 'post_content', $id ) ) );
}
function vby_post_img( $id, $style, $class = '' ) {
	$src = get_the_post_thumbnail_url( $id, 'large' );
	$alt = $src ? get_post_meta( get_post_thumbnail_id( $id ), '_wp_attachment_image_alt', true ) : get_post_meta( $id, '_vby_img_alt', true );
	$has = (bool) $src;
	if ( ! $src ) {
		$own = get_post_meta( $id, '_vby_img', true );
		$src = vby_asset( 'img/' . ( $own ? $own : 'beach.jpg' ) );
	}
	$set = $has ? wp_get_attachment_image_srcset( get_post_thumbnail_id( $id ), 'large' ) : '';
	return '<img loading="lazy" decoding="async"' . ( $set ? ' srcset="' . esc_attr( $set ) . '" sizes="(max-width: 720px) 100vw, 600px"' : '' ) . ( $class ? ' class="' . esc_attr( $class ) . '"' : '' ) . ' src="' . esc_url( $src ) . '" alt="' . esc_attr( $alt ) . '" style="' . esc_attr( $style ) . '">';
}
/** Tiêu đề có liên kết nếu bài đã có nội dung. */
function vby_post_link( $id ) {
	$t = vby_post_title( $id );
	return vby_post_ready( $id ) ? '<a href="' . esc_url( get_permalink( $id ) ) . '" style="color: inherit; text-decoration: none">' . $t . '</a>' : $t;
}
function vby_post_soon( $id ) {
	return vby_post_ready( $id ) ? '' : ' · ' . vby_t( 'sắp đăng', 'coming soon' );
}
function vby_post_ids( $n, $not = array() ) {
	$q = array( 'posts_per_page' => $n, 'fields' => 'ids', 'post__not_in' => $not );
	if ( vby_is_en() ) { // Bản tiếng Anh chỉ liệt kê bài đã có tiêu đề tiếng Anh.
		$q['meta_query'] = array( array( 'key' => '_vby_title_en', 'value' => '', 'compare' => '!=' ) ); // phpcs:ignore WordPress.DB.SlowDBQuery
	}
	return get_posts( $q );
}
/** Bài nhật ký mới nhất, dùng cho nút "Đọc bài viết". */
function vby_story_url() {
	$ids = get_posts( array( 'posts_per_page' => 1, 'fields' => 'ids', 'category_name' => 'nhat-ky-chu-nha' ) );
	return $ids ? get_permalink( $ids[0] ) : home_url( '/kham-pha/' );
}

/* phpcs:disable WordPress.Security.EscapeOutput -- các hàm vby_post_* đã làm sạch dữ liệu */

/** Trang chủ máy tính: ba bài mới nhất. */
function vby_posts_grid() {
	echo '<div style="margin-top: 48px; display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 310px), 1fr)); gap: 40px 28px">';
	foreach ( vby_post_ids( 3 ) as $id ) {
		echo '<vb-if data-if="' . ( vby_is_host( $id ) ? 'showHost' : 'showGuide' ) . '"><article><div style="overflow: hidden; border-radius: 4px; aspect-ratio: 16 / 11">' . vby_post_img( $id, 'width: 100%; height: 100%; object-fit: cover; display: block', 'zoom' ) . '</div>';
		echo '<p style="margin: 18px 0 0; font-size: 14px; font-weight: 500; color: #17616A">' . vby_post_cat( $id ) . vby_post_soon( $id ) . '</p>';
		echo '<h3 style="margin: 6px 0 0; ' . VBY_SERIF . '; font-size: 28px; line-height: 1.22; color: #0C3B44">' . vby_post_link( $id ) . '</h3>';
		echo '<p style="margin: 10px 0 0; font-size: 15px; color: #41595E">' . vby_post_excerpt( $id ) . '</p></article></vb-if>';
	}
	echo '</div>';
}

/** Thứ tự bài khi cần một bài nhật ký đứng đầu. */
function vby_posts_lead_first( $n ) {
	$ids  = vby_post_ids( $n );
	$lead = array_values( array_filter( $ids, 'vby_is_host' ) );
	$lead = $lead ? $lead[0] : ( $ids[0] ?? 0 );
	return array( $lead, array_values( array_diff( $ids, array( $lead ) ) ) );
}

/** Trang chủ di động: một bài lớn, hai bài nhỏ. */
function vby_posts_mobile() {
	list( $lead, $rest ) = vby_posts_lead_first( 3 );
	if ( ! $lead ) {
		return;
	}
	echo '<article>' . vby_post_img( $lead, 'width: 100%; aspect-ratio: 4 / 3; object-fit: cover; border-radius: 4px; display: block' ) . '<p style="margin: 14px 0 4px; font-size: 14px; font-weight: 500; color: #17616A">' . vby_post_cat( $lead ) . vby_post_soon( $lead ) . '</p><h3 style="margin: 0; ' . VBY_SERIF . '; font-size: 28px; line-height: 1.2; color: #0C3B44">' . vby_post_link( $lead ) . '</h3></article>';
	foreach ( $rest as $id ) {
		echo '<article style="display: grid; grid-template-columns: 104px 1fr; gap: 16px; align-items: center; padding-top: 16px; margin-top: 16px; border-top: 1px solid #C9DAD7">' . vby_post_img( $id, 'width: 104px; height: 104px; object-fit: cover; border-radius: 4px; display: block' ) . '<h3 style="margin: 0; ' . VBY_SERIF . '; font-size: 23px; line-height: 1.2; color: #0C3B44">' . vby_post_link( $id ) . '</h3></article>';
	}
}

/** Trang Khám phá. */
function vby_posts_archive() {
	list( $lead, $rest ) = vby_posts_lead_first( 60 );
	if ( ! $lead ) {
		echo '<p style="margin-top: 36px">' . vby_t( 'Chưa có bài viết nào.', 'No posts yet.' ) . '</p>';
		return;
	}
	echo '<vb-if data-if="' . ( vby_is_host( $lead ) ? 'showHost' : 'showGuide' ) . '"><article style="margin-top: 36px; display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 420px), 1fr)); gap: 28px 56px; align-items: center">' . vby_post_img( $lead, 'width: 100%; aspect-ratio: 4 / 3; object-fit: cover; border-radius: 4px; display: block' );
	echo '<div><p style="margin: 0; font-size: 14px; font-weight: 500; color: #17616A">' . vby_post_cat( $lead ) . vby_post_soon( $lead ) . '</p><h2 style="' . VBY_SERIF . '; line-height: 1.12; color: #0C3B44; text-wrap: balance; margin: 8px 0 14px; font-size: clamp(32px, 3.6vw, 48px)">' . vby_post_link( $lead ) . '</h2><p style="margin: 0 0 22px; color: #41595E">' . vby_post_excerpt( $lead ) . '</p>';
	if ( vby_post_ready( $lead ) ) {
		echo '<a class="btn sea" href="' . esc_url( get_permalink( $lead ) ) . '" style="display: inline-flex; align-items: center; justify-content: center; box-sizing: border-box; min-height: 50px; padding: 0 26px; border-radius: 4px; font-weight: 500; text-decoration: none; background: #17616A; color: #fff">' . vby_t( 'Đọc bài viết', 'Read the story' ) . '</a>';
	}
	echo '</div></article></vb-if><div style="margin-top: 64px; display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 420px), 1fr)); gap: 40px 28px">';
	foreach ( $rest as $id ) {
		echo '<vb-if data-if="' . ( vby_is_host( $id ) ? 'showHost' : 'showGuide' ) . '"><article>' . vby_post_img( $id, 'width: 100%; aspect-ratio: 16 / 10; object-fit: cover; border-radius: 4px; display: block' ) . '<p style="margin: 18px 0 6px; font-size: 14px; font-weight: 500; color: #17616A">' . vby_post_cat( $id ) . vby_post_soon( $id ) . '</p><h3 style="margin: 0; ' . VBY_SERIF . '; font-size: 30px; line-height: 1.2; color: #0C3B44">' . vby_post_link( $id ) . '</h3><p style="margin: 10px 0 0; color: #41595E; font-size: 15px">' . vby_post_excerpt( $id ) . '</p></article></vb-if>';
	}
	echo '</div>';
}

/** Cuối bài: hai bài khác. */
function vby_posts_next( $not ) {
	$ids = vby_post_ids( 2, array( $not ) );
	if ( ! $ids ) {
		return;
	}
	echo '<h2 style="margin: 0; ' . VBY_SERIF . '; line-height: 1.12; color: #0C3B44; font-size: 40px">' . vby_t( 'Đọc tiếp', 'Read next' ) . '</h2><div style="margin-top: 28px; display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 420px), 1fr)); gap: 32px 28px">';
	foreach ( $ids as $id ) {
		echo '<article style="display: grid; grid-template-columns: 150px 1fr; gap: 22px; align-items: center">' . vby_post_img( $id, 'width: 100%; aspect-ratio: 1; object-fit: cover; border-radius: 4px; display: block' ) . '<div><p style="margin: 0 0 4px; font-size: 14px; font-weight: 500; color: #17616A">' . vby_post_cat( $id ) . vby_post_soon( $id ) . '</p><h3 style="margin: 0; ' . VBY_SERIF . '; line-height: 1.2; color: #0C3B44; font-size: 26px">' . vby_post_link( $id ) . '</h3></div></article>';
	}
	echo '</div>';
}
/* phpcs:enable */

/* ---------- Ô nhập bản tiếng Anh trong màn hình soạn bài ---------- */
add_action(
	'add_meta_boxes_post',
	function () {
		add_meta_box( 'vby-en', 'Bản tiếng Anh (có tiêu đề và nội dung thì bài mới xuất hiện ở /en/)', 'vby_en_box', 'post', 'normal', 'high' );
	}
);
function vby_en_box( $post ) {
	wp_nonce_field( 'vby_en', 'vby_en_nonce' );
	echo '<p><label>Tiêu đề<br><input type="text" name="vby_title_en" style="width:100%" value="' . esc_attr( get_post_meta( $post->ID, '_vby_title_en', true ) ) . '"></label></p><p><label>Tóm tắt<br><textarea name="vby_excerpt_en" rows="2" style="width:100%">' . esc_textarea( get_post_meta( $post->ID, '_vby_excerpt_en', true ) ) . '</textarea></label></p>';
	wp_editor( get_post_meta( $post->ID, '_vby_content_en', true ), 'vby_content_en', array( 'textarea_rows' => 12 ) );
}
add_action(
	'save_post_post',
	function ( $id ) {
		if ( ! isset( $_POST['vby_en_nonce'] ) || ! wp_verify_nonce( sanitize_key( $_POST['vby_en_nonce'] ), 'vby_en' ) || ! current_user_can( 'edit_post', $id ) || wp_is_post_autosave( $id ) ) {
			return;
		}
		update_post_meta( $id, '_vby_title_en', sanitize_text_field( wp_unslash( $_POST['vby_title_en'] ?? '' ) ) );
		update_post_meta( $id, '_vby_excerpt_en', sanitize_textarea_field( wp_unslash( $_POST['vby_excerpt_en'] ?? '' ) ) );
		update_post_meta( $id, '_vby_content_en', wp_kses_post( wp_unslash( $_POST['vby_content_en'] ?? '' ) ) );
	}
);
