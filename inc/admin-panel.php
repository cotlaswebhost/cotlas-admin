<?php
/**
 * Unified Cotlas Admin Panel.
 *
 * Registers a single "Cotlas Admin" top-level menu with 11 stylish,
 * responsive tabbed sub-pages covering every plugin module.
 *
 * @package CotlasAdmin
 */

defined( 'ABSPATH' ) || exit;

/* ═══════════════════════════════════════════════════════════════════════════
 * 0. SAVE HANDLER — must run on admin_init, before any output
 * ═══════════════════════════════════════════════════════════════════════════ */

add_action( 'admin_init', 'cotlas_panel_process_saves' );

function cotlas_panel_process_saves() {
	if ( empty( $_POST['_ctap_nonce'] ) ) {
		return;
	}

	$nonce = sanitize_text_field( wp_unslash( $_POST['_ctap_nonce'] ) );

	// Handle auth page creation before the regular save handler runs.
	if ( isset( $_POST['cotlas_create_auth_pages'] ) && wp_verify_nonce( $nonce, 'ctap_save_login_settings' ) ) {
		if ( current_user_can( 'manage_options' ) ) {
			// Auto-fill option defaults so the settings form is populated.
			$defaults = array(
				'cotlas_auth_login_slug'          => 'login',
				'cotlas_auth_register_slug'       => 'register',
				'cotlas_auth_forgot_slug'         => 'reset-password',
				'cotlas_auth_redirect_privileged' => '/wp-admin/',
				'cotlas_auth_redirect_default'    => '/',
				'cotlas_auth_redirect_register'   => '/',
				'cotlas_auth_rate_limit'          => '5',
			);
			foreach ( $defaults as $key => $value ) {
				if ( '' === (string) get_option( $key, '' ) ) {
					update_option( $key, $value );
				}
			}

			$login_slug    = sanitize_text_field( get_option( 'cotlas_auth_login_slug', 'login' ) );
			$register_slug = sanitize_text_field( get_option( 'cotlas_auth_register_slug', 'register' ) );
			$forgot_slug   = sanitize_text_field( get_option( 'cotlas_auth_forgot_slug', 'reset-password' ) );

			$pages_to_create = array(
				array( 'slug' => $login_slug,    'title' => 'Login',          'shortcode' => '[cotlas_login]' ),
				array( 'slug' => $register_slug, 'title' => 'Register',       'shortcode' => '[cotlas_register]' ),
				array( 'slug' => $forgot_slug,   'title' => 'Reset Password', 'shortcode' => '[cotlas_forgot_password]' ),
			);

			$results = array();
			foreach ( $pages_to_create as $page_data ) {
				$existing = get_page_by_path( $page_data['slug'] );
				if ( $existing ) {
					$results[] = $page_data['title'] . ':exists:' . $existing->ID;
					// Ensure existing pages also use the auth template.
					update_post_meta( $existing->ID, '_wp_page_template', 'auth-template.php' );
					continue;
				}
				$page_id = wp_insert_post( array(
					'post_title'     => $page_data['title'],
					'post_name'      => $page_data['slug'],
					'post_content'   => $page_data['shortcode'],
					'post_status'    => 'publish',
					'post_type'      => 'page',
					'comment_status' => 'closed',
					'ping_status'    => 'closed',
					'meta_input'     => array(
						'_wp_page_template' => 'auth-template.php',
					),
				) );
				if ( $page_id && ! is_wp_error( $page_id ) ) {
					update_post_meta( $page_id, '_wp_page_template', 'auth-template.php' );
					$results[] = $page_data['title'] . ':created:' . $page_id;
				} else {
					$results[] = $page_data['title'] . ':error:0';
				}
			}

			$encoded = urlencode( implode( '|', $results ) );
			wp_safe_redirect( admin_url( 'admin.php?page=cotlas-login-system&pages_created=' . $encoded ) );
			exit;
		}
	}

	$maps = array(
		'ctap_save_site' => array(
			'page' => 'cotlas-admin-panel',
			'map'  => array(
				'cotlas_company_name'        => 'sanitize_text_field',
				'cotlas_company_tagline'     => 'sanitize_text_field',
				'cotlas_company_address'     => 'sanitize_textarea_field',
				'cotlas_company_headoffice'  => 'sanitize_textarea_field',
				'cotlas_company_headoffice_phone' => 'sanitize_text_field',
				'cotlas_company_headoffice_email' => 'sanitize_email',
				'cotlas_company_phone'       => 'sanitize_text_field',
				'cotlas_company_email'       => 'sanitize_email',
				'cotlas_company_short_intro' => 'textarea',
				'cotlas_company_whatsapp'    => 'sanitize_text_field',
				'cotlas_company_editorial_email'   => 'sanitize_email',
				'cotlas_company_grievance_officer' => 'sanitize_text_field',
				'cotlas_company_grievance_email'   => 'sanitize_email',
				'cotlas_company_regulatory_body'   => 'sanitize_text_field',
				'cotlas_company_regulatory_url'    => 'url',
				'cotlas_company_ad_phone'          => 'sanitize_text_field',
				'cotlas_company_ad_email'          => 'sanitize_email',
			),
		),
		'ctap_save_login_settings' => array(
			'page' => 'cotlas-login-system',
			'map'  => array(
				'cotlas_auth_enabled'             => 'checkbox',
				'cotlas_auth_login_slug'          => 'sanitize_text_field',
				'cotlas_auth_register_slug'       => 'sanitize_text_field',
				'cotlas_auth_forgot_slug'         => 'sanitize_text_field',
				'cotlas_auth_redirect_register'   => 'sanitize_text_field',
				'cotlas_auth_redirect_privileged' => 'sanitize_text_field',
				'cotlas_auth_redirect_default'    => 'sanitize_text_field',
				'cotlas_auth_rate_limit'          => 'absint',
			),
		),
		'ctap_save_categories' => array(
			'page' => 'cotlas-category-enhancements',
			'map'  => array(
				'cotlas_category_features_enabled' => 'checkbox',
			),
		),
		'ctap_save_comments' => array(
			'page' => 'cotlas-comment-system',
			'map'  => array(
				'cotlas_comment_system_enabled' => 'checkbox',
				'cotlas_comment_auto_inject'    => 'checkbox',
			),
		),
		'ctap_save_theme_injections' => array(
			'page' => 'cotlas-gb-tags',
			'map'  => array(
				'cotlas_related_posts_inject' => 'checkbox',
				'cotlas_related_posts_label'  => 'sanitize_text_field',
				'cotlas_related_posts_count'  => 'cotlas_sanitize_related_posts_count',
			),
		),
		'ctap_save_ad_injections' => array(
			'page' => 'cotlas-gb-tags',
			'map'  => array(
				'cotlas_ads_header'        => 'cotlas_sanitize_ads_shortcode',
				'cotlas_ads_above_archive' => 'cotlas_sanitize_ads_shortcode',
				'cotlas_ads_above_post'    => 'cotlas_sanitize_ads_shortcode',
				'cotlas_ads_below_archive' => 'cotlas_sanitize_ads_shortcode',
				'cotlas_ads_below_post'    => 'cotlas_sanitize_ads_shortcode',
				'cotlas_ads_above_content' => 'cotlas_sanitize_ads_shortcode',
				'cotlas_ads_below_content' => 'cotlas_sanitize_ads_shortcode',
				'cotlas_ads_above_related' => 'cotlas_sanitize_ads_shortcode',
				'cotlas_ads_inside_content_1' => 'cotlas_sanitize_ads_shortcode',
				'cotlas_ads_inside_paragraph_1' => 'cotlas_sanitize_ads_paragraph',
				'cotlas_ads_inside_content_2' => 'cotlas_sanitize_ads_shortcode',
				'cotlas_ads_inside_paragraph_2' => 'cotlas_sanitize_ads_paragraph',
				'cotlas_ads_inside_content_3' => 'cotlas_sanitize_ads_shortcode',
				'cotlas_ads_inside_paragraph_3' => 'cotlas_sanitize_ads_paragraph',
				'cotlas_ads_inside_content_4' => 'cotlas_sanitize_ads_shortcode',
				'cotlas_ads_inside_paragraph_4' => 'cotlas_sanitize_ads_paragraph',
			),
		),
		'ctap_save_gbtags' => array(
			'page' => 'cotlas-gb-tags',
			'map'  => array(
				'cotlas_generatepress_enabled' => 'checkbox',
				'cotlas_gb_tags_enabled'       => 'checkbox',
			),
		),
		'ctap_save_gbtags_hero' => array(
			'page' => 'cotlas-gb-tags',
			'map'  => array(
				'cotlas_gb_page_hero_enabled' => 'checkbox',
			),
		),
		'ctap_save_gbtags_cricket' => array(
			'page' => 'cotlas-gb-tags',
			'map'  => array(
				'cotlas_cricket_enabled'          => 'checkbox',
				'cotlas_cricapi_key'              => 'sanitize_text_field',
				'cotlas_cricapi_keys_extra'       => 'sanitize_textarea_field',
				'cotlas_cricket_filter_countries' => 'sanitize_text_field',
				'cotlas_cricket_series_ids'       => 'sanitize_textarea_field',
			),
		),
		'ctap_save_turnstile' => array(
			'page' => 'cotlas-security-settings',
			'map'  => array(
				'turnstile_site_key'        => 'sanitize_text_field',
				'turnstile_secret_key'      => 'sanitize_text_field',
				'turnstile_enable_login'    => 'checkbox',
				'turnstile_enable_register' => 'checkbox',
				'turnstile_enable_comments' => 'checkbox',
				'cotlas_auth_turnstile_login' => 'checkbox',
				'cotlas_auth_turnstile_register' => 'checkbox',
			),
		),
		'ctap_save_recaptcha_v3' => array(
			'page' => 'cotlas-security-settings',
			'map'  => array(
				'recaptcha_v3_site_key'        => 'sanitize_text_field',
				'recaptcha_v3_secret_key'      => 'sanitize_text_field',
				'recaptcha_v3_score_threshold' => 'cotlas_sanitize_recaptcha_threshold',
				'recaptcha_v3_enable_login'    => 'checkbox',
				'recaptcha_v3_enable_register' => 'checkbox',
				'recaptcha_v3_enable_comments' => 'checkbox',
				'cotlas_auth_recaptcha_login'  => 'checkbox',
				'cotlas_auth_recaptcha_register' => 'checkbox',
			),
		),
		'ctap_save_hcaptcha' => array(
			'page' => 'cotlas-security-settings',
			'map'  => array(
				'hcaptcha_site_key'            => 'sanitize_text_field',
				'hcaptcha_secret_key'          => 'sanitize_text_field',
				'hcaptcha_enable_login'        => 'checkbox',
				'hcaptcha_enable_register'     => 'checkbox',
				'hcaptcha_enable_comments'     => 'checkbox',
				'cotlas_auth_hcaptcha_login'   => 'checkbox',
				'cotlas_auth_hcaptcha_register' => 'checkbox',
			),
		),
		'ctap_save_math_captcha' => array(
			'page' => 'cotlas-security-settings',
			'map'  => array(
				'math_captcha_difficulty'       => 'sanitize_text_field',
				'math_captcha_enable_login'    => 'checkbox',
				'math_captcha_enable_register' => 'checkbox',
				'math_captcha_enable_comments' => 'checkbox',
				'cotlas_auth_math_captcha_login' => 'checkbox',
				'cotlas_auth_math_captcha_register' => 'checkbox',
			),
		),
		'ctap_save_honeypot' => array(
			'page' => 'cotlas-security-settings',
			'map'  => array(
				'cotlas_honeypot_wp_login'        => 'checkbox',
				'cotlas_honeypot_wp_register'     => 'checkbox',
				'cotlas_auth_honeypot'            => 'checkbox',
				'cotlas_honeypot_cotlas_comments' => 'checkbox',
				'cotlas_honeypot_houzez'          => 'checkbox',
			),
		),
		'ctap_save_sec_login_protection' => array(
			'page' => 'cotlas-security-settings',
			'map'  => array(
				'cotlas_sec_account_lockout'          => 'checkbox',
				'cotlas_sec_lockout_max_attempts'     => 'cotlas_sanitize_lockout_max_attempts',
				'cotlas_sec_lockout_duration_minutes' => 'cotlas_sanitize_lockout_duration_minutes',
				'cotlas_sec_lockout_lock_ip'          => 'checkbox',
				'cotlas_sec_user_enumeration'         => 'checkbox',
				'cotlas_sec_login_redirect'           => 'checkbox',
				'cotlas_sec_rightclick_guard'         => 'checkbox',
				'cotlas_sec_single_session'           => 'checkbox',
				'cotlas_sec_session_timeout'          => 'checkbox',
				'cotlas_sec_session_lifetime_hours'   => 'cotlas_sanitize_session_lifetime_hours',
				'cotlas_sec_session_idle_minutes'     => 'cotlas_sanitize_session_idle_minutes',
			),
		),
		'ctap_save_sec_form_hardening' => array(
			'page' => 'cotlas-security-settings',
			'map'  => array(
				'cotlas_sec_autocomplete'       => 'checkbox',
				'cotlas_sec_password_policy'    => 'checkbox',
			),
		),
		'ctap_save_sec_data_access' => array(
			'page' => 'cotlas-security-settings',
			'map'  => array(
				'cotlas_sec_rest_user_block'         => 'checkbox',
				'cotlas_sec_disable_feeds'           => 'checkbox',
				'cotlas_sec_disable_feeds_secret'    => 'sanitize_text_field',
				'cotlas_sec_feed_images'             => 'checkbox',
				'cotlas_sec_jquery_hardening'        => 'checkbox',
			),
		),
		'ctap_save_sec_network' => array(
			'page' => 'cotlas-security-settings',
			'map'  => array(
				'cotlas_sec_cors_hardening'     => 'checkbox',
				'cotlas_sec_cors_origins'       => 'sanitize_textarea_field',
				'cotlas_sec_email_obfuscation'  => 'checkbox',
			),
		),
		'ctap_save_image_opt' => array(
			'page' => 'cotlas-image-optimization',
			'map'  => array(
				'cotlas_image_optimization_enabled' => 'checkbox',
			),
		),
		'ctap_save_image_conv' => array(
			'page' => 'cotlas-image-optimization',
			'map'  => array(
				'cotlas_imgconv_enabled'           => 'checkbox',
				'cotlas_imgconv_delete_original'   => 'checkbox',
				'cotlas_imgconv_webp_quality'      => 'sanitize_text_field',
				'cotlas_imgconv_avif_quality'      => 'sanitize_text_field',
				'cotlas_imgconv_exclude_patterns'  => 'sanitize_textarea_field',
			),
		),
		'ctap_save_post_formats_settings' => array(
			'page' => 'cotlas-post-formats',
			'map'  => array(
				'cotlas_post_formats_enabled' => 'checkbox',
			),
		),
		'ctap_save_post_formats_taxonomies' => array(
			'page' => 'cotlas-post-formats',
			'map'  => array(
				'cotlas_taxonomy_location_enabled'   => 'checkbox',
				'cotlas_taxonomy_state_city_enabled' => 'checkbox',
			),
		),
		'ctap_save_post_formats_posttype' => array(
			'page' => 'cotlas-post-formats',
			'map'  => array(
				'cotlas_rename_post_to_news' => 'checkbox',
				'cotlas_services_cpt_enabled' => 'checkbox',
				'cotlas_testimonials_cpt_enabled' => 'checkbox',
				'cotlas_clients_cpt_enabled' => 'checkbox',
				'cotlas_projects_cpt_enabled' => 'checkbox',
			),
		),
		'ctap_save_social' => array(
			'page' => 'cotlas-social-media',
			'map'  => array(
				'cotlas_social_enabled'   => 'checkbox',
				'cotlas_social_facebook'  => 'url',
				'cotlas_social_twitter'   => 'url',
				'cotlas_social_youtube'   => 'url',
				'cotlas_social_instagram' => 'url',
				'cotlas_social_linkedin'  => 'url',
				'cotlas_social_threads'   => 'url',
				'cotlas_company_whatsapp' => 'sanitize_text_field',
			),
		),
		'ctap_save_topbar' => array(
			'page' => 'cotlas-social-media',
			'map'  => array(
				'cotlas_topbar_datetime_inject'      => 'checkbox',
				'cotlas_topbar_datetime_display'     => function( $v ) {
					return cotlas_sanitize_topbar_datetime_choice( $v, array( 'date', 'time', 'both' ), 'both' );
				},
				'cotlas_topbar_datetime_date_format' => function( $v ) {
					return cotlas_sanitize_topbar_datetime_choice( $v, array( 'full', 'long', 'medium', 'short' ), 'medium' );
				},
				'cotlas_topbar_datetime_time_format' => function( $v ) {
					return cotlas_sanitize_topbar_datetime_choice( $v, array( '12', '24' ), '12' );
				},
				'cotlas_topbar_social_inject'        => 'checkbox',
				'cotlas_topbar_social_networks'      => 'cotlas_sanitize_topbar_social_networks',
			),
		),
		'ctap_save_social_share_box' => array(
			'page' => 'cotlas-social-media',
			'map'  => array(
				'cotlas_share_box_enabled'   => 'checkbox',
				'cotlas_share_box_shortlink' => 'checkbox',
				'cotlas_share_box_inject_top'    => 'checkbox',
				'cotlas_share_box_inject_bottom' => 'checkbox',
				'cotlas_share_box_networks_top'    => 'cotlas_sanitize_share_networks',
				'cotlas_share_box_networks_bottom' => 'cotlas_sanitize_share_networks',
				'cotlas_share_box_css'       => 'cotlas_sanitize_css',
				'cotlas_share_box_facebook'  => 'checkbox',
				'cotlas_share_box_twitter'   => 'checkbox',
				'cotlas_share_box_linkedin'  => 'checkbox',
				'cotlas_share_box_whatsapp'  => 'checkbox',
				'cotlas_share_box_telegram'  => 'checkbox',
				'cotlas_share_box_pinterest' => 'checkbox',
				'cotlas_share_box_reddit'    => 'checkbox',
				'cotlas_share_box_threads'   => 'checkbox',
				'cotlas_share_box_copy'      => 'checkbox',
				'cotlas_share_box_print'     => 'checkbox',
			),
		),
		'ctap_save_tracking_analytics' => array(
			'page' => 'cotlas-tracking-codes',
			'map'  => array(
				'cotlas_tracking_enabled'    => 'checkbox',
				'cotlas_ga4_code'            => 'sanitize_text_field',
				'cotlas_search_console_code' => 'tracking_code',
				'cotlas_bing_console_code'   => 'tracking_code',
				'cotlas_adsense_code'        => 'tracking_code',
				'cotlas_facebook_pixel_code' => 'tracking_code',
				'cotlas_x_pixel_code'        => 'tracking_code',
				'cotlas_quora_pixel_code'    => 'tracking_code',
				'cotlas_linkedin_insight_tag' => 'tracking_code',
			),
		),
		'ctap_save_tracking_scripts' => array(
			'page' => 'cotlas-tracking-codes',
			'map'  => array(
				'cotlas_header_scripts' => 'tracking_code',
				'cotlas_footer_scripts' => 'tracking_code',
			),
		),
		'ctap_save_users' => array(
			'page' => 'cotlas-user-settings',
			'map'  => array(
				'cotlas_user_profile_enabled'      => 'checkbox',
				'cotlas_user_avatar_enabled'       => 'checkbox',
				'cotlas_user_social_links_enabled' => 'checkbox',
				'cotlas_author_box_enabled'        => 'checkbox',
			),
		),
		'ctap_save_reading_list' => array(
			'page' => 'cotlas-reading-list',
			'map'  => array(
				'cotlas_reading_list_enabled' => 'checkbox',
				'cotlas_wishlist_enabled'     => 'checkbox',
			),
		),
		'ctap_save_cache' => array(
			'page' => 'cotlas-cache',
			'map'  => array(
				'cotlas_cache_enabled'           => 'checkbox',
				'cotlas_cache_lifetime_images'   => 'absint',
				'cotlas_cache_lifetime_css_js'   => 'absint',
				'cotlas_cache_lifetime_fonts'    => 'absint',
			),
		),
	);

	foreach ( $maps as $nonce_action => $cfg ) {
		if ( wp_verify_nonce( $nonce, $nonce_action ) ) {
			if ( in_array( $nonce_action, array( 'ctap_save_turnstile', 'ctap_save_recaptcha_v3', 'ctap_save_hcaptcha', 'ctap_save_math_captcha' ), true ) ) {
				foreach ( array( 'turnstile', 'recaptcha', 'hcaptcha', 'math' ) as $provider ) {
					if ( cotlas_request_enables_provider( $provider ) ) {
						cotlas_disable_other_captcha_providers( $provider );
						break;
					}
				}
			}
			ctap_save( $cfg['page'], $nonce_action, $cfg['map'] );
			return; // ctap_save() calls exit, but just in case
		}
	}
}

/* ═══════════════════════════════════════════════════════════════════════════
 * 1. MENU REGISTRATION
 * ═══════════════════════════════════════════════════════════════════════════ */

add_action( 'admin_menu', 'cotlas_panel_register_menus', 5 );

function cotlas_panel_register_menus() {
	$svg = 'data:image/svg+xml;base64,' . base64_encode(
		'<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">' .
		'<path fill="black" d="M10 1L1 6.5V13l9 5 9-5V6.5L10 1zm0 2.36L17 7.5l-7 3.86L3 7.5 10 3.36zM3 9.36l7 3.86 7-3.86V12l-7 3.86L3 12V9.36z"/>' .
		'</svg>'
	);

	add_menu_page(
		__( 'Cotlas Admin', 'cotlas-admin' ),
		__( 'Cotlas Admin', 'cotlas-admin' ),
		'manage_options',
		'cotlas-admin-panel',
		'cotlas_panel_page_site_settings',
		$svg,
		58
	);

	$subs = array(
		array( 'cotlas-admin-panel',           __( 'Site Settings', 'cotlas-admin' ),          'cotlas_panel_page_site_settings' ),
		array( 'cotlas-login-system',          __( 'Login System', 'cotlas-admin' ),            'cotlas_panel_page_login'          ),
		array( 'cotlas-category-enhancements', __( 'Category Enhance', 'cotlas-admin' ),   'cotlas_panel_page_categories'     ),
		array( 'cotlas-comment-system',        __( 'Comment System', 'cotlas-admin' ),           'cotlas_panel_page_comments'       ),
		array( 'cotlas-gb-tags',               __( 'GeneratePress', 'cotlas-admin' ),     'cotlas_panel_page_gb_tags'        ),
		array( 'cotlas-security-settings',     __( 'Site Security', 'cotlas-admin' ),        'cotlas_panel_page_security'       ),
		array( 'cotlas-image-optimization',    __( 'Image Optimize', 'cotlas-admin' ),       'cotlas_panel_page_image_opt'      ),
		array( 'cotlas-post-formats',          __( 'Post Formats', 'cotlas-admin' ),             'cotlas_panel_page_post_formats'   ),
		array( 'cotlas-social-media',          __( 'Social Media', 'cotlas-admin' ),             'cotlas_panel_page_social'         ),
		array( 'cotlas-seo-schema-settings',   __( 'SEO & Schema', 'cotlas-admin' ),    array( '\\CotlasAdmin\\SEO\\Settings', 'render_page' ) ),
		array( 'cotlas-tracking-codes',        __( 'Tracking Codes', 'cotlas-admin' ),           'cotlas_panel_page_tracking'       ),
		array( 'cotlas-user-settings',         __( 'User Settings', 'cotlas-admin' ),            'cotlas_panel_page_users'          ),
		array( 'cotlas-reading-list',           __( 'Reading List', 'cotlas-admin' ),             'cotlas_panel_page_reading_list'   ),
		array( 'cotlas-cache',                  __( 'Browser Cache', 'cotlas-admin' ),            'cotlas_panel_page_cache'          ),
	);

	foreach ( $subs as $s ) {
		add_submenu_page( 'cotlas-admin-panel', $s[1], $s[1], 'manage_options', $s[0], $s[2] );
	}
}

/* ═══════════════════════════════════════════════════════════════════════════
 * 2. ASSETS — enqueue CSS + JS only on panel pages
 * ═══════════════════════════════════════════════════════════════════════════ */

add_action( 'admin_enqueue_scripts', 'cotlas_panel_assets' );

function cotlas_panel_assets( $hook ) {
	$hooks = array(
		'toplevel_page_cotlas-admin-panel',
		'cotlas-admin_page_cotlas-login-system',
		'cotlas-admin_page_cotlas-category-enhancements',
		'cotlas-admin_page_cotlas-comment-system',
		'cotlas-admin_page_cotlas-gb-tags',
		'cotlas-admin_page_cotlas-security-settings',
		'cotlas-admin_page_cotlas-image-optimization',
		'cotlas-admin_page_cotlas-post-formats',
		'cotlas-admin_page_cotlas-social-media',
		'cotlas-admin_page_cotlas-seo-schema-settings',
		'cotlas-admin_page_cotlas-tracking-codes',
		'cotlas-admin_page_cotlas-user-settings',
		'cotlas-admin_page_cotlas-reading-list',
		'cotlas-admin_page_cotlas-cache',
		'cotlas-admin_page_cotlas-content-protect',
		'cotlas-admin_page_cotlas-export-import',
		'cotlas-admin_page_cotlas-tools',
	);
	if ( ! in_array( $hook, $hooks, true ) ) {
		return;
	}
	wp_add_inline_style( 'wp-admin', cotlas_panel_css() );
	wp_register_script( 'cotlas-panel', false, array(), false, true );
	wp_enqueue_script( 'cotlas-panel' );
	wp_add_inline_script( 'cotlas-panel', cotlas_panel_js() );
}

/* ═══════════════════════════════════════════════════════════════════════════
 * 3. CSS
 * ═══════════════════════════════════════════════════════════════════════════ */

function cotlas_panel_css() {
	return '
/* ── Cotlas Admin Panel ─────────────────────────────────────────────────── */
.ctap-wrap { max-width: 1200px; margin-top: 16px; }
.ctap-wrap * { box-sizing: border-box; }

/* Header */
.ctap-header {
  background: linear-gradient(135deg, #1a365d 0%, #2271b1 55%, #0ea5e9 100%);
  border-radius: 8px 8px 0 0;
  padding: 18px 28px;
  display: flex; align-items: center; gap: 14px;
}
.ctap-header-icon {
  width: 44px; height: 44px;
  background: rgba(255,255,255,.15);
  border-radius: 10px;
  display: flex; align-items: center; justify-content: center;
  flex-shrink: 0;
}
.ctap-header-icon .dashicons { font-size: 24px; color: white; }
.ctap-header-text h1 { margin: 0; padding: 0; color: white; font-size: 20px; font-weight: 700; line-height: 1.2; }
.ctap-header-text p  { margin: 3px 0 0; color: rgba(255,255,255,.78); font-size: 13px; }

/* Body */
.ctap-body {
  display: flex;
  background: #f6f7f7;
  border: 1px solid #dcdcde;
  border-top: none;
  border-radius: 0 0 8px 8px;
  min-height: 520px;
  overflow: hidden;
}

/* Sidebar nav */
.ctap-nav {
  width: 196px; flex-shrink: 0;
  background: white;
  border-right: 1px solid #dcdcde;
  padding: 10px 0;
}
.ctap-tab-btn {
  display: flex; align-items: center; gap: 8px;
  width: 100%; padding: 10px 16px;
  background: none; border: none;
  border-left: 3px solid transparent;
  cursor: pointer; text-align: left;
  font-size: 13px; color: #50575e;
  text-decoration: none; line-height: 1.4;
  transition: background .12s, color .12s;
}
.ctap-tab-btn:hover { background: #f0f6fc; color: #2271b1; }
.ctap-tab-btn.ctap-active {
  background: #f0f6fc;
  border-left-color: #2271b1;
  color: #2271b1; font-weight: 600;
}
.ctap-tab-btn .dashicons { font-size: 16px; width: 18px; height: 18px; opacity: .7; flex-shrink: 0; }
.ctap-tab-btn.ctap-active .dashicons { opacity: 1; }
.ctap-nav-sep { height: 1px; background: #f0f0f1; margin: 6px 12px; }

/* Content area */
.ctap-content { flex: 1; padding: 24px; overflow-y: auto; min-width: 0; }
.ctap-pane { display: none; }
.ctap-pane.ctap-active { display: block; }

/* Notices */
.ctap-notice {
  display: flex; align-items: center; gap: 8px;
  padding: 10px 16px; border-radius: 5px;
  margin-bottom: 16px; font-size: 13px;
}
.ctap-notice-success { background: #edfaef; border: 1px solid #6ee7b7; color: #065f46; }
.ctap-notice-error   { background: #fef2f2; border: 1px solid #fca5a5; color: #991b1b; }

/* Cards */
.ctap-card {
  background: white; border: 1px solid #dcdcde;
  border-radius: 6px; margin-bottom: 20px; margin-top: 20px;
  overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,.06);
}
.ctap-card-head {
  padding: 13px 20px; border-bottom: 1px solid #045bc5;background-color: #045bc5;
  display: flex; align-items: center; gap: 8px;
}
.ctap-card-head h3 { margin: 0; font-size: 14px; font-weight: 600; color: #ffffff; }
.ctap-card-head .dashicons { font-size: 18px; color: #ffffff; }
.ctap-card-body { padding: 20px; }

/* Module status banner */
.ctap-status-card {
  display: flex; align-items: center;
  justify-content: space-between; flex-wrap: wrap; gap: 12px;
  padding: 14px 20px; border-radius: 6px;
  margin-bottom: 20px; border: 1px solid;
}
.ctap-status-card.ctap-enabled  { background: #f0fdf4; border-color: #86efac; }
.ctap-status-card.ctap-disabled { background: #fef2f2; border-color: #fca5a5; }
.ctap-status-label { display: flex; align-items: center; gap: 8px; font-size: 14px; font-weight: 600; }
.ctap-status-card.ctap-enabled  .ctap-status-label { color: #15803d; }
.ctap-status-card.ctap-disabled .ctap-status-label { color: #b91c1c; }
.ctap-status-label .dashicons { font-size: 20px; }
.ctap-status-desc { font-size: 13px; color: #374151; margin: 4px 0 0; }

/* Toggle switch */
.ctap-toggle-row {
  display: flex; align-items: center;
  justify-content: space-between;
  padding: 12px 0; border-bottom: 1px solid #f0f0f1;
}
.ctap-toggle-row:last-child { border-bottom: none; }
.ctap-toggle-info { flex: 1; padding-right: 20px; }
.ctap-toggle-info strong { display: block; font-size: 13px; color: #1d2327; margin-bottom: 2px; }
.ctap-toggle-info span   { font-size: 12px; color: #646970; }
.ctap-switch { position: relative; display: inline-block; width: 46px; height: 26px; flex-shrink: 0; }
.ctap-switch input { opacity: 0; width: 0; height: 0; }
.ctap-slider {
  position: absolute; inset: 0;
  background: #c3c4c7; border-radius: 13px;
  cursor: pointer; transition: .2s;
}
.ctap-slider::before {
  content: ""; position: absolute;
  width: 20px; height: 20px; left: 3px; top: 3px;
  background: white; border-radius: 50%;
  transition: .2s; box-shadow: 0 1px 3px rgba(0,0,0,.25);
}
.ctap-switch input:checked + .ctap-slider { background: #22b12c; }
.ctap-switch input:checked + .ctap-slider::before { transform: translateX(20px); }
.ctap-switch input:focus-visible + .ctap-slider { box-shadow: 0 0 0 3px rgba(34,113,177,.25); }

/* Form fields */
.ctap-field-row {
  display: grid; grid-template-columns: 200px 1fr;
  gap: 12px; align-items: start;
  padding: 13px 0; border-bottom: 1px solid #f0f0f1;
}
.ctap-field-row:last-child { border-bottom: none; }
.ctap-field-label { font-size: 13px; font-weight: 500; color: #1d2327; padding-top: 8px; }
.ctap-field-input input[type="text"],
.ctap-field-input input[type="url"],
.ctap-field-input input[type="email"],
.ctap-field-input input[type="number"],
.ctap-field-input textarea,
.ctap-field-input select {
  width: 100%; max-width: 460px;
  padding: 8px 12px;
  border: 1px solid #dcdcde; border-radius: 4px;
  font-size: 13px; color: #1d2327;
  background: white; font-family: inherit;
  transition: border-color .15s, box-shadow .15s;
}
.ctap-field-input input:focus,
.ctap-field-input textarea:focus,
.ctap-field-input select:focus {
  outline: none; border-color: #2271b1;
  box-shadow: 0 0 0 3px rgba(34,113,177,.12);
}
.ctap-field-input textarea { resize: vertical; min-height: 80px; }
.ctap-field-desc { margin: 5px 0 0; font-size: 12px; color: #646970; }

/* Save button */
.ctap-save-btn {
  display: inline-flex; align-items: center; gap: 6px;
  padding: 9px 20px; background: #22b12c;
  color: white; border: none; border-radius: 4px;
  font-size: 13px; font-weight: 500; cursor: pointer;
  transition: background .15s; margin-top: 6px;
}
.ctap-save-btn:hover { background: #135e96; }
.ctap-save-btn .dashicons { font-size: 16px; width: 16px; height: 16px; }
.ctap-save-btn:disabled { background: #8c8f94; cursor: default; }

/* Info banner */
.ctap-info {
  display: flex; gap: 10px; align-items: flex-start;
  background: #f0f6fc; border: 1px solid #bfdbfe;
  border-radius: 5px; padding: 12px 16px;
  font-size: 13px; color: #1e40af; margin-bottom: 16px;
}
.ctap-info .dashicons { flex-shrink: 0; font-size: 18px; margin-top: 1px; }

/* Reference tables */
.ctap-ref-wrap { overflow-x: auto; }
.ctap-ref-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.ctap-ref-table th {
  background: #f6f7f7; padding: 9px 14px;
  text-align: left; font-size: 11px; font-weight: 700;
  text-transform: uppercase; letter-spacing: .05em;
  color: #50575e; border-bottom: 1px solid #dcdcde;
}
.ctap-ref-table td { padding: 10px 14px; border-bottom: 1px solid #f0f0f1; vertical-align: top; }
.ctap-ref-table tr:last-child td { border-bottom: none; }
.ctap-ref-table tr:hover td { background: #fafafa; }
code.ctap-code {
  background: #f3f4f6; padding: 2px 7px; border-radius: 3px;
  font-size: 12px; font-family: "SFMono-Regular", Consolas, monospace;
  color: #1d4ed8; white-space: nowrap;
}

/* GB tag cards */
.ctap-tag-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(280px,1fr)); gap: 14px; margin-top: 4px; }
.ctap-tag-card {
  background: white; border: 1px solid #dcdcde; border-radius: 6px;
  padding: 16px; box-shadow: 0 1px 3px rgba(0,0,0,.05);
  transition: box-shadow .15s;
}
.ctap-tag-card:hover { box-shadow: 0 3px 10px rgba(0,0,0,.1); }
.ctap-tag-title { font-size: 13px; font-weight: 700; color: #2271b1; margin: 0 0 5px; }
.ctap-tag-id {
  display: inline-block; background: #eff6ff; color: #2271b1;
  font-size: 11px; font-family: monospace;
  padding: 2px 8px; border-radius: 10px; margin-bottom: 8px;
}
.ctap-tag-card p { margin: 0 0 6px; font-size: 12px; color: #646970; line-height: 1.5; }
.ctap-tag-card ul { margin: 0; padding-left: 16px; }
.ctap-tag-card li { font-size: 12px; color: #646970; margin-bottom: 3px; }

/* Section subheading */
.ctap-section-title {
  font-size: 12px; font-weight: 700; text-transform: uppercase;
  letter-spacing: .06em; color: #50575e;
  margin: 20px 0 10px; padding-bottom: 6px;
  border-bottom: 1px solid #f0f0f1;
}
.ctap-section-title:first-child { margin-top: 0; }

/* Responsive */
@media (max-width: 782px) {
  .ctap-body { flex-direction: column; }
  .ctap-nav {
    width: 100%; border-right: none; border-bottom: 1px solid #dcdcde;
    padding: 6px; display: flex; flex-wrap: wrap; gap: 2px;
  }
  .ctap-tab-btn {
    border-left: none; border-bottom: 3px solid transparent;
    border-radius: 4px 4px 0 0; padding: 8px 12px; font-size: 12px; width: auto;
  }
  .ctap-tab-btn.ctap-active { border-left: none; border-bottom-color: #2271b1; }
  .ctap-field-row { grid-template-columns: 1fr; gap: 4px; }
  .ctap-field-label { padding-top: 0; }
  .ctap-content { padding: 16px; }
}
';
}

/* ═══════════════════════════════════════════════════════════════════════════
 * 4. JS — tab switching, URL hash, form feedback
 * ═══════════════════════════════════════════════════════════════════════════ */

function cotlas_panel_js() {
	return '
document.addEventListener("DOMContentLoaded", function() {
  var btns  = document.querySelectorAll(".ctap-tab-btn");
  var panes = document.querySelectorAll(".ctap-pane");
  if (!btns.length) return;

  function activate(id) {
    btns.forEach(function(b) {
      b.classList.toggle("ctap-active", b.getAttribute("data-tab") === id);
    });
    panes.forEach(function(p) {
      p.classList.toggle("ctap-active", p.id === "ctap-pane-" + id);
    });
    try {
			var url = new URL(window.location.href);
			url.searchParams.set("tab", id);
			url.hash = id;
			history.replaceState(null, "", url.toString());
    } catch(e) {}
  }

	var hash = window.location.hash.replace("#", "");
	var qsTab = "";
	try {
		qsTab = new URL(window.location.href).searchParams.get("tab") || "";
	} catch(e) {}

	var activeBtn = document.querySelector(".ctap-tab-btn.ctap-active");
	var serverTab = activeBtn ? activeBtn.getAttribute("data-tab") : "";
	var first = btns[0].getAttribute("data-tab");
	var initial = first;

	if (hash && document.getElementById("ctap-pane-" + hash)) {
		initial = hash;
	} else if (qsTab && document.getElementById("ctap-pane-" + qsTab)) {
		initial = qsTab;
	} else if (serverTab && document.getElementById("ctap-pane-" + serverTab)) {
		initial = serverTab;
	}

	activate(initial);

  btns.forEach(function(b) {
    b.addEventListener("click", function() { activate(this.getAttribute("data-tab")); });
  });

  document.querySelectorAll("form.ctap-form").forEach(function(f) {
    f.addEventListener("submit", function() {
			var activeBtn = document.querySelector(".ctap-tab-btn.ctap-active");
			var activeTab = activeBtn ? activeBtn.getAttribute("data-tab") : "";
			if (!activeTab) {
				activeTab = window.location.hash.replace("#", "");
			}

			if (activeTab) {
				var refererInput = f.querySelector("input[name=\"_wp_http_referer\"]");
				var refererUrl = new URL(window.location.href);
				refererUrl.searchParams.set("tab", activeTab);
				refererUrl.hash = "";

				if (refererInput) {
					refererInput.value = refererUrl.pathname + refererUrl.search;
				} else {
					refererInput = document.createElement("input");
					refererInput.type = "hidden";
					refererInput.name = "_wp_http_referer";
					refererInput.value = refererUrl.pathname + refererUrl.search;
					f.appendChild(refererInput);
				}
			}

      var btn = f.querySelector(".ctap-save-btn");
      if (btn) { btn.textContent = "Saving\u2026"; btn.disabled = true; }
    });
  });
});
';
}

/* ═══════════════════════════════════════════════════════════════════════════
 * 5. SHARED HELPERS
 * ═══════════════════════════════════════════════════════════════════════════ */

/**
 * Process a POST form save. Returns true if saved, false otherwise.
 * $map: [ 'option_key' => 'sanitize_callback_or_type' ]
 * Special types: 'checkbox', 'textarea' (wp_kses_post), 'url' (esc_url_raw),
 * 'tracking_code' (trusted tracking snippets from site admins).
 */
function ctap_save( $page_slug, $nonce_action, array $map ) {
	if ( empty( $_POST['_ctap_nonce'] ) ) {
		return false;
	}
	if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_ctap_nonce'] ) ), $nonce_action ) ) {
		wp_die( esc_html__( 'Security check failed.', 'cotlas-admin' ) );
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Insufficient permissions.', 'cotlas-admin' ) );
	}
	foreach ( $map as $key => $type ) {
		$raw = isset( $_POST[ $key ] ) ? wp_unslash( $_POST[ $key ] ) : '';
		switch ( $type ) {
			case 'checkbox':
				$val = isset( $_POST[ $key ] ) ? 1 : 0;
				// update_option() skips writing when the new value equals the registered
				// default and no row exists yet in the DB. add_option() ensures the row
				// is created so subsequent saves work correctly.
				if ( ! update_option( $key, $val ) ) {
					add_option( $key, $val );
				}
				break;
			case 'textarea':
				update_option( $key, wp_kses_post( $raw ) );
				break;
			case 'url':
				update_option( $key, esc_url_raw( $raw ) );
				break;
			case 'tracking_code':
				update_option( $key, ctap_sanitize_tracking_code( $raw ) );
				break;
			default:
				if ( is_callable( $type ) ) {
					update_option( $key, call_user_func( $type, $raw ) );
				} else {
					update_option( $key, sanitize_text_field( $raw ) );
				}
		}
	}
	$tab = isset( $_POST['_ctap_tab'] ) ? '#' . sanitize_key( wp_unslash( $_POST['_ctap_tab'] ) ) : '';
	wp_safe_redirect( admin_url( 'admin.php?page=' . $page_slug . '&saved=1' . $tab ) );
	exit;
}

/**
 * Preserve analytics/tracking snippets that intentionally contain script tags.
 *
 * These settings are only saved by manage_options users after a nonce check.
 * WordPress' generic textarea sanitizers strip <script> entirely, so we only
 * do basic input cleanup here and leave the trusted snippet intact.
 */
function ctap_sanitize_tracking_code( $code ) {
	$code = is_string( $code ) ? $code : '';
	$code = wp_check_invalid_utf8( $code );
	$code = str_replace( "\0", '', $code );

	return trim( $code );
}

/**
 * Sanitize a CSS snippet from the share box (or similar) settings field.
 * Strips any HTML/style tags and keeps the raw stylesheet text.
 */
function cotlas_sanitize_css( $css ) {
	$css = is_string( $css ) ? $css : '';
	$css = wp_check_invalid_utf8( $css );
	$css = wp_strip_all_tags( $css );

	return $css;
}

/** Sanitize the account lockout max-attempts setting (1–50, default 5). */
function cotlas_sanitize_lockout_max_attempts( $value ) {
	$value = absint( $value );
	if ( $value < 1 ) {
		return 5;
	}
	return min( $value, 50 );
}

/** Sanitize the account lockout duration in minutes (1–1440, default 15). */
function cotlas_sanitize_lockout_duration_minutes( $value ) {
	$value = absint( $value );
	if ( $value < 1 ) {
		return 15;
	}
	return min( $value, 1440 );
}

/** Sanitize the absolute session lifetime in hours (1–168, default 8). */
function cotlas_sanitize_session_lifetime_hours( $value ) {
	$value = absint( $value );
	if ( $value < 1 ) {
		return 8;
	}
	return min( $value, 168 );
}

/** Sanitize the idle session timeout in minutes (1–1440, default 30). */
function cotlas_sanitize_session_idle_minutes( $value ) {
	$value = absint( $value );
	if ( $value < 1 ) {
		return 30;
	}
	return min( $value, 1440 );
}

/** Open the page wrapper + gradient header. */
function ctap_page_open( $title, $dashicon, $desc ) {
	echo '<div class="wrap ctap-wrap">';
	echo '<div class="ctap-header">';
	echo '<div class="ctap-header-icon"><span class="dashicons ' . esc_attr( $dashicon ) . '"></span></div>';
	echo '<div class="ctap-header-text"><h1>' . esc_html( $title ) . '</h1><p>' . esc_html( $desc ) . '</p></div>';
	echo '</div>';
	if ( ! empty( $_GET['saved'] ) ) {
		echo '<div class="ctap-notice ctap-notice-success"><span class="dashicons dashicons-yes-alt"></span> Settings saved.</div>';
	}
	echo '<div class="ctap-body">';
}

/** Output sidebar tab buttons. Returns the active tab ID. */
function ctap_nav( array $tabs ) {
	$req    = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : '';
	$ids    = array_column( $tabs, 'id' );
	$active = in_array( $req, $ids, true ) ? $req : $ids[0];

	echo '<nav class="ctap-nav">';
	foreach ( $tabs as $t ) {
		$cls = $t['id'] === $active ? ' ctap-active' : '';
		printf(
			'<button type="button" class="ctap-tab-btn%s" data-tab="%s"><span class="dashicons %s"></span>%s</button>',
			esc_attr( $cls ),
			esc_attr( $t['id'] ),
			esc_attr( $t['icon'] ),
			esc_html( $t['label'] )
		);
	}
	echo '</nav><div class="ctap-content">';
	return $active;
}

/** Open a tab pane; $active is from ctap_nav(). */
function ctap_pane_open( $id, $active ) {
	$cls = $id === $active ? ' ctap-active' : '';
	echo '<div class="ctap-pane' . esc_attr( $cls ) . '" id="ctap-pane-' . esc_attr( $id ) . '">';
}

/** Close a tab pane. */
function ctap_pane_close() {
	echo '</div>';
}

/** Close content area + body + wrap. */
function ctap_page_close() {
	echo '</div></div></div>';
}

/** Open a card with heading. */
function ctap_card_open( $title, $dashicon = '' ) {
	echo '<div class="ctap-card"><div class="ctap-card-head">';
	if ( $dashicon ) {
		echo '<span class="dashicons ' . esc_attr( $dashicon ) . '"></span>';
	}
	echo '<h3>' . esc_html( $title ) . '</h3></div><div class="ctap-card-body">';
}

/** Close a card. */
function ctap_card_close() {
	echo '</div></div>';
}

/** Open a form with nonce + hidden tab field. */
function ctap_form_open( $nonce_action, $tab_id = '' ) {
	echo '<form method="post" class="ctap-form">';
	echo '<input type="hidden" name="_ctap_nonce" value="' . esc_attr( wp_create_nonce( $nonce_action ) ) . '">';
	echo '<input type="hidden" name="_ctap_tab" value="' . esc_attr( $tab_id ) . '">';
}

/** Save button + close form. */
function ctap_form_close( $label = 'Save Changes' ) {
	echo '<button type="submit" class="ctap-save-btn"><span class="dashicons dashicons-saved"></span>' . esc_html( $label ) . '</button>';
	echo '</form>';
}

/** Render a field row: label + right-side input area. */
function ctap_field( $label, $input_html, $desc = '' ) {
	echo '<div class="ctap-field-row">';
	echo '<div class="ctap-field-label">' . esc_html( $label ) . '</div>';
	echo '<div class="ctap-field-input">' . $input_html;
	if ( $desc ) {
		echo '<p class="ctap-field-desc">' . wp_kses_post( $desc ) . '</p>';
	}
	echo '</div></div>';
}

/** Return a text/email/number input HTML string. */
function ctap_input( $name, $placeholder = '', $type = 'text', $default = '' ) {
	$value = get_option( $name, $default );
	if ( null === $value || '' === $value ) {
		$value = $default;
	}
	return sprintf(
		'<input type="%s" name="%s" value="%s" placeholder="%s">',
		esc_attr( $type ),
		esc_attr( $name ),
		esc_attr( $value ),
		esc_attr( $placeholder )
	);
}

/** Return a URL input HTML string. */
function ctap_url( $name, $placeholder = '' ) {
	return ctap_input( $name, $placeholder, 'url' );
}

/** Return a textarea HTML string. */
function ctap_textarea( $name, $placeholder = '', $rows = 4 ) {
	return sprintf(
		'<textarea name="%s" placeholder="%s" rows="%d">%s</textarea>',
		esc_attr( $name ),
		esc_attr( $placeholder ),
		intval( $rows ),
		esc_textarea( get_option( $name, '' ) )
	);
}

/** Return a <select> HTML string. $options: [ value => label, ... ] */
function ctap_select( $name, array $options, $default = '' ) {
	$current = get_option( $name, $default );
	$html    = '<select name="' . esc_attr( $name ) . '">';
	foreach ( $options as $value => $label ) {
		$sel = selected( $current, $value, false );
		$html .= '<option value="' . esc_attr( $value ) . '"' . $sel . '>' . esc_html( $label ) . '</option>';
	}
	$html .= '</select>';
	return $html;
}

/** Render a toggle row (checkbox-as-switch). */
function ctap_toggle( $name, $label, $desc = '', $default = 0 ) {
	$checked = get_option( $name, $default ) ? 'checked' : '';
	echo '<div class="ctap-toggle-row">';
	echo '<div class="ctap-toggle-info"><strong>' . esc_html( $label ) . '</strong>';
	if ( $desc ) {
		echo '<span>' . esc_html( $desc ) . '</span>';
	}
	echo '</div>';
	echo '<label class="ctap-switch"><input type="checkbox" name="' . esc_attr( $name ) . '" value="1" ' . $checked . '><span class="ctap-slider"></span></label>';
	echo '</div>';
}

/** Module enable/disable status card (also acts as a toggle in a form). */
function ctap_module_status( $option_key, $feature_label, $desc, $default = 0 ) {
	$on    = (bool) get_option( $option_key, $default );
	$class = $on ? 'ctap-enabled' : 'ctap-disabled';
	$icon  = $on ? 'dashicons-yes-alt' : 'dashicons-dismiss';
	$badge = $on ? 'Active' : 'Inactive';
	echo '<div class="ctap-status-card ' . esc_attr( $class ) . '">';
	echo '<div><div class="ctap-status-label"><span class="dashicons ' . esc_attr( $icon ) . '"></span>' . esc_html( $badge ) . '</div>';
	echo '<p class="ctap-status-desc">' . esc_html( $desc ) . '</p></div>';
	$checked = $on ? 'checked' : '';
	echo '<label class="ctap-switch" title="Toggle ' . esc_attr( $feature_label ) . '"><input type="checkbox" name="' . esc_attr( $option_key ) . '" value="1" ' . $checked . '><span class="ctap-slider"></span></label>';
	echo '</div>';
}

/** Info banner. */
function ctap_info( $html ) {
	echo '<div class="ctap-info"><span class="dashicons dashicons-info-outline"></span><div>' . wp_kses_post( $html ) . '</div></div>';
}

/** Section sub-heading. */
function ctap_section( $label ) {
	echo '<p class="ctap-section-title">' . esc_html( $label ) . '</p>';
}

/**
 * Render a shortcode reference table.
 * $rows: array of [ tag_slug, description, attributes_html (optional) ]
 */
function ctap_ref_table( array $rows, $show_attrs = true ) {
	echo '<div class="ctap-ref-wrap"><table class="ctap-ref-table"><thead><tr>';
	echo '<th style="width:220px">Shortcode</th><th>Description</th>';
	if ( $show_attrs ) echo '<th>Key Attributes</th>';
	echo '</tr></thead><tbody>';
	foreach ( $rows as $r ) {
		echo '<tr>';
		echo '<td><code class="ctap-code">[' . esc_html( $r[0] ) . ']</code></td>';
		echo '<td>' . esc_html( $r[1] ) . '</td>';
		if ( $show_attrs ) {
			echo '<td>' . ( isset( $r[2] ) ? wp_kses_post( $r[2] ) : '<em style="color:#999">none</em>' ) . '</td>';
		}
		echo '</tr>';
	}
	echo '</tbody></table></div>';
}


/* ═══════════════════════════════════════════════════════════════════════════
 * 6. PAGE: SITE SETTINGS
 * ═══════════════════════════════════════════════════════════════════════════ */

function cotlas_panel_page_site_settings() {
	ctap_page_open( 'Site Settings', 'dashicons-admin-settings', 'Company information used across shortcodes and GenerateBlocks dynamic tags.' );
	$tabs = array(
		array( 'id' => 'info',  'label' => 'Company Info', 'icon' => 'dashicons-building' ),
		array( 'id' => 'codes', 'label' => 'Shortcodes',   'icon' => 'dashicons-shortcode' ),
	);
	$active = ctap_nav( $tabs );

	ctap_pane_open( 'info', $active );
	ctap_form_open( 'ctap_save_site', 'info' );
	ctap_card_open( 'Company Information', 'dashicons-building' );
	ctap_field( 'Company Name',    ctap_input( 'cotlas_company_name' ) );
	ctap_field( 'Tagline',         ctap_input( 'cotlas_company_tagline' ) );
	ctap_field( 'Address',         ctap_textarea( 'cotlas_company_address', '', 3 ) );
	ctap_field( 'Head Office',     ctap_textarea( 'cotlas_company_headoffice', '', 3 ) );
	ctap_field( 'Head Office Phone', ctap_input( 'cotlas_company_headoffice_phone' ) );
	ctap_field( 'Head Office Email', ctap_input( 'cotlas_company_headoffice_email', '', 'email' ) );
	ctap_field( 'Phone',           ctap_input( 'cotlas_company_phone' ) );
	ctap_field( 'Email',           ctap_input( 'cotlas_company_email', '', 'email' ) );
	ctap_field( 'Short Intro',     ctap_textarea( 'cotlas_company_short_intro', '', 3 ), 'HTML allowed (links, strong, em).' );
	ctap_field( 'WhatsApp Number', ctap_input( 'cotlas_company_whatsapp' ), 'International format without + or spaces, e.g. <code>15551234567</code>.' );
	ctap_card_close();

	ctap_card_open( 'Editorial &amp; Compliance', 'dashicons-email-alt' );
	ctap_field( 'Editorial Email',            ctap_input( 'cotlas_company_editorial_email', '', 'email' ), 'Used for news tips and editorial enquiries.' );
	ctap_field( 'Grievance Officer Name',     ctap_input( 'cotlas_company_grievance_officer' ) );
	ctap_field( 'Grievance Officer Email',    ctap_input( 'cotlas_company_grievance_email', '', 'email' ) );
	ctap_field( 'Self-Regulatory Body Name',  ctap_input( 'cotlas_company_regulatory_body' ) );
	ctap_field( 'Self-Regulatory Body Website', ctap_url( 'cotlas_company_regulatory_url' ) );
	ctap_card_close();

	ctap_card_open( 'Advertising', 'dashicons-megaphone' );
	ctap_field( 'Advertising Contact Phone',  ctap_input( 'cotlas_company_ad_phone' ) );
	ctap_field( 'Advertising Contact Email',  ctap_input( 'cotlas_company_ad_email', '', 'email' ) );
	ctap_card_close();

	ctap_form_close();
	ctap_pane_close();

	ctap_pane_open( 'codes', $active );
	ctap_card_open( 'Available Shortcodes', 'dashicons-shortcode' );
	ctap_info( 'These shortcodes output the values saved above. No attributes — they simply return the saved value. Also available as <strong>GenerateBlocks Dynamic Tags</strong> (company_info tag).' );
	ctap_ref_table( array(
		array( 'company_name',        'Company / site name' ),
		array( 'company_tagline',     'Company tagline or slogan' ),
		array( 'company_address',     'Address (line breaks preserved)' ),
		array( 'company_headoffice',  'Head office address (line breaks preserved)' ),
		array( 'company_headoffice_phone', 'Head office phone' ),
		array( 'company_headoffice_email', 'Head office email' ),
		array( 'company_phone',       'Phone number' ),
		array( 'company_email',       'Email address' ),
		array( 'company_short_intro', 'Short intro paragraph — HTML output' ),
		array( 'company_whatsapp',    'WhatsApp number' ),
		array( 'company_editorial_email',   'Editorial email address' ),
		array( 'company_grievance_officer', 'Grievance officer name' ),
		array( 'company_grievance_email',   'Grievance officer email' ),
		array( 'company_regulatory_body',   'Self-regulatory body name' ),
		array( 'company_regulatory_url',    'Self-regulatory body website URL' ),
		array( 'company_ad_phone',          'Advertising contact phone' ),
		array( 'company_ad_email',          'Advertising contact email' ),
	), false );
	ctap_card_close();
	ctap_pane_close();

	ctap_page_close();
}

/* ═══════════════════════════════════════════════════════════════════════════
 * 7. PAGE: LOGIN SYSTEM
 * ═══════════════════════════════════════════════════════════════════════════ */

function cotlas_panel_page_login() {
	ctap_page_open( 'Login System', 'dashicons-lock', 'Frontend login, register and forgot-password system using shortcodes.' );
	$tabs = array(
		array( 'id' => 'settings', 'label' => 'Settings',  'icon' => 'dashicons-admin-generic' ),
		array( 'id' => 'codes',    'label' => 'Shortcodes', 'icon' => 'dashicons-shortcode' ),
	);
	$active = ctap_nav( $tabs );

	ctap_pane_open( 'settings', $active );
	ctap_form_open( 'ctap_save_login_settings', 'settings' );
	ctap_card_open( 'General Settings', 'dashicons-admin-generic' );
	ctap_module_status( 'cotlas_auth_enabled', 'Login System', 'When enabled, unauthenticated visits to /wp-admin/ and wp-login.php redirect to the custom login page.' );
	ctap_section( 'Page Slugs' );
	ctap_field( 'Login Page Slug',           ctap_input( 'cotlas_auth_login_slug', 'login' ), 'Create a WordPress page with this slug and add <code>[cotlas_login]</code>.' );
	ctap_field( 'Register Page Slug',        ctap_input( 'cotlas_auth_register_slug', 'register' ), 'Create a WordPress page with this slug and add <code>[cotlas_register]</code>.' );
	ctap_field( 'Forgot Password Page Slug', ctap_input( 'cotlas_auth_forgot_slug', 'reset-password' ), 'Create a WordPress page with this slug and add <code>[cotlas_forgot_password]</code>.' );
	ctap_section( 'Redirects After Login' );
	ctap_field( 'Privileged Roles (Admin/Editor/Author)', ctap_input( 'cotlas_auth_redirect_privileged', '/wp-admin/' ), 'Relative path or full URL, e.g. <code>/wp-admin/</code> or <code>https://example.com/dashboard/</code>.' );
	ctap_field( 'Default Roles (Subscriber etc.)',        ctap_input( 'cotlas_auth_redirect_default',    '/' ),          'Relative path or full URL, e.g. <code>/</code> or <code>/my-account/</code>.' );
	ctap_section( 'Redirect After Registration' );
	ctap_field( 'Redirect URL', ctap_input( 'cotlas_auth_redirect_register', '/' ), 'Relative path or full URL, e.g. <code>/welcome/</code> or <code>https://example.com/login/</code>. Empty means no redirect.' );
	ctap_section( 'Rate Limiting' );
	ctap_field( 'Max Login Attempts', ctap_input( 'cotlas_auth_rate_limit', '5', 'number', '5' ), 'Failed login attempts allowed per IP/account within 10 minutes on the custom login form. Successful logins reset the counter. When <strong>Account Lockout</strong> is enabled, its attempt limit and duration are used for login instead. Default: 5.' );
	ctap_card_close();

	ctap_card_open( 'Create Auth Pages', 'dashicons-admin-page' );
	ctap_info( 'Automatically create the three authentication pages with the correct shortcodes and the <strong>Authentication Page</strong> template. Empty option fields below are auto-filled with their defaults. If a page with the configured slug already exists, it will be skipped (but its template will be set to Authentication Page). <strong>Save your slug settings above first</strong> before creating pages.' );

	// Show page status.
	$login_slug    = get_option( 'cotlas_auth_login_slug', 'login' );
	$register_slug = get_option( 'cotlas_auth_register_slug', 'register' );
	$forgot_slug   = get_option( 'cotlas_auth_forgot_slug', 'reset-password' );
	$pages_status  = array(
		array( 'Login',           $login_slug,    '[cotlas_login]' ),
		array( 'Register',        $register_slug, '[cotlas_register]' ),
		array( 'Reset Password',  $forgot_slug,   '[cotlas_forgot_password]' ),
	);

	echo '<table style="width:100%;border-collapse:collapse;font-size:13px;margin-bottom:16px;">';
	echo '<thead><tr>';
	echo '<th style="text-align:left;padding:8px 12px;background:#f6f7f7;border-bottom:1px solid #dcdcde;color:#50575e;font-size:11px;text-transform:uppercase;">Page</th>';
	echo '<th style="text-align:left;padding:8px 12px;background:#f6f7f7;border-bottom:1px solid #dcdcde;color:#50575e;font-size:11px;text-transform:uppercase;">Slug</th>';
	echo '<th style="text-align:left;padding:8px 12px;background:#f6f7f7;border-bottom:1px solid #dcdcde;color:#50575e;font-size:11px;text-transform:uppercase;">Shortcode</th>';
	echo '<th style="text-align:left;padding:8px 12px;background:#f6f7f7;border-bottom:1px solid #dcdcde;color:#50575e;font-size:11px;text-transform:uppercase;">Status</th>';
	echo '</tr></thead><tbody>';

	foreach ( $pages_status as $i => $ps ) {
		$bg     = $i % 2 ? '#fafafa' : '#fff';
		$exists = get_page_by_path( $ps[1] );
		if ( $exists ) {
			$status_html = '<span style="color:#166534;font-weight:600;">&#10003; Exists</span> <a href="' . get_edit_post_link( $exists->ID ) . '" style="font-size:11px;">Edit</a>';
		} else {
			$status_html = '<span style="color:#991b1b;">&#10007; Not created</span>';
		}
		echo '<tr style="background:' . esc_attr( $bg ) . '">';
		echo '<td style="padding:8px 12px;border-bottom:1px solid #f0f0f1;font-weight:600;">' . esc_html( $ps[0] ) . '</td>';
		echo '<td style="padding:8px 12px;border-bottom:1px solid #f0f0f1;"><code>' . esc_html( $ps[1] ) . '</code></td>';
		echo '<td style="padding:8px 12px;border-bottom:1px solid #f0f0f1;"><code>' . esc_html( $ps[2] ) . '</code></td>';
		echo '<td style="padding:8px 12px;border-bottom:1px solid #f0f0f1;">' . $status_html . '</td>'; // phpcs:ignore WordPress.Security.EscapeOutput
		echo '</tr>';
	}
	echo '</tbody></table>';

	// Show creation results from redirect.
	if ( ! empty( $_GET['pages_created'] ) ) {
		$raw_results = urldecode( sanitize_text_field( wp_unslash( $_GET['pages_created'] ) ) );
		$parts       = explode( '|', $raw_results );
		echo '<div class="ctap-notice ctap-notice-success" style="margin-bottom:16px;">';
		echo '<span class="dashicons dashicons-yes-alt"></span><div>';
		foreach ( $parts as $part ) {
			$p = explode( ':', $part );
			if ( count( $p ) < 3 ) {
				continue;
			}
			$title  = esc_html( $p[0] );
			$status = $p[1];
			$id     = absint( $p[2] );
			if ( 'created' === $status ) {
				echo '<div>&#10003; <strong>' . $title . '</strong> page created. <a href="' . get_edit_post_link( $id ) . '">Edit</a> | <a href="' . get_permalink( $id ) . '">View</a></div>';
			} elseif ( 'exists' === $status ) {
				echo '<div>&#8212; <strong>' . $title . '</strong> page already exists (ID: ' . $id . ').</div>';
			} else {
				echo '<div>&#10007; <strong>' . $title . '</strong> — error creating page.</div>';
			}
		}
		echo '</div></div>';
	}

	echo '<button type="submit" name="cotlas_create_auth_pages" value="1" class="button button-primary" style="display:inline-flex;align-items:center;gap:6px;">';
	echo '<span class="dashicons dashicons-admin-page" style="line-height:20px;"></span> Create All Pages';
	echo '</button>';

	ctap_card_close();
	ctap_form_close();
	ctap_pane_close();

	ctap_pane_open( 'codes', $active );
	ctap_card_open( 'Login System Shortcodes', 'dashicons-shortcode' );
	ctap_ref_table( array(
		array( 'cotlas_login',           'Frontend login form',
			'<code>redirect="/dashboard/"</code> — post-login URL<br><code>class="my-class"</code> — extra CSS class' ),
		array( 'cotlas_register',        'Frontend registration form',
			'<code>redirect="/dashboard/"</code> — post-register URL<br><code>class="my-class"</code> — extra CSS class' ),
		array( 'cotlas_forgot_password', 'Forgot / reset password form',
			'<code>class="my-class"</code> — extra CSS class' ),
		array( 'cotlas_auth_panel',      'Combined login + register + forgot — for modal popups. Links switch panels in-place, no page redirect.',
			'<code>panel="login"</code> — open on login (default)<br><code>panel="register"</code> — open on register<br><code>panel="forgot"</code> — open on forgot password<br><code>redirect="/dashboard/"</code> — post-login URL<br><code>class="my-class"</code> — extra CSS class' ),
		array( 'cotlas_logout_link',     'Logout link — only shown when logged in',
			'<em style="color:#999">none</em>' ),
		array( 'cotlas_login_link',      'Login link — only shown when logged out',
			'<em style="color:#999">none</em>' ),
	) );
	ctap_card_close();
	ctap_pane_close();

	ctap_page_close();
}

/* ═══════════════════════════════════════════════════════════════════════════
 * 8. PAGE: CATEGORY ENHANCEMENTS
 * ═══════════════════════════════════════════════════════════════════════════ */

function cotlas_panel_page_categories() {
	ctap_page_open( 'Category Enhancements', 'dashicons-category', 'Focused/Highlighted category flags, featured image upload, and shortcodes.' );
	$tabs = array(
		array( 'id' => 'settings', 'label' => 'Settings',  'icon' => 'dashicons-admin-generic' ),
		array( 'id' => 'codes',    'label' => 'Shortcodes', 'icon' => 'dashicons-shortcode' ),
	);
	$active = ctap_nav( $tabs );

	ctap_pane_open( 'settings', $active );
	ctap_form_open( 'ctap_save_categories', 'settings' );
	ctap_card_open( 'Category Features', 'dashicons-category' );
	ctap_module_status( 'cotlas_category_features_enabled', 'Category Enhancements', 'Adds Focused/Highlighted toggles to category terms, category featured image upload, and the [focused_categories] scrollable bar.' );
	ctap_card_close();
	ctap_card_open( 'How It Works', 'dashicons-info-outline' );
	ctap_info( 'Go to <strong>Posts → Categories</strong>, edit any category, and you will find:<ul style="margin:.5em 0 0 1.4em"><li><strong>Focused</strong> — marks the category for inclusion in the <code>[focused_categories]</code> scrollable bar.</li><li><strong>Highlighted</strong> — pins that category as the first coloured pill in the bar.</li><li><strong>Category Image</strong> — upload a featured image used by the <code>term_image</code> GB dynamic tag.</li></ul>' );
	ctap_card_close();
	ctap_form_close();
	ctap_pane_close();

	ctap_pane_open( 'codes', $active );
	ctap_card_open( 'Shortcodes', 'dashicons-shortcode' );
	ctap_ref_table( array(
		array( 'focused_categories', 'Horizontal scrollable pill bar of Focused categories. Highlighted category appears first with a coloured pill.',
			'<code>label="Breaking"</code> — pill text prefix<br><code>highlight="news"</code> — category slug to pin first<br><code>orderby="name"</code> <code>orderby="count"</code> <code>orderby="id"</code><br><code>order="ASC"</code> <code>order="DESC"</code><br><code>class="my-class"</code>' ),
	) );
	ctap_card_close();
	ctap_pane_close();

	ctap_page_close();
}

/* ═══════════════════════════════════════════════════════════════════════════
 * 9. PAGE: COMMENT SYSTEM
 * ═══════════════════════════════════════════════════════════════════════════ */

function cotlas_panel_page_comments() {
	ctap_page_open( 'Comment System', 'dashicons-admin-comments', 'Styled threaded comments with inline editing and AJAX reply.' );
	$tabs = array(
		array( 'id' => 'settings', 'label' => 'Settings',  'icon' => 'dashicons-admin-generic' ),
		array( 'id' => 'codes',    'label' => 'Shortcodes', 'icon' => 'dashicons-shortcode' ),
	);
	$active = ctap_nav( $tabs );

	ctap_pane_open( 'settings', $active );
	ctap_form_open( 'ctap_save_comments', 'settings' );
	ctap_card_open( 'Comment System', 'dashicons-admin-comments' );
	ctap_module_status( 'cotlas_comment_system_enabled', 'Comment System', 'Master switch for the whole comment system: shortcode, AJAX handler and auto-injection. Provides a Facebook-style threaded comment section, inline edit, coloured initials avatars, and AJAX replies.' );
	ctap_card_close();
	ctap_card_open( 'Placement', 'dashicons-admin-generate' );
	ctap_toggle(
		'cotlas_comment_auto_inject',
		'Auto-inject comments',
		'Replaces GeneratePress\'s native comments with the Cotlas comment section on single posts and pages. Leave this off when you place [cotlas_comments] manually (for example in Elementor or another page builder) — the theme\'s native comments are left untouched in that case.'
	);
	ctap_info( 'Auto-injection only runs while the master <strong>Comment System</strong> switch above is enabled.' );
	ctap_card_close();
	ctap_card_open( 'Features', 'dashicons-info-outline' );
	ctap_info( '<ul style="margin:.5em 0 0 1.4em"><li>Threaded replies up to any depth</li><li>Coloured-initials avatar (Gravatar fallback)</li><li>Inline comment editing for post author and commenter (via cookie)</li><li>Reply form cloned inline — no page reload</li><li>Spam protection: guests must pass honeypot / Turnstile if enabled in Security Settings</li></ul>' );
	ctap_card_close();
	ctap_form_close();
	ctap_pane_close();

	ctap_pane_open( 'codes', $active );
	ctap_card_open( 'Shortcodes', 'dashicons-shortcode' );
	ctap_ref_table( array(
		array( 'cotlas_comments', 'Styled threaded comments section. Use when Auto-inject comments is off (e.g. Elementor or another page builder).',
			'<code>post_id="123"</code> — specific post ID (defaults to current post)<br><code>title="Comments"</code> — heading above the list' ),
	) );
	ctap_card_close();
	ctap_pane_close();

	ctap_page_close();
}

/* ═══════════════════════════════════════════════════════════════════════════
 * 10. PAGE: GENERATEBLOCKS TAGS
 * ═══════════════════════════════════════════════════════════════════════════ */

function cotlas_panel_page_gb_tags() {
	ctap_page_open( 'GeneratePress', 'dashicons-block-default', 'Dynamic tags, page hero, cricket, theme injections and ad injection for GeneratePress sites.' );

	if ( ! cotlas_generatepress_module_enabled() ) {
		echo '<div class="ctap-notice ctap-notice-error"><span class="dashicons dashicons-warning"></span> ' . esc_html__( 'The GeneratePress module is switched off. Dynamic tags, page hero, cricket, theme injections and ad injections are inactive until you switch it back on in the Settings tab.', 'cotlas-admin' ) . '</div>';
	}

	$tabs = array(
		array( 'id' => 'tags',       'label' => 'Dynamic Tags', 'icon' => 'dashicons-tag' ),
		array( 'id' => 'page-hero',  'label' => 'Page Hero',    'icon' => 'dashicons-format-image' ),
		array( 'id' => 'cricket',    'label' => 'Cricket',      'icon' => 'dashicons-calendar-alt' ),
		array( 'id' => 'query',      'label' => 'Query Params',  'icon' => 'dashicons-database-view' ),
		array( 'id' => 'shortcodes', 'label' => 'Shortcodes',    'icon' => 'dashicons-shortcode' ),
		array( 'id' => 'theme-injections', 'label' => 'Theme Injections', 'icon' => 'dashicons-layout' ),
		array( 'id' => 'ad-injection', 'label' => 'Ad Injection', 'icon' => 'dashicons-megaphone' ),
		array( 'id' => 'settings',   'label' => 'Settings',      'icon' => 'dashicons-admin-generic' ),
	);
	$active = ctap_nav( $tabs );

	ctap_pane_open( 'tags', $active );
	ctap_card_open( 'Registered Dynamic Tags', 'dashicons-tag' );
	ctap_info( 'These tags appear in the <strong>Dynamic Content</strong> and <strong>Dynamic Link</strong> dropdowns inside GenerateBlocks. No manual key entry needed.' );
	$tag_cards = array(
		array( 'Current Date/Time',   'current_datetime', 'option', 'Live current date/time. Updates to the visitor\'s local clock; server-rendered fallback for no-JS.', array( 'format: date | time | both', 'date_format: full | long | medium | short', 'time_format: 12 | 24' ) ),
		array( 'Human Date',          'human_date',       'post',   'Relative date ("3 hours ago"). Falls back to formatted date after 24 h.',             array( 'type: published (default) | modified', 'source: current or specific post' ) ),
		array( 'Page Hero',           'hero_section',     'post',   'Per-page Hero title, description, and image fields for posts/pages/CPTs.',            array( 'field: title | description | image_url', 'Enable from the Page Hero tab first' ) ),
		array( 'Post Views',          'post_views',       'post',   'Raw view count for a post. Requires Post Views Counter plugin.',                       array( 'source: current post or pick a specific one' ) ),
		array( 'Primary Category',    'primary_category', 'post',   'Yoast SEO primary category name. Falls back to first category.',                       array( 'Dynamic Link → Term links to category archive' ) ),
		array( 'Term Display',        'term_display',     'term',   'Any field from a category: name, desc, image URL, count, or archive URL.',             array( 'key: term_title | term_desc | term_image | term_count | term_url', 'id: explicit term ID (auto-resolved when omitted)', 'tax: taxonomy slug (default: category)' ) ),
		array( 'Term Image',          'term_image',       'term',   'Featured image of a category (set via Categories screen).',                            array( 'key: url (default) | id | alt', 'size: any registered image size (default: full)', 'id: explicit term ID' ) ),
		array( 'Company Info',        'company_info',     'option', 'Any company detail saved in Site Settings.',                                           array( 'Options: name, tagline, address, headoffice, headoffice_phone, headoffice_email, phone, email, whatsapp, short_intro, editorial_email, grievance_officer, grievance_email, regulatory_body, regulatory_url, ad_phone, ad_email' ) ),
		array( 'Company Social URL',  'company_social',   'option', 'A social media URL from Site Settings. Use as Dynamic Link on button/image.',          array( 'Options: facebook, twitter, youtube, instagram, linkedin, threads' ) ),
		array( 'Bookmark Button',     'bookmark_button',  'post',   'Renders the reading-list bookmark toggle button for the current loop post.',          array( 'size — button size in px (default: 34)', 'class — extra CSS class' ) ),
		array( 'Wishlist Button',     'wishlist_button',  'post',   'Renders the wishlist heart toggle button with optional wish count.',                  array( 'size — button size in px (default: 34)', 'show_count — true or false', 'class — extra CSS class' ) ),
		array( 'Edit Post Link',      'edit_post_link',   'post',   'Frontend edit page URL for the current post.',                                        array( 'page — edit page slug (default: edit-post)', 'param — query string key (default: post)' ) ),
		array( 'Delete Post Link',    'delete_post_link', 'post',   'Secure frontend delete URL that moves the current post to trash.',                    array( 'Only outputs for the post author or users who can edit others posts', 'redirect — page slug after delete (default: my-posts)' ) ),
		array( 'Featured Post Query', 'featuredPosts',    'query',  'Filter GenerateBlocks Query Loop by Featured Post flag (_is_featured meta).',          array( 'only — show only featured', 'exclude — hide featured' ) ),
		array( 'Popular Posts Query', 'popularPosts',     'query',  'Sort a GB Query Loop by view count (most viewed first). Requires Post Views Counter.', array( '1 — enable sorting by views' ) ),
		array( 'Reading List Query', 'readingListPosts',  'query',  'Filter a GB Query Loop to show only the current visitor\'s bookmarked posts.',        array( 'Yes — enable the filter', 'Guests: cookie · Logged-in: user_meta' ) ),
		array( 'Wishlist Query',      'wishlistPosts',    'query',  'Filter a GB Query Loop to show only the current visitor\'s wishlisted posts.',         array( 'Yes — enable the filter', 'Guests: cookie · Logged-in: user_meta' ) ),
		array( 'My Posts Query',      'myPosts',          'query',  'Filter a GB Query Loop to show only posts authored by the logged-in user.',           array( 'Yes — enable the filter', 'Logged-out visitors see no results' ) ),
	);
	echo '<div class="ctap-tag-grid">';
	foreach ( $tag_cards as $card ) {
		echo '<div class="ctap-tag-card">';
		echo '<p class="ctap-tag-title">' . esc_html( $card[0] ) . '</p>';
		echo '<span class="ctap-tag-id">{{' . esc_html( $card[1] ) . '}}</span> ';
		echo '<span style="font-size:11px;background:#f3f4f6;padding:2px 7px;border-radius:10px;color:#50575e;">' . esc_html( $card[2] ) . '</span>';
		echo '<p>' . esc_html( $card[3] ) . '</p>';
		echo '<ul>';
		foreach ( $card[4] as $opt ) {
			echo '<li>' . esc_html( $opt ) . '</li>';
		}
		echo '</ul></div>';
	}
	echo '</div>';
	ctap_card_close();
	ctap_pane_close();

	ctap_pane_open( 'page-hero', $active );
	ctap_form_open( 'ctap_save_gbtags_hero', 'page-hero' );
	ctap_card_open( 'Page Hero Section', 'dashicons-format-image' );
	ctap_module_status( 'cotlas_gb_page_hero_enabled', 'Enable Page Hero', 'Adds a Hero Section meta box on public post types and registers the {{hero_section}} dynamic tag for GenerateBlocks.' );
	ctap_info( 'When enabled, you will get Hero fields on post/page edit screens: <strong>Hero Title</strong>, <strong>Hero Description</strong>, and <strong>Hero Image</strong>.' );
	ctap_section( 'Dynamic Tag Usage' );
	ctap_ref_table( array(
		array( '{{hero_section field:title}}', 'Outputs Hero Title from the current post/page.', '<code>field:title</code>' ),
		array( '{{hero_section field:description}}', 'Outputs Hero Description from the current post/page.', '<code>field:description</code>' ),
		array( '{{hero_section field:image_url}}', 'Outputs full Hero Image URL from the current post/page.', '<code>field:image_url</code>' ),
	) );
	ctap_card_close();
	ctap_form_close();
	ctap_pane_close();

	/* ── Cricket tab ────────────────────────────────────────────────────── */
	ctap_pane_open( 'cricket', $active );
	ctap_form_open( 'ctap_save_gbtags_cricket', 'cricket' );
	ctap_card_open( 'Cricket Widget', 'dashicons-calendar-alt' );
	ctap_module_status( 'cotlas_cricket_enabled', 'Enable Cricket Widget', 'Registers the <code>[cricket_widget]</code> and <code>[cricket_points_table]</code> shortcodes for displaying live cricket match data and series points tables using the CricAPI service.' );
	$cric_key = get_option( 'cotlas_cricapi_key', '' );
	ctap_field( 'CricAPI Key', '<input type="text" name="cotlas_cricapi_key" value="' . esc_attr( $cric_key ) . '" class="regular-text" placeholder="your-cricapi-key">', 'Primary API key from <a href="https://www.cricapi.com/" target="_blank" rel="noopener">cricapi.com</a> (100 calls/day on free plan).' );
	$extra_keys = get_option( 'cotlas_cricapi_keys_extra', '' );
	ctap_field( 'Additional API Keys', '<textarea name="cotlas_cricapi_keys_extra" rows="3" class="large-text" placeholder="One key per line...">' . esc_textarea( $extra_keys ) . '</textarea>', 'One key per line. The plugin rotates through all keys automatically to stay within the daily API limit.' );

	ctap_section( 'Match Filter' );
	$filter_countries = get_option( 'cotlas_cricket_filter_countries', 'India' );
	ctap_field( 'Filter Countries', '<input type="text" name="cotlas_cricket_filter_countries" value="' . esc_attr( $filter_countries ) . '" class="regular-text" placeholder="e.g. India, Australia, England">', 'Comma-separated country names. The <code>[cricket_widget]</code> only shows matches related to these countries. Set to <code>all</code> to show all matches. Default: <code>India</code>.' );

	ctap_section( 'Points Table Series' );
	$series_ids = get_option( 'cotlas_cricket_series_ids', '' );
	ctap_field( 'Series IDs', '<textarea name="cotlas_cricket_series_ids" rows="3" class="large-text" placeholder="series_id | Title (one per line)...">' . esc_textarea( $series_ids ) . '</textarea>', 'One series per line. Format: <code>series_id</code> or <code>series_id | Title</code>. Example: <code>99bdc653-7f47-4466-8d5e-5d43686c3c5a | Vijay Hazare Trophy 2026</code>. Multiple series rotate every 2 hours. Leave empty to auto-detect. Points data is fetched immediately when you save. The <code>title</code> shortcode attribute overrides this. Find series IDs at <a href="https://www.cricapi.com/" target="_blank" rel="noopener">cricapi.com</a> dashboard.' );

	// TODO: Uncomment below when CricAPI provides points table series IDs via API.
	// Currently the /v1/series endpoint doesn't include tournament series (TNPL, Ranji, etc.)
	// that have points data. Uncomment when CricAPI adds this capability.
	/*
	$series_list = array();
	if ( function_exists( 'cotlas_cricket_fetch_series_list' ) ) {
		if ( isset( $_GET['cricket_refresh_series'] ) && current_user_can( 'manage_options' ) ) {
			check_admin_referer( 'cotlas_cricket_refresh_series' );
			$series_list = cotlas_cricket_fetch_series_list( true );
		} else {
			$series_list = cotlas_cricket_fetch_series_list();
		}
	}
	if ( ! empty( $series_list ) ) {
		$refresh_url = wp_nonce_url( add_query_arg( 'cricket_refresh_series', '1' ), 'cotlas_cricket_refresh_series' );
		echo '<p style="margin:8px 0;"><a href="' . esc_url( $refresh_url ) . '" class="button button-secondary" style="font-size:12px;">🔄 Refresh Series List Now</a></p>';
		$today = gmdate( 'Y-m-d' );
		$admin_ids = array_filter( array_map( 'trim', explode( "\n", $series_ids ) ) );
		echo '<div class="ctap-series-wrap">';
		echo '<input type="text" class="ctap-series-search" placeholder="Search series..." style="width:100%;padding:6px 10px;border:1px solid #d1d5db;border-radius:4px;font-size:12px;margin-bottom:8px;">';
		echo '<div style="max-height:350px;overflow-y:auto;border:1px solid #e5e7eb;border-radius:6px;">';
		echo '<table class="ctap-series-table" style="width:100%;border-collapse:collapse;font-size:12px;">';
		echo '<thead><tr style="background:#f9fafb;position:sticky;top:0;z-index:1;">';
		echo '<th style="padding:6px 8px;text-align:left;border-bottom:1px solid #e5e7eb;">Series Name</th>';
		echo '<th style="padding:6px 8px;text-align:left;border-bottom:1px solid #e5e7eb;">ID</th>';
		echo '<th style="padding:6px 8px;text-align:center;border-bottom:1px solid #e5e7eb;">Dates</th>';
		echo '<th style="padding:6px 8px;text-align:center;border-bottom:1px solid #e5e7eb;">Status</th>';
		echo '</tr></thead><tbody>';
		foreach ( $series_list as $s ) {
			if ( empty( $s['id'] ) ) { continue; }
			$selected = in_array( $s['id'], $admin_ids, true );
			$expired  = $s['endDate'] && $s['endDate'] < $today;
			$started  = $s['startDate'] && $s['startDate'] <= $today;
			if ( $selected ) { $status = '<span style="color:#16a34a;font-weight:600;">Selected</span>'; }
			elseif ( $expired ) { $status = '<span style="color:#dc2626;">Ended</span>'; }
			elseif ( $started ) { $status = '<span style="color:#2563eb;">Running</span>'; }
			else { $status = '<span style="color:#9ca3af;">Upcoming</span>'; }
			$dates = $s['startDate'] ? $s['startDate'] . ( $s['endDate'] ? ' — ' . $s['endDate'] : '' ) : '';
			$types = array();
			if ( $s['odi'] ) { $types[] = 'ODI'; }
			if ( $s['t20'] ) { $types[] = 'T20'; }
			if ( $s['test'] ) { $types[] = 'Test'; }
			$type_str = $types ? ' <span style="color:#9ca3af;">(' . implode( ', ', $types ) . ')</span>' : '';
			echo '<tr style="' . ( $expired ? 'opacity:0.5' : '' ) . '">';
			echo '<td style="padding:4px 8px;border-bottom:1px solid #f3f4f6;">' . esc_html( $s['name'] ) . $type_str . '</td>';
			echo '<td style="padding:4px 8px;border-bottom:1px solid #f3f4f6;font-family:monospace;font-size:11px;">' . esc_html( $s['id'] ) . '</td>';
			echo '<td style="padding:4px 8px;border-bottom:1px solid #f3f4f6;text-align:center;font-size:11px;color:#9ca3af;">' . esc_html( $dates ) . '</td>';
			echo '<td style="padding:4px 8px;border-bottom:1px solid #f3f4f6;text-align:center;">' . $status . '</td>';
			echo '</tr>';
		}
		echo '</tbody></table></div></div>';
		echo '<script>document.querySelector(".ctap-series-search").addEventListener("input",function(){var q=this.value.toLowerCase();this.parentNode.querySelectorAll(".ctap-series-table tbody tr").forEach(function(r){r.style.display=r.textContent.toLowerCase().indexOf(q)!==-1?"":"none"});});</script>';
		echo '<p style="font-size:11px;color:#9ca3af;">Search to filter. Copy a Series ID into the field above.</p>';
	}
	*/

	ctap_section( 'Cache & API' );
	echo '<div style="margin:8px 0;padding:10px;background:#f9fafb;border-radius:6px;font-size:12px;line-height:1.6;">';
	echo '<strong>Caching Strategy:</strong><br>';
	echo '• <strong>Live matches:</strong> Data refreshed every <strong>1 hour</strong> (auto-detected)<br>';
	echo '• <strong>Upcoming/Previous:</strong> Data cached for <strong>24 hours</strong> (refreshed at midnight)<br>';
	echo '• <strong>Points table:</strong> Cached for <strong>4 hours</strong> per series<br>';
	echo '• <strong>Series list:</strong> Cached for <strong>24 hours</strong>, auto-cleaned at midnight<br>';
	echo '• <strong>Countries:</strong> Cached for <strong>30 days</strong><br>';
	echo '• All cached data is stored in the database (not transients) for persistence.';
	echo '</div>';

	ctap_section( 'Shortcode Usage' );
	ctap_ref_table( array(
		array( '[cricket_widget]', 'Tabbed cricket match widget with LIVE, PREVIOUS, and UPCOMING tabs.',
			'<code>title="क्रिकेट"</code> — widget heading<br><code>filter="india"</code> — filter by country (default) or <code>filter="all"</code><br><code>limit="5"</code> — max matches per tab<br><code>link="/schedule"</code> — button URL<br><code>link_label="Full Schedule"</code> — button text' ),
		array( '[cricket_points_table]', 'Series points table. Uses admin-configured series or auto-detects current series.',
			'<code>series_id="..."</code> — override admin series (auto-detected if omitted)<br><code>title="Points Table"</code> — heading (auto-set to series name if omitted)<br><code>limit="10"</code> — max rows<br><code>link="/points"</code> — arrow link URL' ),
	) );
	ctap_card_close();
	ctap_form_close();
	ctap_pane_close();

	ctap_pane_open( 'query', $active );
	ctap_card_open( 'GB Query Loop Parameters', 'dashicons-database-view' );
	ctap_info( 'Add these in the <strong>Query Parameters</strong> panel of a GenerateBlocks Query Loop block in the editor.' );
	ctap_ref_table( array(
		array( 'featuredPosts',    'Filter by Featured Post flag (_is_featured meta).', '<code>only</code> — show only featured<br><code>exclude</code> — hide featured posts' ),
		array( 'popularPosts',    'Sort by view count descending (Post Views Counter required).', '<code>1</code> — enable sorting' ),
		array( 'readingListPosts','Show only the current visitor\'s bookmarked posts. Requires Reading List module.', '<code>Yes</code> — enable the filter' ),
		array( 'wishlistPosts',   'Show only the current visitor\'s wishlisted posts. Requires Wishlist module.', '<code>Yes</code> — enable the filter' ),
		array( 'myPosts',         'Show only published posts authored by the currently logged-in user.', '<code>Yes</code> — enable the filter<br>Logged-out visitors receive no results' ),
	) );
	ctap_card_close();
	ctap_pane_close();

	ctap_pane_open( 'shortcodes', $active );
	ctap_card_open( 'All Plugin Shortcodes', 'dashicons-shortcode' );
	ctap_ref_table( array(
		array( 'gp_nav',                 'Renders the GeneratePress navigation menu.',
			'<em style="color:#999">none</em>' ),
		array( 'first_category',         'First category of the current post as a linked badge with icon.',
			'<em style="color:#999">none</em>' ),
		array( 'yoast_primary_category', 'Yoast primary category (falls back to first category).',
			'<code>show_link="1"</code> — wrap in anchor<br><code>class="my-class"</code><br><code>text_class="my-class"</code><br><code>fallback="Uncategorised"</code> — text when no category' ),
		array( 'human_date',             'Relative date string ("3 hours ago").',
			'<code>type="published"</code> <code>type="modified"</code><br><code>id="123"</code> — specific post ID (defaults to current)' ),
		array( 'post_marquee',           'CSS-animated scrolling headline ticker.',
			'<code>count="10"</code> — number of posts<br><code>category="slug"</code> — filter by category<br><code>speed="40"</code> — scroll speed (px/s)' ),
		array( 'trending_categories',    'Most popular categories by post count. Cached 1 h.',
			'<code>count="5"</code> — number to show<br><code>label="Trending"</code> — heading text' ),
		array( 'most_read',              'Most-viewed posts (Post Views Counter required). Cached 1 h.',
			'<code>count="5"</code> — number of posts' ),
		array( 'category_info',          'Output a category field (name/description/link).',
			'<code>id="5"</code> — term ID<br><code>slug="news"</code> — term slug<br><code>field="name"</code> <code>field="description"</code> <code>field="link"</code><br><code>link="1"</code> — wrap in anchor' ),
		array( 'cotlas_search',          'Accessible styled search form.',
			'<code>placeholder="Search…"</code><br><code>button_label="Go"</code><br><code>post_types="post,page"</code> — comma-separated post types' ),
		array( 'local_datetime',         "Current date/time. Renders server-side, then updates to the visitor's local time via JS.",
			'<code>class="my-class"</code> — extra CSS class<br><code>date_format="long"</code> — full | long | medium | short<br><code>time_format="12"</code> — 12 or 24' ),
		array( 'audio_player',           'HTML5 audio player for Audio-format posts.',
			'<code>style="modern"</code> <code>style="minimal"</code> <code>style="dark"</code><br><code>width="100%"</code> <code>height="54px"</code><br><code>autoplay="0"</code> or <code>autoplay="1"</code><br><code>loop="0"</code> or <code>loop="1"</code>' ),
		array( 'cotlas_bookmark',        'Reading list bookmark toggle button (Reading List module).',
			'<code>size="34"</code> — button size px<br><code>class="my-class"</code> — extra CSS class' ),
		array( 'cotlas_wishlist',        'Wishlist heart toggle button with optional wish count (Wishlist module).',
			'<code>size="34"</code> — button size px<br><code>show_count="false"</code> — hide the count<br><code>class="my-class"</code> — extra CSS class' ),
		array( 'cotlas_wishlist_count',  'Standalone wish count for the current post (Wishlist module).',
			'<em style="color:#999">none</em>' ),
		array( 'cricket_widget',         'Tabbed cricket match widget with LIVE, PREVIOUS, and UPCOMING tabs (Cricket module).',
			'<code>title="क्रिकेट"</code> — heading<br><code>filter="india"</code> <code>filter="all"</code><br><code>limit="5"</code> — matches per tab<br><code>link="/schedule"</code> — button URL<br><code>link_label="Full Schedule"</code> — button text' ),
		array( 'cricket_points_table',   'Series points table — uses admin-configured series or auto-detects (Cricket module).',
			'<code>series_id="..."</code> — override admin setting<br><code>title="..."</code> — heading (auto-set to series name)<br><code>limit="10"</code> — max rows<br><code>link="/points"</code> — arrow link' ),
		array( 'ipl_points_table',       'Alias for [cricket_points_table] (backward compatibility).',
			'<em style="color:#999">same as cricket_points_table</em>' ),
	) );
	ctap_card_close();
	ctap_pane_close();

	ctap_pane_open( 'theme-injections', $active );
	ctap_form_open( 'ctap_save_theme_injections', 'theme-injections' );
	ctap_card_open( 'Related Posts', 'dashicons-admin-links' );
	ctap_info( 'Injects a related-posts block on single posts, after the main content. Posts are pulled from the same categories as the current post, newest first, using the theme&rsquo;s own markup (no GenerateBlocks or Latest Posts block needed).' );
	ctap_toggle( 'cotlas_related_posts_inject', 'Enable Related Posts Injection', 'Outputs the <code>.cws-related-posts</code> block on single posts. Uses your existing theme CSS.', 0 );
	ctap_field(
		'Heading Label',
		'<input type="text" name="cotlas_related_posts_label" value="' . esc_attr( get_option( 'cotlas_related_posts_label', '' ) ) . '" placeholder="Related News" style="width:100%">',
		'Text shown above the related posts. Leave empty to use <code>Related News</code>.'
	);
	ctap_field(
		'Number of Posts',
		'<input type="number" min="1" max="12" step="1" name="cotlas_related_posts_count" value="' . esc_attr( get_option( 'cotlas_related_posts_count', 3 ) ) . '">',
		'How many related posts to show. Minimum 1, maximum 12.'
	);
	ctap_card_close();
	ctap_card_open( 'Styling', 'dashicons-editor-custom' );
	ctap_info( 'Output classes match the existing theme styles: <code>.cws-related-posts</code>, <code>.cws-posts</code>, <code>.cws-posts-list</code>, <code>.wp-block-latest-posts__featured-image</code>, <code>.wp-block-latest-posts__post-title</code>, <code>.wp-block-latest-posts__post-date</code>. Thumbnails use the <code>small-card</code> image size.' );
	ctap_card_close();
	ctap_form_close();
	ctap_pane_close();

	ctap_pane_open( 'ad-injection', $active );
	ctap_form_open( 'ctap_save_ad_injections', 'ad-injection' );
	ctap_card_open( 'Ad Injection Locations', 'dashicons-megaphone' );
	ctap_info( '<strong>These ad injections work with the GeneratePress theme only.</strong> Each location is rendered by a GeneratePress hook, so nothing is output when another theme is active. Paste any ads shortcode into a field and it is rendered in the matching position. Leave a field empty to inject nothing. Example: <code>[cotlas_ad zone="inside-header"]</code>' );
	ctap_field(
		'Header Ads',
		'<input type="text" name="cotlas_ads_header" value="' . esc_attr( get_option( 'cotlas_ads_header', '' ) ) . '" placeholder="[cotlas_ad zone=&quot;inside-header&quot;]" style="width:100%">',
		'Rendered just after the site logo in the header, inside <code>.header-right</code> (same position as the former GeneratePress Element).'
	);
	ctap_card_close();

	ctap_card_open( 'Archive Pages', 'dashicons-admin-post' );
	ctap_field(
		'Above Archive',
		'<input type="text" name="cotlas_ads_above_archive" value="' . esc_attr( get_option( 'cotlas_ads_above_archive', '' ) ) . '" placeholder="[cotlas_ad zone=&quot;above-archive&quot;]" style="width:100%">',
		'Rendered above the main content on archive pages (blog, category, tag, author and date archives). Same position as Element #840.'
	);
	ctap_field(
		'Below Archive',
		'<input type="text" name="cotlas_ads_below_archive" value="' . esc_attr( get_option( 'cotlas_ads_below_archive', '' ) ) . '" placeholder="[cotlas_ad zone=&quot;below-archive&quot;]" style="width:100%">',
		'Rendered below the main content on archive pages. Same position as Element #842.'
	);
	ctap_card_close();

	ctap_card_open( 'Single Posts', 'dashicons-admin-post' );
	ctap_field(
		'Above Post',
		'<input type="text" name="cotlas_ads_above_post" value="' . esc_attr( get_option( 'cotlas_ads_above_post', '' ) ) . '" placeholder="[cotlas_ad zone=&quot;above-post&quot;]" style="width:100%">',
		'Rendered above the main content on single posts. Same position as Element #831.'
	);
	ctap_field(
		'Above Content',
		'<input type="text" name="cotlas_ads_above_content" value="' . esc_attr( get_option( 'cotlas_ads_above_content', '' ) ) . '" placeholder="[cotlas_ad zone=&quot;above-content&quot;]" style="width:100%">',
		'Rendered inside the article, just before the <code>.entry-content</code> div — directly below the featured image (<code>.page-header-image-single</code>) when one is set.'
	);
	ctap_field(
		'Below Content',
		'<input type="text" name="cotlas_ads_below_content" value="' . esc_attr( get_option( 'cotlas_ads_below_content', '' ) ) . '" placeholder="[cotlas_ad zone=&quot;below-content&quot;]" style="width:100%">',
		'Rendered just after the <code>.entry-content</code> div and before the footer <code>.entry-meta</code>.'
	);
	ctap_field(
		'Above Related News',
		'<input type="text" name="cotlas_ads_above_related" value="' . esc_attr( get_option( 'cotlas_ads_above_related', '' ) ) . '" placeholder="[cotlas_ad zone=&quot;above-related&quot;]" style="width:100%">',
		'Rendered just before the <code>.cws-related-posts</code> block on single posts.'
	);
	ctap_field(
		'Below Related Post',
		'<input type="text" name="cotlas_ads_below_post" value="' . esc_attr( get_option( 'cotlas_ads_below_post', '' ) ) . '" placeholder="[cotlas_ad zone=&quot;below-related-post&quot;]" style="width:100%">',
		'Rendered below the related-posts block on single posts. Same position as Element #833.'
	);
	ctap_card_close();

	ctap_card_open( 'Inside Content', 'dashicons-editor-paragraph' );
	ctap_info( 'Injects an ad inside the single-post content, after the selected non-empty paragraph. Each slot is independent: paste a shortcode and set the paragraph number. Leave the shortcode empty to disable that slot. Empty, whitespace-only and <code>&amp;nbsp;</code>-only paragraphs are not counted.' );
	for ( $inside = 1; $inside <= 4; $inside++ ) {
		$inside_shortcode = get_option( 'cotlas_ads_inside_content_' . $inside, '' );
		$inside_paragraph = get_option( 'cotlas_ads_inside_paragraph_' . $inside, '' );
		ctap_field(
			'Inside Content ' . $inside,
			'<div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center">'
				. '<input type="text" name="cotlas_ads_inside_content_' . $inside . '" value="' . esc_attr( $inside_shortcode ) . '" placeholder="[cotlas_ad zone=&quot;inside-content-' . $inside . '&quot;]" style="flex:1;min-width:260px">'
				. '<label style="white-space:nowrap;font-size:12px">After paragraph '
				. '<input type="number" min="1" max="100" step="1" name="cotlas_ads_inside_paragraph_' . $inside . '" value="' . esc_attr( $inside_paragraph ) . '" placeholder="2" style="width:80px">'
				. '</label>'
				. '</div>',
			''
		);
	}
	ctap_card_close();
	ctap_form_close();
	ctap_pane_close();

	ctap_pane_open( 'settings', $active );
	ctap_form_open( 'ctap_save_gbtags', 'settings' );
	ctap_card_open( 'Module Settings', 'dashicons-admin-generic' );
	ctap_module_status( 'cotlas_generatepress_enabled', 'GeneratePress Module', 'Master switch for this entire page. When off, dynamic tags, page hero, cricket, theme injections and ad injections stop running — useful on sites that do not need them.', 1 );
	ctap_section( 'Dynamic Tags' );
	ctap_module_status( 'cotlas_gb_tags_enabled', 'GenerateBlocks Tags', 'When disabled, no custom dynamic tags will be registered with GenerateBlocks. All tags will disappear from the GB dropdowns. This only applies while the GeneratePress Module master switch above is on.' );
	ctap_card_close();
	ctap_form_close();
	ctap_pane_close();

	ctap_page_close();
}

/* ═══════════════════════════════════════════════════════════════════════════
 * 11. PAGE: SECURITY SETTINGS
 * ═══════════════════════════════════════════════════════════════════════════ */

function cotlas_panel_page_security() {
	ctap_page_open( 'Site Security', 'dashicons-shield', 'CAPTCHA, honeypot, and security hardening controls.' );
	$tabs = array(
		array( 'id' => 'turnstile',         'label' => 'Turnstile',          'icon' => 'dashicons-shield-alt' ),
		array( 'id' => 'recaptcha',         'label' => 'reCAPTCHA v3',       'icon' => 'dashicons-search' ),
		array( 'id' => 'hcaptcha',          'label' => 'hCaptcha',           'icon' => 'dashicons-yes-alt' ),
		array( 'id' => 'math',              'label' => 'Math CAPTCHA',       'icon' => 'dashicons-editor-help' ),
		array( 'id' => 'honeypot',          'label' => 'Honeypot',           'icon' => 'dashicons-hidden' ),
		array( 'id' => 'login-protection',  'label' => 'Login Protection',   'icon' => 'dashicons-lock' ),
		array( 'id' => 'form-hardening',    'label' => 'Form Hardening',     'icon' => 'dashicons-forms' ),
		array( 'id' => 'data-access',       'label' => 'Data & Access',      'icon' => 'dashicons-database' ),
		array( 'id' => 'network',           'label' => 'Network',            'icon' => 'dashicons-networking' ),
	);
	$active = ctap_nav( $tabs );

	ctap_pane_open( 'turnstile', $active );
	ctap_form_open( 'ctap_save_turnstile', 'turnstile' );
	ctap_card_open( 'Cloudflare Turnstile', 'dashicons-shield-alt' );
	ctap_info( 'Get your keys from <a href="https://dash.cloudflare.com/" target="_blank" rel="noopener">Cloudflare Dashboard &rarr; Turnstile</a>. Choose <strong>Managed</strong> or <strong>Non-Interactive</strong> mode for the best user experience.' );
	ctap_section( 'API Keys' );
	ctap_field( 'Site Key',   ctap_input( 'turnstile_site_key',   'Paste your Turnstile site key' ) );
	ctap_field( 'Secret Key', ctap_input( 'turnstile_secret_key', 'Paste your Turnstile secret key' ) );
	ctap_section( 'Enable on Forms' );
	ctap_toggle( 'turnstile_enable_login',    'WP Default Login Form',        'Adds Turnstile to the standard wp-login.php login form.' );
	ctap_toggle( 'turnstile_enable_register', 'WP Default Registration Form', 'Adds Turnstile to the standard wp-login.php registration form.' );
	ctap_toggle( 'turnstile_enable_comments', 'WP Default & Cotlas Comment Forms', 'Adds Turnstile to native WordPress comments and the [cotlas_comments] form (guest users only).' );
	ctap_section( 'Cotlas Forms' );
	ctap_toggle( 'cotlas_auth_turnstile_login',    'Cotlas Login Form',    'Adds Turnstile to the [cotlas_login] and login panel forms.', 0 );
	ctap_toggle( 'cotlas_auth_turnstile_register', 'Cotlas Register Form', 'Adds Turnstile to the [cotlas_register] and register panel forms.', 0 );
	ctap_card_close();
	ctap_form_close();
	ctap_pane_close();

	ctap_pane_open( 'recaptcha', $active );
	ctap_form_open( 'ctap_save_recaptcha_v3', 'recaptcha' );
	ctap_card_open( 'Google reCAPTCHA v3', 'dashicons-search' );
	ctap_info( 'Get your keys from <a href="https://www.google.com/recaptcha/admin/create" target="_blank" rel="noopener">Google reCAPTCHA Admin Console</a>. Use reCAPTCHA v3 keys. Enabling reCAPTCHA v3 disables Turnstile and Math CAPTCHA form toggles.' );
	ctap_section( 'API Keys' );
	ctap_field( 'Site Key',   ctap_input( 'recaptcha_v3_site_key',   'Paste your reCAPTCHA v3 site key' ) );
	ctap_field( 'Secret Key', ctap_input( 'recaptcha_v3_secret_key', 'Paste your reCAPTCHA v3 secret key' ) );
	ctap_field( 'Score Threshold', ctap_input( 'recaptcha_v3_score_threshold', '0.5' ), 'Recommended: <code>0.5</code>. Higher values are stricter.' );
	ctap_section( 'WordPress Default Forms' );
	ctap_toggle( 'recaptcha_v3_enable_login',    'WP Default Login Form',        'Adds reCAPTCHA v3 to the standard wp-login.php login form.', 0 );
	ctap_toggle( 'recaptcha_v3_enable_register', 'WP Default Registration Form', 'Adds reCAPTCHA v3 to the standard wp-login.php registration form.', 0 );
	ctap_toggle( 'recaptcha_v3_enable_comments', 'WP Default & Cotlas Comment Forms', 'Adds reCAPTCHA v3 to native WordPress comments and the [cotlas_comments] form (guest users only).', 0 );
	ctap_section( 'Cotlas Forms' );
	ctap_toggle( 'cotlas_auth_recaptcha_login',    'Cotlas Login Form',    'Adds reCAPTCHA v3 to the [cotlas_login] and login panel forms.', 0 );
	ctap_toggle( 'cotlas_auth_recaptcha_register', 'Cotlas Register Form', 'Adds reCAPTCHA v3 to the [cotlas_register] and register panel forms.', 0 );
	ctap_card_close();
	ctap_form_close();
	ctap_pane_close();

	ctap_pane_open( 'hcaptcha', $active );
	ctap_form_open( 'ctap_save_hcaptcha', 'hcaptcha' );
	ctap_card_open( 'hCaptcha', 'dashicons-yes-alt' );
	ctap_info( 'Get your keys from <a href="https://dashboard.hcaptcha.com/signup" target="_blank" rel="noopener">hCaptcha Dashboard</a>. hCaptcha is a privacy-focused CAPTCHA alternative that works similarly to reCAPTCHA. Enabling hCaptcha disables Turnstile, reCAPTCHA, and Math CAPTCHA form toggles.' );
	ctap_section( 'API Keys' );
	ctap_field( 'Site Key',   ctap_input( 'hcaptcha_site_key',   'Paste your hCaptcha site key' ) );
	ctap_field( 'Secret Key', ctap_input( 'hcaptcha_secret_key', 'Paste your hCaptcha secret key' ) );
	ctap_section( 'WordPress Default Forms' );
	ctap_toggle( 'hcaptcha_enable_login',    'WP Default Login Form',        'Adds hCaptcha to the standard wp-login.php login form.', 0 );
	ctap_toggle( 'hcaptcha_enable_register', 'WP Default Registration Form', 'Adds hCaptcha to the standard wp-login.php registration form.', 0 );
	ctap_toggle( 'hcaptcha_enable_comments', 'WP Default & Cotlas Comment Forms', 'Adds hCaptcha to native WordPress comments and the [cotlas_comments] form (guest users only).', 0 );
	ctap_section( 'Cotlas Forms' );
	ctap_toggle( 'cotlas_auth_hcaptcha_login',    'Cotlas Login Form',    'Adds hCaptcha to the [cotlas_login] and login panel forms.', 0 );
	ctap_toggle( 'cotlas_auth_hcaptcha_register', 'Cotlas Register Form', 'Adds hCaptcha to the [cotlas_register] and register panel forms.', 0 );
	ctap_card_close();
	ctap_form_close();
	ctap_pane_close();

	ctap_pane_open( 'math', $active );
	ctap_form_open( 'ctap_save_math_captcha', 'math' );
	ctap_card_open( 'Math CAPTCHA', 'dashicons-editor-help' );
	ctap_info( 'Adds a math question to selected forms. Choose a difficulty level to control the complexity of the problems. Enabling Math CAPTCHA disables Turnstile, reCAPTCHA, and hCaptcha form toggles.' );
	ctap_section( 'Difficulty' );
	ctap_field( 'Difficulty Level', ctap_select( 'math_captcha_difficulty', array(
		'easy'      => 'Easy — Addition only (e.g. 7 + 5 = ?)',
		'moderate'  => 'Moderate — Addition & subtraction with larger numbers (e.g. 23 - 11 = ?)',
		'advanced'  => 'Advanced — Addition, subtraction & multiplication (e.g. 8 × 6 = ?)',
	), 'easy' ), 'Controls the type and range of math problems shown across all forms.' );
	ctap_section( 'WordPress Default Forms' );
	ctap_toggle( 'math_captcha_enable_login',    'WP Default Login Form',        'Adds a math question to the standard wp-login.php login form.', 0 );
	ctap_toggle( 'math_captcha_enable_register', 'WP Default Registration Form', 'Adds a math question to the standard wp-login.php registration form.', 0 );
	ctap_toggle( 'math_captcha_enable_comments', 'WP Default & Cotlas Comment Forms', 'Adds a math question to native WordPress comments and the [cotlas_comments] form (guest users only).', 0 );
	ctap_section( 'Cotlas Forms' );
	ctap_toggle( 'cotlas_auth_math_captcha_login',    'Cotlas Login Form',    'Adds a math question to the [cotlas_login] and login panel forms.', 0 );
	ctap_toggle( 'cotlas_auth_math_captcha_register', 'Cotlas Register Form', 'Adds a math question to the [cotlas_register] and register panel forms.', 0 );
	ctap_card_close();
	ctap_form_close();
	ctap_pane_close();

	ctap_pane_open( 'honeypot', $active );
	ctap_form_open( 'ctap_save_honeypot', 'honeypot' );
	ctap_card_open( 'Honeypot Protection', 'dashicons-hidden' );
	ctap_info( 'Honeypots add an invisible field that bots fill in but humans never see. Submission is silently rejected if the field is filled. Zero UX impact.' );
	ctap_section( 'WordPress Default Forms' );
	ctap_toggle( 'cotlas_honeypot_wp_login',    'WP Login Form',    'Adds a hidden field to wp-login.php.', 0 );
	ctap_toggle( 'cotlas_honeypot_wp_register', 'WP Register Form', 'Adds a hidden field to the default WP registration form.', 0 );
	ctap_section( 'Custom Auth Forms' );
	ctap_toggle( 'cotlas_auth_honeypot', 'Custom Login & Register Forms', 'Honeypot on the [cotlas_login] and [cotlas_register] shortcode forms.', 0 );
	ctap_section( 'Houzez Theme Forms' );
	ctap_toggle( 'cotlas_honeypot_houzez', 'Houzez Front-End Forms', 'Honeypot on the Houzez theme front-end login and registration forms.', 0 );
	ctap_section( 'Comment Form' );
	ctap_toggle( 'cotlas_honeypot_cotlas_comments', 'Cotlas Comment Form', 'Honeypot on the [cotlas_comments] comment submission form (guest users only).', 0 );
	ctap_card_close();
	ctap_form_close();
	ctap_pane_close();

	/* ── Login Protection tab ─────────────────────────────────────────── */
	ctap_pane_open( 'login-protection', $active );
	ctap_form_open( 'ctap_save_sec_login_protection', 'login-protection' );
	ctap_card_open( 'Login Protection', 'dashicons-lock' );
	ctap_info( 'Harden the WordPress login flow against brute-force, enumeration, session hijacking and other common attack vectors.' );
	ctap_toggle( 'cotlas_sec_account_lockout', 'Account Lockout', 'Locks an account after consecutive failed login attempts for the configured duration. Uses transients — works without custom database tables. CAPTCHA verification failures never count as failed attempts.', 0 );
	ctap_field( 'Max Failed Attempts', ctap_input( 'cotlas_sec_lockout_max_attempts', '5', 'number', '5' ), 'Number of consecutive failed login attempts before the account is locked. Default: 5.' );
	ctap_field( 'Lockout Duration (minutes)', ctap_input( 'cotlas_sec_lockout_duration_minutes', '15', 'number', '15' ), 'How long the account remains locked after reaching the failed-attempt limit. Default: 15 minutes.' );
	ctap_toggle( 'cotlas_sec_lockout_lock_ip', 'Also Lock Client IP', 'When enabled, the client IP address is locked as well. Leave this off on sites behind a shared proxy or NAT, otherwise one failed attempt can lock out other users on the same IP.', 0 );
	ctap_toggle( 'cotlas_sec_user_enumeration', 'User Enumeration Prevention', 'Replaces username/password login errors with a generic "Invalid login credentials" to prevent username disclosure. Lockout and CAPTCHA messages are preserved.', 0 );
	ctap_toggle( 'cotlas_sec_login_redirect', 'Login Redirect Hardening', 'Validates and sanitises the redirect_to parameter on wp-login.php to prevent open-redirect attacks. Only same-origin destinations are allowed.', 0 );
	ctap_toggle( 'cotlas_sec_rightclick_guard', 'Right-Click Guard on Login', 'Disables the browser context menu (right-click) on wp-login.php and on frontend pages containing Cotlas login/register forms.', 0 );
	ctap_toggle( 'cotlas_sec_single_session', 'Single Session per User', 'Automatically destroys all other active sessions when a user logs in. Each user can only have one active session at a time.', 0 );
	ctap_toggle( 'cotlas_sec_session_timeout', 'Session Timeout', 'Enforces an absolute session lifetime and an idle timeout. Background requests (Heartbeat, AJAX) do not extend idle time.', 0 );
	ctap_field( 'Session Lifetime (hours)', ctap_input( 'cotlas_sec_session_lifetime_hours', '8', 'number', '8' ), 'Maximum total session length regardless of activity. Default: 8 hours.' );
	ctap_field( 'Idle Timeout (minutes)', ctap_input( 'cotlas_sec_session_idle_minutes', '30', 'number', '30' ), 'Logs the user out after this many minutes without interaction. Default: 30 minutes.' );
	ctap_card_close();
	ctap_form_close();
	ctap_pane_close();

	/* ── Form Hardening tab ───────────────────────────────────────────── */
	ctap_pane_open( 'form-hardening', $active );
	ctap_form_open( 'ctap_save_sec_form_hardening', 'form-hardening' );
	ctap_card_open( 'Form Hardening', 'dashicons-forms' );
	ctap_info( 'Reduce form-level attack surface by disabling autocomplete on sensitive forms and enforcing strong password policy server-side.' );
	ctap_toggle( 'cotlas_sec_autocomplete', 'Disable Autocomplete on Auth Forms', 'Sets autocomplete="off" on login, register, password-reset, comment, Cotlas auth, and popular form-builder forms. Applies to frontend and wp-login.php.', 0 );
	ctap_toggle( 'cotlas_sec_password_policy', 'Password Policy Enforcement', 'Enforces minimum 12 characters with uppercase, lowercase, number, and special character. Requires current-password re-authentication for profile password changes.', 0 );
	ctap_card_close();
	ctap_form_close();
	ctap_pane_close();

	/* ── Data & Access tab ────────────────────────────────────────────── */
	ctap_pane_open( 'data-access', $active );
	ctap_form_open( 'ctap_save_sec_data_access', 'data-access' );
	ctap_card_open( 'Data & Access Control', 'dashicons-database' );
	ctap_info( 'Control what information WordPress exposes publicly through REST API, RSS feeds, and script version strings.' );
	ctap_toggle( 'cotlas_sec_rest_user_block', 'Block REST User Endpoint', 'Returns a 403 for unauthenticated requests to /wp/v2/users, preventing public enumeration of usernames, roles, and profile data.', 0 );
	ctap_toggle( 'cotlas_sec_disable_feeds', 'Disable RSS/Atom Feeds', 'Terminates all feed endpoints (RSS2, Atom, RDF, comment feeds). When enabled without a secret slug, returns 410 Gone. With a secret slug, normal /feed URLs redirect to the parent page while the secret URL serves the actual feed.', 0 );
	$secret_val = get_option( 'cotlas_sec_disable_feeds_secret', '' );
	ctap_field( 'Secret Feed Slug', '<input type="text" name="cotlas_sec_disable_feeds_secret" value="' . esc_attr( $secret_val ) . '" class="regular-text" placeholder="e.g. dailyhunt-feed">', 'Optional. Only works when <strong>Disable RSS/Atom Feeds</strong> is enabled above. If set, normal <code>/feed</code> URLs redirect to the parent page, but <code>/' . ( $secret_val ? esc_html( $secret_val ) : 'your-secret' ) . '/</code> serves the actual RSS feed. Give this secret URL to trusted services like news aggregators. Works for category/tag feeds too (e.g. <code>/category/politics/' . ( $secret_val ? esc_html( $secret_val ) : 'your-secret' ) . '/</code>). Leave empty to completely disable all feeds.' );
	ctap_toggle( 'cotlas_sec_feed_images', 'Featured Images in Feed', 'Appends the post featured image as a <code>&lt;media:content&gt;</code> element to each RSS/Atom feed item. Helps news aggregators and feed readers display thumbnails with your articles.', 0 );
	ctap_toggle( 'cotlas_sec_jquery_hardening', 'jQuery Hardening', 'Removes jQuery Migrate dependency and strips version query strings from jQuery-family handles to reduce front-end version fingerprinting.', 0 );
	ctap_card_close();
	ctap_form_close();
	ctap_pane_close();

	/* ── Network tab ──────────────────────────────────────────────────── */
	ctap_pane_open( 'network', $active );
	ctap_form_open( 'ctap_save_sec_network', 'network' );
	ctap_card_open( 'Network Hardening', 'dashicons-networking' );
	ctap_info( 'Control CORS policy for the REST API and protect email addresses from harvesters on the public site.' );
	ctap_section( 'CORS Allowlist' );
	ctap_toggle( 'cotlas_sec_cors_hardening', 'Strict CORS for REST API', 'Replaces WordPress default CORS origin reflection with a strict allowlist. Only origins listed below will receive CORS headers.', 0 );
	ctap_field( 'Allowed Origins', ctap_textarea( 'cotlas_sec_cors_origins', "https://www.example.com\nhttps://app.example.com", 4 ), 'One origin per line (e.g. <code>https://www.example.com</code>). Only these origins will receive Access-Control-Allow-Origin headers.' );
	ctap_section( 'Email Protection' );
	ctap_toggle( 'cotlas_sec_email_obfuscation', 'Email Obfuscation', 'Scans the rendered HTML output and encodes any plain email addresses as hex entities to prevent harvesting. Also strips accidental mailto: links.', 0 );
	ctap_card_close();
	ctap_form_close();
	ctap_pane_close();

	ctap_page_close();
}

function cotlas_panel_page_image_opt() {
	ctap_page_open( 'Image Optimization', 'dashicons-format-image', 'Custom image sizes, srcset pruning, aspect-ratio helpers, LCP preloads, and WebP/AVIF format conversion.' );
	$tabs = array(
		array( 'id' => 'settings',   'label' => 'Settings',          'icon' => 'dashicons-admin-generic' ),
		array( 'id' => 'regenerate', 'label' => 'Regenerate Images', 'icon' => 'dashicons-update' ),
		array( 'id' => 'conversion', 'label' => 'Image Conversion',   'icon' => 'dashicons-images-alt2' ),
	);
	$active = ctap_nav( $tabs );

	/* ── Settings tab ──────────────────────────────────────── */
	ctap_pane_open( 'settings', $active );
	ctap_form_open( 'ctap_save_image_opt', 'settings' );
	ctap_card_open( 'Image Optimization', 'dashicons-format-image' );
	ctap_module_status( 'cotlas_image_optimization_enabled', 'Image Optimization', 'When enabled: custom aspect-ratio image sizes, srcset pruning, WP default sizes disabled, LCP preloads, AVIF srcset preloads, and format conversion.' );
	ctap_card_close();
	ctap_card_open( 'What This Module Does', 'dashicons-info-outline' );
	ctap_info( '<ul style="margin:.5em 0 0 1.4em"><li><strong>Custom image sizes</strong> — registers aspect-ratio-aware sizes (16:9) and disables WordPress default sizes to prevent disk bloat.</li><li><strong>srcset pruning</strong> — limits srcset to the allowed widths [150, 300, 640, 768, 1024, 1200] to keep HTML lean.</li><li><strong>LCP optimisation</strong> — disables lazy-load on the first image, injects critical CSS for the hero section, and preloads the featured image as an AVIF srcset.</li><li><strong>Image conversion</strong> — converts JPEG/PNG uploads to WebP and/or AVIF and serves the best format to each browser. Configure in the <em>Image Conversion</em> tab.</li></ul>' );
	ctap_card_close();
	ctap_form_close();
	ctap_pane_close();

	/* ── Regenerate tab ───────────────────────────────────── */
	ctap_pane_open( 'regenerate', $active );
	ctap_card_open( 'Regenerate Thumbnails', 'dashicons-update' );
	ctap_info( '<strong>Warning:</strong> This re-creates all registered image sizes for every uploaded image. On large media libraries it may take several minutes. Keep this page open until complete.' );
	echo '<div class="ctap-field-row" style="flex-direction:column;align-items:flex-start;gap:14px">';
	echo '<div id="cimg-regen-progress" style="display:none;width:100%">';
	echo '<p id="cimg-regen-label" style="font-size:13px;color:#555;margin:0 0 6px">Preparing...</p>';
	echo '<div style="background:#e0e7ef;border-radius:6px;height:16px;overflow:hidden;max-width:500px"><div id="cimg-regen-bar" style="background:#2271b1;height:100%;width:0%;border-radius:6px;transition:width .3s ease"></div></div>';
	echo '<p id="cimg-regen-count" style="font-size:12px;color:#888;margin:4px 0 0">0 / 0</p>';
	echo '<p id="cimg-regen-time"  style="font-size:12px;color:#aaa;margin:2px 0 0"></p>';
	echo '</div>';
	echo '<div id="cimg-regen-result" class="notice notice-success inline" style="display:none;margin:0;padding:8px 14px"><p id="cimg-regen-result-msg" style="margin:0"></p></div>';
	echo '<button type="button" id="cimg-regen-btn" class="button button-primary" style="display:inline-flex;align-items:center;gap:6px"><span class="dashicons dashicons-update" style="line-height:20px"></span>' . esc_html__( 'Regenerate All Images', 'cotlas-admin' ) . '</button>';
	echo '</div>';
	?>
	<script>
	(function() {
		'use strict';
		var regenBtn = document.getElementById('cimg-regen-btn');
		if (!regenBtn) {
			return;
		}

		var ajaxUrl = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
		var nonce = <?php echo wp_json_encode( wp_create_nonce( 'cotlas_tools_regen' ) ); ?>;
		var regenProg = document.getElementById('cimg-regen-progress');
		var regenBar = document.getElementById('cimg-regen-bar');
		var regenLabel = document.getElementById('cimg-regen-label');
		var regenCount = document.getElementById('cimg-regen-count');
		var regenTime = document.getElementById('cimg-regen-time');
		var regenResult = document.getElementById('cimg-regen-result');
		var regenMsg = document.getElementById('cimg-regen-result-msg');

		function ajax(action, data) {
			var body = new URLSearchParams({ action: action });
			Object.keys(data).forEach(function(key) { body.append(key, data[key]); });
			return fetch(ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body }).then(function(r) { return r.json(); });
		}

		regenBtn.addEventListener('click', function() {
			if (!confirm('Regenerate thumbnails for ALL images? This may take a while on large sites.')) {
				return;
			}

			regenBtn.disabled = true;
			regenProg.style.display = 'block';
			regenResult.style.display = 'none';
			regenLabel.textContent = 'Fetching image count...';
			regenBar.style.width = '0%';

			var startTime = Date.now();
			ajax('cotlas_regen_init', { _nonce: nonce })
				.then(function(res) {
					if (!res.success) {
						return showError(res);
					}
					var total = res.data.total || 0;
					if (!total) {
						return finish(0, 0, 0, startTime);
					}
					batch(0, total, 0, startTime);
				})
				.catch(showError);
		});

		function batch(offset, total, errors, startTime) {
			ajax('cotlas_regen_batch', { _nonce: nonce, offset: offset })
				.then(function(res) {
					if (!res.success) {
						return showError(res);
					}
					var d = res.data;
					var pct = total > 0 ? Math.round((d.processed / total) * 100) : 100;

					regenBar.style.width = pct + '%';
					regenCount.textContent = d.processed + ' / ' + total + ' (' + pct + '%)';
					regenLabel.textContent = d.last ? 'Last processed: ' + d.last : 'Processing...';
					regenTime.textContent = 'Elapsed: ' + ((Date.now() - startTime) / 1000).toFixed(1) + 's';

					if (d.done) {
						finish(d.processed, total, errors + (d.errors || 0), startTime);
					} else {
						batch(d.next_offset, total, errors + (d.errors || 0), startTime);
					}
				})
				.catch(showError);
		}

		function finish(processed, total, errors, startTime) {
			var elapsed = ((Date.now() - startTime) / 1000).toFixed(1);
			regenBar.style.width = '100%';
			regenProg.style.display = 'none';
			regenResult.style.display = 'block';
			regenResult.className = 'notice notice-success inline';
			regenMsg.textContent = processed + ' of ' + total + ' thumbnails regenerated in ' + elapsed + 's.' + (errors > 0 ? ' (' + errors + ' file error' + (errors > 1 ? 's' : '') + ')' : '');
			regenBtn.disabled = false;
		}

		function showError(res) {
			regenProg.style.display = 'none';
			regenResult.style.display = 'block';
			regenResult.className = 'notice notice-error inline';
			regenMsg.textContent = (res && res.data && res.data.message) ? res.data.message : 'An error occurred. Please try again.';
			regenBtn.disabled = false;
		}
	})();
	</script>
	<?php
	ctap_card_close();
	ctap_pane_close();

	/* ── Image Conversion tab ──────────────────────────────── */
	ctap_pane_open( 'conversion', $active );
	ctap_form_open( 'ctap_save_image_conv', 'conversion' );

	// Server support status card (read-only).
	$avif_ok = function_exists( 'cimg_server_supports_avif' ) && cimg_server_supports_avif();
	$webp_ok = function_exists( 'cimg_server_supports_webp' ) && cimg_server_supports_webp();
	$mk_badge = function( $label, $ok ) {
		$color  = $ok ? '#166534' : '#991b1b';
		$bg     = $ok ? '#f0fdf4' : '#fef2f2';
		$border = $ok ? '#86efac' : '#fca5a5';
		$icon   = $ok ? 'dashicons-yes-alt' : 'dashicons-dismiss';
		$text   = $ok ? $label . ' Supported' : $label . ' Not Available';
		return '<span style="display:inline-flex;align-items:center;gap:4px;background:' . $bg . ';border:1px solid ' . $border . ';color:' . $color . ';padding:5px 12px;border-radius:4px;font-size:12px;font-weight:600;"><span class="dashicons ' . $icon . '" style="font-size:15px;color:' . $color . '"></span>' . esc_html( $text ) . '</span>';
	};
	ctap_card_open( 'Server Support', 'dashicons-performance' );
	echo '<div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:12px;">';
	echo $mk_badge( 'AVIF', $avif_ok ); // phpcs:ignore WordPress.Security.EscapeOutput
	echo $mk_badge( 'WebP', $webp_ok ); // phpcs:ignore WordPress.Security.EscapeOutput
	echo '</div>';
	ctap_info( 'Detected from your server&rsquo;s Imagick/GD capabilities. AVIF requires Imagick with AVIF support or GD compiled with libavif. WebP requires Imagick with WebP support or GD with libwebp. If a format shows &ldquo;Not Available&rdquo; its conversion toggle will have no effect.' );
	ctap_card_close();

	// Conversion toggles card.
	ctap_card_open( 'Smart Conversion', 'dashicons-images-alt2' );
	ctap_toggle( 'cotlas_imgconv_enabled', 'Enable Smart Image Conversion', 'Automatically picks the best single format per image on upload. JPEG &rarr; WebP. Small PNG (&lt;300 KB) &rarr; WebP. Large PNG (&ge;300 KB) &rarr; AVIF (falls back to WebP if AVIF is unavailable on this server).', 0 );
	ctap_toggle( 'cotlas_imgconv_delete_original', 'Delete original file after conversion', 'Remove the original JPEG/PNG after a successful conversion to save disk space. <strong>This is irreversible.</strong> Leave off if you need to regenerate thumbnails later.', 0 );
	ctap_card_close();

	// How it works card.
	ctap_card_open( 'How Smart Conversion Works', 'dashicons-info-outline' );
	echo '<table style="width:100%;border-collapse:collapse;font-size:13px">';
	echo '<thead><tr>';
	echo '<th style="text-align:left;padding:8px 12px;background:#f6f7f7;border-bottom:1px solid #dcdcde;color:#50575e;font-size:11px;text-transform:uppercase;letter-spacing:.05em">Source</th>';
	echo '<th style="text-align:left;padding:8px 12px;background:#f6f7f7;border-bottom:1px solid #dcdcde;color:#50575e;font-size:11px;text-transform:uppercase;letter-spacing:.05em">Output format</th>';
	echo '<th style="text-align:left;padding:8px 12px;background:#f6f7f7;border-bottom:1px solid #dcdcde;color:#50575e;font-size:11px;text-transform:uppercase;letter-spacing:.05em">Why</th>';
	echo '</tr></thead><tbody>';
	$rows = array(
		array( 'JPEG / JPG',          'WebP',            'JPEG already compresses photos well. WebP encoding is fast and saves ~30% with no visible loss.' ),
		array( 'PNG &lt; 300 KB',      'WebP',            'Small graphics (logos, icons, UI) compress efficiently as WebP without the heavier AVIF encoder.' ),
		array( 'PNG &ge; 300 KB',      'AVIF',            'Large screenshots and illustrations gain ~50% savings with AVIF. Falls back to WebP if your server lacks AVIF support.' ),
	);
	foreach ( $rows as $i => $r ) {
		$bg = $i % 2 ? '#fafafa' : '#fff';
		echo '<tr style="background:' . $bg . '">';
		echo '<td style="padding:9px 12px;border-bottom:1px solid #f0f0f1;font-weight:600;color:#1d2327">' . $r[0] . '</td>';
		echo '<td style="padding:9px 12px;border-bottom:1px solid #f0f0f1"><code style="background:#eff6ff;color:#2271b1;padding:2px 7px;border-radius:3px;font-size:12px">' . $r[1] . '</code></td>';
		echo '<td style="padding:9px 12px;border-bottom:1px solid #f0f0f1;color:#50575e">' . $r[2] . '</td>';
		echo '</tr>';
	}
	echo '</tbody></table>';
	ctap_card_close();

	// Quality card.
	ctap_card_open( 'Output Quality', 'dashicons-admin-appearance' );
	ctap_field(
		'WebP quality (1–100)',
		'<input type="number" name="cotlas_imgconv_webp_quality" value="' . esc_attr( get_option( 'cotlas_imgconv_webp_quality', 75 ) ) . '" min="1" max="100" style="width:80px">',
		'Default: 75. Lower values = smaller files, slightly less detail.'
	);
	ctap_field(
		'AVIF quality (1–100)',
		'<input type="number" name="cotlas_imgconv_avif_quality" value="' . esc_attr( get_option( 'cotlas_imgconv_avif_quality', 50 ) ) . '" min="1" max="100" style="width:80px">',
		'Default: 50. AVIF achieves high quality at lower values than WebP or JPEG.'
	);
	ctap_card_close();

	// Exclude patterns card.
	ctap_card_open( 'Excluded Filename Patterns', 'dashicons-shield' );
	ctap_field(
		'Exclude patterns',
		ctap_textarea( 'cotlas_imgconv_exclude_patterns', "logo\nsite-logo\nbrand\nfavicon\nicon", 6 ),
		'One pattern per line. Files whose path contains a matching pattern will not be converted. Enter plain words (e.g. <code>logo</code>) or PHP regex (e.g. <code>/logo/i</code>). Defaults apply when left blank: logo, site-logo, brand, favicon, icon.'
	);
	ctap_card_close();

	ctap_form_close();
	ctap_pane_close();

	ctap_page_close();
}

/* ═══════════════════════════════════════════════════════════════════════════
 * 13. PAGE: POST FORMATS
 * ═══════════════════════════════════════════════════════════════════════════ */

function cotlas_panel_page_post_formats() {
	ctap_page_open( 'Post Formats', 'dashicons-format-audio', 'Custom metaboxes, audio player, block editor enhancements, taxonomies, and post type rename.' );
	$tabs = array(
		array( 'id' => 'settings',   'label' => 'Settings',    'icon' => 'dashicons-admin-generic' ),
		array( 'id' => 'taxonomies', 'label' => 'Taxonomies',  'icon' => 'dashicons-category' ),
		array( 'id' => 'posttype',   'label' => 'Post Type',   'icon' => 'dashicons-admin-post' ),
		array( 'id' => 'codes',      'label' => 'Shortcodes',  'icon' => 'dashicons-shortcode' ),
	);
	$active = ctap_nav( $tabs );

	ctap_pane_open( 'settings', $active );
	ctap_form_open( 'ctap_save_post_formats_settings', 'settings' );
	ctap_card_open( 'Post Formats', 'dashicons-format-audio' );
	ctap_module_status( 'cotlas_post_formats_enabled', 'Post Formats', 'Enables YouTube/audio metaboxes on posts, an HTML5 audio player shortcode, and a block-editor audio embed block.' );
	ctap_card_close();
	ctap_card_open( 'What This Module Does', 'dashicons-info-outline' );
	ctap_info( '<ul style="margin:.5em 0 0 1.4em"><li><strong>YouTube Video metabox</strong> — paste a YouTube URL; the plugin extracts the video ID and stores it as post meta.</li><li><strong>Audio metabox</strong> — stores an audio file URL (<code>_audio_file_url</code>) for the post.</li><li><strong>Block editor audio block</strong> — a custom block that renders an inline audio player in the editor.</li><li><strong>[audio_player] shortcode</strong> — styled HTML5 audio player with themes (modern / minimal / dark).</li><li><em>More post-format types and custom post type support coming soon.</em></li></ul>' );
	ctap_card_close();
	ctap_form_close();
	ctap_pane_close();

	ctap_pane_open( 'taxonomies', $active );
	ctap_form_open( 'ctap_save_post_formats_taxonomies', 'taxonomies' );
	ctap_card_open( 'Taxonomies for Posts', 'dashicons-category' );
	ctap_toggle( 'cotlas_taxonomy_location_enabled', 'Location Taxonomy', 'Registers a hierarchical <code>location</code> taxonomy on Posts. Slug: <code>/location/</code>. Adds a Location column and panel in the block editor.' );
	ctap_toggle( 'cotlas_taxonomy_state_city_enabled', 'State &amp; City Taxonomies', 'Registers hierarchical <code>state</code> and <code>city</code> taxonomies on Posts, both behaving like Categories (checkbox selection, nestable terms). Slugs: <code>/state/</code> and <code>/city/</code>.' );
	ctap_card_close();
	ctap_info( 'After enabling or disabling a taxonomy, visit <strong>Settings → Permalinks</strong> and click Save to flush rewrite rules.' );
	ctap_form_close();
	ctap_pane_close();

	ctap_pane_open( 'posttype', $active );
	ctap_form_open( 'ctap_save_post_formats_posttype', 'posttype' );
	ctap_card_open( 'Rename Post Type', 'dashicons-admin-post' );
	ctap_toggle( 'cotlas_rename_post_to_news', 'Rename "Post" to "News"', 'Replaces all admin labels for the default <em>post</em> type with <em>News</em> — menu name, editor messages, bulk action messages, and the admin bar label.' );
	ctap_section( 'Custom Post Types' );
	ctap_toggle( 'cotlas_services_cpt_enabled', 'Services', 'Registers the <code>Services</code> post type with featured image support and a hierarchical <code>Services Type</code> taxonomy.' );
	ctap_toggle( 'cotlas_testimonials_cpt_enabled', 'Testimonials', 'Registers the <code>Testimonials</code> post type with <code>Source</code> taxonomy and two custom fields: Designation and Company Name.' );
	ctap_toggle( 'cotlas_clients_cpt_enabled', 'Clients', 'Registers the <code>Clients</code> post type with <code>Clients Type</code> taxonomy and a custom Client Website field.' );
	ctap_toggle( 'cotlas_projects_cpt_enabled', 'Projects', 'Registers the <code>Projects</code> post type with a hierarchical <code>Projects Type</code> taxonomy.' );
	ctap_card_close();
	ctap_info( 'When a custom post type toggle is disabled, its post type, taxonomy, and related GenerateBlocks dynamic tags are not registered.' );
	ctap_info( 'After enabling or disabling post types/taxonomies, visit <strong>Settings → Permalinks</strong> and click Save to refresh rewrite rules.' );
	ctap_form_close();
	ctap_pane_close();

	ctap_pane_open( 'codes', $active );
	ctap_card_open( 'Shortcodes', 'dashicons-shortcode' );
	ctap_ref_table( array(
		array( 'audio_player', 'Styled HTML5 audio player for Audio-format posts. Requires <code>_audio_file_url</code> post meta.',
			'<code>style="modern"</code> <code>style="minimal"</code> <code>style="dark"</code><br><code>width="100%"</code> <code>height="54px"</code><br><code>autoplay="0"</code> or <code>autoplay="1"</code><br><code>loop="0"</code> or <code>loop="1"</code>' ),
	) );
	ctap_card_close();
	ctap_card_open( 'GenerateBlocks Dynamic Tags', 'dashicons-tag' );
	ctap_ref_table( array(
		array( 'service_type', 'Outputs the assigned Services Type term for a Services post.', '<code>output</code>: <code>name</code> (default), <code>slug</code>, <code>id</code>, <code>url</code>' ),
		array( 'testimonial_source', 'Outputs the assigned Source term for a Testimonial.', '<code>output</code>: <code>name</code> (default), <code>slug</code>, <code>id</code>, <code>url</code>' ),
		array( 'testimonial_info', 'Outputs custom testimonial meta values.', '<code>field</code>: <code>designation</code> or <code>company_name</code>' ),
		array( 'client_type', 'Outputs the assigned Clients Type term for a Client.', '<code>output</code>: <code>name</code> (default), <code>slug</code>, <code>id</code>, <code>url</code>' ),
		array( 'client_info', 'Outputs custom client meta values.', '<code>field</code>: <code>website</code>' ),
		array( 'project_type', 'Outputs the assigned Projects Type term for a Project.', '<code>output</code>: <code>name</code> (default), <code>slug</code>, <code>id</code>, <code>url</code>' ),
	) );
	ctap_card_close();
	ctap_pane_close();

	ctap_page_close();
}

/* ═══════════════════════════════════════════════════════════════════════════
 * 14. PAGE: SOCIAL MEDIA
 * ═══════════════════════════════════════════════════════════════════════════ */

function cotlas_panel_page_social() {
	ctap_page_open( 'Social Media', 'dashicons-share', 'Site-wide social media URLs used by shortcodes and GenerateBlocks dynamic tags.' );
	$tabs = array(
		array( 'id' => 'links',      'label' => 'Social Links',     'icon' => 'dashicons-share' ),
		array( 'id' => 'share-box',  'label' => 'Social share box', 'icon' => 'dashicons-share-alt2' ),
		array( 'id' => 'codes',      'label' => 'Shortcodes',       'icon' => 'dashicons-shortcode' ),
	);
	$active = ctap_nav( $tabs );

	ctap_pane_open( 'links', $active );
	ctap_form_open( 'ctap_save_social', 'links' );
	ctap_card_open( 'Social Media', 'dashicons-share' );
	ctap_module_status( 'cotlas_social_enabled', 'Social Media', 'Master toggle. When off, no social links or share buttons are registered.', 1 );
	ctap_card_close();

	ctap_card_open( 'Social Media URLs', 'dashicons-share' );
	ctap_field( 'Facebook Page',     ctap_url( 'cotlas_social_facebook',  'https://facebook.com/...' ) );
	ctap_field( 'Twitter / X',       ctap_url( 'cotlas_social_twitter',   'https://x.com/...' ) );
	ctap_field( 'YouTube Channel',   ctap_url( 'cotlas_social_youtube',   'https://youtube.com/...' ) );
	ctap_field( 'Instagram Profile', ctap_url( 'cotlas_social_instagram', 'https://instagram.com/...' ) );
	ctap_field( 'LinkedIn Page',     ctap_url( 'cotlas_social_linkedin',  'https://linkedin.com/...' ) );
	ctap_field( 'Threads Profile',   ctap_url( 'cotlas_social_threads',   'https://threads.net/...' ) );
	ctap_field( 'WhatsApp Number',   ctap_input( 'cotlas_company_whatsapp' ), 'International format without + or spaces, e.g. <code>15551234567</code>.' );
	ctap_card_close();
	ctap_form_close();

	ctap_form_open( 'ctap_save_topbar', 'links' );
	ctap_card_open( 'Top Bar (Secondary Navigation)', 'dashicons-align-left' );
	ctap_info( 'Injects entries into GeneratePress&rsquo;s secondary navigation on every page. Save this form separately from the Social Media URLs above. Requires the GP Premium secondary navigation to be enabled.' );
	ctap_toggle( 'cotlas_topbar_datetime_inject', 'Enable Date/Time Entry in Top Bar', 'Adds the visitor&rsquo;s local date/time at the start of the top bar. Updates live via JavaScript.', 0 );
	ctap_field( 'Show', ctap_select( 'cotlas_topbar_datetime_display', array( 'both' => 'Date and time', 'date' => 'Date only', 'time' => 'Time only' ), 'both' ) );
	ctap_field( 'Date Format', ctap_select( 'cotlas_topbar_datetime_date_format', array( 'full' => 'Full', 'long' => 'Long', 'medium' => 'Medium', 'short' => 'Short' ), 'medium' ) );
	ctap_field( 'Time Format', ctap_select( 'cotlas_topbar_datetime_time_format', array( '12' => '12-hour (AM/PM)', '24' => '24-hour' ), '12' ) );
	ctap_toggle( 'cotlas_topbar_social_inject', 'Enable Social Media Icons in Top Bar', 'Adds the social icons at the end of the top bar. Requires the Social Media master toggle above.', 0 );
	ctap_field(
		'Social Networks',
		'<input type="text" name="cotlas_topbar_social_networks" value="' . esc_attr( get_option( 'cotlas_topbar_social_networks', 'facebook,twitter,instagram,youtube' ) ) . '" placeholder="facebook,twitter,instagram,youtube" style="width:100%">',
		'Comma-separated networks for the top bar icons. Allowed: <code>facebook</code>, <code>twitter</code>, <code>instagram</code>, <code>youtube</code>, <code>linkedin</code>, <code>threads</code>, <code>whatsapp</code>. Only networks with a saved URL above are rendered.'
	);
	ctap_card_close();
	ctap_form_close();
	ctap_pane_close();

	/* ── Share Box tab ────────────────────────────────────────────────────── */
	ctap_pane_open( 'share-box', $active );
	ctap_form_open( 'ctap_save_social_share_box', 'share-box' );

	ctap_card_open( 'Post Edit Screen Share Box', 'dashicons-share-alt2' );
	ctap_info( 'Adds a "Share this now" box to the post edit screen — just below the title in the classic editor, and in the right sidebar meta box in the block editor (published posts only). Icons are rendered by the <code>[social_share]</code> shortcode at 24px.' );
	ctap_toggle( 'cotlas_share_box_enabled', 'Enable Share Box on Post Edit Screen', 'Shows the share box with icons and the post URL on the edit screen. Turn off to remove it everywhere.', 0 );
	ctap_toggle( 'cotlas_share_box_shortlink', 'Use Short Link', 'Shares the short URL (WP shortlink / <code>?p=ID</code>, or a shortlink plugin&rsquo;s URL via the <code>get_shortlink</code> filter) instead of the full permalink. Applies to the edit-screen box and both injected icon sets below.', 0 );

	ctap_section( 'Networks' );
	ctap_toggle( 'cotlas_share_box_facebook',  'Facebook',  '', 1 );
	ctap_toggle( 'cotlas_share_box_twitter',   'X (Twitter)', '', 1 );
	ctap_toggle( 'cotlas_share_box_linkedin',  'LinkedIn', '', 1 );
	ctap_toggle( 'cotlas_share_box_whatsapp',  'WhatsApp', '', 1 );
	ctap_toggle( 'cotlas_share_box_telegram',  'Telegram', '', 1 );
	ctap_toggle( 'cotlas_share_box_pinterest', 'Pinterest', '', 1 );
	ctap_toggle( 'cotlas_share_box_reddit',    'Reddit', '', 1 );
	ctap_toggle( 'cotlas_share_box_threads',   'Threads', '', 1 );
	ctap_toggle( 'cotlas_share_box_copy',      'Copy Link', 'Copy-to-clipboard button with a toast notification.', 1 );
	ctap_toggle( 'cotlas_share_box_print',     'Print', '', 1 );
	ctap_card_close();

	ctap_card_open( 'Post Social Share Injection', 'dashicons-share' );
	ctap_info( 'Injects <code>[social_share]</code> icons into the post entry meta on single posts. Requires the <strong>Social Media</strong> master toggle on the Social Links tab. Each position has its own networks field below, and both follow the <strong>Use Short Link</strong> setting above.' );
	ctap_toggle( 'cotlas_share_box_inject_top', 'Inject Top Social Share Icons', 'Inside the header entry meta, below the post title. Icons only (no labels).', 0 );
	ctap_toggle( 'cotlas_share_box_inject_bottom', 'Inject Bottom Social Share Icons', 'Inside the footer entry meta, just above the post navigation (pagination). Icons plus labels.', 0 );
	ctap_field(
		'Top Networks',
		'<input type="text" name="cotlas_share_box_networks_top" value="' . esc_attr( get_option( 'cotlas_share_box_networks_top', 'facebook,twitter,linkedin,whatsapp,copy' ) ) . '" placeholder="facebook,twitter,linkedin,whatsapp,copy" style="width:100%">',
		'Comma-separated networks for the <strong>top</strong> icons. Allowed: <code>facebook</code>, <code>twitter</code>, <code>linkedin</code>, <code>whatsapp</code>, <code>telegram</code>, <code>pinterest</code>, <code>reddit</code>, <code>threads</code>, <code>copy</code>, <code>print</code>.'
	);
	ctap_field(
		'Bottom Networks',
		'<input type="text" name="cotlas_share_box_networks_bottom" value="' . esc_attr( get_option( 'cotlas_share_box_networks_bottom', 'facebook,twitter,linkedin,whatsapp,copy' ) ) . '" placeholder="facebook,whatsapp,copy" style="width:100%">',
		'Comma-separated networks for the <strong>bottom</strong> icons. Allowed: <code>facebook</code>, <code>twitter</code>, <code>linkedin</code>, <code>whatsapp</code>, <code>telegram</code>, <code>pinterest</code>, <code>reddit</code>, <code>threads</code>, <code>copy</code>, <code>print</code>.'
	);
	ctap_card_close();

	ctap_card_open( 'Share Box CSS', 'dashicons-editor-custom' );
	ctap_info( 'Default styles are hardcoded (one-line flex layout, 24px icons, compact URL row). Paste additional CSS below to override — it is printed after the defaults, so your rules win. Example: <code>.cotlas-share-box-icons svg{width:32px;height:32px}</code>' );
	ctap_field(
		'Custom CSS',
		'<textarea name="cotlas_share_box_css" rows="6" style="width:100%;font-family:monospace;font-size:12px">' . esc_textarea( get_option( 'cotlas_share_box_css', '' ) ) . '</textarea>',
		'Plain CSS only (no <code>&lt;style&gt;</code> tags). Target <code>.cotlas-share-box</code>, <code>.cotlas-share-box-label</code>, <code>.cotlas-share-box-icons</code>, and <code>.cotlas-share-box-url</code>.'
	);
	ctap_card_close();

	ctap_form_close();
	ctap_pane_close();

	ctap_pane_open( 'codes', $active );
	ctap_card_open( 'Social Shortcodes & GB Tags', 'dashicons-shortcode' );
	ctap_info( 'The <code>company_social</code> GenerateBlocks dynamic tag returns any of these URLs as a Dynamic Link on buttons or images.' );
	ctap_ref_table( array(
		array( 'cotlas_social',       'Site social icons. Only platforms with a saved URL are rendered.',
			'<code>class="my-class"</code><br><code>size="24"</code> — icon size in px<br><code>show_names="1"</code> — show platform names beside icons<br><code>networks="facebook,twitter,youtube,instagram,linkedin,threads"</code>' ),
		array( 'social_share',        'Share buttons for the current post.',
			'<code>class="my-class"</code> <code>size="24"</code> <code>show_names="1"</code><br><code>networks="facebook,twitter,linkedin,whatsapp,telegram,pinterest,reddit,threads,copy,print"</code><br><code>urlstructure="short"</code> &mdash; share the short URL (WP shortlink / <code>?p=ID</code>) instead of the full permalink. Default: <code>long</code>' ),
		array( 'author_social_links', "Post author's social links from their user profile.",
			'<code>class="my-class"</code> <code>size="24"</code> <code>show_names="1"</code><br><code>networks="facebook,twitter,youtube,instagram,linkedin,pinterest"</code>' ),
		array( 'social_facebook',     'Facebook URL shortcode — returns the saved URL.',
			'<em style="color:#999">none</em>' ),
		array( 'social_twitter',      'Twitter/X URL shortcode.',
			'<em style="color:#999">none</em>' ),
		array( 'social_youtube',      'YouTube URL shortcode.',
			'<em style="color:#999">none</em>' ),
		array( 'youtube_latest',      'Embeds the latest videos of the YouTube channel saved above. Resolves handles/URLs to the channel ID automatically, then uses the channel&rsquo;s uploads playlist. Result is cached.',
			'<code>width="100%"</code> / <code>width="420"</code><br><code>height="315"</code><br><code>class="my-class"</code><br><code>autoplay="1"</code> <code>mute="1"</code> <code>controls="1"</code> <code>rel="0"</code><br><code>title="Latest videos"</code>' ),
		array( 'social_instagram',    'Instagram URL shortcode.',
			'<em style="color:#999">none</em>' ),
		array( 'social_linkedin',     'LinkedIn URL shortcode.',
			'<em style="color:#999">none</em>' ),
		array( 'social_threads',      'Threads URL shortcode.',
			'<em style="color:#999">none</em>' ),
	) );
	ctap_card_close();
	ctap_pane_close();

	ctap_page_close();
}

/* ═══════════════════════════════════════════════════════════════════════════
 * 15. PAGE: TRACKING CODES
 * ═══════════════════════════════════════════════════════════════════════════ */

function cotlas_panel_page_tracking() {
	ctap_page_open( 'Tracking Codes', 'dashicons-chart-line', 'Google Analytics, Search Console verification, AdSense, and custom head/foot scripts.' );
	$tabs = array(
		array( 'id' => 'analytics', 'label' => 'Analytics',     'icon' => 'dashicons-chart-bar' ),
		array( 'id' => 'scripts',   'label' => 'Custom Scripts', 'icon' => 'dashicons-editor-code' ),
	);
	$active = ctap_nav( $tabs );

	ctap_pane_open( 'analytics', $active );
	ctap_form_open( 'ctap_save_tracking_analytics', 'analytics' );
	ctap_card_open( 'Analytics & Verification', 'dashicons-chart-bar' );
	ctap_module_status( 'cotlas_tracking_enabled', 'Tracking Codes', 'Master switch for this entire page. When off, no analytics, verification tags, pixels or custom header/footer scripts are printed.', 1 );
	ctap_section( 'Codes' );
	ctap_field( 'Google Analytics 4 (GA4) ID', ctap_input( 'cotlas_ga4_code', 'G-XXXXXXXXXX' ), 'Measurement ID only (e.g. G-XXXXXXXXXX). The gtag.js script is injected automatically.' );
	ctap_field( 'Search Console Meta Tag', ctap_textarea( 'cotlas_search_console_code', '<meta name="google-site-verification" content="..." />', 2 ), 'Paste the full meta verification tag.' );
	ctap_field( 'Bing Console Meta Tag', ctap_textarea( 'cotlas_bing_console_code', '<meta name="msvalidate.01" content="..." />', 2 ), 'Paste the full Bing Webmaster Tools verification meta tag.' );
	ctap_field( 'AdSense Code', ctap_textarea( 'cotlas_adsense_code', '<script async src="https://pagead2.googlesyndication.com/...">', 4 ), 'Injected in &lt;head&gt; as recommended by Google.' );
	ctap_field( 'Facebook Pixel Code', ctap_textarea( 'cotlas_facebook_pixel_code', '<script>...</script>', 5 ), 'Paste the full Meta/Facebook Pixel base code.' );
	ctap_field( 'X Pixel Code', ctap_textarea( 'cotlas_x_pixel_code', '<script>...</script>', 5 ), 'Paste the full X Pixel base code.' );
	ctap_field( 'Quora Pixel Code', ctap_textarea( 'cotlas_quora_pixel_code', '<script>...</script>', 5 ), 'Paste the full Quora Pixel base code.' );
	ctap_field( 'LinkedIn Insight Tag', ctap_textarea( 'cotlas_linkedin_insight_tag', '<script>...</script>', 5 ), 'Paste the full LinkedIn Insight Tag.' );
	ctap_card_close();
	ctap_form_close();
	ctap_pane_close();

	ctap_pane_open( 'scripts', $active );
	ctap_form_open( 'ctap_save_tracking_scripts', 'scripts' );
	ctap_card_open( 'Custom Scripts', 'dashicons-editor-code' );
	ctap_info( 'Scripts here are output verbatim for site admins — include full <code>&lt;script&gt;</code> tags.' );
	ctap_field( 'Header Scripts', ctap_textarea( 'cotlas_header_scripts', '<script>...</script>', 6 ), 'Injected inside &lt;head&gt; before &lt;/head&gt;.' );
	ctap_field( 'Footer Scripts', ctap_textarea( 'cotlas_footer_scripts', '<script>...</script>', 6 ), 'Injected before &lt;/body&gt;.' );
	ctap_card_close();
	ctap_form_close();
	ctap_pane_close();

	ctap_page_close();
}

/* ═══════════════════════════════════════════════════════════════════════════
 * 16. PAGE: USER SETTINGS
 * ═══════════════════════════════════════════════════════════════════════════ */

function cotlas_panel_page_users() {
	ctap_page_open( 'User Settings', 'dashicons-admin-users', 'Custom avatar upload, author social links, and single-post author box.' );
	$tabs = array(
		array( 'id' => 'settings', 'label' => 'Settings',  'icon' => 'dashicons-admin-generic' ),
		array( 'id' => 'codes',    'label' => 'Shortcodes', 'icon' => 'dashicons-shortcode' ),
	);
	$active = ctap_nav( $tabs );

	ctap_pane_open( 'settings', $active );
	ctap_form_open( 'ctap_save_users', 'settings' );
	ctap_card_open( 'User Profile Enhancements', 'dashicons-admin-users' );
	ctap_module_status( 'cotlas_user_profile_enabled', 'User Profile Enhancements', 'Master toggle. When off, no profile enhancements are registered.' );
	ctap_card_close();
	ctap_card_open( 'Feature Toggles', 'dashicons-admin-generic' );
	ctap_toggle( 'cotlas_user_avatar_enabled',       'Custom Avatar Upload',  'Adds a file-upload field to user profiles for uploading a custom avatar. Replaces Gravatar when set.' );
	ctap_toggle( 'cotlas_user_social_links_enabled', 'Author Social Links',   'Adds Facebook, Twitter, Instagram, LinkedIn, YouTube, and Pinterest fields to user profiles. Used by [author_social_links] shortcode.' );
	ctap_toggle( 'cotlas_author_box_enabled',       'Author Box',            'Injects the author box (avatar, name, bio, social links) after the post content on single posts.' );
	ctap_card_close();
	ctap_form_close();
	ctap_pane_close();

	ctap_pane_open( 'codes', $active );
	ctap_card_open( 'Shortcodes', 'dashicons-shortcode' );
	ctap_ref_table( array(
		array( 'author_social_links', "Post author's social links from their WP profile. Only platforms with a saved URL are shown.",
			'<code>class="my-class"</code><br><code>size="24"</code> — icon size in px<br><code>show_names="1"</code> — show platform names<br><code>networks="facebook,twitter,youtube,instagram,linkedin,pinterest"</code>' ),
	) );
	ctap_card_close();
	ctap_pane_close();

	ctap_page_close();
}

/* ═══════════════════════════════════════════════════════════════════════════
 * 17. PAGE: READING LIST
 * ═══════════════════════════════════════════════════════════════════════════ */

function cotlas_panel_page_reading_list() {
	ctap_page_open( 'Reading List & Wishlist', 'dashicons-heart', 'Bookmark and wishlist systems — guests use localStorage + cookie, logged-in users use the database.' );
	$tabs = array(
		array( 'id' => 'settings', 'label' => 'Settings',  'icon' => 'dashicons-admin-generic' ),
		array( 'id' => 'howto',    'label' => 'How To Use', 'icon' => 'dashicons-info' ),
		array( 'id' => 'codes',    'label' => 'Shortcodes', 'icon' => 'dashicons-shortcode' ),
	);
	$active = ctap_nav( $tabs );

	/* ── Settings tab ──────────────────────────────────────── */
	ctap_pane_open( 'settings', $active );
	ctap_form_open( 'ctap_save_reading_list', 'settings' );
	ctap_card_open( 'Reading List', 'dashicons-book-alt' );
	ctap_module_status(
		'cotlas_reading_list_enabled',
		'Reading List',
		'When enabled, registers the [cotlas_bookmark] shortcode, the readingListPosts GB query parameter, and the AJAX endpoints for logged-in bookmark syncing.',
		1
	);
	ctap_card_close();
	ctap_card_open( 'Wishlist', 'dashicons-heart' );
	ctap_module_status(
		'cotlas_wishlist_enabled',
		'Wishlist',
		'When enabled, registers the [cotlas_wishlist] shortcode, the wishlistPosts GB query parameter, and tracks per-post wish counts. Logged-in users affect the global count stored in post meta.',
		1
	);
	ctap_card_close();
	ctap_form_close();
	ctap_pane_close();

	/* ── How To Use tab ────────────────────────────────────── */
	ctap_pane_open( 'howto', $active );

	ctap_card_open( 'Reading List — How It Works', 'dashicons-book-alt' );
	ctap_info(
		'<strong>Guest users:</strong> bookmarks are stored in <code>localStorage</code> and mirrored to a first-party cookie (<code>cotlas_rl</code>) so the server can read the list on the Reading List page.' .
		'<br><br><strong>Logged-in users:</strong> bookmarks are stored in <code>user_meta</code> (key: <code>cotlas_reading_list</code>). On every page load the JS layer syncs the server list to localStorage so all buttons reflect the correct state instantly.'
	);
	ctap_card_close();

	ctap_card_open( 'Reading List — Step-by-step Setup', 'dashicons-list-view' );
	echo '<ol style="margin:.5em 0 0 1.4em;font-size:13px;line-height:1.8;">';
	echo '<li>Enable the Reading List module in Settings and save.</li>';
	echo '<li>Add <code>[cotlas_bookmark]</code> inside your post card Query Loop template.</li>';
	echo '<li>Create a WordPress <strong>Page</strong> for the Reading List (e.g. slug <code>/reading-list/</code>).</li>';
	echo '<li>Add a <strong>GenerateBlocks Query Loop</strong> block to that page.</li>';
	echo '<li>In the Query Loop <strong>Query Parameters</strong> panel, select <code>readingListPosts → Yes</code>.</li>';
	echo '<li>Point your menu Reading List icon to the page URL.</li>';
	echo '</ol>';
	ctap_card_close();

	ctap_card_open( 'Wishlist — How It Works', 'dashicons-heart' );
	ctap_info(
		'<strong>Guest users:</strong> wishlist is stored in <code>localStorage</code> and mirrored to a first-party cookie (<code>cotlas_wl</code>). Guest activity does <em>not</em> affect the public wish count.' .
		'<br><br><strong>Logged-in users:</strong> wishlist stored in <code>user_meta</code> (key: <code>cotlas_wishlist</code>). Each add/remove also increments/decrements the per-post count stored in <code>post_meta</code> (key: <code>_cotlas_wishlist_count</code>).'
	);
	ctap_card_close();

	ctap_card_open( 'Wishlist — Step-by-step Setup', 'dashicons-list-view' );
	echo '<ol style="margin:.5em 0 0 1.4em;font-size:13px;line-height:1.8;">';
	echo '<li>Enable the Wishlist module in Settings and save.</li>';
	echo '<li>Add <code>[cotlas_wishlist]</code> inside your post card Query Loop template. The heart icon and wish count render automatically.</li>';
	echo '<li>Use <code>[cotlas_wishlist_count]</code> anywhere you want to display only the count number.</li>';
	echo '<li>Create a WordPress <strong>Page</strong> for the Wishlist (e.g. slug <code>/wishlist/</code>).</li>';
	echo '<li>Add a <strong>GenerateBlocks Query Loop</strong> block to that page.</li>';
	echo '<li>In the Query Loop <strong>Query Parameters</strong> panel, select <code>wishlistPosts → Yes</code>.</li>';
	echo '<li>Point your menu Wishlist icon to the page URL.</li>';
	echo '</ol>';
	ctap_card_close();

	ctap_card_open( 'Empty State', 'dashicons-info-outline' );
	ctap_info( 'When a visitor has no items, the Query Loop returns zero posts. Add an "empty state" message using GenerateBlocks built-in <em>No Results</em> template part inside the Query Loop.' );
	ctap_card_close();
	ctap_pane_close();

	/* ── Shortcodes tab ────────────────────────────────────── */
	ctap_pane_open( 'codes', $active );
	ctap_card_open( 'Reading List Shortcodes', 'dashicons-book-alt' );
	ctap_ref_table( array(
		array(
			'cotlas_bookmark',
			'Bookmark toggle button. Place inside a GB Query Loop card. Filled/dark when bookmarked; outlined when not. Guests: localStorage. Logged-in: database.',
			'<code>size="34"</code> — button size in px (default 34)<br><code>class="my-class"</code> — extra CSS class',
		),
	) );
	ctap_card_close();

	ctap_card_open( 'Reading List — GB Query Parameter', 'dashicons-database-view' );
	ctap_ref_table( array(
		array(
			'readingListPosts',
			'Filter the query to return only posts the visitor has bookmarked. Logged-in: reads user_meta. Guests: reads cotlas_rl cookie.',
			'<code>Yes</code> — enable the filter',
		),
	) );
	ctap_card_close();

	ctap_card_open( 'Wishlist Shortcodes', 'dashicons-heart' );
	ctap_ref_table( array(
		array(
			'cotlas_wishlist',
			'Heart toggle button with wish count. Place inside a GB Query Loop card. Heart fills red when wishlisted. Count reflects logged-in users only.',
			'<code>size="34"</code> — button size in px (default 34)<br><code>show_count="false"</code> — hide the count<br><code>class="my-class"</code> — extra CSS class',
		),
		array(
			'cotlas_wishlist_count',
			'Standalone wish count span for the current post. Use outside of the wishlist button if you need the count displayed separately.',
			'No attributes',
		),
	) );
	ctap_card_close();

	ctap_card_open( 'Wishlist — GB Query Parameter', 'dashicons-database-view' );
	ctap_ref_table( array(
		array(
			'wishlistPosts',
			'Filter the query to return only posts the visitor has wishlisted. Logged-in: reads user_meta. Guests: reads cotlas_wl cookie.',
			'<code>Yes</code> — enable the filter',
		),
	) );
	ctap_card_close();
	ctap_pane_close();

	ctap_page_close();
}
