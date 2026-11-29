<?php
/**
 * Whitelabel — branding overrides for the Cotlas Admin plugin.
 *
 * Provides the option helpers consumed across the plugin (login pages,
 * authentication template, admin sidebar logo, dashboard footer credits
 * and promo widget) and injects the sidebar logo override CSS.
 *
 * @package CotlasAdmin
 */

defined( 'ABSPATH' ) || exit;

/**
 * Legacy footer credits shown when no whitelabel value has been saved yet.
 *
 * @return string
 */
function cotlas_whitelabel_default_footer_text() {
	return 'Fueled by <a href="https://cotlas.net" target="_blank">Cotlas Web Solutions</a> | Designed by <a href="https://cotlas.net/author/vinay404" target="_blank">Vinay Shukla</a> | Site Tutorials: <a href="https://teklog.in" target="_blank">Teklog</a>';
}

/**
 * Allowed HTML for the whitelabel footer credits field.
 *
 * @return array
 */
function cotlas_whitelabel_allowed_html() {
	return array(
		'a'      => array(
			'href'   => array(),
			'title'  => array(),
			'target' => array(),
			'rel'    => array(),
		),
		'p'      => array(),
		'br'     => array(),
		'strong' => array(),
		'em'     => array(),
		'b'      => array(),
		'i'      => array(),
		'u'      => array(),
		'span'   => array(
			'class' => array(),
			'style' => array(),
		),
		'div'    => array(
			'class' => array(),
			'style' => array(),
		),
		'img'    => array(
			'src'    => array(),
			'alt'    => array(),
			'class'  => array(),
			'width'  => array(),
			'height' => array(),
		),
	);
}

/**
 * Resolve a whitelabel image option, falling back to a bundled plugin image.
 *
 * @param string $option      Option name holding the image URL.
 * @param string $default_file Filename inside assets/img/ to fall back to (empty = no fallback).
 * @return string Image URL or empty string.
 */
function cotlas_whitelabel_image( $option, $default_file = '' ) {
	$value = (string) get_option( $option, '' );

	if ( '' !== trim( $value ) ) {
		return $value;
	}

	if ( '' === $default_file ) {
		return '';
	}

	return plugin_dir_url( COTLAS_ADMIN_FILE ) . 'assets/img/' . $default_file;
}

/**
 * Pick a random promo banner from assets/img/adbanners/.
 *
 * Bundled banners rotate on every dashboard load so the promo widget shows a
 * different image each time. Falls back to the original bundled banner name
 * when the folder cannot be read.
 *
 * @return string Image URL.
 */
function cotlas_whitelabel_random_ad_banner() {
	$dir = plugin_dir_path( COTLAS_ADMIN_FILE ) . 'assets/img/adbanners/';
	$url = plugin_dir_url( COTLAS_ADMIN_FILE ) . 'assets/img/adbanners/';

	$files = array();
	if ( is_dir( $dir ) ) {
		$matches = glob( $dir . '*.{webp,jpg,jpeg,png,gif,avif}', GLOB_BRACE );
		foreach ( (array) $matches as $file ) {
			$files[] = basename( $file );
		}
	}

	if ( empty( $files ) ) {
		return $url . 'website-designing-banner.webp';
	}

	return $url . $files[ array_rand( $files ) ];
}

/**
 * Path to the bundled dashboard ad manifest.
 *
 * @return string Absolute file path.
 */
function cotlas_whitelabel_ads_file() {
	return plugin_dir_path( COTLAS_ADMIN_FILE ) . 'assets/img/adbanners/dashboard-ads.json';
}

/**
 * Resolve an image reference from the ad manifest to a full URL.
 *
 * Absolute URLs and root-relative paths are returned as-is; anything else is
 * treated as a filename inside assets/img/adbanners/.
 *
 * @param string $image Image reference from the manifest.
 * @return string Image URL, or empty string when blank.
 */
function cotlas_whitelabel_ad_image_url( $image ) {
	$image = trim( (string) $image );

	if ( '' === $image ) {
		return '';
	}

	if ( preg_match( '#^(https?:)?//#i', $image ) || 0 === strpos( $image, '/' ) ) {
		return $image;
	}

	$name = ltrim( $image, '/\\' );

	// Only resolve bundled filenames that actually exist, so a missing file in
	// the manifest never renders a broken image.
	if ( ! is_file( plugin_dir_path( COTLAS_ADMIN_FILE ) . 'assets/img/adbanners/' . $name ) ) {
		return '';
	}

	return plugin_dir_url( COTLAS_ADMIN_FILE ) . 'assets/img/adbanners/' . $name;
}

/**
 * Read the dashboard ad sets from dashboard-ads.json.
 *
 * The file may be a bare array or an object with an "ads" key. Each entry
 * accepts title, url (or link), image (or imagefilename) and note (or
 * notetext). Invalid entries are skipped.
 *
 * @return array<int,array{id:string,title:string,link:string,note:string,image:string}>
 */
function cotlas_whitelabel_ads() {
	static $ads = null;

	if ( null !== $ads ) {
		return $ads;
	}

	$ads  = array();
	$file = cotlas_whitelabel_ads_file();

	if ( ! is_readable( $file ) ) {
		return $ads;
	}

	$data = json_decode( (string) file_get_contents( $file ), true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	if ( ! is_array( $data ) ) {
		return $ads;
	}

	$items = ( isset( $data['ads'] ) && is_array( $data['ads'] ) ) ? $data['ads'] : $data;

	foreach ( $items as $item ) {
		if ( ! is_array( $item ) ) {
			continue;
		}

		$image = '';
		foreach ( array( 'image', 'imagefilename' ) as $key ) {
			if ( isset( $item[ $key ] ) && '' !== trim( (string) $item[ $key ] ) ) {
				$image = (string) $item[ $key ];
				break;
			}
		}

		$ad = array(
			'id'    => isset( $item['id'] ) ? sanitize_key( (string) $item['id'] ) : '',
			'title' => isset( $item['title'] ) ? sanitize_text_field( (string) $item['title'] ) : '',
			'link'  => '',
			'note'  => '',
			'image' => esc_url_raw( cotlas_whitelabel_ad_image_url( $image ) ),
		);

		foreach ( array( 'url', 'link' ) as $key ) {
			if ( isset( $item[ $key ] ) && '' !== trim( (string) $item[ $key ] ) ) {
				$ad['link'] = esc_url_raw( (string) $item[ $key ] );
				break;
			}
		}

		foreach ( array( 'note', 'notetext' ) as $key ) {
			if ( isset( $item[ $key ] ) && '' !== trim( (string) $item[ $key ] ) ) {
				$ad['note'] = sanitize_text_field( (string) $item[ $key ] );
				break;
			}
		}

		if ( '' !== $ad['image'] || '' !== $ad['title'] || '' !== $ad['note'] ) {
			$ads[] = $ad;
		}
	}

	return $ads;
}

/**
 * Pick one ad set from dashboard-ads.json at random.
 *
 * Cached per request so the widget title and body render the same set.
 *
 * @return array{id:string,title:string,link:string,note:string,image:string} Empty array when no manifest.
 */
function cotlas_whitelabel_random_ad() {
	static $ad = null;

	if ( null !== $ad ) {
		return $ad;
	}

	$ads = cotlas_whitelabel_ads();
	$ad  = empty( $ads ) ? array() : $ads[ array_rand( $ads ) ];

	return $ad;
}

/**
 * Default promo widget content (used when no ad set or custom field supplies a value).
 *
 * @return array{title:string,link:string,note:string}
 */
function cotlas_whitelabel_ad_defaults() {
	return array(
		'title' => __( 'We create your online presence', 'cotlas-admin' ),
		'link'  => 'https://cotlas.net',
		'note'  => __( 'Latest offers from cotlas web solution', 'cotlas-admin' ),
	);
}

/**
 * Whether the dashboard promo widget should be registered at all.
 *
 * @return bool
 */
function cotlas_whitelabel_ad_widget_visible() {
	return ! get_option( 'cotlas_whitelabel_hide_dashboard_ad', 0 );
}

/**
 * One-time migration for the promo widget toggle semantics.
 *
 * Before this version, "Show Promo Widget" off (cotlas_whitelabel_dashboard_ad
 * = 0) meant "hide the widget". It now means "show the bundled Cotlas banner",
 * so carry the legacy "off" state over to the new Hide Promo Widget toggle.
 * Runs once; the flag option prevents it from overriding later choices.
 */
function cotlas_whitelabel_migrate_ad_toggle() {
	if ( get_option( 'cotlas_whitelabel_ad_semantics_v2' ) ) {
		return;
	}

	if ( false !== get_option( 'cotlas_whitelabel_dashboard_ad', false ) && ! get_option( 'cotlas_whitelabel_dashboard_ad', 1 ) ) {
		update_option( 'cotlas_whitelabel_hide_dashboard_ad', 1 );
	}

	update_option( 'cotlas_whitelabel_ad_semantics_v2', 1 );
}
add_action( 'admin_init', 'cotlas_whitelabel_migrate_ad_toggle' );

/**
 * Resolve the promo widget content for the current settings.
 *
 * "Use Custom Promo Content" off returns the bundled Cotlas defaults. On
 * returns the saved values, with any blank field falling back to a default.
 *
 * Each dashboard load picks one ad set from assets/img/adbanners/dashboard-ads.json
 * at random; the picked set fills any field the plugin settings leave blank.
 * A banner image set in the plugin settings always wins over the ad set image.
 *
 * @return array{title:string,link:string,note:string,image:string}
 */
function cotlas_whitelabel_ad_content() {
	$defaults = cotlas_whitelabel_ad_defaults();
	$custom   = (bool) get_option( 'cotlas_whitelabel_dashboard_ad', 1 );
	$ad       = cotlas_whitelabel_random_ad();

	$content = array(
		'title' => $defaults['title'],
		'link'  => $defaults['link'],
		'note'  => $defaults['note'],
		'image' => cotlas_whitelabel_random_ad_banner(),
	);

	// Fill from the randomly picked ad set, where present.
	foreach ( array( 'title', 'link', 'note', 'image' ) as $key ) {
		if ( ! empty( $ad[ $key ] ) ) {
			$content[ $key ] = $ad[ $key ];
		}
	}

	if ( ! $custom ) {
		return $content;
	}

	// Whitelabel fields override the ad set per-field when filled in.
	foreach ( array( 'title', 'link', 'note' ) as $key ) {
		$value = trim( (string) get_option( 'cotlas_whitelabel_ad_' . $key, '' ) );
		if ( '' !== $value ) {
			$content[ $key ] = $value;
		}
	}

	$image = trim( (string) get_option( 'cotlas_whitelabel_ad_image', '' ) );
	if ( '' !== $image ) {
		$content['image'] = $image;
	}

	return $content;
}

/**
 * Inject CSS that swaps the admin sidebar logo (expanded + collapsed states).
 *
 * Attached to admin_enqueue_scripts after admin-ui.php enqueues
 * cotlas-admin-style so the inline rules print after the base stylesheet.
 */
function cotlas_whitelabel_sidebar_logo_css() {
	$full = get_option( 'cotlas_whitelabel_sidebar_logo', '' );
	$mini = get_option( 'cotlas_whitelabel_sidebar_logo_collapsed', '' );
	$hide = get_option( 'cotlas_whitelabel_hide_sidebar_logo', 0 );

	$css = '';

	if ( $hide ) {
		$css .= 'body.cotlas-admin-light #adminmenuwrap:before{display:none!important}';
	} else {
		if ( $full ) {
			$css .= 'body.cotlas-admin-light #adminmenuwrap:before{background-image:url("' . esc_url( $full ) . '")}';
		}
		if ( $mini ) {
			$css .= 'body.cotlas-admin-light.folded #adminmenuwrap:before{background-image:url("' . esc_url( $mini ) . '")}';
			$css .= '@media screen and (max-width:960px){body.cotlas-admin-light #adminmenuwrap:before{background-image:url("' . esc_url( $mini ) . '")}}';
		}
	}

	if ( '' !== $css ) {
		wp_add_inline_style( 'cotlas-admin-style', $css );
	}
}
add_action( 'admin_enqueue_scripts', 'cotlas_whitelabel_sidebar_logo_css', 20 );

/**
 * Print the admin-side custom CSS saved on the Whitelabel tab.
 *
 * Applies to every admin screen (dashboard included) and prints after the
 * base admin stylesheet so user rules can override the bundled design.
 */
function cotlas_whitelabel_admin_css() {
	$css = (string) get_option( 'cotlas_whitelabel_admin_css', '' );

	if ( '' === trim( $css ) ) {
		return;
	}

	if ( wp_style_is( 'cotlas-admin-style', 'enqueued' ) ) {
		wp_add_inline_style( 'cotlas-admin-style', $css );
		return;
	}

	wp_register_style( 'cotlas-whitelabel-admin-css', false, array(), '1.0.0' );
	wp_enqueue_style( 'cotlas-whitelabel-admin-css' );
	wp_add_inline_style( 'cotlas-whitelabel-admin-css', $css );
}
add_action( 'admin_enqueue_scripts', 'cotlas_whitelabel_admin_css', 30 );
