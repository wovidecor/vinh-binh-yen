<?php
/**
 * Bộ ảnh của từng phòng: dải ảnh nhỏ và khung xem ảnh lớn, trượt qua từng ảnh.
 *
 * Thêm ảnh: đặt hai file vào assets/img/gallery/, ví dụ don-13.webp (cạnh dài khoảng 1600px)
 * và don-13-s.webp (cao 340px), rồi thêm một dòng vào danh sách bên dưới.
 *
 * @package VinhBinhYen
 */

defined( 'ABSPATH' ) || exit;

/** Ảnh của phòng. 'main' là 4 ảnh lớn đầu trang, đúng thứ tự đang hiện. Mỗi ảnh: file, chú thích Việt, chú thích Anh. */
function vby_gallery_data( $room ) {
	$all = array(
		'single' => array(
			'main' => array(
				array( 'single.jpg', 'Phòng đơn sau rèm vải trắng, tranh cá trên tường', 'Single room behind white curtains, fish painting on the wall' ),
				array( 'single2.jpg', 'Mũ cói và chậu cây trên đầu giường', 'Straw hat and potted plants above the headboard' ),
				array( 'bathS.jpg', 'Bồn rửa trên bàn gỗ, gạch xanh biển', 'Washbasin on a wooden counter, sea-blue tiles' ),
				array( 'lamp.jpg', 'Đèn ngủ, bình nước và lá trong lọ thủy tinh', 'Bedside lamp, water bottle and leaves in a glass vase' ),
			),
			'more' => array(
				array( 'don-01', 'Phòng nhìn từ hiên, cửa mở hai bên', 'The room seen from the veranda, doors open' ),
				array( 'don-02', 'Giường gỗ sau lớp rèm vải', 'Wooden bed behind fabric curtains' ),
				array( 'don-03', 'Giường 1m6, chăn thêu hoa', 'The 1.6m bed with an embroidered quilt' ),
				array( 'don-04', 'Tranh cá và chậu cây đầu giường', 'Fish painting and plants by the headboard' ),
				array( 'don-05', 'Khăn và đồ vệ sinh cá nhân', 'Towels and toiletries' ),
				array( 'don-06', 'Tủ gỗ cạnh giường', 'Wooden bedside cabinet' ),
				array( 'don-07', 'Phòng ga hồng đất nhìn từ sân', 'The terracotta room seen from the yard' ),
				array( 'don-08', 'Giường ga hồng đất, rèm xanh', 'Terracotta bedding, blue curtain' ),
				array( 'don-09', 'Khăn tắm gấp sẵn trên giường', 'Folded bath towels on the bed' ),
				array( 'don-10', 'Chuông cá đất nung trên tường', 'Terracotta fish mobile on the wall' ),
				array( 'don-11', 'Bồn rửa trong phòng tắm', 'Washbasin in the bathroom' ),
				array( 'don-12', 'Ghế mây ngoài hiên trước phòng', 'Rattan chair on the veranda outside' ),
			),
		),
		'dorm'   => array(
			'main' => array(
				array( 'dorm3.jpg', 'Phòng dorm nhìn thẳng: hai giường dưới, hai giường gác', 'The dorm head-on: two lower beds, two loft beds' ),
				array( 'dorm2.jpg', 'Giường dưới cạnh thang sắt đen', 'Lower bed beside the black iron ladder' ),
				array( 'dormbath.jpg', 'Bàn rửa đôi, gạch bông và rèm trắng', 'Double washbasin, patterned tiles and white curtains' ),
				array( 'dorm.jpg', 'Gác ngủ gỗ, đèn bão trên tường', 'Wooden sleeping loft, storm lantern on the wall' ),
			),
			'more' => array(
				array( 'dorm-01', 'Gác ngủ và khu rửa mặt phía sau', 'Sleeping loft with the washing area behind' ),
				array( 'dorm-02', 'Thang lên gác và tủ gỗ', 'Ladder to the loft and wooden wardrobe' ),
				array( 'dorm-03', 'Giường dưới cạnh tủ gỗ', 'Lower bed beside the wardrobe' ),
				array( 'dorm-04', 'Giường dưới, cửa mở ra vườn', 'Lower bed, door open to the garden' ),
				array( 'dorm-05', 'Ánh nắng bên giường dưới', 'Daylight beside the lower bed' ),
				array( 'dorm-06', 'Giường dưới phía bên kia phòng', 'Lower bed on the other side of the room' ),
				array( 'dorm-07', 'Đèn đọc sách và ổ cắm đầu giường', 'Reading lamp and socket by the bed' ),
				array( 'dorm-08', 'Gối và chăn kẻ caro', 'Gingham pillows and duvet' ),
				array( 'dorm-09', 'Đèn giấy tròn trên gác ngủ', 'Round paper lantern above the loft' ),
				array( 'dorm-10', 'Nhà vệ sinh lát gạch xanh', 'Toilet with blue tiles' ),
				array( 'dorm-11', 'Đồ vệ sinh cá nhân trên bàn rửa', 'Toiletries on the washbasin counter' ),
			),
		),
		'vip'    => array(
			'main' => array(
				array( 'vip1.jpg', 'Giường trên gác gỗ, cửa sổ mở ra vườn', 'Bed on the wooden loft, window open to the garden' ),
				array( 'viplounge.jpg', 'Phòng khách gỗ và gác lưới dây thừng', 'Wooden lounge and rope-net loft' ),
				array( 'tub.jpg', 'Bồn tắm gỗ bên cửa sổ, gạch xanh ngọc', 'Wooden bathtub by the window, jade tiles' ),
				array( 'vip2.jpg', 'Giường tầng dưới cạnh sofa trắng', 'Lower-floor bed beside the white sofa' ),
			),
			'more' => array(
				array( 'vip-01', 'Phòng khách dưới gác, cửa mở ra ban công', 'Lounge under the loft, door open to the balcony' ),
				array( 'vip-02', 'Sofa trắng và tranh thiên nga', 'White sofa and swan painting' ),
				array( 'vip-03', 'Góc sofa nhìn từ cầu thang', 'The sofa corner seen from the stairs' ),
				array( 'vip-04', 'Gối thêu hoa bên cửa sổ', 'Embroidered cushion by the window' ),
				array( 'vip-05', 'Bàn tròn và tủ gỗ dán giấy hoa', 'Round table and floral-panelled wardrobe' ),
				array( 'vip-06', 'Cầu thang gỗ lên gác ngủ', 'Wooden stairs up to the loft' ),
				array( 'vip-07', 'Bàn trà bên cửa sổ lớn', 'Tea table by the large window' ),
				array( 'vip-08', 'Giường trên gác trong nắng, kệ sách đầu giường', 'Sunlit loft bed with a bookshelf headboard' ),
				array( 'vip-09', 'Vịnh Hòa nhìn qua cửa sổ', 'Vịnh Hòa bay through the window' ),
				array( 'vip-10', 'Giường tầng dưới buổi tối', 'Lower-floor bed in the evening' ),
				array( 'vip-11', 'Lối vào phòng tắm', 'Doorway to the bathroom' ),
				array( 'vip-12', 'Bồn tắm gỗ nhìn ra hàng dừa', 'Wooden bathtub looking out to the palms' ),
			),
		),
	);
	return $all[ $room ] ?? array();
}

/** In dải ảnh và khung xem ảnh lớn của phòng. */
function vby_gallery( $room ) {
	$data = vby_gallery_data( $room );
	if ( ! $data ) {
		return;
	}
	$slides = array();
	foreach ( $data['main'] as $p ) {
		$slides[] = array( vby_asset( 'img/' . $p[0] ), $p[1], $p[2] );
	}
	$first = count( $slides );
	foreach ( $data['more'] as $p ) {
		$slides[] = array( vby_asset( 'img/gallery/' . $p[0] . '.webp' ), $p[1], $p[2] );
	}
	$total = count( $slides );
	?>
<div class="vby-more" data-gallery>
<div class="vby-more-head"><h2><span lang="vi">Xem thêm ảnh phòng</span><span lang="en">More photos</span></h2>
<div class="vby-more-nav"><button type="button" class="vby-all" data-open="0"><span lang="vi">Xem tất cả <?php echo (int) $total; ?> ảnh</span><span lang="en">View all <?php echo (int) $total; ?> photos</span></button><button type="button" class="vby-rail-btn" data-rail="-1" aria-label="Ảnh trước / Previous"><svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4l-6 6 6 6"/></svg></button><button type="button" class="vby-rail-btn" data-rail="1" aria-label="Ảnh sau / Next"><svg width="20" height="20" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 4l6 6-6 6"/></svg></button></div></div>
<div class="vby-strip rail">
	<?php
	foreach ( $data['more'] as $i => $p ) {
		$file = 'assets/img/gallery/' . $p[0] . '-s.webp';
		$dim  = function_exists( 'getimagesize' ) ? @getimagesize( get_template_directory() . '/' . $file ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors
		printf(
			'<button type="button" data-open="%d"><img loading="lazy" decoding="async" src="%s" alt="%s"%s></button>',
			(int) ( $first + $i ),
			esc_url( vby_asset( 'img/gallery/' . $p[0] . '-s.webp' ) ),
			esc_attr( $p[1] ),
			$dim ? ' width="' . (int) $dim[0] . '" height="' . (int) $dim[1] . '"' : ''
		);
	}
	?>
</div>
<dialog class="vby-view" aria-label="Ảnh phòng / Room photos">
<div class="vby-track" tabindex="-1">
	<?php foreach ( $slides as $s ) : ?>
<figure><img data-src="<?php echo esc_url( $s[0] ); ?>" alt="<?php echo esc_attr( $s[1] ); ?>" draggable="false"><figcaption><span lang="vi"><?php echo esc_html( $s[1] ); ?></span><span lang="en"><?php echo esc_html( $s[2] ); ?></span></figcaption></figure>
	<?php endforeach; ?>
</div>
<p class="vby-count" aria-live="polite"><b>1</b> / <?php echo (int) $total; ?></p>
<button type="button" class="vby-x" aria-label="Đóng / Close"><svg width="22" height="22" viewBox="0 0 22 22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M5 5l12 12M17 5L5 17"/></svg></button>
<button type="button" class="vby-step vby-prev" data-step="-1" aria-label="Ảnh trước / Previous"><svg width="24" height="24" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 4l-6 6 6 6"/></svg></button>
<button type="button" class="vby-step vby-next" data-step="1" aria-label="Ảnh sau / Next"><svg width="24" height="24" viewBox="0 0 20 20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 4l6 6-6 6"/></svg></button>
</dialog>
</div>
	<?php
}
