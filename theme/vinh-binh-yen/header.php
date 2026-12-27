<?php
/**
 * Đầu trang.
 *
 * @package VinhBinhYen
 */

defined( 'ABSPATH' ) || exit;
$vby_solid = in_array( vby_page_slug(), array( 'phong-don', 'phong-vip', 'phong-dorm', 'dat-phong', 'khac' ), true ) || ! is_page();
?><!doctype html>
<html lang="vi">
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#0C3B44">
<link rel="icon" href="<?php echo esc_url( vby_asset( 'img/logo.png' ) ); ?>">
<?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<div id="vby" data-lang="vi" data-b='{"data-lang":"{{lang}}"}'>
<script>if(document.documentElement.lang==='en')document.getElementById('vby').dataset.lang='en'</script>
<?php
if ( ! is_front_page() ) {
	ob_start();
	vby_part( 'site-header' );
	$vby_head = ob_get_clean();
	if ( $vby_solid ) {
		$vby_head = preg_replace( '/background: rgba\(12,59,68,0\)/', 'background: #0C3B44', $vby_head, 1 );
		$vby_head = str_replace( 'background: {{headBg}}', 'background: #0C3B44', $vby_head );
	}
	echo $vby_head; // phpcs:ignore WordPress.Security.EscapeOutput
}
