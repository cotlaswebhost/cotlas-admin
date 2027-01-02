<?php
/**
 * Plugin Name: Cotlas Admin
 * Plugin URI:  https://cotlas.net
 * Description: Core admin customizations, security hardening, site settings, shortcodes, and utility features for Cotlas client sites.
 * Version:     3.1.11
 * Author:      Vinay Shukla
 * Author URI:  https://cotlas.net
 * License:     Proprietary
 * Update URI:  https://api.github.com/repos/cotlaswebhost/cotlas-admin/releases/latest
 * Text Domain: cotlas-admin
 */

defined( 'ABSPATH' ) || exit;

if ( ! defined( 'COTLAS_ADMIN_VERSION' ) ) {
	define( 'COTLAS_ADMIN_VERSION', '3.1.11' );
}

/**
 * Whether GeneratePress is the active theme (directly or as a parent theme).
 *
 * Frontend injections in this plugin target GeneratePress hooks and markup.
 * Guarding them keeps imported settings from producing markup (or calling
 * GeneratePress functions) when a different theme such as Elementor is active.
 *
 * @return bool
 */
function cotlas_is_generatepress_active() {
	if ( function_exists( 'generate_get_option' ) ) {
		return true;
	}

	return 'generatepress' === get_template();
}

/**
 * Whether the GeneratePress module on the Dynamic Tags page is switched on.
 *
 * This is the page-level master switch for dynamic tags, page hero, cricket,
 * theme injections and ad injections.
 *
 * @return bool
 */
function cotlas_generatepress_module_enabled() {
	return (bool) get_option( 'cotlas_generatepress_enabled', 1 );
}

/**
 * Whether GeneratePress frontend injections should run.
 *
 * Requires both the GeneratePress theme and the page-level master switch.
 *
 * @return bool
 */
function cotlas_generatepress_frontend_enabled() {
	return cotlas_is_generatepress_active() && cotlas_generatepress_module_enabled();
}

/**
 * Seed missing toggle options with deterministic defaults on activation.
 *
 * This only creates options that do not exist yet and never overwrites
 * existing values from already-configured sites.
 */
function cotlas_admin_activate_seed_toggle_defaults() {
	$toggle_defaults = array(
		// Core module toggles.
		'cotlas_auth_enabled'                           => 0,
		'cotlas_category_features_enabled'              => 0,
		'cotlas_comment_system_enabled'                 => 0,
		'cotlas_comment_auto_inject'                    => 0,
		'cotlas_generatepress_enabled'                  => 1,
		'cotlas_gb_tags_enabled'                        => 0,
		'cotlas_tracking_enabled'                       => 1,
		'cotlas_gb_page_hero_enabled'                   => 0,
		'cotlas_image_optimization_enabled'             => 0,
		'cotlas_post_formats_enabled'                   => 0,
		'cotlas_user_profile_enabled'                   => 0,
		'cotlas_user_avatar_enabled'                    => 0,
		'cotlas_user_social_links_enabled'              => 0,
		'cotlas_author_box_enabled'                     => 0,
		'cotlas_reading_list_enabled'                   => 0,
		'cotlas_wishlist_enabled'                       => 0,
		'cotlas_cache_enabled'                          => 0,

		// Content feature toggles.
		'cotlas_taxonomy_location_enabled'              => 0,
		'cotlas_taxonomy_state_city_enabled'            => 0,
		'cotlas_rename_post_to_news'                    => 0,
		'cotlas_services_cpt_enabled'                   => 0,
		'cotlas_testimonials_cpt_enabled'               => 0,
		'cotlas_clients_cpt_enabled'                    => 0,
		'cotlas_projects_cpt_enabled'                   => 0,

		// Image conversion toggles.
		'cotlas_imgconv_enabled'                        => 0,
		'cotlas_imgconv_delete_original'                => 0,

		// Security provider toggles.
		'turnstile_enable_login'                        => 0,
		'turnstile_enable_register'                     => 0,
		'turnstile_enable_comments'                     => 0,
		'recaptcha_v3_enable_login'                     => 0,
		'recaptcha_v3_enable_register'                  => 0,
		'recaptcha_v3_enable_comments'                  => 0,
		'hcaptcha_enable_login'                         => 0,
		'hcaptcha_enable_register'                      => 0,
		'hcaptcha_enable_comments'                      => 0,
		'math_captcha_enable_login'                     => 0,
		'math_captcha_enable_register'                  => 0,
		'math_captcha_enable_comments'                  => 0,
		'cotlas_honeypot_wp_login'                      => 0,
		'cotlas_honeypot_wp_register'                   => 0,
		'cotlas_honeypot_cotlas_comments'               => 0,
		'cotlas_honeypot_houzez'                        => 0,

		// Custom auth anti-spam toggles.
		'cotlas_auth_honeypot'                          => 0,
		'cotlas_auth_turnstile_login'                   => 0,
		'cotlas_auth_turnstile_register'                => 0,
		'cotlas_auth_recaptcha_login'                   => 0,
		'cotlas_auth_recaptcha_register'                => 0,
		'cotlas_auth_hcaptcha_login'                    => 0,
		'cotlas_auth_hcaptcha_register'                 => 0,
		'cotlas_auth_math_captcha_login'                => 0,
		'cotlas_auth_math_captcha_register'             => 0,

		// Admin tools toggles.
		'cotlas_hide_core_updates'                      => 0,
		'cotlas_hide_plugin_updates'                    => 0,
		'cotlas_hide_theme_updates'                     => 0,
		'cotlas_hide_php_warnings'                      => 0,
		'cotlas_hide_wsod_notices'                      => 0,
		'cotlas_maintenance_enabled'                    => 0,

		// SEO module toggles.
		'cotlas_seo_enable_module'                     => 0,
		'cotlas_seo_enable_opengraph'                  => 0,
		'cotlas_seo_enable_schema'                     => 0,
		'cotlas_seo_enable_breadcrumb_schema'          => 0,
		'cotlas_seo_enable_author_schema'              => 0,
		'cotlas_seo_enable_faq_schema'                 => 0,
		'cotlas_seo_enable_local_business_schema'      => 0,
		'cotlas_seo_enable_search_action_schema'       => 0,
		'cotlas_seo_enable_twitter_cards'              => 0,
		'cotlas_seo_enable_seo_plugin_integration'     => 0,
		'cotlas_seo_enable_custom_post_type_detection' => 0,
		'cotlas_seo_enable_breadcrumb_shortcode'       => 0,
		'cotlas_seo_use_seo_plugin_title'              => 0,
		'cotlas_seo_use_seo_plugin_description'        => 0,

		// Security hardening toggles.
		'cotlas_sec_account_lockout'                   => 0,
		'cotlas_sec_lockout_lock_ip'                   => 0,
		'cotlas_sec_user_enumeration'                  => 0,
		'cotlas_sec_login_redirect'                    => 0,
		'cotlas_sec_rightclick_guard'                  => 0,
		'cotlas_sec_single_session'                    => 0,
		'cotlas_sec_session_timeout'                   => 0,
		'cotlas_sec_autocomplete'                      => 0,
		'cotlas_sec_password_policy'                   => 0,
		'cotlas_sec_rest_user_block'                   => 0,
		'cotlas_sec_disable_feeds'                     => 0,
		'cotlas_sec_jquery_hardening'                  => 0,
		'cotlas_sec_cors_hardening'                    => 0,
		'cotlas_sec_email_obfuscation'                 => 0,

		// Content protect toggles.
		'cotlas_cp_copy_protection'                    => 0,
		'cotlas_cp_disable_rightclick'                 => 1,
		'cotlas_cp_disable_text_select'                => 1,
		'cotlas_cp_disable_drag'                       => 1,
		'cotlas_cp_disable_keyboard'                   => 1,
		'cotlas_cp_disable_devtools'                   => 1,
		'cotlas_cp_watermark_enabled'                  => 0,
		'cotlas_cp_watermark_delete_originals'         => 0,
		'cotlas_cp_hotlink_enabled'                    => 0,

		// Whitelabel toggles.
		'cotlas_whitelabel_login_branding'             => 1,
		'cotlas_whitelabel_dashboard_ad'               => 1,
		'cotlas_whitelabel_hide_dashboard_ad'          => 0,
		'cotlas_whitelabel_hide_dashboard_feed'        => 0,
		'cotlas_whitelabel_hide_sidebar_logo'          => 0,

		// Social share box toggles.
		'cotlas_share_box_enabled'                     => 0,
		'cotlas_share_box_shortlink'                   => 0,
		'cotlas_share_box_inject_top'                  => 0,
		'cotlas_share_box_inject_bottom'               => 0,
		'cotlas_topbar_datetime_inject'                => 0,
		'cotlas_topbar_social_inject'                  => 0,
		'cotlas_related_posts_inject'                  => 0,
		'cotlas_share_box_facebook'                    => 1,
		'cotlas_share_box_twitter'                     => 1,
		'cotlas_share_box_linkedin'                    => 1,
		'cotlas_share_box_whatsapp'                    => 1,
		'cotlas_share_box_telegram'                    => 1,
		'cotlas_share_box_pinterest'                   => 1,
		'cotlas_share_box_reddit'                      => 1,
		'cotlas_share_box_threads'                     => 1,
		'cotlas_share_box_copy'                        => 1,
		'cotlas_share_box_print'                       => 1,

		// Contact form field toggles.
		'cotlas_form_field_name'                       => 1,
		'cotlas_form_field_email'                      => 1,
		'cotlas_form_field_phone'                      => 1,
		'cotlas_form_field_url'                        => 0,
		'cotlas_form_url_local_only'                   => 1,
		'cotlas_form_field_subject'                    => 1,
		'cotlas_form_field_message'                    => 1,
		'cotlas_form_required_name'                    => 1,
		'cotlas_form_required_email'                   => 1,
		'cotlas_form_required_phone'                   => 0,
		'cotlas_form_required_url'                     => 0,
		'cotlas_form_required_subject'                 => 0,
		'cotlas_form_required_message'                 => 0,
		'cotlas_form_email_admin_contact_enabled'       => 1,
		'cotlas_form_email_user_contact_enabled'        => 1,
		'cotlas_form_email_admin_newsletter_enabled'    => 1,
		'cotlas_form_email_user_newsletter_enabled'     => 1,

		// SMTP settings.
		'cotlas_smtp_enabled'                          => 0,
		'cotlas_smtp_deliver_all'                      => 1,
		'cotlas_smtp_encryption'                       => 'tls',
		'cotlas_smtp_port'                             => '587',

		// Frontend preference modules.
		'cotlas_theme_switcher_enabled'                => 0,
		'cotlas_dark_mode_enabled'                     => 0,
		'cotlas_font_resizer_enabled'                  => 0,
	);

	/**
	 * Filter activation-time toggle defaults.
	 *
	 * @param array<string,int> $toggle_defaults Toggle options and defaults.
	 */
	$toggle_defaults = apply_filters( 'cotlas_admin_activation_toggle_defaults', $toggle_defaults );

	foreach ( $toggle_defaults as $option_key => $default_value ) {
		if ( false === get_option( $option_key, false ) ) {
			add_option( $option_key, absint( $default_value ) );
		}
	}

	// Login protection numeric defaults.
	add_option( 'cotlas_sec_lockout_max_attempts', 5 );
	add_option( 'cotlas_sec_lockout_duration_minutes', 15 );
	add_option( 'cotlas_sec_session_lifetime_hours', 8 );
	add_option( 'cotlas_sec_session_idle_minutes', 30 );

	// String defaults (not toggles).
	add_option( 'math_captcha_difficulty', 'easy' );
	add_option( 'cotlas_share_box_networks_top', 'facebook,twitter,linkedin,whatsapp,copy' );
	add_option( 'cotlas_share_box_networks_bottom', 'facebook,twitter,linkedin,whatsapp,copy' );
	add_option( 'cotlas_topbar_datetime_display', 'both' );
	add_option( 'cotlas_topbar_datetime_date_format', 'medium' );
	add_option( 'cotlas_topbar_datetime_time_format', '12' );
	add_option( 'cotlas_topbar_social_networks', 'facebook,twitter,instagram,youtube' );
	add_option( 'cotlas_related_posts_count', 3 );
	add_option( 'cotlas_related_posts_label', '' );
	add_option( 'cotlas_ads_header', '' );
	add_option( 'cotlas_ads_above_archive', '' );
	add_option( 'cotlas_ads_above_post', '' );
	add_option( 'cotlas_ads_below_archive', '' );
	add_option( 'cotlas_ads_below_post', '' );
	add_option( 'cotlas_ads_above_content', '' );
	add_option( 'cotlas_ads_below_content', '' );
	add_option( 'cotlas_ads_above_related', '' );
	for ( $cotlas_ads_inside = 1; $cotlas_ads_inside <= 4; $cotlas_ads_inside++ ) {
		add_option( 'cotlas_ads_inside_content_' . $cotlas_ads_inside, '' );
		add_option( 'cotlas_ads_inside_paragraph_' . $cotlas_ads_inside, '' );
	}
	add_option( 'cotlas_dark_mode_default', 'system' );
	add_option( 'cotlas_font_resizer_target', '.entry-content' );
}
register_activation_hook( __FILE__, 'cotlas_admin_activate_seed_toggle_defaults' );
// Ensure cricket cache table exists on activation and admin visits.
add_action( 'admin_init', function () {
	if ( get_option( 'cotlas_cricket_enabled' ) && function_exists( 'cotlas_cricket_ensure_cache_table' ) ) {
		cotlas_cricket_ensure_cache_table();
	}
} );
// ---------------------------------------------------------------------------
// Custom Auth System (login / register / forgot-password shortcodes)
// ---------------------------------------------------------------------------
require_once plugin_dir_path( __FILE__ ) . 'inc/auth-settings.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/auth-redirects.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/captcha.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/auth-forms.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/auth-ajax.php';

// GitHub Updater – automatic updates from GitHub releases
define( 'COTLAS_ADMIN_FILE', __FILE__ );
require_once plugin_dir_path( __FILE__ ) . 'inc/github-updater.php';

require_once plugin_dir_path( __FILE__ ) . 'inc/security.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/security-hardening.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/wp-login-branding.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/whitelabel.php';

// Admin Dashboard – widgets, welcome notice, starter-kit installer, feed widget
// ---------------------------------------------------------------------------
require_once plugin_dir_path( __FILE__ ) . 'inc/admin-dashboard.php';

require_once plugin_dir_path( __FILE__ ) . 'inc/honeypot.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/turnstile.php';

require_once plugin_dir_path( __FILE__ ) . 'inc/tracking-codes.php';

require_once plugin_dir_path( __FILE__ ) . 'inc/admin-ui.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/shortcodes-info.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/admin-panel.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/seo/bootstrap.php';

require_once plugin_dir_path( __FILE__ ) . 'inc/social-media.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/topbar-injection.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/share-injection.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/theme-injections.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/social-share-box.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/contact-form.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/smtp.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/theme-switcher.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/dark-mode.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/font-resizer.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/migration-helper.php';

require_once plugin_dir_path( __FILE__ ) . 'inc/trending-widgets.php';

require_once plugin_dir_path( __FILE__ ) . 'inc/comment-system.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/generateblocks-tags.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/cricket-widget.php';

require_once plugin_dir_path( __FILE__ ) . 'inc/user-profile.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/author-box.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/shortcodes.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/category-features.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/post-formats.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/lcp-optimization.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/image-optimization.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/image-conversion.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/reading-list.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/wishlist.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/cache-settings.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/content-protect.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/settings-export.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/site-export.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/site-reset.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/admin-tools.php';
require_once plugin_dir_path( __FILE__ ) . 'inc/custom-template.php';
