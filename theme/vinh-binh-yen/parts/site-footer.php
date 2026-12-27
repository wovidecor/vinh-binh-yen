<?php
/**
 * Chân trang.
 *
 * @package VinhBinhYen
 */

defined( 'ABSPATH' ) || exit;
?>
<footer style="background: #082C34; color: #D5E6E4">
<div aria-hidden="true" style="height: 16px; background: repeating-linear-gradient(90deg, #6FC3C0 0 96px, #C65A3E 96px 150px, #E9B65A 150px 250px, #4B7FB3 250px 330px, #E9E2D2 330px 390px, #4F8A5B 390px 500px, #D98A4A 500px 570px, #8FB9CF 570px 690px)"></div>
<div style="max-width: 1200px; margin: 0 auto; padding: 56px clamp(16px, 3vw, 40px) 104px; display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 260px), 1fr)); gap: 40px 64px; align-items: start; font-size: 15px">
<img loading="lazy" decoding="async" src="<?php echo esc_url( vby_asset( 'img/logo-white.png' ) ); ?>" alt="Vịnh Bình Yên" style="height: 128px; width: auto">
<p style="margin: 0"><span lang="vi">Homestay hướng thiên nhiên bên bờ biển Vịnh Hòa, Phú Yên. Nơi giữ trọn tiếng sóng êm và sự chân thành.<br><br>Thôn Vịnh Hòa, phường Sông Cầu, tỉnh Đắk Lắk<br><?php echo esc_html( vby_phone() ); ?></span><span lang="en">A nature-oriented seaside homestay in Vinh Hoa, Phu Yen. Preserving gentle waves and warm hospitality.<br><br>Vinh Hoa Hamlet, Song Cau Ward, Dak Lak Province, Vietnam<br><?php echo esc_html( vby_phone( 'intl' ) ); ?></span></p>
<nav aria-label="Chân trang" style="display: grid; gap: 4px">
<a class="navl" href="<?php echo esc_url( home_url( '/' ) ); ?>" style="padding: 5px 0"><span lang="vi">Trang chủ</span><span lang="en">Home</span></a>
<a class="navl" href="<?php echo esc_url( home_url( '/phong-nghi/' ) ); ?>" style="padding: 5px 0"><span lang="vi">Phòng nghỉ</span><span lang="en">Rooms</span></a>
<a class="navl" href="<?php echo esc_url( home_url( '/dich-vu/' ) ); ?>" style="padding: 5px 0"><span lang="vi">Dịch vụ</span><span lang="en">Services</span></a>
<a class="navl" href="<?php echo esc_url( home_url( '/kham-pha/' ) ); ?>" style="padding: 5px 0"><span lang="vi">Khám phá &amp; Blog</span><span lang="en">Journal &amp; Guide</span></a></nav>
<p style="margin: 0; grid-column: 1 / -1; border-top: 1px solid #2B5660; padding-top: 24px; font-size: 14px; display: flex; flex-wrap: wrap; gap: 8px 40px"><span>© <?php echo esc_html( wp_date( 'Y' ) ); ?> Vịnh Bình Yên Homestay. All rights reserved.</span><span lang="vi">Lịch trống cập nhật <?php echo esc_html( vby_synced() ); ?>.</span><span lang="en">Availability updated <?php echo esc_html( vby_synced( 'en' ) ); ?>.</span></p>
</div>
</footer>
