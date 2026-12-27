<?php
/**
 * Trang chủ. Máy tính và điện thoại có hai bố cục riêng đã duyệt.
 * Bản di động nằm trong thẻ template, chỉ được dùng khi màn hình hẹp,
 * nên trên trang luôn chỉ có một bản.
 *
 * @package VinhBinhYen
 */

defined( 'ABSPATH' ) || exit;
get_header();
// Trên màn hình hẹp, đoạn script chép bản di động vào trang rồi mở một thẻ template để phần máy tính phía sau nằm yên, không tải ảnh.
?>
<template id="vby-mobile"><?php vby_part( 'home-mobile' ); ?></template>
<script>if(matchMedia('(max-width:720px)').matches){document.getElementById('vby').append(document.getElementById('vby-mobile').content);document.write('<template id="vby-desktop">')}</script>
<?php
foreach ( array( 'site-header', 'home', 'contact', 'site-footer', 'calendar-modal', 'chat' ) as $vby_p ) {
	vby_part( $vby_p );
}
echo '</template>';
get_footer();
