<?php

namespace Cool_FormKit\Widgets\AtomicForm;

use ElementorPro\Plugin;
use Elementor\Utils as Elementor_Utils;
use ElementorPro\Modules\Forms\Classes\Ajax_Handler;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Handle_Atomic_Form_Submission {

    const NONCE_ACTION = 'elementor_pro_atomic_forms_send_form';

	private int $target_post_id = 0;

	private array $hidden_file_field_ids = [];

	private bool $ajax_response_sanitizer_active = false;

	private int $ajax_buffer_level = 0;

	public function __construct() {
		add_action( 'wp_ajax_elementor_pro_atomic_forms_send_form', [ $this, 'ajax_send_form' ], 1);
		add_action( 'wp_ajax_nopriv_elementor_pro_atomic_forms_send_form', [ $this, 'ajax_send_form' ], 1);
	}

    private function check_condition_rule( $field_value, string $operator, string $compare_value ): bool {
		$value_a = trim( html_entity_decode( $this->normalize_field_value_for_condition_check( $field_value ), ENT_QUOTES, 'UTF-8' ) );
		$value_b = trim( html_entity_decode( $compare_value, ENT_QUOTES, 'UTF-8' ) );

		return cfl_check_field_logic( $value_a, $operator, $value_b );
	}

    private function normalize_field_value_for_condition_check( $field_value ): string {
		if ( is_array( $field_value ) ) {
			$field_value = implode(
				',',
				array_map(
					static function ( $value ): string {
						return is_scalar( $value ) ? (string) $value : '';
					},
					$field_value
				)
			);
		}

		if ( ! is_scalar( $field_value ) ) {
			return '';
		}

		return (string) $field_value;
	}

    private function resolve_atomic_setting_value( array $settings, string $key, $default = '' ) {
		if ( ! array_key_exists( $key, $settings ) ) {
			return $default;
		}

		$value = $settings[ $key ];


		if ( is_array( $value ) && array_key_exists( 'value', $value ) ) {
			return $value['value'];
		}


		return $value;
	}

	private function resolve_atomic_bool_setting_value( array $settings, string $key, bool $default = false ): bool {
		$value = $this->resolve_atomic_setting_value( $settings, $key, $default );

		if ( is_bool( $value ) ) {
			return $value;
		}

		$parsed = filter_var( $value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE );
		return null === $parsed ? (bool) $value : $parsed;
	}

    private function collect_atomic_logic_rules( array $settings ): array {
		$raw_rules = $this->resolve_atomic_setting_value( $settings, 'cfef_repeater_data', [] );

		if ( empty( $raw_rules ) ) {
			$raw_rules = $this->resolve_atomic_setting_value( $settings, 'cfef_logic_repeater', [] );
		}

		if ( is_string( $raw_rules ) ) {
			$decoded_rules = json_decode( $raw_rules, true );
			$raw_rules = is_array( $decoded_rules ) ? $decoded_rules : [];
		}

		$rules = [];

		if ( is_array( $raw_rules ) && ! empty( $raw_rules ) ) {
			foreach ( $raw_rules as $rule ) {
				if ( ! is_array( $rule ) ) {
					continue;
				}


				$field_id = (string) $this->resolve_atomic_setting_value( $rule, 'cfef_logic_field_id', '' );
				$operator = (string) $this->resolve_atomic_setting_value( $rule, 'cfef_logic_field_is', '==' );
				$compare_value = (string) $this->resolve_atomic_setting_value( $rule, 'cfef_logic_compare_value', '' );

				if ( '' === $field_id ) {
					continue;
				}

				$rules[] = [
					'cfef_logic_field_id' => $field_id,
					'cfef_logic_field_is' => $operator,
					'cfef_logic_compare_value' => $compare_value,
				];
			}
		}

		if ( empty( $rules ) ) {
			$field_id = (string) $this->resolve_atomic_setting_value( $settings, 'cfef_logic_field_id', '' );
			if ( '' !== $field_id ) {
				$rules[] = [
					'cfef_logic_field_id' => $field_id,
					'cfef_logic_field_is' => (string) $this->resolve_atomic_setting_value( $settings, 'cfef_logic_field_is', '==' ),
					'cfef_logic_compare_value' => (string) $this->resolve_atomic_setting_value( $settings, 'cfef_logic_compare_value', '' ),
				];
			}
		}

		return $rules;
	}

	private function flatten_form_elements( array $elements ): array {
		$flattened = [];
		$stack = $elements;

		while ( ! empty( $stack ) ) {
			$element = array_shift( $stack );
			if ( ! is_array( $element ) ) {
				continue;
			}

			$flattened[] = $element;
			$children = $element['elements'] ?? [];
			if ( is_array( $children ) && ! empty( $children ) ) {
				$stack = array_merge( $children, $stack );
			}
		}

		return $flattened;
	}

    private function map_submitted_values_to_atomic_ids( array $form_fields, array $form_elements ): array {
		$submitted_by_widget_id = [];
		$mapped_values = [];

		foreach ( $form_fields as $field ) {
			if ( ! is_array( $field ) ) {
				continue;
			}

			$id = sanitize_text_field( $field['id'] ?? '' );
			if ( '' === $id ) {
				continue;
			}

			$submitted_by_widget_id[ $id ] = $field['value'] ?? '';
			$mapped_values[ $id ] = $field['value'] ?? '';
		}

		foreach ( $form_elements as $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}

			$element_id = sanitize_text_field( $element['id'] ?? '' );
			$settings = $element['settings'] ?? [];
			$name = sanitize_text_field( (string) $this->resolve_atomic_setting_value( $settings, 'name', '' ) );
			$css_id = sanitize_text_field( (string) $this->resolve_atomic_setting_value( $settings, '_cssid', '' ) );

			$matched_key = null;
			foreach ( [ $element_id, $css_id, $name ] as $candidate ) {
				if ( '' !== $candidate && array_key_exists( $candidate, $submitted_by_widget_id ) ) {
					$matched_key = $candidate;
					break;
				}
			}

			if ( null === $matched_key ) {
				continue;
			}

			$value = $submitted_by_widget_id[ $matched_key ];
			foreach ( [ $element_id, $css_id, $name ] as $alias ) {
				if ( '' !== $alias ) {
					$mapped_values[ $alias ] = $value;
				}
			}
		}

		return $mapped_values;
	}

	/**
	 * Resolve the atomic form element from the document once per submit.
	 *
	 * @param int    $post_id Post ID.
	 * @param string $form_id Form element ID.
	 * @return array|\WP_Error Form element array, WP_Error when document is missing, or empty array when form is not found.
	 */
	private function resolve_atomic_form_element( int $post_id, string $form_id ) {
		$document = Plugin::elementor()->documents->get( $post_id );

		if ( ! $document ) {
			return new \WP_Error(
				'document_not_found',
				__( 'Document not found', 'extensions-for-elementor-form' )
			);
		}

		$element_data = $document->get_elements_data();
		$form_element = Elementor_Utils::find_element_recursive( $element_data, $form_id );

		return is_array( $form_element ) ? $form_element : [];
	}

    private function get_condition_rules( int $post_id, string $form_id, array $form_fields, $form_element = null ) {
		if ( null === $form_element ) {
			$form_element = $this->resolve_atomic_form_element( $post_id, $form_id );
		}

		if ( is_wp_error( $form_element ) ) {
			return $form_element;
		}

		if ( empty( $form_element ) || empty( $form_element['elements'] ) || ! is_array( $form_element['elements'] ) ) {
			return [];
		}

		$elements = $this->flatten_form_elements( $form_element['elements'] );
		$field_values = $this->map_submitted_values_to_atomic_ids( $form_fields, $elements );
		$hidden_fields = [];

		foreach ( $elements as $element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}
			

			$settings = $element['settings'] ?? [];
			$logic_enabled = $this->resolve_atomic_bool_setting_value( $settings, 'cfef_logic', false );

			if ( ! $logic_enabled ) {
				continue;
			}

			$rules = $this->collect_atomic_logic_rules( $settings );
			if ( empty( $rules ) ) {
				continue;
			}

			$checks = [];
			foreach ( $rules as $rule ) {
				$source_field_id = sanitize_text_field( $rule['cfef_logic_field_id'] ?? '' );
				if ( '' === $source_field_id ) {
					continue;
				}

				$checks[] = $this->check_condition_rule(
					$field_values[ $source_field_id ] ?? '',
					(string) ( $rule['cfef_logic_field_is'] ?? '==' ),
					(string) ( $rule['cfef_logic_compare_value'] ?? '' )
				);
			}

			if ( empty( $checks ) ) {
				continue;
			}

			$fire_action = (string) $this->resolve_atomic_setting_value( $settings, 'cfef_logic_meet', 'All' );
			$display_mode = (string) $this->resolve_atomic_setting_value( $settings, 'cfef_logic_mode', 'show' );

			$should_show = cfl_evaluate_conditional_display( $checks, $fire_action, $display_mode );

			if ( ! $should_show ) {
				$hidden_fields[] = [
					'id'    => sanitize_text_field( $element['id'] ?? '' ),
					'cssid' => sanitize_text_field( (string) $this->resolve_atomic_setting_value( $settings, '_cssid', '' ) ),
					'name'  => sanitize_text_field( (string) $this->resolve_atomic_setting_value( $settings, 'name', '' ) ),
				];
			}
		}

        return $hidden_fields;

	}

	private function send_invalid_form_response(): void {

		wp_send_json_error( [
			'message' => Ajax_Handler::get_default_message( Ajax_Handler::INVALID_FORM, [] ),
		] );
	}

    private function is_nonce_valid( array $post_data ): bool {
		$nonce = $post_data['_nonce'] ?? '';

		if ( ! $nonce ) {
			return false;
		}

		return wp_verify_nonce( $nonce, self::NONCE_ACTION );
	}

	private function is_submittable_post( int $post_id ): bool {
		if ( $post_id <= 0 ) {
			return false;
		}

		$status = get_post_status( $post_id );
		if ( false === $status ) {
			return false;
		}

		if ( 'publish' !== $status && ! current_user_can( 'read_post', $post_id ) ) {
			return false;
		}

		if ( post_password_required( $post_id ) && ! current_user_can( 'read_post', $post_id ) ) {
			return false;
		}

		return true;
	}

	private function collect_hidden_identifiers( array $hidden_fields ): array {
		$hidden_ids = [];

		foreach ( $hidden_fields as $hidden_field ) {
			if ( ! is_array( $hidden_field ) ) {
				continue;
			}

			foreach ( [ 'id', 'cssid', 'name' ] as $key ) {
				$hidden_id = sanitize_text_field( $hidden_field[ $key ] ?? '' );
				if ( '' !== $hidden_id ) {
					$hidden_ids[] = $hidden_id;
				}
			}
		}

		return array_values( array_unique( $hidden_ids ) );
	}

	private function unset_hidden_post_indices( array $removed_indices ): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Caller verifies nonce before compacting.
		if ( ! isset( $_POST['form_fields'] ) || ! is_array( $_POST['form_fields'] ) ) {
			return;
		}

		$removed_lookup  = array_flip( $removed_indices );
		$new_post_fields = [];
		$index_map       = [];
		$new_index       = 0;

		// Re-index POST and FILES together so Elementor Pro's handlers stay aligned.
		// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Caller validates nonce; preserved values are passed intact to Elementor Pro.
		foreach ( $_POST['form_fields'] as $old_index => $field_data ) {
			if ( isset( $removed_lookup[ $old_index ] ) ) {
				continue;
			}
			$new_post_fields[ $new_index ] = $field_data;
			$index_map[ $old_index ]       = $new_index;
			++$new_index;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Preserved raw values handed to Elementor Pro handler.
		$_POST['form_fields'] = $new_post_fields;

		// phpcs:ignore WordPress.Security.NonceVerification.Missing -- Alignment of $_FILES branch indices only.
		if ( isset( $_FILES['form_fields'] ) && is_array( $_FILES['form_fields'] ) ) {
			foreach ( [ 'name', 'type', 'tmp_name', 'error', 'size' ] as $file_prop ) {
				// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
				if ( ! isset( $_FILES['form_fields'][ $file_prop ] ) || ! is_array( $_FILES['form_fields'][ $file_prop ] ) ) {
					continue;
				}

				$new_file_branch = [];
				foreach ( $index_map as $old_index => $mapped_index ) {
					// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
					if ( array_key_exists( $old_index, $_FILES['form_fields'][ $file_prop ] ) ) {
						// phpcs:ignore WordPress.Security.NonceVerification.Missing, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
						$new_file_branch[ $mapped_index ] = $_FILES['form_fields'][ $file_prop ][ $old_index ];
					}
				}
				// phpcs:ignore WordPress.Security.NonceVerification.Missing
				$_FILES['form_fields'][ $file_prop ] = $new_file_branch;
			}
		}
	}

	private function relax_hidden_file_upload_required( array &$elements ): bool {
		$changed = false;

		foreach ( $elements as &$element ) {
			if ( ! is_array( $element ) ) {
				continue;
			}

			if ( 'e-form-file-upload' === ( $element['widgetType'] ?? '' ) ) {
				$settings   = isset( $element['settings'] ) && is_array( $element['settings'] ) ? $element['settings'] : [];
				$candidates = [
					sanitize_text_field( (string) ( $element['id'] ?? '' ) ),
					sanitize_text_field( (string) $this->resolve_atomic_setting_value( $settings, '_cssid', '' ) ),
					sanitize_text_field( (string) $this->resolve_atomic_setting_value( $settings, 'name', '' ) ),
				];

				foreach ( $candidates as $candidate ) {
					if ( '' !== $candidate && in_array( $candidate, $this->hidden_file_field_ids, true ) ) {
						if ( isset( $element['settings'] ) && array_key_exists( 'required', $element['settings'] ) ) {
							unset( $element['settings']['required'] );
							$changed = true;
						}
						break;
					}
				}
			}

			if ( ! empty( $element['elements'] ) && is_array( $element['elements'] ) ) {
				if ( $this->relax_hidden_file_upload_required( $element['elements'] ) ) {
					$changed = true;
				}
			}
		}

		return $changed;
	}

	/**
	 * Relax required flag in memory on conditionally hidden file uploads so Elementor Pro File_Upload_Handler skips them.
	 *
	 * @param mixed  $value     Short-circuit metadata value.
	 * @param int    $object_id Post ID.
	 * @param string $meta_key  Meta key.
	 * @param bool   $single    Whether single meta value requested.
	 * @return mixed
	 */
	public function filter_hidden_required_file_upload_meta( $value, $object_id, $meta_key, $single ) {
		if ( (int) $object_id !== $this->target_post_id || '_elementor_data' !== $meta_key || empty( $this->hidden_file_field_ids ) ) {
			return $value;
		}

		remove_filter( 'get_post_metadata', [ $this, 'filter_hidden_required_file_upload_meta' ], 10 );
		$raw_meta = get_post_meta( (int) $object_id, '_elementor_data', true );
		add_filter( 'get_post_metadata', [ $this, 'filter_hidden_required_file_upload_meta' ], 10, 4 );

		if ( ! is_string( $raw_meta ) || '' === $raw_meta ) {
			return $value;
		}

		$elements = json_decode( $raw_meta, true );
		if ( ! is_array( $elements ) || ! $this->relax_hidden_file_upload_required( $elements ) ) {
			return $value;
		}

		$encoded = wp_json_encode( $elements );
		return is_string( $encoded ) ? [ $encoded ] : $value;
	}

	/**
	 * Redact internal action error details and normalize ID/config enumeration messages in Atomic AJAX JSON.
	 *
	 * @param array $decoded Decoded JSON payload emitted by Elementor Pro.
	 * @return array
	 */
	public function sanitize_atomic_ajax_response( array $decoded ): array {
		$enumeration_messages = [
			'Document not found',
			__( 'Document not found', 'elementor-pro' ),
			__( 'Document not found', 'extensions-for-elementor-form' ),
			'Form element not found',
			__( 'Form element not found', 'elementor-pro' ),
			'No actions configured for this form',
			__( 'No actions configured for this form', 'elementor-pro' ),
		];

		if ( empty( $decoded['success'] ) && isset( $decoded['data']['message'] ) && is_string( $decoded['data']['message'] ) ) {
			if ( in_array( $decoded['data']['message'], $enumeration_messages, true ) ) {
				return [
					'success' => false,
					'data'    => [
						'message' => Ajax_Handler::get_default_message( Ajax_Handler::INVALID_FORM, [] ),
					],
				];
			}
		}

		if ( isset( $decoded['data']['data']['actionResults'] ) && is_array( $decoded['data']['data']['actionResults'] ) ) {
			foreach ( $decoded['data']['data']['actionResults'] as $index => $action_result ) {
				if ( ! is_array( $action_result ) ) {
					continue;
				}

				if ( 'failed' === ( $action_result['status'] ?? '' ) && array_key_exists( 'error', $action_result ) ) {
					unset( $decoded['data']['data']['actionResults'][ $index ]['error'] );
				}
			}
		}

		return $decoded;
	}

	/**
	 * Filter wp_die AJAX handler so priority-10 Elementor Pro JSON can be sanitized before output.
	 *
	 * @param callable $handler Default AJAX die handler.
	 * @return callable
	 */
	public function filter_ajax_die_handler( $handler ) {
		return [ $this, 'handle_sanitized_ajax_die' ];
	}

	/**
	 * Clean buffered Elementor Pro JSON output and delegate to WordPress core AJAX die handler.
	 *
	 * @param string|int $message Die message.
	 * @param string     $title   Die title.
	 * @param array      $args    Die args.
	 */
	public function handle_sanitized_ajax_die( $message, $title = '', $args = [] ): void {
		remove_filter( 'wp_die_ajax_handler', [ $this, 'filter_ajax_die_handler' ], 999 );
		$this->ajax_response_sanitizer_active = false;

		$buffered = '';
		while ( ob_get_level() > $this->ajax_buffer_level ) {
			$chunk = ob_get_clean();
			if ( is_string( $chunk ) ) {
				$buffered = $chunk . $buffered;
			}
		}

		$decoded = '' !== $buffered ? json_decode( $buffered, true ) : null;
		if ( is_array( $decoded ) ) {
			$encoded = wp_json_encode( $this->sanitize_atomic_ajax_response( $decoded ) );
			if ( is_string( $encoded ) ) {
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Re-encoded sanitized JSON response for wp_send_json().
				echo $encoded;
			}
		} elseif ( '' !== $buffered ) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Passthrough of non-JSON output captured from priority-10 handler.
			echo $buffered;
		}

		_ajax_wp_die_handler( $message, $title, $args );
	}

	private function start_ajax_response_sanitizer(): void {
		if ( $this->ajax_response_sanitizer_active ) {
			return;
		}

		$this->ajax_buffer_level              = ob_get_level();
		$this->ajax_response_sanitizer_active = true;
		ob_start();
		add_filter( 'wp_die_ajax_handler', [ $this, 'filter_ajax_die_handler' ], 999 );
	}

	/**
	 * Strip conditionally hidden fields before Elementor Pro's priority-10 handler executes.
	 */
    public function ajax_send_form(): void {

		// phpcs:disable WordPress.Security.NonceVerification.Missing -- Nonce is validated below.
		$post_data = [
			'_nonce' => Elementor_Utils::get_super_global_value( $_POST, '_nonce' ),
			'post_id' => Elementor_Utils::get_super_global_value( $_POST, 'post_id' ),
			'form_id' => Elementor_Utils::get_super_global_value( $_POST, 'form_id' ),
		];
		// phpcs:disable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- Fields are unslashed here and sanitized per-field; kept raw for Elementor Pro priority-10 handler.
		$raw_form_fields = isset( $_POST['form_fields'] ) ? wp_unslash( $_POST['form_fields'] ) : [];
		// phpcs:enable WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		// phpcs:enable WordPress.Security.NonceVerification.Missing

		if ( ! $this->is_nonce_valid( $post_data ) ) {
			$this->send_invalid_form_response();
		}

		$post_id = absint( $post_data['post_id'] ?? 0 );
		$form_id = sanitize_text_field( $post_data['form_id'] ?? '' );

		if ( ! $post_id || '' === $form_id || ! is_array( $raw_form_fields ) || empty( $raw_form_fields ) ) {
			$this->send_invalid_form_response();
		}

		if ( ! $this->is_submittable_post( $post_id ) ) {
			$this->send_invalid_form_response();
		}

		$form_element = $this->resolve_atomic_form_element( $post_id, $form_id );
		if ( is_wp_error( $form_element ) || empty( $form_element ) ) {
			$this->send_invalid_form_response();
		}

		$hidden_fields = $this->get_condition_rules( $post_id, $form_id, $raw_form_fields, $form_element );
		if ( is_wp_error( $hidden_fields ) ) {
			$this->send_invalid_form_response();
		}

		$hidden_ids = $this->collect_hidden_identifiers( $hidden_fields );
		if ( ! empty( $hidden_ids ) ) {
			$this->target_post_id        = $post_id;
			$this->hidden_file_field_ids = $hidden_ids;
			if ( false === has_filter( 'get_post_metadata', [ $this, 'filter_hidden_required_file_upload_meta' ] ) ) {
				add_filter( 'get_post_metadata', [ $this, 'filter_hidden_required_file_upload_meta' ], 10, 4 );
			}
		} else {
			$this->target_post_id        = 0;
			$this->hidden_file_field_ids = [];
		}

		$filtered_fields = $this->validate_form_fields( $raw_form_fields, $hidden_fields );
		$removed_indices = array_keys( array_diff_key( $raw_form_fields, $filtered_fields ) );

		if ( ! empty( $removed_indices ) ) {
			$this->unset_hidden_post_indices( $removed_indices );
		}

		$this->start_ajax_response_sanitizer();

		// Hand off to Elementor Pro's priority-10 controller (Honeypot, reCAPTCHA, File Upload, Actions).
	}

    public function validate_form_fields( array $form_fields, array $hidden_fields ) {
		$hidden_ids = $this->collect_hidden_identifiers( $hidden_fields );
		if ( empty( $hidden_ids ) ) {
			return $form_fields;
		}

		foreach ( $form_fields as $index => $field ) {
			if ( ! is_array( $field ) ) {
				continue;
			}

			$field_id = sanitize_text_field( $field['id'] ?? '' );
			if ( '' !== $field_id && in_array( $field_id, $hidden_ids, true ) ) {
				unset( $form_fields[ $index ] );
			}
		}

		return $form_fields;
    }
}

