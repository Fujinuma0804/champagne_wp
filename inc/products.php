<?php
/**
 * Lineup products (admin-editable product cards).
 *
 * @package Bottle_LP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Register lineup product post type.
 */
function bottle_lp_register_product_cpt() {
	register_post_type(
		'lp_product',
		array(
			'labels'              => array(
				'name'               => 'ラインナップ',
				'singular_name'      => '商品',
				'add_new'            => '新規追加',
				'add_new_item'       => '商品を追加',
				'edit_item'          => '商品を編集',
				'new_item'           => '新しい商品',
				'view_item'          => '商品を表示',
				'search_items'       => '商品を検索',
				'not_found'          => '商品が見つかりません',
				'not_found_in_trash' => 'ゴミ箱に商品はありません',
				'menu_name'          => 'ラインナップ',
				'all_items'          => 'すべての商品',
			),
			'public'              => false,
			'show_ui'             => true,
			'show_in_menu'        => true,
			'menu_position'       => 20,
			'menu_icon'           => 'dashicons-products',
			'supports'            => array( 'title', 'page-attributes' ),
			'has_archive'         => false,
			'exclude_from_search' => true,
			'publicly_queryable'  => false,
			'show_in_rest'        => false,
		)
	);
}
add_action( 'init', 'bottle_lp_register_product_cpt' );

/**
 * Meta field definitions for a product card.
 *
 * @return array
 */
function bottle_lp_product_meta_fields() {
	return array(
		'badge_image'    => array(
			'label'       => 'バッジ画像',
			'type'        => 'image',
			'description' => '人気No.1など左上のバッジ。空欄で非表示。',
		),
		'bottle_image'   => array(
			'label'       => 'ボトル画像',
			'type'        => 'image',
			'description' => 'カード左側のボトル写真。',
		),
		'product_title'  => array(
			'label'       => '商品名',
			'type'        => 'textarea',
			'description' => '改行はそのまま表示されます。',
		),
		'alc_badge'      => array(
			'label'       => 'ALCバッジ',
			'type'        => 'text',
			'description' => '例: ALC 3.9%。空欄で非表示。',
		),
		'campaign_badge' => array(
			'label'       => 'キャンペーンバッジ',
			'type'        => 'text',
			'description' => '例: 夏のキャンペーン。空欄で非表示。',
		),
		'price_label'    => array(
			'label'       => '価格ラベル',
			'type'        => 'text',
			'description' => '例: 1本あたり',
		),
		'price_value'    => array(
			'label'       => '価格（税抜）',
			'type'        => 'text',
			'description' => '例: 2,400（円は自動表示）',
		),
		'tax_text'       => array(
			'label'       => '税込テキスト',
			'type'        => 'text',
			'description' => '例: （税込2,640円）',
		),
	);
}

/**
 * Add product meta box.
 */
function bottle_lp_add_product_meta_box() {
	add_meta_box(
		'bottle_lp_product_details',
		'商品カード設定',
		'bottle_lp_render_product_meta_box',
		'lp_product',
		'normal',
		'high'
	);
}
add_action( 'add_meta_boxes', 'bottle_lp_add_product_meta_box' );

/**
 * Render product meta box fields.
 *
 * @param WP_Post $post Post object.
 */
function bottle_lp_render_product_meta_box( $post ) {
	wp_nonce_field( 'bottle_lp_save_product', 'bottle_lp_product_nonce' );

	$fields = bottle_lp_product_meta_fields();
	?>
	<style>
		.bottle-lp-field { margin: 0 0 18px; }
		.bottle-lp-field label { display: block; font-weight: 600; margin-bottom: 6px; }
		.bottle-lp-field .description { color: #646970; margin: 6px 0 0; }
		.bottle-lp-field input[type="text"],
		.bottle-lp-field textarea { width: 100%; max-width: 480px; }
		.bottle-lp-image-preview { margin: 8px 0; min-height: 24px; }
		.bottle-lp-image-preview img { max-width: 120px; height: auto; display: block; border: 1px solid #dcdcde; background: #fff; padding: 4px; }
		.bottle-lp-image-actions { display: flex; gap: 8px; flex-wrap: wrap; }
	</style>
	<?php
	foreach ( $fields as $key => $field ) {
		$value = get_post_meta( $post->ID, '_bottle_lp_' . $key, true );
		echo '<div class="bottle-lp-field">';
		echo '<label for="bottle_lp_' . esc_attr( $key ) . '">' . esc_html( $field['label'] ) . '</label>';

		if ( 'image' === $field['type'] ) {
			$preview_url = bottle_lp_resolve_image_url( $value );
			?>
			<div class="bottle-lp-image-field" data-field="<?php echo esc_attr( $key ); ?>">
				<input type="hidden" id="bottle_lp_<?php echo esc_attr( $key ); ?>" name="bottle_lp_<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $value ); ?>">
				<div class="bottle-lp-image-preview">
					<?php if ( $preview_url ) : ?>
						<img src="<?php echo esc_url( $preview_url ); ?>" alt="">
					<?php endif; ?>
				</div>
				<div class="bottle-lp-image-actions">
					<button type="button" class="button bottle-lp-upload-image">画像を選択</button>
					<button type="button" class="button bottle-lp-remove-image"<?php echo $preview_url ? '' : ' style="display:none"'; ?>>削除</button>
				</div>
			</div>
			<?php
		} elseif ( 'textarea' === $field['type'] ) {
			printf(
				'<textarea id="bottle_lp_%1$s" name="bottle_lp_%1$s" rows="3">%2$s</textarea>',
				esc_attr( $key ),
				esc_textarea( $value )
			);
		} else {
			printf(
				'<input type="text" id="bottle_lp_%1$s" name="bottle_lp_%1$s" value="%2$s">',
				esc_attr( $key ),
				esc_attr( $value )
			);
		}

		if ( ! empty( $field['description'] ) ) {
			echo '<p class="description">' . esc_html( $field['description'] ) . '</p>';
		}
		echo '</div>';
	}
	?>
	<p class="description">表示順は右サイドの「順序」で変更できます（小さい数字が先）。</p>
	<?php
}

/**
 * Save product meta.
 *
 * @param int $post_id Post ID.
 */
function bottle_lp_save_product_meta( $post_id ) {
	if ( ! isset( $_POST['bottle_lp_product_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['bottle_lp_product_nonce'] ) ), 'bottle_lp_save_product' ) ) {
		return;
	}
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( ! current_user_can( 'edit_post', $post_id ) ) {
		return;
	}
	if ( 'lp_product' !== get_post_type( $post_id ) ) {
		return;
	}

	foreach ( bottle_lp_product_meta_fields() as $key => $field ) {
		$post_key = 'bottle_lp_' . $key;
		if ( ! isset( $_POST[ $post_key ] ) ) {
			continue;
		}

		$raw = wp_unslash( $_POST[ $post_key ] );

		if ( 'image' === $field['type'] ) {
			$value = is_numeric( $raw ) ? (string) absint( $raw ) : sanitize_text_field( $raw );
		} elseif ( 'textarea' === $field['type'] ) {
			$value = sanitize_textarea_field( $raw );
		} else {
			$value = sanitize_text_field( $raw );
		}

		update_post_meta( $post_id, '_bottle_lp_' . $key, $value );
	}
}
add_action( 'save_post_lp_product', 'bottle_lp_save_product_meta' );

/**
 * Admin scripts for media uploader.
 *
 * @param string $hook Current admin page.
 */
function bottle_lp_product_admin_assets( $hook ) {
	if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
		return;
	}
	$screen = get_current_screen();
	if ( ! $screen || 'lp_product' !== $screen->post_type ) {
		return;
	}

	wp_enqueue_media();
	wp_enqueue_script(
		'bottle-lp-product-admin',
		get_template_directory_uri() . '/assets/js/product-admin.js',
		array( 'jquery' ),
		BOTTLE_LP_VERSION,
		true
	);
}
add_action( 'admin_enqueue_scripts', 'bottle_lp_product_admin_assets' );

/**
 * Resolve stored image meta to a URL.
 *
 * Accepts attachment ID, theme asset filename, or absolute URL.
 *
 * @param string|int $value Stored meta value.
 * @return string
 */
function bottle_lp_resolve_image_url( $value ) {
	if ( '' === $value || null === $value ) {
		return '';
	}

	if ( is_numeric( $value ) ) {
		$url = wp_get_attachment_image_url( (int) $value, 'full' );
		return $url ? $url : '';
	}

	$value = (string) $value;
	if ( preg_match( '#^https?://#i', $value ) ) {
		return $value;
	}

	return get_template_directory_uri() . '/assets/' . ltrim( $value, '/' );
}

/**
 * Get all published lineup products ordered for the slider.
 *
 * @return WP_Post[]
 */
function bottle_lp_get_products() {
	$posts = get_posts(
		array(
			'post_type'      => 'lp_product',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'orderby'        => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
			'no_found_rows'  => true,
		)
	);

	return is_array( $posts ) ? $posts : array();
}

/**
 * Read a product meta value with default.
 *
 * @param int    $post_id Post ID.
 * @param string $key     Meta key without prefix.
 * @param string $default Default value.
 * @return string
 */
function bottle_lp_get_product_meta( $post_id, $key, $default = '' ) {
	$value = get_post_meta( $post_id, '_bottle_lp_' . $key, true );
	if ( '' === $value || null === $value ) {
		return $default;
	}
	return (string) $value;
}

/**
 * Default product data (current hardcoded lineup).
 *
 * @return array
 */
function bottle_lp_default_products() {
	return array(
		array(
			'title'          => 'バーロワイヤル グリーンアップル味',
			'menu_order'     => 1,
			'badge_image'    => 'no-1-badge.svg',
			'bottle_image'   => 'real-bottle-1.png',
			'product_title'  => "バーロワイヤル\nグリーンアップル味",
			'alc_badge'      => 'ALC 3.9%',
			'campaign_badge' => '夏のキャンペーン',
			'price_label'    => '1本あたり',
			'price_value'    => '2,400',
			'tax_text'       => '（税込2,640円）',
		),
		array(
			'title'          => 'コントブリュット（辛口）',
			'menu_order'     => 2,
			'badge_image'    => '',
			'bottle_image'   => 'real-bottle-3.png',
			'product_title'  => "コントブリュット\n（辛口）",
			'alc_badge'      => 'ALC 10.5%',
			'campaign_badge' => '',
			'price_label'    => '1本あたり',
			'price_value'    => '2,100',
			'tax_text'       => '（税込2,310円）',
		),
		array(
			'title'          => 'モマンドールアイス（甘口）',
			'menu_order'     => 3,
			'badge_image'    => '',
			'bottle_image'   => 'real-bottle-4.png',
			'product_title'  => "モマンドールアイス\n（甘口）",
			'alc_badge'      => 'ALC 8.5%',
			'campaign_badge' => '',
			'price_label'    => '1本あたり',
			'price_value'    => '2,350',
			'tax_text'       => '（税込2,585円）',
		),
		array(
			'title'          => 'シードル',
			'menu_order'     => 4,
			'badge_image'    => 'no-2-badge.svg',
			'bottle_image'   => 'real-bottle-5.png',
			'product_title'  => 'シードル',
			'alc_badge'      => 'ALC 2%',
			'campaign_badge' => '',
			'price_label'    => '1本あたり',
			'price_value'    => '2,600',
			'tax_text'       => '（税込2,860円）',
		),
		array(
			'title'          => 'リステルグレープ（甘口）',
			'menu_order'     => 5,
			'badge_image'    => '',
			'bottle_image'   => 'real-bottle-6.png',
			'product_title'  => "リステルグレープ\n（甘口）",
			'alc_badge'      => 'ALC 2.5%',
			'campaign_badge' => '',
			'price_label'    => '1本あたり',
			'price_value'    => '2,770',
			'tax_text'       => '（税込3,047円）',
		),
		array(
			'title'          => 'ノンアルコール ホワイトグレープ（甘口）',
			'menu_order'     => 6,
			'badge_image'    => '',
			'bottle_image'   => 'real-bottle-7.png',
			'product_title'  => "ノンアルコール\nホワイトグレープ\n（甘口）",
			'alc_badge'      => '',
			'campaign_badge' => '',
			'price_label'    => '1本あたり',
			'price_value'    => '2,150',
			'tax_text'       => '（税込2,365円）',
		),
		array(
			'title'          => 'デリカプラン（やや甘口）',
			'menu_order'     => 7,
			'badge_image'    => '',
			'bottle_image'   => 'real-bottle-8.png',
			'product_title'  => "デリカプラン\n（やや甘口）",
			'alc_badge'      => 'ALC 8.5%',
			'campaign_badge' => '',
			'price_label'    => '1本あたり',
			'price_value'    => '2,550',
			'tax_text'       => '（税込2,805円）',
		),
		array(
			'title'          => 'バーロワイヤル ストロベリー味（甘口）',
			'menu_order'     => 8,
			'badge_image'    => '',
			'bottle_image'   => 'real-bottle-9.png',
			'product_title'  => "バーロワイヤル\nストロベリー味\n（甘口）",
			'alc_badge'      => 'ALC 3.9%',
			'campaign_badge' => '',
			'price_label'    => '1本あたり',
			'price_value'    => '2,600',
			'tax_text'       => '（税込2,860円）',
		),
		array(
			'title'          => 'パティオピーチ（甘口）',
			'menu_order'     => 9,
			'badge_image'    => '',
			'bottle_image'   => 'real-bottle-10.png',
			'product_title'  => "パティオピーチ\n（甘口）",
			'alc_badge'      => 'ALC 4%',
			'campaign_badge' => '',
			'price_label'    => '1本あたり',
			'price_value'    => '2,600',
			'tax_text'       => '（税込2,860円）',
		),
		array(
			'title'          => 'ノンアルコール モンテニューブリュット（辛口）',
			'menu_order'     => 10,
			'badge_image'    => '',
			'bottle_image'   => 'real-bottle-11.png',
			'product_title'  => "ノンアルコール\nモンテニューブリュット\n（辛口）",
			'alc_badge'      => '',
			'campaign_badge' => '',
			'price_label'    => '1本あたり',
			'price_value'    => '2,600',
			'tax_text'       => '（税込2,860円）',
		),
		array(
			'title'          => 'モマンドールドライ（辛口）',
			'menu_order'     => 11,
			'badge_image'    => '',
			'bottle_image'   => 'real-bottle-12.png',
			'product_title'  => "モマンドールドライ\n（辛口）",
			'alc_badge'      => 'ALC 8.5%',
			'campaign_badge' => '',
			'price_label'    => '1本あたり',
			'price_value'    => '2,350',
			'tax_text'       => '（税込2,585円）',
		),
	);
}

/**
 * Seed default products once if none exist.
 */
function bottle_lp_maybe_seed_products() {
	if ( get_option( 'bottle_lp_products_seeded' ) ) {
		return;
	}

	$existing = get_posts(
		array(
			'post_type'      => 'lp_product',
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);

	if ( $existing ) {
		update_option( 'bottle_lp_products_seeded', 1 );
		return;
	}

	foreach ( bottle_lp_default_products() as $product ) {
		$post_id = wp_insert_post(
			array(
				'post_type'   => 'lp_product',
				'post_status' => 'publish',
				'post_title'  => $product['title'],
				'menu_order'  => (int) $product['menu_order'],
			),
			true
		);

		if ( is_wp_error( $post_id ) || ! $post_id ) {
			continue;
		}

		foreach ( bottle_lp_product_meta_fields() as $key => $field ) {
			if ( isset( $product[ $key ] ) ) {
				update_post_meta( $post_id, '_bottle_lp_' . $key, $product[ $key ] );
			}
		}
	}

	update_option( 'bottle_lp_products_seeded', 1 );
}
add_action( 'init', 'bottle_lp_maybe_seed_products', 20 );

/**
 * Admin list columns.
 *
 * @param array $columns Columns.
 * @return array
 */
function bottle_lp_product_columns( $columns ) {
	$new = array();
	foreach ( $columns as $key => $label ) {
		$new[ $key ] = $label;
		if ( 'title' === $key ) {
			$new['bottle_lp_bottle'] = 'ボトル';
			$new['bottle_lp_alc']    = 'ALC';
			$new['bottle_lp_price']  = '価格';
			$new['bottle_lp_order']  = '順序';
		}
	}
	return $new;
}
add_filter( 'manage_lp_product_posts_columns', 'bottle_lp_product_columns' );

/**
 * Render admin list column values.
 *
 * @param string $column  Column key.
 * @param int    $post_id Post ID.
 */
function bottle_lp_product_column_content( $column, $post_id ) {
	if ( 'bottle_lp_bottle' === $column ) {
		$url = bottle_lp_resolve_image_url( bottle_lp_get_product_meta( $post_id, 'bottle_image' ) );
		if ( $url ) {
			echo '<img src="' . esc_url( $url ) . '" alt="" style="max-width:48px;height:auto;">';
		} else {
			echo '—';
		}
		return;
	}
	if ( 'bottle_lp_alc' === $column ) {
		$alc = bottle_lp_get_product_meta( $post_id, 'alc_badge' );
		echo $alc ? esc_html( $alc ) : '—';
		return;
	}
	if ( 'bottle_lp_price' === $column ) {
		$price = bottle_lp_get_product_meta( $post_id, 'price_value' );
		echo $price ? esc_html( $price . '円' ) : '—';
		return;
	}
	if ( 'bottle_lp_order' === $column ) {
		echo (int) get_post_field( 'menu_order', $post_id );
	}
}
add_action( 'manage_lp_product_posts_custom_column', 'bottle_lp_product_column_content', 10, 2 );

/**
 * Make order column sortable.
 *
 * @param array $columns Columns.
 * @return array
 */
function bottle_lp_product_sortable_columns( $columns ) {
	$columns['bottle_lp_order'] = 'menu_order';
	return $columns;
}
add_filter( 'manage_edit-lp_product_sortable_columns', 'bottle_lp_product_sortable_columns' );

/**
 * Render a single product card for the front-page slider.
 *
 * @param WP_Post $product Product post.
 */
function bottle_lp_render_product_card( $product ) {
	$post_id        = $product->ID;
	$theme_uri      = get_template_directory_uri();
	$badge_url      = bottle_lp_resolve_image_url( bottle_lp_get_product_meta( $post_id, 'badge_image' ) );
	$bottle_url     = bottle_lp_resolve_image_url( bottle_lp_get_product_meta( $post_id, 'bottle_image' ) );
	$product_title  = bottle_lp_get_product_meta( $post_id, 'product_title', $product->post_title );
	$alc_badge      = bottle_lp_get_product_meta( $post_id, 'alc_badge' );
	$campaign_badge = bottle_lp_get_product_meta( $post_id, 'campaign_badge' );
	$price_label    = bottle_lp_get_product_meta( $post_id, 'price_label', '1本あたり' );
	$price_value    = bottle_lp_get_product_meta( $post_id, 'price_value' );
	$tax_text       = bottle_lp_get_product_meta( $post_id, 'tax_text' );
	$title_html     = nl2br( esc_html( $product_title ) );
	$alt_text       = preg_replace( '/\s+/u', ' ', str_replace( array( "\r", "\n" ), ' ', $product_title ) );
	$card_class     = $badge_url ? 'product-card no-1-badge' : 'product-card';
	?>
	<div class="product-slider-slide">
		<div class="<?php echo esc_attr( $card_class ); ?>">
			<?php if ( $badge_url ) : ?>
				<img src="<?php echo esc_url( $badge_url ); ?>" alt="" class="product-badge-no1">
			<?php endif; ?>
			<div class="product-left">
				<?php if ( $bottle_url ) : ?>
					<img src="<?php echo esc_url( $bottle_url ); ?>" alt="<?php echo esc_attr( $alt_text ); ?>" class="product-bottle-img">
				<?php endif; ?>
				<img src="<?php echo esc_url( $theme_uri . '/assets/charcol-stars.svg' ); ?>" alt="" class="product-stars-left" aria-hidden="true">
			</div>
			<div class="product-right">
				<img src="<?php echo esc_url( $theme_uri . '/assets/divider-top.svg' ); ?>" alt="" class="product-divider divider-top" aria-hidden="true">
				<h4 class="product-title-text"><?php echo $title_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped above via esc_html + nl2br ?></h4>
				<img src="<?php echo esc_url( $theme_uri . '/assets/divider-bottom.svg' ); ?>" alt="" class="product-divider divider-bottom" aria-hidden="true">
				<?php if ( $alc_badge ) : ?>
					<div class="alc-badge"><?php echo esc_html( $alc_badge ); ?></div>
				<?php endif; ?>
				<?php if ( $campaign_badge ) : ?>
					<span class="campaign-badge-wrapper">♡
						<div class="campaign-badge"><?php echo esc_html( $campaign_badge ); ?></div> ♡
					</span>
				<?php endif; ?>
				<?php if ( $price_label ) : ?>
					<div class="price-label"><?php echo esc_html( $price_label ); ?></div>
				<?php endif; ?>
				<div class="price-value-container">
					<span class="price-number"><?php echo esc_html( $price_value ); ?></span><span class="price-unit">円</span>
					<img src="<?php echo esc_url( $theme_uri . '/assets/charcol-stars.svg' ); ?>" alt="" class="product-stars-right" aria-hidden="true">
				</div>
				<?php if ( $tax_text ) : ?>
					<div class="tax-text"><?php echo esc_html( $tax_text ); ?></div>
				<?php endif; ?>
			</div>
		</div>
	</div>
	<?php
}
