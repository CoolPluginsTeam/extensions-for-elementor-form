<?php
namespace Cool_FormKit\Modules\Forms\Fields;

use Cool_FormKit\Modules\Forms\Classes;
use Cool_FormKit\Modules\Forms\Components\Ajax_Handler;
use Elementor\Controls_Manager;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly
}

class Date extends Field_Base {
	public $depended_scripts = [
		'flatpickr',
		'handle-date-pickr',
	];

	public $depended_styles = [
		'flatpickr',
	];

	public function get_type() {
		return 'date';
	}

	public function get_name() {
		return esc_html__( 'Date', 'extensions-for-elementor-form' );
	}


	public function render( $item, $item_index, $form ) {
		// Use the Material Design input class and add any additional classes.
		$settings = $form->get_settings();

		$form->add_render_attribute( 'input' . $item_index, 'class', 'mdc-text-field__input cool-form-date-field' );
		$form->add_render_attribute( 'input' . $item_index, 'pattern', '[0-9]{4}-[0-9]{2}-[0-9]{2}' );
		if ( isset( $item['use_native_date'] ) && 'yes' === $item['use_native_date'] ) {
			$form->add_render_attribute( 'input' . $item_index, 'class', 'cool-form-use-native' );
		}
		if ( ! empty( $item['min_date'] ) ) {
			$form->add_render_attribute( 'input' . $item_index, 'min', esc_attr( $item['min_date'] ) );
		}
		if ( ! empty( $item['max_date'] ) ) {
			$form->add_render_attribute( 'input' . $item_index, 'max', esc_attr( $item['max_date'] ) );
		}
		?>
		<label class="cool-form-text mdc-text-field mdc-text-field--outlined <?php echo ($item['field_label'] === '' || empty($settings['show_labels'])) ? 'mdc-text-field--no-label' : '' ?> cool-field-size-<?php echo esc_attr($settings['input_size']); ?>">
			<span class="mdc-notched-outline">
				<span class="mdc-notched-outline__leading"></span>
				<span class="mdc-notched-outline__notch">
					<?php if($item['field_label'] !== '' && !empty($settings['show_labels'])){?>
						<span class="mdc-floating-label" id="date-label-<?php echo esc_attr( $item_index ); ?>">
							<?php echo esc_html( $item['field_label'] ); ?>
						</span>
					<?php
					}
					?>
				</span>
				<span class="mdc-notched-outline__trailing"></span>
			</span>
			<input type="date" <?php $form->print_render_attribute_string( 'input' . $item_index ); ?> value="<?php echo isset($item['field_value']) ? esc_attr($item['field_value']) : ''; ?>">

			<i aria-hidden="true" class="material-icons mdc-text-field__icon mdc-text-field__icon--trailing cool-date-error-icon" style="display:none">error</i>
		</label>
		<div class="mdc-text-field-helper-line">
  			<div class="mdc-text-field-helper-text" id="cool-date-error" aria-hidden="true"></div>
		</div>
		<?php
	}	

	public function update_controls( $widget ) {
		$elementor = parent::elementor();

		$control_data = $elementor->controls_manager->get_control_from_stack( $widget->get_unique_name(), 'form_fields' );

		if ( is_wp_error( $control_data ) ) {
			return;
		}

		$field_controls = [
			'min_date' => [
				'name' => 'min_date',
				'label' => esc_html__( 'Min. Date', 'extensions-for-elementor-form' ),
				'type' => Controls_Manager::DATE_TIME,
				'condition' => [
					'field_type' => $this->get_type(),
				],
				'label_block' => false,
				'picker_options' => [
					'enableTime' => false,
				],
				'tab' => 'content',
				'inner_tab' => 'form_fields_content_tab',
				'tabs_wrapper' => 'form_fields_tabs',
			],
			'max_date' => [
				'name' => 'max_date',
				'label' => esc_html__( 'Max. Date', 'extensions-for-elementor-form' ),
				'type' => Controls_Manager::DATE_TIME,
				'condition' => [
					'field_type' => $this->get_type(),
				],
				'label_block' => false,
				'picker_options' => [
					'enableTime' => false,
				],
				'tab' => 'content',
				'inner_tab' => 'form_fields_content_tab',
				'tabs_wrapper' => 'form_fields_tabs',
			],
			'use_native_date' => [
				'name' => 'use_native_date',
				'label' => esc_html__( 'Native HTML5', 'extensions-for-elementor-form' ),
				'type' => Controls_Manager::SWITCHER,
				'condition' => [
					'field_type' => $this->get_type(),
				],
				'tab' => 'content',
				'inner_tab' => 'form_fields_content_tab',
				'tabs_wrapper' => 'form_fields_tabs',
			],
		];

		foreach ( $control_data['fields'] as $index => $field ) {
			if ( 'placeholder' !== $field['name'] ) {
				continue;
			}
			foreach ( $field['conditions']['terms'] as $condition_index => $terms ) {
				if ( ! isset( $terms['name'] ) || 'field_type' !== $terms['name'] || ! isset( $terms['operator'] ) || 'in' !== $terms['operator'] ) {
					continue;
				}
				$control_data['fields'][ $index ]['conditions']['terms'][ $condition_index ]['value'][] = $this->get_type();
				break;
			}
			break;
		}

		$control_data['fields'] = $this->inject_field_controls( $control_data['fields'], $field_controls );
		$widget->update_control( 'form_fields', $control_data );
	}

	public function validation( $field, Classes\Form_Record $record, Ajax_Handler $ajax_handler ) {
		if ( empty( $field['value'] ) ) {
			return;
		}

		$date = \DateTime::createFromFormat( '!Y-m-d', $field['value'] );
		if ( ! $date || $date->format( 'Y-m-d' ) !== $field['value'] ) {
			$ajax_handler->add_error( $field['id'], esc_html__( 'Invalid date.', 'extensions-for-elementor-form' ) );
			return;
		}

		$search_id   = $field['id'];
		$form_fields = isset( $record->form_settings['form_fields'] ) ? $record->form_settings['form_fields'] : [];

		foreach ( $form_fields as $field_data ) {
			if ( isset( $field_data['custom_id'] ) && $field_data['custom_id'] === $search_id ) {
				if ( ! empty( $field_data['min_date'] ) ) {
					$min_date = \DateTime::createFromFormat( '!Y-m-d', substr( $field_data['min_date'], 0, 10 ) );
					if ( ! $min_date && strtotime( $field_data['min_date'] ) ) {
						$min_date = ( new \DateTime() )->setTimestamp( strtotime( $field_data['min_date'] ) )->setTime( 0, 0, 0 );
					}
					if ( $min_date && $date < $min_date ) {
						/* translators: %s: The minimum allowed date. */
						$ajax_handler->add_error( $field['id'], sprintf( esc_html__( 'The date must be on or after %s.', 'extensions-for-elementor-form' ), $min_date->format( 'Y-m-d' ) ) );
					}
				}

				if ( ! empty( $field_data['max_date'] ) ) {
					$max_date = \DateTime::createFromFormat( '!Y-m-d', substr( $field_data['max_date'], 0, 10 ) );
					if ( ! $max_date && strtotime( $field_data['max_date'] ) ) {
						$max_date = ( new \DateTime() )->setTimestamp( strtotime( $field_data['max_date'] ) )->setTime( 0, 0, 0 );
					}
					if ( $max_date && $date > $max_date ) {
						/* translators: %s: The maximum allowed date. */
						$ajax_handler->add_error( $field['id'], sprintf( esc_html__( 'The date must be on or before %s.', 'extensions-for-elementor-form' ), $max_date->format( 'Y-m-d' ) ) );
					}
				}
				break;
			}
		}
	}
}
