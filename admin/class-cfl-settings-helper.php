<?php
/**
 * Settings page sanitization and cron-sync helpers for Cool FormKit Lite.
 *
 * @package Cool_FormKit
 */

namespace Cool_FormKit\Admin;

use Cool_FormKit\Includes\Cron\CFL_cronjob;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'CFL_Settings_Helper' ) ) {
	/**
	 * Helpers for admin/views/settings.php (no global functions in the view).
	 */
	class CFL_Settings_Helper {

		/**
		 * Sync usage-share cron when the opt-in checkbox changes.
		 *
		 * @return void
		 */
		public static function handle_unchecked_checkbox() {
			$choice  = get_option( 'cpfm_opt_in_choice_cool_forms' );
			$options = get_option( 'cfef_usage_share_data' );

			if ( empty( $choice ) ) {
				return;
			}

			if ( empty( $options ) ) {
				wp_clear_scheduled_hook( 'cfl_extra_data_update' );

				if ( method_exists( 'cfefp_cronjob', 'cfefp_send_data' ) ) {
					wp_clear_scheduled_hook( 'cfefp_extra_data_update' );
				}
				return;
			}

			if ( ! wp_next_scheduled( 'cfl_extra_data_update' ) ) {
				if ( class_exists( CFL_cronjob::class ) && method_exists( CFL_cronjob::class, 'cfl_send_data' ) ) {
					CFL_cronjob::cfl_send_data();
				}
				wp_schedule_event( time(), 'every_30_days', 'cfl_extra_data_update' );
			}

			if ( class_exists( 'cfefp_cronjob' ) && method_exists( 'cfefp_cronjob', 'cfefp_send_data' ) ) {
				if ( ! wp_next_scheduled( 'cfefp_extra_data_update' ) ) {
					wp_schedule_event( time(), 'every_30_days', 'cfefp_extra_data_update' );
					\cfefp_cronjob::cfefp_send_data();
				}
			}
		}

		/**
		 * Basic XSS/SQL pattern gate for settings POST fields.
		 *
		 * Caller verifies nonce via check_admin_referer() before calling.
		 *
		 * @return bool False when invalid input is detected.
		 */
		public static function handle_form_submit() {
			$pattern = "/(<script|<\/script>|onerror=|onload=|eval\(|javascript:|SELECT |INSERT |DELETE |DROP |UPDATE |UNION )/i";

			$fields_to_validate = array(
				'cfefp_cdn_image',
				'cfefp_email_conditionally',
				'cfefp_redirect_conditionally',
				'cfefp_mailchimp_conditionally',
				'cfefp_webhook_conditionally',
				'cfefp_whatsapp_conditionally',
				'cfefp_getresponse_conditionally',
				'cfkef_country_code_api_key',
				'cfefp_cloudflare_site_key',
				'cfefp_cloudflare_secret_key',
				'cfefp_h_site_key',
				'cfefp_h_secret_key',
				'cfl_site_key_v2',
				'cfl_secret_key_v2',
				'cfl_site_key_v3',
				'cfl_secret_key_v3',
				'cfl_threshold_v3',
				'cfl_mailchimp_api_key',
				'cfl_getresponse_api_key',
			);

			foreach ( $fields_to_validate as $field ) {
				// Nonce verified in admin/views/settings.php before calling handle_form_submit().
				// phpcs:ignore WordPress.Security.NonceVerification.Missing
				if ( ! isset( $_POST[ $field ] ) || ! is_scalar( $_POST[ $field ] ) ) {
					continue;
				}
				// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				$value = sanitize_text_field( wp_unslash( (string) $_POST[ $field ] ) );
				if ( preg_match( $pattern, $value ) ) {
					return false;
				}
			}

			return true;
		}
	}
}
