<?php
/**
 * Template Name: お問い合わせ
 *
 * @package Bottle_LP
 */

get_header();
?>
<div class="contact-page">
	<div class="contact-container">
		<h1 class="contact-title">お問い合わせ</h1>

		<div class="contact-form-wrapper">
			<?php echo do_shortcode( '[contact-form-7 id="69951dd" title="コンタクトフォーム 1"]' ); ?>
		</div>
	</div>
</div>
<?php
get_footer();
