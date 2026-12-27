<?php
/**
 * Thanh menu đầu trang.
 *
 * @package VinhBinhYen
 */

defined( 'ABSPATH' ) || exit;
?>
<header class="hdr" style="position: fixed; left: 0; right: 0; top: 0; z-index: 40; background: rgba(12,59,68,0); transition: background-color .3s" data-b='{"style":"position: fixed; left: 0; right: 0; top: 0; z-index: 40; background: {{headBg}}; transition: background-color .3s"}'>
<div style="max-width: 1360px; margin: 0 auto; padding: 0 clamp(16px, 3vw, 40px); height: var(--hdr-h); display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; gap: 24px">
<nav class="onlylg" aria-label="Chính" style="display: flex; gap: 24px; font-size: 14px; font-weight: 500; white-space: nowrap">
<a class="navl" href="<?php echo esc_url( home_url( '/' ) ); ?>" <?php vby_current( '' ); ?>><span lang="vi">Trang chủ</span><span lang="en">Home</span></a>
<a class="navl" href="<?php echo esc_url( home_url( '/phong-nghi/' ) ); ?>" <?php vby_current( 'phong-nghi' ); ?>><span lang="vi">Phòng nghỉ</span><span lang="en">Rooms</span></a>
<a class="navl" href="<?php echo esc_url( home_url( '/dich-vu/' ) ); ?>" <?php vby_current( 'dich-vu' ); ?>><span lang="vi">Dịch vụ</span><span lang="en">Services</span></a>
<a class="navl" href="<?php echo esc_url( home_url( '/kham-pha/' ) ); ?>" <?php vby_current( 'kham-pha' ); ?>><span lang="vi">Khám phá &amp; Blog</span><span lang="en">Journal &amp; Guide</span></a>
<a class="navl" href="<?php echo esc_url( home_url( '/hoi-dap/' ) ); ?>" <?php vby_current( 'hoi-dap' ); ?>><span lang="vi">Hỏi đáp &amp; Chỉ đường</span><span lang="en">FAQ &amp; Map</span></a>
</nav>
<button class="onlysm" aria-label="Menu" aria-expanded="false" style="width: 48px; height: 48px; border: 0; background: transparent; color: #fff; align-items: center; justify-content: center; cursor: pointer" data-b='{"aria-expanded":"{{menu}}"}' data-on='{"click":"toggleMenu"}'><svg width="28" height="28" viewBox="0 0 28 28" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M3 8c4-3 7 3 11 0s7-3 11 0M3 14c4-3 7 3 11 0s7-3 11 0M3 20c4-3 7 3 11 0s7-3 11 0"></path></svg></button>
<a href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="Vịnh Bình Yên Homestay" style="display: block; line-height: 0"><img loading="lazy" decoding="async" src="<?php echo esc_url( vby_asset( 'img/logo-white.png' ) ); ?>" alt="Vịnh Bình Yên" class="hdr-logo" style="width: auto; display: block"></a>
<div style="display: flex; justify-content: flex-end; align-items: center; gap: 12px">
<div style="display: flex; font-size: 14px; font-weight: 600">
<button aria-pressed="true" style="min-width: 40px; height: 44px; border: 0; background: transparent; color: #fff; cursor: pointer; text-decoration: underline; text-underline-offset: 7px; text-decoration-thickness: 2px" data-b='{"aria-pressed":"{{isVi}}","style":"min-width: 40px; height: 44px; border: 0; background: transparent; color: #fff; cursor: pointer; text-decoration: {{viLine}}; text-underline-offset: 7px; text-decoration-thickness: 2px"}' data-on='{"click":"setVi"}'>VI</button>
<button aria-pressed="false" style="min-width: 40px; height: 44px; border: 0; background: transparent; color: #fff; cursor: pointer; text-decoration: none; text-underline-offset: 7px; text-decoration-thickness: 2px" data-b='{"aria-pressed":"{{isEn}}","style":"min-width: 40px; height: 44px; border: 0; background: transparent; color: #fff; cursor: pointer; text-decoration: {{enLine}}; text-underline-offset: 7px; text-decoration-thickness: 2px"}' data-on='{"click":"setEn"}'>EN</button>
</div>
<button class="chan onlylg" style="height: 48px; padding: 0 16px; border: 1px solid rgba(255,255,255,.6); border-radius: 4px; background: transparent; color: #fff; font-size: 15px; font-weight: 600; cursor: pointer; white-space: nowrap" data-on='{"click":"bookVip"}'><span lang="vi">Xem lịch trống</span><span lang="en">Check calendar</span></button>
<a class="btn sun bk" href="<?php echo esc_url( home_url( '/dat-phong/' ) ); ?>" style="height: 48px; padding: 0 22px; display: inline-flex; align-items: center; border-radius: 4px; background: #E9B65A; color: #0C3B44; font-size: 15px; font-weight: 600; text-decoration: none; white-space: nowrap"><span lang="vi">Đặt phòng</span><span lang="en">Book now</span></a>
</div>
</div>
<vb-if data-if="menu" hidden>
<nav class="onlysm" aria-label="Di động" style="flex-direction: column; background: #0C3B44; padding: 8px 24px 24px; font-size: 18px">
<a class="navl" href="<?php echo esc_url( home_url( '/phong-nghi/' ) ); ?>" <?php vby_current( 'phong-nghi' ); ?> style="padding: 11px 0" data-on='{"click":"toggleMenu"}'><span lang="vi">Phòng nghỉ</span><span lang="en">Rooms</span></a>
<a class="navl" href="<?php echo esc_url( home_url( '/dich-vu/' ) ); ?>" <?php vby_current( 'dich-vu' ); ?> style="padding: 11px 0" data-on='{"click":"toggleMenu"}'><span lang="vi">Dịch vụ</span><span lang="en">Services</span></a>
<a class="navl" href="<?php echo esc_url( home_url( '/kham-pha/' ) ); ?>" <?php vby_current( 'kham-pha' ); ?> style="padding: 11px 0" data-on='{"click":"toggleMenu"}'><span lang="vi">Khám phá &amp; Blog</span><span lang="en">Journal &amp; Guide</span></a>
<a class="navl" href="<?php echo esc_url( home_url( '/hoi-dap/' ) ); ?>" <?php vby_current( 'hoi-dap' ); ?> style="padding: 11px 0" data-on='{"click":"toggleMenu"}'><span lang="vi">Hỏi đáp &amp; Chỉ đường</span><span lang="en">FAQ &amp; Map</span></a>
<a class="btn sun" href="<?php echo esc_url( home_url( '/dat-phong/' ) ); ?>" style="margin-top: 12px; height: 50px; display: flex; align-items: center; justify-content: center; border-radius: 4px; background: #E9B65A; color: #0C3B44; font-weight: 600; text-decoration: none"><span lang="vi">Đặt phòng</span><span lang="en">Book now</span></a>
<button class="btn sun" style="margin-top: 12px; height: 50px; border: 1px solid rgba(255,255,255,.6); border-radius: 4px; background: transparent; color: #fff; font-weight: 600" data-on='{"click":"bookVip"}'><span lang="vi">Xem lịch trống</span><span lang="en">Check calendar</span></button>
</nav>
</vb-if>
</header>
