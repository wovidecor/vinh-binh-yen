<?php
/**
 * Giao diện Vịnh Bình Yên.
 *
 * @package VinhBinhYen
 */

defined( 'ABSPATH' ) || exit;

define( 'VBY_THEME_VERSION', '1.1.0' );

require get_template_directory() . '/inc/fallback.php';
require get_template_directory() . '/inc/gallery.php';
require get_template_directory() . '/inc/posts.php';
require get_template_directory() . '/inc/seo.php';
require get_template_directory() . '/inc/setup.php';

add_action(
	'after_setup_theme',
	function () {
		add_theme_support( 'title-tag' );
		add_theme_support( 'post-thumbnails' );
		add_theme_support( 'html5', array( 'style', 'script', 'gallery', 'caption' ) );
		add_theme_support( 'align-wide' );
		add_theme_support( 'responsive-embeds' );
	}
);

/** Đường dẫn ảnh, video của giao diện. */
function vby_asset( $file ) {
	return get_template_directory_uri() . '/assets/' . $file;
}

/** Trang đang mở, theo đường dẫn: phong-nghi, dat-phong... Trang chủ là chuỗi rỗng. */
function vby_page_slug() {
	if ( is_front_page() ) {
		return '';
	}
	if ( is_singular( 'post' ) || is_home() || is_category() || is_archive() ) {
		return 'kham-pha';
	}
	return is_page() ? (string) get_post_field( 'post_name', get_queried_object_id() ) : 'khac';
}

/** Đánh dấu mục menu đang mở. */
function vby_current( $slug ) {
	$here = vby_page_slug();
	if ( 0 === strpos( $here, 'phong-' ) ) {
		$here = 'phong-nghi';
	}
	if ( $here === $slug ) {
		echo 'aria-current="page"';
	}
}

/** Trang chi tiết phòng: phòng nào. */
function vby_detail_room() {
	return array( 'phong-don' => 'single', 'phong-vip' => 'vip', 'phong-dorm' => 'dorm' )[ vby_page_slug() ] ?? '';
}

add_action(
	'wp_enqueue_scripts',
	function () {
		wp_enqueue_style( 'vby-fonts', 'https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@300;400;500;600&family=Cormorant+Garamond:ital,wght@0,500;0,600;1,500&family=Patrick+Hand&display=swap', array(), null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters
		wp_enqueue_style( 'vby-site', vby_asset( 'css/site.css' ), array(), VBY_THEME_VERSION );
		if ( ! is_singular( 'post' ) ) {
			wp_dequeue_style( 'wp-block-library' );
		}
		wp_enqueue_script( 'vby-engine', vby_asset( 'js/engine.js' ), array(), VBY_THEME_VERSION, true );
		wp_enqueue_script( 'vby-site', vby_asset( 'js/site.js' ), array( 'vby-engine' ), VBY_THEME_VERSION, true );
		$slug = vby_page_slug();
		if ( 'dat-phong' === $slug ) {
			wp_enqueue_script( 'vby-booking', vby_asset( 'js/booking.js' ), array( 'vby-site' ), VBY_THEME_VERSION, true );
		}
		if ( vby_detail_room() ) {
			wp_enqueue_script( 'vby-gallery', vby_asset( 'js/gallery.js' ), array(), VBY_THEME_VERSION, true );
		}
		$ready = function_exists( 'vby_busy' );
		$data  = array(
			'page'    => $slug,
			'room'    => vby_detail_room(),
			'assets'  => vby_asset( '' ),
			'api'     => $ready ? rest_url( 'vby/v1/' ) : '',
			'busy'    => $ready ? vby_busy() : array(),
			'stale'   => $ready ? vby_stale() : false,
			'prices'  => vby_prices(),
			'siteKey' => $ready && vby_use_turnstile() ? vby_opt( 'turnstile_site' ) : '',
			'phone'   => array( 'show' => vby_phone(), 'intl' => vby_phone( 'intl' ), 'wa' => vby_phone( 'wa' ) ),
		);
		wp_add_inline_script( 'vby-engine', 'window.VBY = ' . wp_json_encode( $data, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE ) . ';', 'before' );
	},
	20
);

/** Chọn ngôn ngữ trước khi trang hiện ra, để không bị nháy chữ. */
add_action(
	'wp_head',
	function () {
		echo "<script>(function(){try{var q=new URLSearchParams(location.search).get('lang'),s=q==='en'||q==='vi'?q:localStorage.getItem('vby-lang');if(s==='en')document.documentElement.lang='en';if(q)localStorage.setItem('vby-lang',s)}catch(e){}})()</script>\n";
	},
	1
);
add_filter(
	'wp_resource_hints',
	function ( $urls, $type ) {
		if ( 'preconnect' === $type ) {
			$urls[] = array( 'href' => 'https://fonts.gstatic.com', 'crossorigin' );
		}
		return $urls;
	},
	10,
	2
);

// Bỏ những phần WordPress tự thêm mà trang không dùng.
remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
remove_action( 'wp_print_styles', 'print_emoji_styles' );
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'show_admin_bar', '__return_false' );

/** In một phần giao diện. */
function vby_part( $name ) {
	get_template_part( 'parts/' . $name );
}
