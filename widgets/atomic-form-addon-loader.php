<?php
namespace Cool_FormKit\Widgets;
use Cool_FormKit\Widgets\AtomicForm\Atomic_Form;
use Cool_FormKit\Widgets\AtomicForm\Checkbox\Checkbox;
use Cool_FormKit\Widgets\AtomicForm\Input\Input;
use Cool_FormKit\Widgets\AtomicForm\Textarea\Textarea;
use Cool_FormKit\Widgets\AtomicForm\Radio_Button\Radio_Button;
use Cool_FormKit\Widgets\AtomicForm\Select\Select;
use Cool_FormKit\Widgets\AtomicForm\Date_Picker\Date_Picker;
use Cool_FormKit\Widgets\AtomicForm\Time_Picker\Time_Picker;
use Cool_FormKit\Widgets\AtomicForm\File_Upload\File_Upload;
use Elementor\Elements_Manager;
use Elementor\Plugin as Elementor_Plugin;
use Elementor\Utils as Elementor_Utils;
use Elementor\Widgets_Manager;
use ElementorPro\Modules\AtomicForm\Actions\Action_Runner;
use Cool_FormKit\Widgets\AtomicForm\Actions\AtomicForm_Whatsapp_Redirect;
use Cool_FormKit\Widgets\AtomicForm\Handle_Atomic_Form_Submission;

if ( ! defined( 'ABSPATH' ) ) { exit; }
class Atomic_Form_Addon_Loader {


    private static $instance = null;

    protected $version;

    public static function get_instance() {
        if (null == self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {

        if ( ! $this->are_atomic_form_experiments_active() ) {
            return;
        }

        $this->version = CFL_VERSION;

        add_filter('elementor/widgets/register', [$this, 'register_widgets'], 999);
        add_action( 'elementor/elements/elements_registered', [ $this, 'register_extended_atomic_form' ], 20 );
        add_action('elementor/frontend/before_enqueue_scripts', [$this, 'enqueue_frontend_scripts']);

        add_action('elementor/editor/after_enqueue_scripts', [$this, 'enqueue_editor_scripts']);

        add_action('elementor_pro/atomic_forms/actions/register', [$this, 'register_new_form_actions']);

		if ( \CFL_Elements::is_enabled( 'whatsapp_redirect' ) || \CFL_Elements::is_enabled( 'conditional_logic' ) ) {
			new Handle_Atomic_Form_Submission();
		}
    }

    /**
     * Elementor 4.0+ and experiments: Atomic Widgets (`e_atomic_elements`) plus Pro Atomic Form (`e_pro_atomic_form`).
     *
     * @see \Elementor\Modules\AtomicWidgets\Module::EXPERIMENT_NAME
     * @see \ElementorPro\Modules\AtomicForm\Module::is_experiment_active()
     */
    private function are_atomic_form_experiments_active(): bool {
        if ( ! defined( 'ELEMENTOR_VERSION' ) || ! version_compare( ELEMENTOR_VERSION, CFL_MIN_ELEMENTOR_ATOMIC_FORM_VERSION, '>=' ) ) {
            return false;
        }

        $experiments = Elementor_Plugin::$instance->experiments ?? null;
        if ( ! $experiments || ! method_exists( $experiments, 'is_feature_active' ) ) {
            return false;
        }

        return $experiments->is_feature_active( 'e_atomic_elements' )
            && $experiments->is_feature_active( 'e_pro_atomic_form' );
    }

    private function is_conditional_pro_atomic_active(): bool {
        return is_plugin_active( 'conditional-fields-for-elementor-form-pro/class-conditional-fields-for-elementor-form-pro.php' )
            && class_exists( '\\Conditional_Field_Pro\\Widgets\\Atomic_Form_Addon_Loader' );
    }

    public function enqueue_editor_scripts() {
        $pro_atomic_active = $this->is_conditional_pro_atomic_active();

        if(\CFL_Elements::is_enabled('conditional_logic') && ! $pro_atomic_active){

            wp_register_script('cfl-atomic-form-handle-conditional-repeater', CFL_PLUGIN_URL . 'assets/atomic-form/js/handle-conditional-repeater.js', array( 'jquery', 'elementor-editor'), $this->version, true);

            if (! wp_script_is('cfl-atomic-form-handle-conditional-repeater', 'enqueued') && ! wp_script_is('cfl-atomic-form-handle-conditional-repeater', 'done')) {
                wp_enqueue_script( 'cfl-atomic-form-handle-conditional-repeater' );
            }

            wp_register_style('cfl-atomic-form-conditional-repeater-style', CFL_PLUGIN_URL . 'assets/atomic-form/css/atomic-form-conditional-repeater.min.css', array(), CFL_VERSION, 'all');
            if (! wp_style_is('cfl-atomic-form-conditional-repeater-style', 'enqueued') && ! wp_style_is('cfl-atomic-form-conditional-repeater-style', 'done')) {
                wp_enqueue_style('cfl-atomic-form-conditional-repeater-style');
            }
        }


        if(\CFL_Elements::is_enabled('whatsapp_redirect') && ! ( $pro_atomic_active && \CFL_Elements::is_enabled('conditional_whatsapp_redirect') )){

            wp_register_script('cfl-atomic-form-handle-whatsapp-redirect-editor', CFL_PLUGIN_URL . 'assets/atomic-form/js/handle-whatsapp-redirect-editor.js', array( 'jquery', 'elementor-editor'), $this->version, true);
            if (! wp_script_is('cfl-atomic-form-handle-whatsapp-redirect-editor', 'enqueued') && ! wp_script_is('cfl-atomic-form-handle-whatsapp-redirect-editor', 'done')) {
                wp_enqueue_script('cfl-atomic-form-handle-whatsapp-redirect-editor');
            }
        }

        if(\CFL_Elements::is_enabled('country_code')){

            wp_register_script('cfl-atomic-form-handle-country-editor', CFL_PLUGIN_URL . 'assets/atomic-form/js/handle-country-editor.js', array( 'jquery', 'elementor-editor'), $this->version, true);

            wp_localize_script('cfl-atomic-form-handle-country-editor', 'cflCountryEditorData', array(
                'controlDescriptions' => array(
                    __('Default Country (e.g. in, us)', 'extensions-for-elementor-form') => __('Set default country code in tel field, like "in" for India.', 'extensions-for-elementor-form'),
                    __('Only Countries (comma separated)', 'extensions-for-elementor-form') => __('Display only these countries as comma separated values, e.g. ca,in,us,gb.', 'extensions-for-elementor-form'),
                    __('Exclude Countries', 'extensions-for-elementor-form') => __('Exclude countries using comma separated values, e.g. af,pk.', 'extensions-for-elementor-form'),
                    __('Strict Mode', 'extensions-for-elementor-form') => __('Allow only numeric characters and an optional leading plus while typing, and cap input length at the maximum valid number length.', 'extensions-for-elementor-form'),
                ),
            ));

            if (! wp_script_is('cfl-atomic-form-handle-country-editor', 'enqueued') && ! wp_script_is('cfl-atomic-form-handle-country-editor', 'done')) {
                wp_enqueue_script('cfl-atomic-form-handle-country-editor');
            }

            wp_register_style('cfl-atomic-form-country-editor-style', CFL_PLUGIN_URL . 'assets/atomic-form/css/country-editor-style.css', array(), CFL_VERSION, 'all');
            if (! wp_style_is('cfl-atomic-form-country-editor-style', 'enqueued') && ! wp_style_is('cfl-atomic-form-country-editor-style', 'done')) {
                wp_enqueue_style('cfl-atomic-form-country-editor-style');
            }
        }
    }

    

    public function register_new_form_actions($action_runner_class){
        if(\CFL_Elements::is_enabled('whatsapp_redirect')){
            
            require_once CFL_PLUGIN_PATH . 'widgets/atomic-form/actions/atomic-form-whatsapp-redirect.php';
    
            if (is_string($action_runner_class) && method_exists($action_runner_class, 'register_action')) {
                $action_runner_class::register_action(new AtomicForm_Whatsapp_Redirect());
                return;
            }
    
            Action_Runner::register_action(new AtomicForm_Whatsapp_Redirect());
        }
    }

    public function register_widgets( Widgets_Manager $widgets_manager ) {

        if ( ! get_option( 'cfkef_enable_atomic_form', true ) ) {
            return;
        }

        if ( ! $this->are_atomic_form_experiments_active() ) {
            return;
        }

        $this->register_conditional_atomic_widget(
            $widgets_manager,
            'e-form-input',
            \ElementorPro\Modules\AtomicForm\Input\Input::class,
            CFL_PLUGIN_PATH . 'widgets/atomic-form/input/input.php',
            Input::class
        );
        $this->register_conditional_atomic_widget(
            $widgets_manager,
            'e-form-textarea',
            \ElementorPro\Modules\AtomicForm\Textarea\Textarea::class,
            CFL_PLUGIN_PATH . 'widgets/atomic-form/textarea/textarea.php',
            Textarea::class
        );
        $this->register_conditional_atomic_widget(
            $widgets_manager,
            'e-form-checkbox',
            \ElementorPro\Modules\AtomicForm\Checkbox\Checkbox::class,
            CFL_PLUGIN_PATH . 'widgets/atomic-form/checkbox/checkbox.php',
            Checkbox::class
        );
        $this->register_conditional_atomic_widget(
            $widgets_manager,
            'e-form-radio-button',
            \ElementorPro\Modules\AtomicForm\Radio_Button\Radio_Button::class,
            CFL_PLUGIN_PATH . 'widgets/atomic-form/radio-button/radio-button.php',
            Radio_Button::class
        );
        $this->register_conditional_atomic_widget(
            $widgets_manager,
            'e-form-date-picker',
            \ElementorPro\Modules\AtomicForm\Date_Picker\Date_Picker::class,
            CFL_PLUGIN_PATH . 'widgets/atomic-form/date-picker/date-picker.php',
            Date_Picker::class
        );
        $this->register_conditional_atomic_widget(
            $widgets_manager,
            'e-form-time-picker',
            \ElementorPro\Modules\AtomicForm\Time_Picker\Time_Picker::class,
            CFL_PLUGIN_PATH . 'widgets/atomic-form/time-picker/time-picker.php',
            Time_Picker::class
        );
        $this->register_conditional_atomic_widget(
            $widgets_manager,
            'e-form-file-upload',
            \ElementorPro\Modules\AtomicForm\File_Upload\File_Upload::class,
            CFL_PLUGIN_PATH . 'widgets/atomic-form/file-upload/file-upload.php',
            File_Upload::class
        );
        $this->register_conditional_atomic_widget(
            $widgets_manager,
            'e-form-select',
            \ElementorPro\Modules\AtomicForm\Select\Select::class,
            CFL_PLUGIN_PATH . 'widgets/atomic-form/select/select.php',
            Select::class
        );

    }

    /**
     * Replace an Elementor Pro atomic form widget when its base class is available.
     */
    private function register_conditional_atomic_widget(
        Widgets_Manager $widgets_manager,
        string $widget_type,
        string $parent_class,
        string $file,
        string $class
    ): void {
        if ( ! class_exists( $parent_class ) ) {
            return;
        }

        $widgets_manager->unregister( $widget_type );
        require_once $file;

        if ( ! class_exists( $class ) ) {
            return;
        }

        $widgets_manager->register( new $class() );
    }

	/**
	 * Replace core e-form with an extended Atomic Form (extra controls / props).
	 */
	public function register_extended_atomic_form( Elements_Manager $elements_manager ) {

        if(get_option('cfkef_enable_atomic_form', true)){

            if ( ! Elementor_Utils::has_pro() ) {
                return;
            }

            if ( ! $this->are_atomic_form_experiments_active() ) {
                return;
            }
    
            $experiments = Elementor_Plugin::$instance->experiments;
            if ( ! $experiments || ! $experiments->is_feature_active( 'e_pro_atomic_form' ) ) {
                return;
            }
    
            if ( ! $elements_manager->get_element_types( 'e-form' ) ) {
                return;
            }

            if ( ! class_exists( \Elementor\Modules\AtomicWidgets\Elements\Atomic_Form\Atomic_Form::class ) ) {
                return;
            }
    
            require_once CFL_PLUGIN_PATH . 'widgets/atomic-form/atomic-form.php';

            if ( ! class_exists( Atomic_Form::class ) ) {
                return;
            }
    
            $elements_manager->unregister_element_type( 'e-form' );
            $elements_manager->register_element_type( new Atomic_Form() );
        }

	}

    /**
     * Mask scripts are normally registered by FME_Plugin when "form input mask" is enabled.
     * Atomic form masks still need them, so register here if missing.
     */
    private function ensure_fme_mask_assets_registered() {


        if ( ! Elementor_Utils::has_pro() ) {
            return;
        }

        if ( ! $this->are_atomic_form_experiments_active() ) {
            return;
        }

        $experiments = Elementor_Plugin::$instance->experiments;
        if ( ! $experiments || ! $experiments->is_feature_active( 'e_pro_atomic_form' ) ) {
            return;
        }

        if ( ! wp_script_is( 'cfkef-mask-validators', 'registered' ) ) {
            wp_register_script(
                'cfkef-mask-validators',
                CFL_PLUGIN_URL . 'assets/js/shared/mask-validators.js',
                array(),
                $this->version,
                true
            );
        }

        if ( ! wp_script_is( 'fme-custom-mask-script', 'registered' ) ) {
            wp_register_script(
                'fme-custom-mask-script',
                CFL_PLUGIN_URL . 'assets/js/inputmask/custom-mask-script.js',
                array( 'jquery', 'cfkef-mask-validators' ),
                $this->version,
                true
            );
        }

        if ( ! wp_script_is( 'cfkef-shared-input-mask', 'registered' ) ) {
            wp_register_script(
                'cfkef-shared-input-mask',
                CFL_PLUGIN_URL . 'assets/js/shared/input-mask.js',
                array( 'jquery' ),
                $this->version,
                true
            );
        }

        if ( ! wp_script_is( 'cfkef-shared-mask-ui', 'registered' ) ) {
            wp_register_script(
                'cfkef-shared-mask-ui',
                CFL_PLUGIN_URL . 'assets/js/shared/mask-ui.js',
                array( 'jquery' ),
                $this->version,
                true
            );
        }

        if ( ! function_exists( 'cfl_get_mask_error_messages' ) ) {
            require_once CFL_PLUGIN_PATH . 'includes/fields/mask-error-messages.php';
        }

        wp_register_script(
            'cfl-atomic-form-mask-init',
            CFL_PLUGIN_URL . 'assets/atomic-form/js/atomic-form-mask-init.js',
            array( 'jquery', 'elementor-frontend', 'cfkef-mask-validators', 'fme-custom-mask-script', 'cfkef-shared-input-mask', 'cfkef-shared-mask-ui' ),
            $this->version,
            true
        );

        wp_localize_script(
            'cfl-atomic-form-mask-init',
            'fmeData',
            array(
                'pluginUrl'     => CFL_PLUGIN_URL,
                'errorMessages' => cfl_get_mask_error_messages(),
            )
        );

        if ( ! wp_style_is( 'fme-frontend-css', 'registered' ) ) {
            wp_register_style( 'fme-frontend-css', CFL_PLUGIN_URL . 'assets/css/inputmask/mask-frontend.css', array(), $this->version, 'all' );
        }

        if ( ! wp_style_is( 'atomic-form-mask-style', 'registered' ) ) {
            wp_register_style( 'atomic-form-mask-style', CFL_PLUGIN_URL . 'assets/atomic-form/css/atomic-form-mask-style.min.css', array(), $this->version, 'all' );
        }

        if ( ! wp_script_is( 'fme-custom-mask-script', 'enqueued' ) && ! wp_script_is( 'fme-custom-mask-script', 'done' ) ) {
            wp_enqueue_script( 'fme-custom-mask-script' );
        }
        if (! wp_script_is('cfl-atomic-form-mask-init', 'enqueued') && ! wp_script_is('cfl-atomic-form-mask-init', 'done')) {
            wp_enqueue_script( 'cfl-atomic-form-mask-init' );
        }
        if (! wp_style_is('fme-frontend-css', 'enqueued') && ! wp_style_is('fme-frontend-css', 'done')) {
            wp_enqueue_style( 'fme-frontend-css' );
        }
        if (! wp_style_is('atomic-form-mask-style', 'enqueued') && ! wp_style_is('atomic-form-mask-style', 'done')) {
            wp_enqueue_style( 'atomic-form-mask-style' );
        }
    }

    private function ensure_atomic_form_country_code_assets_registered() {

        if ( ! Elementor_Utils::has_pro() ) {
            return;
        }

        if ( ! $this->are_atomic_form_experiments_active() ) {
            return;
        }

        $experiments = Elementor_Plugin::$instance->experiments;
        if ( ! $experiments || ! $experiments->is_feature_active( 'e_pro_atomic_form' ) ) {
            return;
        }

        cfl_register_shared_country_code_script( $this->version );
        cfl_register_intl_tel_input_script( $this->version );

        wp_register_script(
            'frontend-country-handle-js',
            CFL_PLUGIN_URL . 'assets/atomic-form/js/frontend-country-handle.js',
            array( 'jquery', 'cfkef-shared-country-code-script', 'cfl-country-code-library-script' ),
            $this->version,
            true
        );
        wp_enqueue_script( 'frontend-country-handle-js' );

        wp_register_style('cfl-country-code-library-style', CFL_PLUGIN_URL . 'assets/css/intlTelInput.min.css', array(), CFL_VERSION, 'all');
        wp_register_style('cfl-atomic-form-country-code-style', CFL_PLUGIN_URL . 'assets/atomic-form/css/atomic-form-country-code-style.min.css', array(), CFL_VERSION, 'all');

        wp_localize_script(
			'frontend-country-handle-js',
			'CCFEFCustomData',
			array(
				'pluginDir' => CFL_PLUGIN_URL,
				'errorMap'  => cfl_get_country_code_error_map(),
			)
		);

        if (! wp_script_is('cfl-country-code-library-script', 'enqueued') && ! wp_script_is('cfl-country-code-library-script', 'done')) {
            wp_enqueue_script('cfl-country-code-library-script');
        }

        if (! wp_style_is('cfl-country-code-library-style', 'enqueued') && ! wp_style_is('cfl-country-code-library-style', 'done')) {
            wp_enqueue_style('cfl-country-code-library-style');
        }

        if (! wp_style_is('cfl-atomic-form-country-code-style', 'enqueued') && ! wp_style_is('cfl-atomic-form-country-code-style', 'done')) {
            wp_enqueue_style('cfl-atomic-form-country-code-style');
        }
    }

    /**
     * Follow redirect_url from atomic form action results (e.g. WhatsApp), which core JS does not handle.
     */
    public function register_atomic_form_whatsapp_redirect_script() {
        if ( ! Elementor_Utils::has_pro() ) {
            return;
        }

        if ( ! $this->are_atomic_form_experiments_active() ) {
            return;
        }

        $experiments = Elementor_Plugin::$instance->experiments;
        if ( ! $experiments || ! $experiments->is_feature_active( 'e_pro_atomic_form' ) ) {
            return;
        }

        wp_register_script(
            'cfl-atomic-form-whatsapp-action-redirect',
            CFL_PLUGIN_URL . 'assets/atomic-form/js/atomic-form-whatsapp-action-redirect.js',
            array( 'elementor-frontend' ),
            $this->version,
            true
        );

        if (! wp_script_is('cfl-atomic-form-whatsapp-action-redirect', 'enqueued') && ! wp_script_is('cfl-atomic-form-whatsapp-action-redirect', 'done')) {
            wp_enqueue_script( 'cfl-atomic-form-whatsapp-action-redirect' );
        }
        
    }

    /**
     * Atomic-form-only conditional logic handler.
     */
    public function register_atomic_form_condition_script() {
        if ( ! Elementor_Utils::has_pro() ) {
            return;
        }

        if ( ! $this->are_atomic_form_experiments_active() ) {
            return;
        }

        $experiments = Elementor_Plugin::$instance->experiments;
        if ( ! $experiments || ! $experiments->is_feature_active( 'e_pro_atomic_form' ) ) {
            return;
        }

        wp_register_script(
            'cfkef-shared-utils',
            CFL_PLUGIN_URL . 'assets/js/shared/cfkef-utils.js',
            array(),
            $this->version,
            true
        );

        wp_register_script(
            'cfkef-shared-field-logic',
            CFL_PLUGIN_URL . 'assets/js/shared/field-logic.js',
            array( 'cfkef-shared-utils' ),
            $this->version,
            true
        );

        wp_register_script(
            'cfl-atomic-form-condition',
            CFL_PLUGIN_URL . 'assets/atomic-form/js/atomic-form-condition.js',
            array( 'jquery', 'elementor-frontend', 'cfkef-shared-field-logic' ),
            $this->version,
            true
        );

        if (! wp_script_is('cfl-atomic-form-condition', 'enqueued') && ! wp_script_is('cfl-atomic-form-condition', 'done')) {
            wp_enqueue_script( 'cfl-atomic-form-condition' );
        }

        wp_register_style('cfl-atomic-form-conditional-style', CFL_PLUGIN_URL . 'assets/atomic-form/css/atomic-form-conditional.min.css', array(), CFL_VERSION, 'all');
        if (! wp_style_is('cfl-atomic-form-conditional-style', 'enqueued') && ! wp_style_is('cfl-atomic-form-conditional-style', 'done')) {
            wp_enqueue_style('cfl-atomic-form-conditional-style');
        }
    }

    public function enqueue_frontend_scripts() {
        $pro_atomic_active = $this->is_conditional_pro_atomic_active();

        if(\CFL_Elements::is_enabled('whatsapp_redirect') && ! $pro_atomic_active){
            
            $this->register_atomic_form_whatsapp_redirect_script();
        }

        if(\CFL_Elements::is_enabled('conditional_logic') && ! $pro_atomic_active){

            $this->register_atomic_form_condition_script();
        }

        if(\CFL_Elements::is_enabled('form_input_mask')){
            $this->ensure_fme_mask_assets_registered();
        }

        if(\CFL_Elements::is_enabled('country_code')){
            $this->ensure_atomic_form_country_code_assets_registered();
        }
    }
}
