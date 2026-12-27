<?php
/**
 * Danh sách bài, chuyên mục, tìm kiếm.
 *
 * @package VinhBinhYen
 */

defined( 'ABSPATH' ) || exit;
get_header();
?>
<main class="pad" style="max-width: 1200px; margin: 0 auto; padding: calc(var(--hdr-h) + 44px) clamp(16px, 3vw, 40px) 88px"><h1 style="margin: 0; <?php echo esc_attr( VBY_SERIF ); ?>; font-size: clamp(38px, 4.8vw, 60px); line-height: 1.1; color: #0C3B44"><?php echo is_category() ? esc_html( single_cat_title( '', false ) ) : vby_t( 'Khám phá Vịnh Hòa', 'Explore Vinh Hoa' ); // phpcs:ignore WordPress.Security.EscapeOutput ?></h1><?php vby_posts_archive(); ?></main>
<?php
get_footer();
