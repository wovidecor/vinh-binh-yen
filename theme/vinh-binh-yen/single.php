<?php
/**
 * Một bài viết.
 *
 * @package VinhBinhYen
 */

defined( 'ABSPATH' ) || exit;
get_header();
the_post();
$vby_id = get_the_ID();
$vby_en = get_post_meta( $vby_id, '_vby_content_en', true );
/* phpcs:disable WordPress.Security.EscapeOutput -- các hàm vby_post_* đã làm sạch dữ liệu */
?>
<main><article>
<header style="max-width: 820px; margin: 0 auto; padding: calc(var(--hdr-h) + 44px) 24px 36px; text-align: center"><p style="margin: 0; font-size: 15px"><a href="<?php echo esc_url( home_url( '/kham-pha/' ) ); ?>"><?php echo vby_post_cat( $vby_id ); ?></a></p>
<h1 style="margin: 12px 0 0; <?php echo VBY_SERIF; ?>; font-size: clamp(38px, 4.8vw, 64px); line-height: 1.1; color: #0C3B44; text-wrap: balance"><?php echo vby_post_title( $vby_id ); ?></h1>
<?php if ( vby_is_host( $vby_id ) ) : ?>
<p style="margin: 16px 0 0; color: #41595E"><?php echo vby_t( 'Giang, chủ nhà', 'Giang, your host' ); ?></p>
<?php endif; ?></header>
<div style="max-width: 1200px; margin: 0 auto; padding: 0 clamp(16px, 3vw, 40px)"><?php echo str_replace( 'loading="lazy"', 'fetchpriority="high"', vby_post_img( $vby_id, 'width: 100%; aspect-ratio: 16 / 8; object-fit: cover; object-position: 50% 40%; border-radius: 4px; display: block' ) ); ?></div>
<div lang="vi"><div class="vby-post"><?php the_content(); ?></div></div>
<div lang="en"><div class="vby-post"><?php echo $vby_en ? wpautop( wp_kses_post( $vby_en ) ) . ( false === strpos( $vby_en, '<img' ) ? vby_post_photos( $vby_id ) : '' ) : apply_filters( 'the_content', get_the_content() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals ?></div></div>
<div style="max-width: 700px; margin: 32px auto 0; padding: 0 24px; display: flex; flex-wrap: wrap; gap: 12px"><a class="btn sea" href="<?php echo esc_url( home_url( '/phong-nghi/' ) ); ?>" style="display: inline-flex; align-items: center; min-height: 50px; padding: 0 26px; border-radius: 4px; font-weight: 500; text-decoration: none; background: #17616A; color: #fff"><?php echo vby_t( 'Xem các phòng', 'See the rooms' ); ?></a><a class="chan" href="<?php echo esc_url( home_url( '/kham-pha/' ) ); ?>" style="display: inline-flex; align-items: center; min-height: 48px; padding: 0 26px; border-radius: 4px; font-weight: 500; text-decoration: none; color: #17616A; border: 1px solid #17616A"><?php echo vby_t( 'Về trang Khám phá', 'Back to Explore' ); ?></a></div>
</article>
<section class="pad" style="max-width: 1200px; margin: 0 auto; padding: 88px clamp(16px, 3vw, 40px)"><?php vby_posts_next( $vby_id ); ?></section></main>
<?php
/* phpcs:enable */
get_footer();
