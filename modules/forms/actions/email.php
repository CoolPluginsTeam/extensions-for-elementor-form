<?php
namespace Cool_FormKit\Modules\Forms\Actions;

use Elementor\Controls_Manager;
use Cool_FormKit\Modules\Forms\Classes\Action_Base;
use Cool_FormKit\Modules\Forms\Components\Ajax_Handler;
use Cool_FormKit\Modules\Forms\Module;
use Cool_FormKit\Includes\Actions\Email_Header_Utils;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

require_once CFL_PLUGIN_PATH . 'includes/actions/email-header-utils.php';

class Email extends Action_Base {

	public function get_name(): string {
		return 'cool_email';
	}

	public function get_label(): string {
		return esc_html__( 'Email', 'extensions-for-elementor-form' );
	}

	public function register_settings_section( $widget ) {
		$widget->start_controls_section(
			$this->get_control_id( 'section_email' ),
			[
				'label' => $this->get_label(),
				'tab' => Controls_Manager::TAB_CONTENT,
				'condition' => [
					'submit_actions' => $this->get_name(),
				],
			]
		);

		$widget->add_control(
			$this->get_control_id( 'email_to' ),
			[
				'label' => esc_html__( 'To', 'extensions-for-elementor-form' ),
				'type' => Controls_Manager::TEXT,
				'default' => get_option( 'admin_email' ),
				'ai' => [
					'active' => false,
				],
				'placeholder' => get_option( 'admin_email' ),
				'label_block' => true,
				'title' => esc_html__( 'Separate emails with commas', 'extensions-for-elementor-form' ),
				'render_type' => 'none',
				'dynamic' => [
					'active' => true,
				],
			]
		);

		/* translators: %s: Site title. */
		$default_message = sprintf( esc_html__( 'New message from [%s]', 'extensions-for-elementor-form' ), get_bloginfo( 'name' ) );

		$widget->add_control(
			$this->get_control_id( 'email_subject' ),
			[
				'label' => esc_html__( 'Subject', 'extensions-for-elementor-form' ),
				'type' => Controls_Manager::TEXT,
				'default' => $default_message,
				'ai' => [
					'active' => false,
				],
				'placeholder' => $default_message,
				'label_block' => true,
				'render_type' => 'none',
				'dynamic' => [
					'active' => true,
				],
			]
		);

		$widget->add_control(
			$this->get_control_id( 'email_content' ),
			[
				'label' => esc_html__( 'Message', 'extensions-for-elementor-form' ),
				'type' => Controls_Manager::TEXTAREA,
				'default' => '[all-fields]',
				'ai' => [
					'active' => false,
				],
				'placeholder' => '[all-fields]',
				'description' => sprintf(
					/* translators: %s: The [all-fields] shortcode. */
					esc_html__( 'By default, all form fields are sent via %s shortcode. To customize sent fields, copy the shortcode that appears inside each field and paste it above.', 'extensions-for-elementor-form' ),
					'<code>[all-fields]</code>'
				),
				'render_type' => 'none',
				'dynamic' => [
					'active' => true,
				],
			]
		);

		$site_domain = Module::get_site_domain();

		$widget->add_control(
			$this->get_control_id( 'email_from' ),
			[
				'label' => esc_html__( 'From Email', 'extensions-for-elementor-form' ),
				'type' => Controls_Manager::TEXT,
				'default' => 'email@' . $site_domain,
				'ai' => [
					'active' => false,
				],
				'render_type' => 'none',
				'dynamic' => [
					'active' => true,
				],
			]
		);

		$widget->add_control(
			$this->get_control_id( 'email_from_name' ),
			[
				'label' => esc_html__( 'From Name', 'extensions-for-elementor-form' ),
				'type' => Controls_Manager::TEXT,
				'default' => get_bloginfo( 'name' ),
				'ai' => [
					'active' => false,
				],
				'render_type' => 'none',
				'dynamic' => [
					'active' => true,
				],
			]
		);

		$widget->add_control(
			$this->get_control_id( 'email_reply_to' ),
			[
				'label' => esc_html__( 'Reply-To', 'extensions-for-elementor-form' ),
				'type' => Controls_Manager::SELECT,
				'options' => [
					'' => '',
				],
				'render_type' => 'none',
			]
		);

		$widget->add_control(
			$this->get_control_id( 'email_to_cc' ),
			[
				'label' => esc_html__( 'Cc', 'extensions-for-elementor-form' ),
				'type' => Controls_Manager::TEXT,
				'default' => '',
				'ai' => [
					'active' => false,
				],
				'title' => esc_html__( 'Separate emails with commas', 'extensions-for-elementor-form' ),
				'render_type' => 'none',
				'dynamic' => [
					'active' => true,
				],
			]
		);

		$widget->add_control(
			$this->get_control_id( 'email_to_bcc' ),
			[
				'label' => esc_html__( 'Bcc', 'extensions-for-elementor-form' ),
				'type' => Controls_Manager::TEXT,
				'default' => '',
				'ai' => [
					'active' => false,
				],
				'title' => esc_html__( 'Separate emails with commas', 'extensions-for-elementor-form' ),
				'render_type' => 'none',
				'dynamic' => [
					'active' => true,
				],
			]
		);

		$widget->add_control(
			$this->get_control_id( 'form_metadata' ),
			[
				'label' => esc_html__( 'Meta Data', 'extensions-for-elementor-form' ),
				'type' => Controls_Manager::SELECT2,
				'multiple' => true,
				'label_block' => true,
				'separator' => 'before',
				'default' => [
					'date',
					'time',
					'page_url',
					'user_agent',
					'remote_ip',
					'credit',
				],
				'options' => [
					'date' => esc_html__( 'Date', 'extensions-for-elementor-form' ),
					'time' => esc_html__( 'Time', 'extensions-for-elementor-form' ),
					'page_url' => esc_html__( 'Page URL', 'extensions-for-elementor-form' ),
					'user_agent' => esc_html__( 'User Agent', 'extensions-for-elementor-form' ),
					'remote_ip' => esc_html__( 'Remote IP', 'extensions-for-elementor-form' ),
					'credit' => esc_html__( 'Credit', 'extensions-for-elementor-form' ),
				],
				'render_type' => 'none',
			]
		);

		$widget->add_control(
			$this->get_control_id( 'email_content_type' ),
			[
				'label' => esc_html__( 'Send As', 'extensions-for-elementor-form' ),
				'type' => Controls_Manager::SELECT,
				'default' => 'html',
				'render_type' => 'none',
				'options' => [
					'html' => esc_html__( 'HTML', 'extensions-for-elementor-form' ),
					'plain' => esc_html__( 'Plain', 'extensions-for-elementor-form' ),
				],
			]
		);

		$widget->end_controls_section();
	}

	public function on_export( $element ) {
		$controls_to_unset = [
			'email_to',
			'email_from',
			'email_from_name',
			'email_subject',
			'email_reply_to',
			'email_to_cc',
			'email_to_bcc',
		];

		foreach ( $controls_to_unset as $base_id ) {
			$control_id = $this->get_control_id( $base_id );
			unset( $element['settings'][ $control_id ] );
		}

		return $element;
	}

	public function run( $record, $ajax_handler ) {
		$settings = $record->get( 'form_settings' );
		$send_html = 'plain' !== $settings[ $this->get_control_id( 'email_content_type' ) ];
		$line_break = $send_html ? '<br>' : "\n";

		$fields = [
			'email_to' => get_option( 'admin_email' ),
			/* translators: %s: Site title. */
			'email_subject' => sprintf( esc_html__( 'New message from [%s]', 'extensions-for-elementor-form' ), get_bloginfo( 'name' ) ),
			'email_from_name' => get_bloginfo( 'name' ),
			'email_from' => get_bloginfo( 'admin_email' ),
			'email_reply_to' => 'noreply@' . Module::get_site_domain(),
			'email_to_cc' => '',
			'email_to_bcc' => '',
		];
		// 'email_content' is handled separately below, in a safe order.

		foreach ( $fields as $key => $default ) {
			$setting = trim( $settings[ $this->get_control_id( $key ) ] );
			$setting = $record->replace_setting_shortcodes( $setting );
			if ( ! empty( $setting ) ) {
				$fields[ $key ] = $setting;
			}
		}

		$email_reply_to = $this->get_reply_to( $record, $fields );

		$raw_email_content = trim( $settings[ $this->get_control_id( 'email_content' ) ] );

		
		if ( empty( $raw_email_content ) ) {
			$raw_email_content = '[all-fields]';
		}
		$fields['email_content'] = $this->replace_content_shortcodes( $raw_email_content, $record, $line_break );

		$email_meta = '';

		$form_metadata_settings = $settings[ $this->get_control_id( 'form_metadata' ) ];

		foreach ( $record->get( 'meta' ) as $id => $field ) {
			if ( in_array( $id, $form_metadata_settings, true ) ) {
				$email_meta .= $this->field_formatted( $field ) . $line_break;
			}
		}

		if ( ! empty( $email_meta ) ) {
			$fields['email_content'] .= $line_break . '---' . $line_break . $line_break . $email_meta;
		}

		$fields['email_from_name'] = Email_Header_Utils::strip_header_breaks( $fields['email_from_name'] );
		$fields['email_from']      = Email_Header_Utils::sanitize_from_email( $fields['email_from'], get_bloginfo( 'admin_email' ) );
		$email_reply_to            = Email_Header_Utils::sanitize_from_email( $email_reply_to, 'noreply@' . Module::get_site_domain() );

		$max_recipients = max( 1, (int) apply_filters( 'cfl_max_recipients', 5 ) );
		$raw_to         = (string) ( $settings[ $this->get_control_id( 'email_to' ) ] ?? '' );
		$to_emails      = Email_Header_Utils::sanitize_email_list( $fields['email_to'] );
		if ( false !== strpos( $raw_to, '[field' ) ) {
			$to_emails = array_slice( $to_emails, 0, $max_recipients );
		}
		if ( empty( $to_emails ) ) {
			$admin_email = (string) get_option( 'admin_email' );
			$to_emails   = is_email( $admin_email ) ? array( $admin_email ) : array();
		}

		$headers = sprintf( 'From: %s <%s>' . "\r\n", $fields['email_from_name'], $fields['email_from'] );
		$headers .= sprintf( 'Reply-To: %s' . "\r\n", $email_reply_to );

		if ( $send_html ) {
			$headers .= 'Content-Type: text/html; charset=UTF-8' . "\r\n";
		}

		$raw_cc    = (string) ( $settings[ $this->get_control_id( 'email_to_cc' ) ] ?? '' );
		$cc_emails = Email_Header_Utils::sanitize_email_list( $fields['email_to_cc'] );
		if ( false !== strpos( $raw_cc, '[field' ) ) {
			$cc_emails = array_slice( $cc_emails, 0, $max_recipients );
		}
		$cc_header = Email_Header_Utils::build_cc_header( implode( ',', $cc_emails ) );

		$email_sent = wp_mail(
			$to_emails,
			$fields['email_subject'],
			$fields['email_content'],
			$headers . $cc_header,
		);

		$raw_bcc    = (string) ( $settings[ $this->get_control_id( 'email_to_bcc' ) ] ?? '' );
		$bcc_emails = Email_Header_Utils::sanitize_email_list( $fields['email_to_bcc'] );
		if ( false !== strpos( $raw_bcc, '[field' ) ) {
			$bcc_emails = array_slice( $bcc_emails, 0, $max_recipients );
		}
		foreach ( $bcc_emails as $bcc_email ) {
			wp_mail(
				$bcc_email,
				$fields['email_subject'],
				$fields['email_content'],
				$headers,
			);
		}

		if ( ! $email_sent ) {
			$message = Ajax_Handler::get_default_message( Ajax_Handler::SERVER_ERROR, $settings );

			$ajax_handler->add_error_message( $message );

			throw new \Exception( esc_html( $message ) );
		}
	}

	private function field_formatted( $field ) {
		$formatted = '';
		if ( ! empty( $field['title'] ) ) {
			$formatted = sprintf( '%s: %s', $field['title'], $field['value'] );
		} elseif ( ! empty( $field['value'] ) ) {
			$formatted = sprintf( '%s', $field['value'] );
		}

		return $formatted;
	}

	// Allow overwrite the control_id with a prefix, @see Email2
	protected function get_control_id( $control_id ) {
		return $control_id;
	}

	protected function get_reply_to( $record, $fields ) {
		$email_reply_to  = '';

		if ( ! empty( $fields['email_reply_to'] ) ) {
			$sent_data = $record->get( 'sent_data' );
			foreach ( $record->get( 'fields' ) as $field_index => $field ) {
				if ( $field_index === $fields['email_reply_to'] && ! empty( $sent_data[ $field_index ] ) && is_email( $sent_data[ $field_index ] ) ) {
					$email_reply_to = $sent_data[ $field_index ];
					break;
				}
			}
		}

		return $email_reply_to;
	}

	/**
	 * @param string      $email_content
	 * @param \Cool_FormKit\Modules\Forms\Classes\Form_Record $record
	 *
	 * @return string
	 */
	private function replace_content_shortcodes( $email_content, $record, $line_break ) {
		// Run do_shortcode() on the admin-authored template first, before any
		// submitted field value is substituted into it, so a submitted value
		// can never be interpreted and executed as a shortcode.
		$email_content = do_shortcode( $email_content );
		$all_fields_shortcode = '[all-fields]';

		if ( false !== strpos( $email_content, $all_fields_shortcode ) ) {
			$text = '';
			foreach ( $record->get( 'fields' ) as $field ) {

				$formatted = $this->field_formatted( $field );
				if ( ( 'textarea' === $field['type'] ) && ( '<br>' === $line_break ) ) {
					$formatted = str_replace( [ "\r\n", "\n", "\r" ], '<br />', $formatted );
				}

				$text .= $formatted . $line_break;
			}

			$email_content = str_replace( $all_fields_shortcode, $text, $email_content );

		}

		// Substitute [field id="..."] placeholders with the submitted value
		// AFTER do_shortcode() has already run, so the value lands as literal
		// text and cannot be executed as a shortcode.
		$email_content = $record->replace_setting_shortcodes( $email_content );

		return $email_content;
	}
}
