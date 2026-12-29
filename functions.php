<?php
/**
 * Sparkling functions and definitions
 *
 * @package sparkling
 */

/**
 * Theme version, used to cache-bust every asset the theme enqueues.
 *
 * Read from style.css so it can never drift from the version WordPress reports.
 */
if ( ! defined( 'SPARKLING_VERSION' ) ) {
	$sparkling_theme = wp_get_theme( get_template() );
	define( 'SPARKLING_VERSION', $sparkling_theme->get( 'Version' ) ? $sparkling_theme->get( 'Version' ) : '2.5.0' );
	unset( $sparkling_theme );
}

/**
 * Set the content width based on the theme's design and stylesheet.
 */
if ( ! isset( $content_width ) ) {
	$content_width = 648; /* pixels */
}

/**
 * Set the content width for full width pages with no sidebar.
 */
function sparkling_content_width() {
	if ( is_singular() && in_array( get_page_template_slug(), sparkling_full_width_templates(), true ) ) {
		global $content_width;
		$content_width = 1038; /* pixels: the measured column, which 1008 understated. */
	}
}

add_action( 'template_redirect', 'sparkling_content_width' );

if ( ! function_exists( 'sparkling_main_content_bootstrap_classes' ) ) :
	/**
	 * Add Bootstrap classes to the main-content-area wrapper.
	 */
	function sparkling_main_content_bootstrap_classes() {
		if ( is_singular() && in_array( get_page_template_slug(), sparkling_full_width_templates(), true ) ) {
			return 'col-sm-12 col-md-12';
		}

		return 'col-sm-12 col-md-8';
	}
endif; // sparkling_main_content_bootstrap_classes

if ( ! function_exists( 'sparkling_setup' ) ) :
	/**
	 * Sets up theme defaults and registers support for various WordPress features.
	 *
	 * Note that this function is hooked into the after_setup_theme hook, which
	 * runs before the init hook. The init hook is too late for some features, such
	 * as indicating support for post thumbnails.
	 */
	function sparkling_setup() {

		/*
		 * Make theme available for translation.
		 * Translations can be filed in the /languages/ directory.
		 */
		load_theme_textdomain( 'sparkling', get_template_directory() . '/languages' );

		// Add default posts and comments RSS feed links to head.
		add_theme_support( 'automatic-feed-links' );

		/**
		 * Enable support for Post Thumbnails on posts and pages.
		 *
		 * @link http://codex.wordpress.org/Function_Reference/add_theme_support#Post_Thumbnails
		 */
		add_theme_support( 'post-thumbnails' );

		add_image_size( 'sparkling-featured', 750, 410, true );
		add_image_size( 'sparkling-featured-fullwidth', 1140, 624, true );
		add_image_size( 'tab-small', 60, 60, true ); // Small Thumbnail

		// This theme uses wp_nav_menu() in one location.
		register_nav_menus(
			array(
				'primary'      => esc_html__( 'Primary Menu', 'sparkling' ),
				'footer-links' => esc_html__( 'Footer Links', 'sparkling' ), // secondary nav in footer
			)
		);

		// Enable support for Post Formats.
		add_theme_support( 'post-formats', array( 'aside', 'image', 'video', 'quote', 'link' ) );

		// Setup the WordPress core custom background feature.
		add_theme_support(
			'custom-background',
			apply_filters(
				'sparkling_custom_background_args',
				array(
					'default-color' => 'F2F2F2',
					'default-image' => '',
				)
			)
		);

		// Enable support for HTML5 markup.
		add_theme_support(
			'html5',
			array(
				'comment-list',
				'search-form',
				'comment-form',
				'gallery',
				'caption',
				'style',
				'script',
				'navigation-widgets',
			)
		);

		// Let widgets be edited live in the Customizer without a full refresh.
		add_theme_support( 'customize-selective-refresh-widgets' );

		/*
		 * Block editor support. The theme predates the block editor, so without
		 * these, embeds overflowed their container and block markup rendered
		 * unstyled on the front end.
		 */
		add_theme_support( 'responsive-embeds' );
		add_theme_support( 'wp-block-styles' );
		add_theme_support( 'align-wide' );

		// Match the editor's typography to the theme's; theme.json sets its width.
		add_editor_style( array( 'assets/css/google-fonts.css', 'assets/css/editor-style.css' ) );

		/*
		 * Let WordPress manage the document title.
		 * By adding theme support, we declare that this theme does not use a
		 * hard-coded <title> tag in the document head, and expect WordPress to
		 * provide it for us.
		 */
		add_theme_support( 'title-tag' );
	}
endif; // sparkling_setup
add_action( 'after_setup_theme', 'sparkling_setup' );

/**
 * Keep legacy CSS before Additional CSS, as it appears in wp_head.
 * The existing front-end fallback stays active until the save succeeds.
 */
function sparkling_migrate_custom_css() {
	$options = get_option( 'sparkling' );
	$legacy  = is_array( $options ) ? ( $options['custom_css'] ?? false ) : false;
	if ( ! is_string( $legacy ) || '' === trim( $legacy ) || ! current_user_can( 'edit_theme_options' ) || ! current_user_can( 'edit_css' ) ) {
		return;
	}

	// Leave markup and preprocessor-managed styles in their original stores.
	$css  = trim( $legacy );
	$post = wp_get_custom_css_post();
	if ( wp_strip_all_tags( $css ) !== $css ) {
		return;
	}
	if ( $post && ( 'custom_css' !== $post->post_type || 'publish' !== $post->post_status || '' !== $post->post_content_filtered ) ) {
		return;
	}

	$core = $post ? $post->post_content : '';
	if ( $core !== $css && 0 !== strpos( $core, $css . "\n\n" ) ) {
		$merged = '' === $core ? $css : $css . "\n\n" . $core;
		$saved  = wp_update_custom_css_post( $merged );
		if ( ! ( $saved instanceof WP_Post ) || $saved->post_content !== $merged ) {
			return;
		}
	}

	$options = get_option( 'sparkling' );
	if ( is_array( $options ) && isset( $options['custom_css'] ) && $options['custom_css'] === $legacy ) {
		unset( $options['custom_css'] );
		update_option( 'sparkling', $options );
	}
}
add_action( 'admin_init', 'sparkling_migrate_custom_css' );

/**
 * Register widgetized area and update sidebar with default widgets.
 */
function sparkling_widgets_init() {
	register_sidebar(
		array(
			'name'          => esc_html__( 'Sidebar', 'sparkling' ),
			'id'            => 'sidebar-1',
			'before_widget' => '<aside id="%1$s" class="widget %2$s">',
			'after_widget'  => '</aside>',
			'before_title'  => '<h3 class="widget-title">',
			'after_title'   => '</h3>',
		)
	);

	register_sidebar(
		array(
			'id'            => 'home-widget-1',
			'name'          => esc_html__( 'Homepage Widget 1', 'sparkling' ),
			'description'   => esc_html__( 'Displays on the Home Page', 'sparkling' ),
			'before_widget' => '<div id="%1$s" class="widget %2$s">',
			'after_widget'  => '</div>',
			'before_title'  => '<h3 class="widgettitle">',
			'after_title'   => '</h3>',
		)
	);

	register_sidebar(
		array(
			'id'            => 'home-widget-2',
			'name'          => esc_html__( 'Homepage Widget 2', 'sparkling' ),
			'description'   => esc_html__( 'Displays on the Home Page', 'sparkling' ),
			'before_widget' => '<div id="%1$s" class="widget %2$s">',
			'after_widget'  => '</div>',
			'before_title'  => '<h3 class="widgettitle">',
			'after_title'   => '</h3>',
		)
	);

	register_sidebar(
		array(
			'id'            => 'home-widget-3',
			'name'          => esc_html__( 'Homepage Widget 3', 'sparkling' ),
			'description'   => esc_html__( 'Displays on the Home Page', 'sparkling' ),
			'before_widget' => '<div id="%1$s" class="widget %2$s">',
			'after_widget'  => '</div>',
			'before_title'  => '<h3 class="widgettitle">',
			'after_title'   => '</h3>',
		)
	);

	register_sidebar(
		array(
			'id'            => 'footer-widget-1',
			'name'          => esc_html__( 'Footer Widget 1', 'sparkling' ),
			'description'   => esc_html__( 'Used for footer widget area', 'sparkling' ),
			'before_widget' => '<div id="%1$s" class="widget %2$s">',
			'after_widget'  => '</div>',
			'before_title'  => '<h3 class="widgettitle">',
			'after_title'   => '</h3>',
		)
	);

	register_sidebar(
		array(
			'id'            => 'footer-widget-2',
			'name'          => esc_html__( 'Footer Widget 2', 'sparkling' ),
			'description'   => esc_html__( 'Used for footer widget area', 'sparkling' ),
			'before_widget' => '<div id="%1$s" class="widget %2$s">',
			'after_widget'  => '</div>',
			'before_title'  => '<h3 class="widgettitle">',
			'after_title'   => '</h3>',
		)
	);

	register_sidebar(
		array(
			'id'            => 'footer-widget-3',
			'name'          => esc_html__( 'Footer Widget 3', 'sparkling' ),
			'description'   => esc_html__( 'Used for footer widget area', 'sparkling' ),
			'before_widget' => '<div id="%1$s" class="widget %2$s">',
			'after_widget'  => '</div>',
			'before_title'  => '<h3 class="widgettitle">',
			'after_title'   => '</h3>',
		)
	);

	register_widget( 'Sparkling_Social_Widget' );
	register_widget( 'Sparkling_Popular_Posts' );
	register_widget( 'Sparkling_Categories' );
}

add_action( 'widgets_init', 'sparkling_widgets_init' );


/* --------------------------------------------------------------
		Theme Widgets
-------------------------------------------------------------- */
require_once get_template_directory() . '/inc/widgets/class-sparkling-categories.php';
require_once get_template_directory() . '/inc/widgets/class-sparkling-popular-posts.php';
require_once get_template_directory() . '/inc/widgets/class-sparkling-social-widget.php';


/**
 * This function removes inline styles set by WordPress gallery.
 */
function sparkling_remove_gallery_css( $css ) {
	return preg_replace( "#<style type='text/css'>(.*?)</style>#s", '', $css );
}

add_filter( 'gallery_style', 'sparkling_remove_gallery_css' );


/**
 * Apply the archive headline templates from Customizer > Archive Pages.
 *
 * "%s" in a template is replaced with the term, author or date. This used to
 * run the template through sprintf(), so any other "%" in it -- "50% off: %s",
 * or a lone "%" at the end -- was a fatal ValueError or ArgumentCountError
 * on PHP 8 and the archive page died.
 *
 * @param string $title Archive title from WordPress.
 *
 * @return string
 */
function sparkling_archive_pages_title( $title ) {
	if ( is_tag() ) {
		$option = 'tag_title';
		$value  = single_tag_title( '', false );
	} elseif ( is_category() ) {
		$option = 'category_title';
		$value  = single_cat_title( '', false );
	} elseif ( is_author() ) {
		$option = 'author_title';
		$author = get_queried_object();
		$value  = $author instanceof WP_User ? esc_html( $author->display_name ) : '';
	} elseif ( is_year() ) {
		$option = 'year_title';
		$value  = get_the_date( _x( 'Y', 'yearly archives date format', 'sparkling' ) );
	} elseif ( is_month() ) {
		$option = 'month_title';
		$value  = get_the_date( _x( 'F Y', 'monthly archives date format', 'sparkling' ) );
	} elseif ( is_day() ) {
		$option = 'day_title';
		$value  = get_the_date( _x( 'F j, Y', 'daily archives date format', 'sparkling' ) );
	} else {
		return $title;
	}

	$template = of_get_option( $option );

	if ( ! is_string( $template ) || '' === trim( $template ) ) {
		return $title;
	}

	return wp_kses_post( str_replace( '%s', $value, $template ) );
}

add_filter( 'get_the_archive_title', 'sparkling_archive_pages_title' );

/**
 * Enqueue scripts and styles.
 */
function sparkling_scripts() {

	$template_uri = get_template_directory_uri();

	/*
	 * Whether the front page slider is showing; used to gate its CSS and JS.
	 * is_front_page() only: sparkling_featured_slider() prints nothing on a
	 * separate blog page, which still loaded FlexSlider's CSS and JS.
	 */
	$sparkling_slider_active = is_front_page() && (bool) of_get_option( 'sparkling_slider_checkbox' );

	// Add Bootstrap default CSS
	wp_enqueue_style( 'sparkling-bootstrap', $template_uri . '/assets/css/bootstrap.min.css', array(), '3.4.1-1' );

	// Add Font Awesome stylesheet
	/*
	 * Font Awesome 7, self-hosted, woff2 only. By default only the subset loads:
	 * the glyphs this theme renders, a few kilobytes rather than a few hundred.
	 * Menus carrying icons outside that subset are detected automatically; the
	 * "Font Awesome icons" setting under Content Options covers icons the scan
	 * cannot see -- a widget, post content, a page builder -- and the
	 * sparkling_full_fontawesome filter overrides both. See inc/fontawesome.php.
	 *
	 * The complete set is one file, all.min.css, which also carries the version 4
	 * compatibility layer. fontawesome.min.css, solid.min.css and brands.min.css
	 * are only the inputs .github/build-icon-subset.py builds the subset from.
	 */
	$fa_uri = $template_uri . '/assets/css/fontawesome/';
	if ( sparkling_fontawesome_use_full_set() ) {
		wp_enqueue_style( 'sparkling-icons', $fa_uri . 'all.min.css', array(), '7.3.1-2', 'all' );
	} else {
		wp_enqueue_style( 'sparkling-icons', $fa_uri . 'subset/fontawesome-subset.min.css', array(), SPARKLING_VERSION, 'all' );
	}

	if ( apply_filters( 'sparkling_allow_google_fonts', true ) ) {

		// Add Google Fonts
		// The families are bundled under assets/fonts/google, so no
		// request goes to Google for them.
		$fonts_url = get_template_directory_uri() . '/assets/css/google-fonts.css';

		wp_register_style( 'sparkling-fonts', $fonts_url, array(), SPARKLING_VERSION );
		wp_enqueue_style( 'sparkling-fonts' );

	}

	// Add slider CSS only if is front page ans slider is enabled
	if ( $sparkling_slider_active ) {
		wp_enqueue_style( 'sparkling-flexslider-css', $template_uri . '/assets/css/flexslider.css', array(), SPARKLING_VERSION );
	}

	// Add main theme stylesheet
	wp_enqueue_style( 'sparkling-style', get_stylesheet_uri(), array(), SPARKLING_VERSION, 'all' );

	/*
	 * Restores the jQuery APIs that jQuery 4.0 removed and Bootstrap 3 and
	 * FlexSlider still call. A guarded no-op on jQuery 3.x.
	 */
	wp_register_script( 'sparkling-jquery-compat', $template_uri . '/assets/js/jquery-compat.js', array( 'jquery' ), SPARKLING_VERSION, true );

	/*
	 * Bootstrap's own JS still needs jQuery, but it belongs in the footer: it binds
	 * its data-api handlers on ready, so nothing is lost by not blocking the head.
	 */
	wp_enqueue_script( 'sparkling-bootstrapjs', $template_uri . '/assets/js/vendor/bootstrap.min.js', array( 'jquery', 'sparkling-jquery-compat' ), '3.4.1-sparkling.3', true );

	if ( $sparkling_slider_active ) {
		// Add slider JS only if is front page and slider is enabled
		wp_enqueue_script( 'sparkling-flexslider-js', $template_uri . '/assets/js/vendor/flexslider.min.js', array( 'jquery', 'sparkling-jquery-compat' ), '2.7.2', true );
		// Flexslider customization
		wp_enqueue_script(
			'sparkling-flexslider-customization',
			$template_uri . '/assets/js/flexslider-custom.js',
			array(
				'jquery',
				'sparkling-flexslider-js',
			),
			SPARKLING_VERSION,
			true
		);
		wp_localize_script(
			'sparkling-flexslider-customization',
			'sparklingSlider',
			array(
				'prev'  => __( 'Previous slide', 'sparkling' ),
				'next'  => __( 'Next slide', 'sparkling' ),
				'pause' => __( 'Pause slideshow', 'sparkling' ),
				'play'  => __( 'Play slideshow', 'sparkling' ),
				/* translators: %d: slide number */
				'slide' => __( 'Go to slide %d', 'sparkling' ),
			)
		);
	}

	/*
	 * Main theme related functions. Rewritten in plain DOM APIs, so it no longer
	 * declares a jQuery dependency and no longer needs to block rendering.
	 */
	wp_enqueue_script( 'sparkling-functions', $template_uri . '/assets/js/functions.js', array(), SPARKLING_VERSION, true );

	// Threaded comments
	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}

	// Academicons
	if ( of_get_option( 'academicons' ) ) {
		wp_enqueue_style( 'sparkling-academicons-css', $template_uri . '/assets/css/academicons.min.css', array(), '1.8.6', 'all' );
	}
}

add_action( 'wp_enqueue_scripts', 'sparkling_scripts' );

/**
 * Implement the Custom Header feature.
 */
require get_template_directory() . '/inc/custom-header.php';

/**
 * Custom template tags for this theme.
 */
require get_template_directory() . '/inc/template-tags.php';

/**
 * Custom functions that act independently of the theme templates.
 */
require get_template_directory() . '/inc/extras.php';

/**
 * Customizer additions.
 */
require get_template_directory() . '/inc/customizer.php';

/**
 * Font Awesome loading strategy.
 */
require get_template_directory() . '/inc/fontawesome.php';

/**
 * Block editor: theme.json palette, editor width, patterns.
 */
require get_template_directory() . '/inc/block-editor.php';

/**
 * Metabox additions.
 */
require get_template_directory() . '/inc/metaboxes.php';

/**
 * Load Jetpack compatibility file.
 */
require get_template_directory() . '/inc/jetpack.php';

/**
 * Load custom nav walker
 */
require get_template_directory() . '/inc/class-sparkling-bootstrap-navwalker.php';

/**
 * Register Social Icon menu
 */
add_action( 'init', 'sparkling_register_social_menu' );

/**
 * Register the Social Menu location (register_social_menu() until 2.7.0).
 */
function sparkling_register_social_menu() {
	register_nav_menu( 'social-menu', _x( 'Social Menu', 'nav menu location', 'sparkling' ) );
}

/*
 * Globals variables.
 *
 * These are populated on `init` rather than while functions.php is being parsed.
 * Two reasons:
 *
 * 1. $site_layout calls esc_html__(), and WordPress 6.7+ emits a
 *    "_load_textdomain_just_in_time was called incorrectly" notice for any
 *    translation requested before `init`. At parse time that notice fired on
 *    every single request, front end and admin alike.
 * 2. $options_categories ran get_categories() at parse time, adding a term query
 *    to every request -- including REST, cron and AJAX -- when the list is only
 *    ever read by the Customizer's slider-category dropdown.
 *
 * The globals themselves are kept (rather than replaced with accessors) so child
 * themes that reference them keep working.
 */
// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Public globals since 1.0, read by child themes; see above.
global $options_categories, $site_layout;
$options_categories = array();
$site_layout        = array();
// phpcs:enable

/**
 * Populate the theme's global option arrays once translations are available.
 */
function sparkling_init_globals() {
	// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Public globals since 1.0.
	global $options_categories, $site_layout;

	$site_layout = array(
		'side-pull-left'  => esc_html__( 'Right Sidebar', 'sparkling' ),
		'side-pull-right' => esc_html__( 'Left Sidebar', 'sparkling' ),
		'no-sidebar'      => esc_html__( 'No Sidebar', 'sparkling' ),
		'full-width'      => esc_html__( 'Full Width', 'sparkling' ),
	);

	// Only the Customizer and the post metabox read this, so skip the query elsewhere.
	if ( ! is_admin() && ! is_customize_preview() ) {
		return;
	}

	$options_categories = array();

	foreach ( get_categories( array( 'hide_empty' => 0 ) ) as $category ) {
		$options_categories[ $category->cat_ID ] = $category->cat_name;
	}
	// phpcs:enable
}

add_action( 'init', 'sparkling_init_globals' );

// Typography Options
// phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Public global since 1.0, read by child themes.
global $typography_options;
$typography_options = array( // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- As above.
	'sizes'  => array(
		'6px'  => '6px',
		'10px' => '10px',
		'12px' => '12px',
		'14px' => '14px',
		'15px' => '15px',
		'16px' => '16px',
		'18px' => '18px',
		'20px' => '20px',
		'24px' => '24px',
		'28px' => '28px',
		'32px' => '32px',
		'36px' => '36px',
		'42px' => '42px',
		'48px' => '48px',
	),
	'faces'  => array(
		'arial'          => 'Arial',
		'verdana'        => 'Verdana, Geneva',
		'trebuchet'      => 'Trebuchet',
		'georgia'        => 'Georgia',
		'times'          => 'Times New Roman',
		'tahoma'         => 'Tahoma, Geneva',
		'Open Sans'      => 'Open Sans',
		'palatino'       => 'Palatino',
		'helvetica'      => 'Helvetica',
		'Helvetica Neue' => 'Helvetica Neue,Helvetica,Arial,sans-serif',
	),
	'styles' => array(
		'normal' => 'Normal',
		'bold'   => 'Bold',
	),
	'color'  => true,
);

/**
 * Helper function to return the theme option value.
 * If no value has been saved, it returns $default.
 * Needed because options are saved as serialized strings.
 *
 * Not in a class to support backwards compatibility in themes.
 */
if ( ! function_exists( 'of_get_option' ) ) :
	/**
	 * Read one key of the theme's 'sparkling' option.
	 *
	 * The Options Framework's name, kept since the theme's settings lived there:
	 * child themes and plugins call it.
	 *
	 * @param string $name     Option key.
	 * @param mixed  $fallback Returned when the key is not set.
	 *
	 * @return mixed
	 */
	function of_get_option( $name, $fallback = false ) { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Options Framework API, kept for back-compat.
		$options = get_option( 'sparkling' );

		if ( is_array( $options ) && isset( $options[ $name ] ) ) {
			return $options[ $name ];
		}

		return $fallback;
	}
endif;

/* WooCommerce Support Declaration */
if ( ! function_exists( 'sparkling_woo_setup' ) ) :
	/**
	 * Sets up theme defaults and registers support for various WordPress features.
	 */
	function sparkling_woo_setup() {
		/*
		 * Enable support for WooCemmerce.
		*/
		add_theme_support( 'woocommerce' );
		add_theme_support( 'wc-product-gallery-zoom' );
		add_theme_support( 'wc-product-gallery-lightbox' );
		add_theme_support( 'wc-product-gallery-slider' );
	}
endif; // sparkling_woo_setup
add_action( 'after_setup_theme', 'sparkling_woo_setup' );

if ( ! function_exists( 'get_woocommerce_page_id' ) ) :
	/**
	 * Sets up theme defaults and registers support for various WordPress features.
	 */
	function get_woocommerce_page_id() { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Public since 1.x; pluggable for child themes.
		if ( is_shop() ) {
			return get_option( 'woocommerce_shop_page_id' );
		} elseif ( is_cart() ) {
			return get_option( 'woocommerce_cart_page_id' );
		} elseif ( is_checkout() ) {
			return get_option( 'woocommerce_checkout_page_id' );
		} elseif ( is_checkout_pay_page() ) {
			return get_option( 'woocommerce_pay_page_id' );
		} elseif ( is_account_page() ) {
			return get_option( 'woocommerce_myaccount_page_id' );
		}

		return false;
	}
endif;

/**
 * is_it_woocommerce_page - Returns true if on a page which uses WooCommerce templates (cart and checkout are standard pages with shortcodes and which are also included)
 */
if ( ! function_exists( 'is_it_woocommerce_page' ) ) :

	function is_it_woocommerce_page() { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Public since 1.x; pluggable for child themes.
		if ( function_exists( 'is_woocommerce' ) && is_woocommerce() ) {
			return true;
		}
		$woocommerce_keys = array(
			'woocommerce_shop_page_id',
			'woocommerce_terms_page_id',
			'woocommerce_cart_page_id',
			'woocommerce_checkout_page_id',
			'woocommerce_pay_page_id',
			'woocommerce_thanks_page_id',
			'woocommerce_myaccount_page_id',
			'woocommerce_edit_address_page_id',
			'woocommerce_view_order_page_id',
			'woocommerce_change_password_page_id',
			'woocommerce_logout_page_id',
			'woocommerce_lost_password_page_id',
		);
		/*
		 * Only a real post can be a WooCommerce page. On a 404 or an empty
		 * search get_the_ID() is false, which loosely equalled the 0 of any of
		 * these options a site did not have -- so those views were treated as
		 * shop pages and lost their sidebar to the WooCommerce layout.
		 */
		$sparkling_id = (int) get_the_ID();

		if ( $sparkling_id <= 0 ) {
			return false;
		}

		foreach ( $woocommerce_keys as $wc_page_id ) {
			if ( (int) get_option( $wc_page_id, 0 ) === $sparkling_id ) {
				return true;
			}
		}

		return false;
	}

endif;

/**
 * get_layout_class - Returns class name for layout i.e full-width, right-sidebar, left-sidebar etc )
 */
if ( ! function_exists( 'get_layout_class' ) ) :

	function get_layout_class() { // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Public since 1.x; pluggable for child themes.
		global $post;
		if ( is_singular() && get_post_meta( $post->ID, 'site_layout', true ) && ! is_singular( array( 'product' ) ) ) {
			$layout_class = get_post_meta( $post->ID, 'site_layout', true );
		} elseif ( function_exists( 'is_woocommerce' ) && function_exists( 'is_it_woocommerce_page' ) && is_it_woocommerce_page() && ! is_search() ) {// Check for WooCommerce
			$page_id = ( is_product() ) ? $post->ID : get_woocommerce_page_id();

			if ( $page_id && get_post_meta( $page_id, 'site_layout', true ) ) {
				$layout_class = get_post_meta( $page_id, 'site_layout', true );
			} else {
				$layout_class = of_get_option( 'woo_site_layout', 'full-width' );
			}
		} else {
			$layout_class = of_get_option( 'site_layout', 'side-pull-left' );
		}

		return $layout_class;
	}

endif;

add_action( 'wp_ajax_sparkling_get_attachment_media', 'sparkling_get_attachment_image' );
/**
 * AJAX: return the medium-size markup for an attachment.
 *
 * Used by the Popular Posts widget's media picker, so it is restricted to users
 * who can edit theme options and requires a valid nonce.
 */
function sparkling_get_attachment_image() {
	if ( ! current_user_can( 'edit_theme_options' ) ) {
		wp_send_json_error( esc_html__( 'You are not allowed to do that.', 'sparkling' ), 403 );
	}

	check_ajax_referer( 'sparkling_widget_nonce', 'nonce' );

	$id = isset( $_POST['attachment_id'] ) ? absint( wp_unslash( $_POST['attachment_id'] ) ) : 0;

	if ( ! $id || 'attachment' !== get_post_type( $id ) ) {
		wp_send_json_error( esc_html__( 'Invalid attachment.', 'sparkling' ), 400 );
	}

	wp_send_json_success(
		array(
			'id'    => $id,
			'image' => wp_get_attachment_image( $id, 'medium' ),
		)
	);
}

/*
 * Customizer toggle control.
 *
 * This replaces the bundled Epsilon framework, which was removed in 2.6.0. The
 * theme only ever used one thing from it -- a checkbox control, seven times.
 * The "recommended actions" and "pro" sections it also loaded were registered
 * but never instantiated, and its AJAX layer dispatched static method calls from
 * $_POST with no nonce or capability check.
 *
 * The control is presentation only, so every saved setting is untouched by the
 * swap. Epsilon_Control_Toggle survives as a deprecated alias for child themes.
 */
require get_template_directory() . '/inc/class-sparkling-customize-toggle-control.php';

//Include Welcome Screen
require get_template_directory() . '/inc/welcome-screen/welcome-page-setup.php';


/**
 * Editor and markup support this theme predates.
 */
if ( ! function_exists( 'sparkling_modern_supports' ) ) {
	function sparkling_modern_supports() {
		add_theme_support( 'editor-styles' );
	}
	add_action( 'after_setup_theme', 'sparkling_modern_supports', 20 );
}
