<?php
/**
 * Bản tiếng Anh ở địa chỉ riêng /en/, để Google lập chỉ mục từng ngôn ngữ.
 *
 * Mỗi trang vẫn chỉ có một file giao diện chứa cả hai thứ tiếng. Trước khi gửi cho khách,
 * phần không thuộc ngôn ngữ đang xem được bỏ khỏi HTML, liên kết được đổi sang địa chỉ cùng ngôn ngữ.
 *
 * @package VinhBinhYen
 */

defined( 'ABSPATH' ) || exit;

/** Trang tiếng Việt => địa chỉ tiếng Anh, tiêu đề và mô tả hiện trên Google. */
function vby_en_pages() {
	$from = vby_price( 'single', 'day', 'en' );
	return array(
		''           => array( '', 'Vinh Hoa Beach Homestay, Phu Yen Vietnam | Vinh Binh Yen', "A 5-room wooden beach homestay in Vinh Hoa fishing village, Phu Yen, on the quiet coast between Quy Nhon and Tuy Hoa. Rooms from $from a night. Book direct." ),
		'phong-nghi' => array( 'rooms', 'Rooms & Prices | Beach Homestay in Song Cau, Phu Yen', "Single rooms from $from, a VIP room with a wooden bathtub and a private 4-bed group room, 3 minutes’ walk from Vinh Hoa Beach. See live availability." ),
		'phong-don'  => array( 'single-room', "Single Room from $from | Vinh Hoa Beach, Phu Yen", 'A 12 m² ensuite room with a 1.6 m bed, air conditioning and WiFi, opening onto a shared veranda and sand yard. 3 minutes’ walk from Vinh Hoa Beach.' ),
		'phong-vip'  => array( 'vip-room', 'VIP Room with Wooden Bathtub | Vinh Hoa Beach, Phu Yen', 'A 40 m² wooden loft room with lounge, wooden bathtub and one or two beds, for couples and families of up to 4 adults. By Vinh Hoa Beach, Song Cau.' ),
		'phong-dorm' => array( 'group-room', 'Private Group Room, 4 Beds | Vinh Hoa Beach, Phu Yen', 'A 30 m² room rented whole to your group: 4 beds, 2 toilets and a door onto the veranda. For friends and families near Vinh Hoa Beach, Phu Yen.' ),
		'dich-vu'    => array( 'things-to-do', 'Things to Do in Vinh Hoa, Phu Yen: SUP, Squid Fishing', 'Sunrise SUP, night squid fishing, a fishing village walk, beach BBQ, scooter rental and Quy Nhon or Tuy Hoa airport transfers from our homestay.' ),
		'kham-pha'   => array( 'vinh-hoa-beach', 'Vinh Hoa Beach, Vietnam: A Guide from Your Local Host', 'Where Vinh Hoa Beach is, how to get there from Quy Nhon and Tuy Hoa, the best time to visit, and what to see nearby: Tu Nham, Xuan Dai Bay, Ganh Da Dia.' ),
		'hoi-dap'    => array( 'getting-here', 'How to Get to Vinh Hoa Beach from Quy Nhon & Tuy Hoa', 'Directions to Vinh Hoa Beach, Song Cau, from Phu Cat and Tuy Hoa airports, plus check-in times, deposit, cancellation, parking, ATMs and cooking.' ),
		'dat-phong'  => array( 'book', 'Book Direct | Vinh Binh Yen Homestay, Vinh Hoa Beach', 'Choose a room, check live dates and send a booking request to Vinh Binh Yen homestay at Vinh Hoa Beach, Phu Yen, Vietnam.' ),
	);
}

function vby_is_en() {
	static $en = null;
	if ( null === $en ) {
		$path = (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH );
		$base = (string) wp_parse_url( home_url(), PHP_URL_PATH );
		$en   = (bool) preg_match( '#^' . preg_quote( rtrim( $base, '/' ), '#' ) . '/en(/|$)#', $path );
	}
	return $en;
}

/** Địa chỉ tiếng Anh của một bài viết. Trả về chuỗi rỗng khi bài chưa có bản tiếng Anh. */
function vby_en_post_url( $id ) {
	if ( '' === trim( (string) get_post_meta( $id, '_vby_content_en', true ) ) ) {
		return '';
	}
	$slug = sanitize_title( (string) get_post_meta( $id, '_vby_title_en', true ) );
	return $slug ? home_url( '/en/journal/' . $slug . '/' ) : '';
}

/** Địa chỉ của trang đang mở theo từng ngôn ngữ. */
function vby_alternates() {
	if ( is_404() ) {
		return array();
	}
	if ( is_singular( 'post' ) ) {
		$id = get_queried_object_id();
		return array_filter( array( 'vi' => get_permalink( $id ), 'en' => vby_en_post_url( $id ) ) );
	}
	$slug  = is_front_page() ? '' : vby_page_slug();
	$pages = vby_en_pages();
	if ( ! isset( $pages[ $slug ] ) || ( ! is_front_page() && ! is_page() ) ) {
		return array();
	}
	return array(
		'vi' => home_url( '' === $slug ? '/' : "/$slug/" ),
		'en' => home_url( '/en/' . ( $pages[ $slug ][0] ? $pages[ $slug ][0] . '/' : '' ) ),
	);
}

/** Nút VI | EN, là liên kết thật để Google đi theo được. */
function vby_lang_switch( $style ) {
	$alt = vby_alternates();
	$now = vby_is_en() ? 'en' : 'vi';
	foreach ( array( 'vi' => '/', 'en' => '/en/' ) as $l => $home ) {
		echo '<a class="vby-lang" data-keep href="' . esc_url( $alt[ $l ] ?? home_url( $home ) ) . '" hreflang="' . esc_attr( $l ) . '"' . ( $l === $now ? ' aria-current="true"' : '' ) . ' aria-label="' . ( 'vi' === $l ? 'Tiếng Việt' : 'English' ) . '" style="' . esc_attr( $style ) . '; text-decoration: ' . ( $l === $now ? 'underline' : 'none' ) . '">' . esc_html( strtoupper( $l ) ) . '</a>';
	}
}

/* ---------- Địa chỉ ---------- */
add_action(
	'init',
	function () {
		add_rewrite_rule( '^en/?$', 'index.php?page_id=' . (int) get_option( 'page_on_front' ) . '&vby_en=1', 'top' );
		add_rewrite_rule( '^en/journal/([^/]+)/?$', 'index.php?vby_en=1&vby_en_post=$matches[1]', 'top' );
		foreach ( vby_en_pages() as $vi => $p ) {
			if ( $vi ) {
				add_rewrite_rule( '^en/' . $p[0] . '/?$', 'index.php?pagename=' . $vi . '&vby_en=1', 'top' );
			}
		}
		$mark = VBY_THEME_VERSION . '-' . get_option( 'page_on_front' );
		if ( get_option( 'vby_rules' ) !== $mark && get_option( 'permalink_structure' ) ) {
			flush_rewrite_rules( false );
			update_option( 'vby_rules', $mark );
		}
	},
	20
);
add_filter(
	'query_vars',
	function ( $v ) {
		return array_merge( $v, array( 'vby_en', 'vby_en_post' ) );
	}
);
add_filter(
	'request',
	function ( $q ) {
		if ( empty( $q['vby_en_post'] ) ) {
			return $q;
		}
		foreach ( get_posts( array( 'numberposts' => -1, 'fields' => 'ids', 'meta_key' => '_vby_title_en' ) ) as $id ) { // phpcs:ignore WordPress.DB.SlowDBQuery
			if ( sanitize_title( get_post_meta( $id, '_vby_title_en', true ) ) === $q['vby_en_post'] && vby_en_post_url( $id ) ) {
				return array( 'name' => get_post_field( 'post_name', $id ), 'vby_en' => 1 );
			}
		}
		return array( 'error' => '404' );
	}
);
add_filter(
	'redirect_canonical',
	function ( $to ) {
		return vby_is_en() ? false : $to;
	}
);
add_action(
	'template_redirect',
	function () {
		// Liên kết kiểu cũ ?lang=en chuyển hẳn sang địa chỉ mới.
		$l = isset( $_GET['lang'] ) ? sanitize_key( $_GET['lang'] ) : ''; // phpcs:ignore WordPress.Security.NonceVerification
		if ( in_array( $l, array( 'en', 'vi' ), true ) ) {
			$alt = vby_alternates();
			if ( isset( $alt[ $l ] ) ) {
				wp_safe_redirect( $alt[ $l ], 301 );
				exit;
			}
		}
		if ( ! is_feed() && ! is_robots() ) {
			ob_start( 'vby_one_language' );
		}
	},
	99
);

/* ---------- Thẻ trong <head> ---------- */
add_filter(
	'pre_get_document_title',
	function ( $t ) {
		if ( ! vby_is_en() ) {
			return $t;
		}
		if ( is_singular( 'post' ) ) {
			return get_post_meta( get_queried_object_id(), '_vby_title_en', true ) . ' | Vinh Binh Yen Homestay';
		}
		$slug = is_front_page() ? '' : vby_page_slug();
		return is_404() ? 'Page not found | Vinh Binh Yen Homestay' : ( vby_en_pages()[ $slug ][1] ?? $t );
	},
	99
);
add_filter(
	'get_canonical_url',
	function ( $url ) {
		return vby_is_en() ? ( vby_alternates()['en'] ?? $url ) : $url;
	}
);
add_action(
	'wp_head',
	function () {
		$alt = vby_alternates();
		if ( count( $alt ) < 2 ) {
			return;
		}
		foreach ( array( 'vi' => $alt['vi'], 'en' => $alt['en'], 'x-default' => $alt['en'] ) as $l => $u ) {
			echo '<link rel="alternate" hreflang="' . esc_attr( $l ) . '" href="' . esc_url( $u ) . "\">\n";
		}
	},
	2
);

/* ---------- Sơ đồ trang (wp-sitemap.xml) có thêm các trang tiếng Anh ---------- */
add_action(
	'init',
	function () {
		if ( ! class_exists( 'WP_Sitemaps_Provider' ) ) {
			return;
		}
		wp_register_sitemap_provider(
			'english',
			new class() extends WP_Sitemaps_Provider {
				public function __construct() {
					$this->name        = 'english';
					$this->object_type = 'english';
				}
				public function get_url_list( $page_num, $object_subtype = '' ) {
					$list = array();
					foreach ( vby_en_pages() as $p ) {
						$list[] = array( 'loc' => home_url( '/en/' . ( $p[0] ? $p[0] . '/' : '' ) ) );
					}
					foreach ( get_posts( array( 'numberposts' => 1000, 'fields' => 'ids' ) ) as $id ) {
						$u = vby_en_post_url( $id );
						if ( $u ) {
							$list[] = array( 'loc' => $u, 'lastmod' => get_post_modified_time( DATE_W3C, true, $id ) );
						}
					}
					return $list;
				}
				public function get_max_num_pages( $object_subtype = '' ) {
					return 1;
				}
			}
		);
	}
);

/* ---------- Mỗi trang chỉ còn một thứ tiếng ---------- */

/** Bỏ mọi khối <span lang="xx"> hoặc <div lang="xx">, kể cả phần lồng bên trong. */
function vby_drop_lang( $html, $lang ) {
	$out = '';
	$pos = 0;
	while ( preg_match( '#<(span|div) lang="' . $lang . '">#', $html, $m, PREG_OFFSET_CAPTURE, $pos ) ) {
		$start = $m[0][1];
		$tag   = $m[1][0];
		$out  .= substr( $html, $pos, $start - $pos );
		$at    = $start + strlen( $m[0][0] );
		$depth = 1;
		while ( $depth && preg_match( '#<(/?)' . $tag . '\b[^>]*>#', $html, $n, PREG_OFFSET_CAPTURE, $at ) ) {
			$depth += $n[1][0] ? -1 : 1;
			$at     = $n[0][1] + strlen( $n[0][0] );
		}
		$pos = $at;
	}
	return $out . substr( $html, $pos );
}

function vby_one_language( $html ) {
	if ( false === stripos( $html, '<html' ) ) {
		return $html;
	}
	if ( ! vby_is_en() ) {
		return vby_drop_lang( $html, 'en' );
	}
	$html = vby_drop_lang( $html, 'vi' );
	$html = str_replace( '<div id="vby" data-lang="vi"', '<div id="vby" data-lang="en"', $html );

	// Liên kết sang trang cùng ngôn ngữ, trừ nút đổi ngôn ngữ.
	$map = array();
	foreach ( vby_en_pages() as $vi => $p ) {
		$map[ home_url( '' === $vi ? '/' : "/$vi/" ) ] = home_url( '/en/' . ( $p[0] ? $p[0] . '/' : '' ) );
	}
	foreach ( get_posts( array( 'numberposts' => 1000, 'fields' => 'ids' ) ) as $id ) {
		$u = vby_en_post_url( $id );
		if ( $u ) {
			$map[ get_permalink( $id ) ] = $u;
		}
	}
	$html = preg_replace_callback(
		'#<a\b([^>]*?)\bhref="([^"\#]*)(\#[^"]*)?"#',
		function ( $m ) use ( $map ) {
			$u = html_entity_decode( $m[2] );
			return false !== strpos( $m[1], 'data-keep' ) || ! isset( $map[ $u ] ) ? $m[0] : '<a' . $m[1] . 'href="' . esc_url( $map[ $u ] ) . ( $m[3] ?? '' ) . '"';
		},
		$html
	);
	$html = str_replace( array( 'https://www.airbnb.com.vn/', 'vinh-binh-yen-homestay-song-cau.vi.html' ), array( 'https://www.airbnb.com/', 'vinh-binh-yen-homestay-song-cau.html' ), $html );

	// Chữ in sẵn chưa có cặp Việt – Anh: chú thích ảnh, nhãn nút, câu hỏi thường gặp.
	$words = require get_template_directory() . '/inc/english-words.php';
	$parts = preg_split( '#(<script\b.*?</script>)#s', $html, -1, PREG_SPLIT_DELIM_CAPTURE );
	foreach ( $parts as $i => $p ) {
		if ( 0 !== strpos( $p, '<script' ) ) {
			$p = strtr( $p, $words );
			$parts[ $i ] = preg_replace_callback(
				'#Tháng (\d+), (\d{4})#u',
				function ( $m ) {
					return gmdate( 'F Y', gmmktime( 0, 0, 0, (int) $m[1], 1, (int) $m[2] ) );
				},
				$p
			);
		}
	}
	return implode( '', $parts );
}
