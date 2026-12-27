<?php
/**
 * Trang thường, soạn trong wp-admin > Trang.
 *
 * @package VinhBinhYen
 */

defined( 'ABSPATH' ) || exit;
get_header();
the_post();
?>
<main style="padding: calc(var(--hdr-h) + 44px) 0 88px"><h1 style="max-width: 700px; margin: 0 auto; padding: 0 24px; <?php echo esc_attr( VBY_SERIF ); ?>; font-size: clamp(38px, 4.8vw, 60px); line-height: 1.1; color: #0C3B44"><?php the_title(); ?></h1><div class="vby-post"><?php the_content(); ?></div></main>
<?php
get_footer();
