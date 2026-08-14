<?php
/**
 * Main template fallback
 *
 * @package Bottle_LP
 */

get_header();
?>
<div class="page-container">
	<main class="tokushoho-page">
		<div class="tokushoho-container">
			<?php if ( have_posts() ) : ?>
				<?php while ( have_posts() ) : ?>
					<?php the_post(); ?>
					<article <?php post_class(); ?>>
						<h1 class="tokushoho-title"><?php the_title(); ?></h1>
						<div class="tokushoho-desc">
							<?php the_content(); ?>
						</div>
					</article>
				<?php endwhile; ?>
			<?php else : ?>
				<h1 class="tokushoho-title"><?php esc_html_e( 'コンテンツがありません', 'bottle-lp' ); ?></h1>
			<?php endif; ?>
		</div>
	</main>
	<footer class="main-footer">
		<div class="footer-brand">
			<img
				src="<?php echo esc_url( get_template_directory_uri() . '/assets/logo.png' ); ?>"
				alt="おりしゃんえーす ORISHAN ACE"
				class="footer-logo-img"
				width="200"
				height="129"
				loading="lazy"
				decoding="async"
			>
		</div>
		<div class="footer-links">
			<a href="<?php echo esc_url( bottle_lp_page_url( 'tokushoho' ) ); ?>" class="footer-link">特定商取引法に基づく表記</a>
			<a href="<?php echo esc_url( bottle_lp_page_url( 'shirui' ) ); ?>" class="footer-link">酒類販売管理者標識</a>
			<a href="<?php echo esc_url( bottle_lp_page_url( 'contact' ) ); ?>" class="footer-link">お問い合わせ</a>
		</div>
		<div class="footer-copyright-bar">
			<div class="footer-copyright">Copyright(C)　<?php echo esc_html( gmdate( 'Y' ) ); ?> NR2 inc. All rights reserved.</div>
		</div>
	</footer>
</div>
<?php
get_footer();
