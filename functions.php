<?php
/**
 * Bottle LP theme functions
 *
 * @package Bottle_LP
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BOTTLE_LP_VERSION', '1.0.1' );
define( 'BOTTLE_LP_GTM_ID', 'GTM-TF8MBF6R' );
define( 'BOTTLE_LP_LINE_URL', 'https://lin.ee/Y6ESNdC' );

require_once get_template_directory() . '/inc/products.php';

/**
 * Theme setup.
 */
function bottle_lp_setup() {
	load_theme_textdomain( 'bottle-lp', get_template_directory() . '/languages' );

	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
		)
	);
}
add_action( 'after_setup_theme', 'bottle_lp_setup' );

/**
 * Enqueue styles and scripts.
 */
function bottle_lp_enqueue_assets() {
	$theme_uri = get_template_directory_uri();
	$version   = BOTTLE_LP_VERSION;

	wp_enqueue_style(
		'bottle-lp-fonts',
		'https://fonts.googleapis.com/css2?family=Inter:ital,opsz,wght@0,14..32,100..900;1,14..32,100..900&family=Josefin+Sans:ital,wght@0,100..700;1,100..700&family=Noto+Sans+JP:wght@100..900&family=Noto+Serif+JP:wght@200..900&family=Philosopher:ital,wght@0,400;0,700;1,400;1,700&family=Playwrite+US+Trad:wght@100..400&family=Sacramento&family=Playfair+Display:ital,wght@1,500&display=swap',
		array(),
		null
	);

	wp_enqueue_style(
		'bottle-lp-style',
		get_stylesheet_uri(),
		array( 'bottle-lp-fonts' ),
		$version
	);

	wp_enqueue_script(
		'bottle-lp-script',
		$theme_uri . '/script.js',
		array(),
		$version,
		true
	);

	wp_localize_script(
		'bottle-lp-script',
		'bottleLpData',
		array(
			'themeUri' => $theme_uri,
		)
	);
}
add_action( 'wp_enqueue_scripts', 'bottle_lp_enqueue_assets' );

/**
 * Whether the current request is the ad LP (front page).
 *
 * @return bool
 */
function bottle_lp_is_lp() {
	return is_front_page();
}

/**
 * Google Tag Manager — head snippet (LP only).
 * Ads / conversion tags are managed in GTM, not in WordPress.
 */
function bottle_lp_gtm_head() {
	if ( ! bottle_lp_is_lp() ) {
		return;
	}

	$gtm_id = BOTTLE_LP_GTM_ID;
	?>
<!-- Google Tag Manager -->
<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':
new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],
j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src=
'https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);
})(window,document,'script','dataLayer','<?php echo esc_js( $gtm_id ); ?>');</script>
<!-- End Google Tag Manager -->
	<?php
}
add_action( 'wp_head', 'bottle_lp_gtm_head', 0 );

/**
 * Google Tag Manager — noscript (LP only, immediately after <body>).
 */
function bottle_lp_gtm_body() {
	if ( ! bottle_lp_is_lp() ) {
		return;
	}

	?>
<!-- Google Tag Manager (noscript) -->
<noscript><iframe src="https://www.googletagmanager.com/ns.html?id=<?php echo esc_attr( BOTTLE_LP_GTM_ID ); ?>"
height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
<!-- End Google Tag Manager (noscript) -->
	<?php
}
add_action( 'wp_body_open', 'bottle_lp_gtm_body', 0 );

/**
 * Pages that should not appear in Google Search (site-link only).
 *
 * @return bool
 */
function bottle_lp_is_noindex_page() {
	if ( is_page( array( 'tokushoho', 'shirui' ) ) ) {
		return true;
	}

	return is_page_template( 'page-templates/tokushoho.php' )
		|| is_page_template( 'page-templates/shirui.php' );
}

/**
 * Output noindex robots directives for legal pages.
 *
 * @param array $robots Robots directives.
 * @return array
 */
function bottle_lp_noindex_robots( $robots ) {
	if ( ! bottle_lp_is_noindex_page() ) {
		return $robots;
	}

	$robots['noindex']  = true;
	$robots['nofollow'] = true;
	unset( $robots['index'], $robots['follow'] );

	return $robots;
}
add_filter( 'wp_robots', 'bottle_lp_noindex_robots' );

/**
 * IDs of legal pages excluded from search / sitemap.
 *
 * @return int[]
 */
function bottle_lp_noindex_page_ids() {
	static $ids = null;

	if ( null !== $ids ) {
		return $ids;
	}

	$ids = array();
	foreach ( array( 'tokushoho', 'shirui' ) as $slug ) {
		$page = get_page_by_path( $slug );
		if ( $page ) {
			$ids[] = (int) $page->ID;
		}
	}

	return $ids;
}

/**
 * Exclude legal pages from the WordPress XML sitemap query.
 *
 * @param array  $args      Post query args for the sitemap.
 * @param string $post_type Post type.
 * @return array
 */
function bottle_lp_exclude_from_sitemap( $args, $post_type = 'post' ) {
	if ( 'page' !== $post_type ) {
		return $args;
	}

	$exclude_ids = bottle_lp_noindex_page_ids();
	if ( ! $exclude_ids ) {
		return $args;
	}

	$existing             = isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : array();
	$args['post__not_in'] = array_values( array_unique( array_merge( $existing, $exclude_ids ) ) );

	return $args;
}
add_filter( 'wp_sitemaps_posts_query_args', 'bottle_lp_exclude_from_sitemap', 10, 2 );

/**
 * Drop legal pages if they still appear in a sitemap URL list.
 *
 * @param array   $sitemap_entry Entry data.
 * @param WP_Post $post          Post object.
 * @return array
 */
function bottle_lp_filter_sitemap_entry( $sitemap_entry, $post ) {
	if ( $post instanceof WP_Post && in_array( (int) $post->ID, bottle_lp_noindex_page_ids(), true ) ) {
		return array();
	}
	return $sitemap_entry;
}
add_filter( 'wp_sitemaps_posts_entry', 'bottle_lp_filter_sitemap_entry', 10, 2 );

/**
 * Get permalink for a theme page by slug, with a sensible fallback.
 *
 * @param string $slug Page slug.
 * @return string
 */
function bottle_lp_page_url( $slug ) {
	$page = get_page_by_path( $slug );
	if ( $page ) {
		return get_permalink( $page );
	}
	return home_url( '/' . trailingslashit( $slug ) );
}

/**
 * Create required pages when the theme is activated.
 */
function bottle_lp_create_pages() {
	$pages = array(
		'contact'   => array(
			'title'    => 'お問い合わせ',
			'template' => 'page-templates/contact.php',
		),
		'tokushoho' => array(
			'title'    => '特定商取引法に基づく表記',
			'template' => 'page-templates/tokushoho.php',
		),
		'shirui'    => array(
			'title'    => '酒類販売管理者標識',
			'template' => 'page-templates/shirui.php',
		),
	);

	foreach ( $pages as $slug => $data ) {
		$existing = get_page_by_path( $slug );
		if ( $existing ) {
			update_post_meta( $existing->ID, '_wp_page_template', $data['template'] );
			continue;
		}

		$page_id = wp_insert_post(
			array(
				'post_title'   => $data['title'],
				'post_name'    => $slug,
				'post_status'  => 'publish',
				'post_type'    => 'page',
				'post_content' => '',
			)
		);

		if ( ! is_wp_error( $page_id ) && $page_id ) {
			update_post_meta( $page_id, '_wp_page_template', $data['template'] );
		}
	}

	$front = (int) get_option( 'page_on_front' );
	if ( ! $front ) {
		update_option( 'show_on_front', 'posts' );
	}

	flush_rewrite_rules();
}
add_action( 'after_switch_theme', 'bottle_lp_create_pages' );

/**
 * Ensure product CPT and seed run after theme switch.
 */
function bottle_lp_after_switch_theme_products() {
	bottle_lp_register_product_cpt();
	delete_option( 'bottle_lp_products_seeded' );
	bottle_lp_maybe_seed_products();
	flush_rewrite_rules();
}
add_action( 'after_switch_theme', 'bottle_lp_after_switch_theme_products' );

/**
 * Brand / SEO copy used across titles and meta tags.
 */
function bottle_lp_seo_copy() {
	return array(
		'site_name'    => 'おりしゃんえーす',
		'front_title'  => 'おりしゃんえーす｜かわいいオリシャンで人気の専門店',
		'description'  => 'コンカフェ・ガールズバー・キャバクラの生誕祭や周年イベントにぴったりな、かわいいオリシャンを制作。豊富なデザインに加え、デコレーションオプションは無料で3つまで選べます。お店やイベントの雰囲気に合わせて作れます。',
	);
}

/**
 * Front page document title for browser tab / Google results.
 *
 * @param array $parts Title parts.
 * @return array
 */
function bottle_lp_document_title_parts( $parts ) {
	$seo = bottle_lp_seo_copy();

	if ( is_front_page() ) {
		$parts['title'] = $seo['front_title'];
		unset( $parts['tagline'], $parts['site'] );
	}

	return $parts;
}
add_filter( 'document_title_parts', 'bottle_lp_document_title_parts' );

/**
 * Meta description (fallback when SEO plugin is not used).
 */
function bottle_lp_meta_description() {
	if ( defined( 'WPSEO_VERSION' ) || defined( 'RANK_MATH_VERSION' ) || defined( 'AIOSEO_VERSION' ) ) {
		return;
	}

	$seo         = bottle_lp_seo_copy();
	$description = $seo['description'];

	if ( is_page( 'contact' ) || is_page_template( 'page-templates/contact.php' ) ) {
		$description = 'おりしゃんえーすへのお問い合わせはこちら。かわいいオリシャンのご相談・ご注文についてお気軽にご連絡ください。';
	} elseif ( is_page( 'tokushoho' ) || is_page_template( 'page-templates/tokushoho.php' ) ) {
		$description = 'おりしゃんえーすの特定商取引法に基づく表記です。';
	} elseif ( is_page( 'shirui' ) || is_page_template( 'page-templates/shirui.php' ) ) {
		$description = 'おりしゃんえーすの酒類販売管理者標識です。';
	} elseif ( ! is_front_page() ) {
		return;
	}

	echo '<meta name="description" content="' . esc_attr( $description ) . '">' . "\n";
}
add_action( 'wp_head', 'bottle_lp_meta_description', 1 );
