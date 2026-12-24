<?php
/**
 * The four Elementor widgets. Loaded by includes/elementor.php only after Elementor has loaded.
 *
 * @package GlannexaConnect
 */

namespace GlannexaConnect\Elementor;

use Elementor\Controls_Manager;
use Elementor\Plugin;
use Elementor\Widget_Base;

defined( 'ABSPATH' ) || exit;

/**
 * Shared parts of the Glannexa widgets.
 */
abstract class Base extends Widget_Base {

	/** Which plans show the widget: 'all', 'paid' or 'link'. */
	protected string $plans = 'all';

	public function get_categories(): array {
		return array( 'glannexa-connect' );
	}

	public function get_keywords(): array {
		return array( 'glannexa', 'booking', 'book', 'salon', 'appointment' );
	}

	public function get_script_depends(): array {
		return array( 'glannexa-connect' );
	}

	/** Rendered fresh every time: the salon address and plan can change outside Elementor. */
	protected function is_dynamic_content(): bool {
		return true;
	}

	public function has_widget_inner_wrapper(): bool {
		return false;
	}

	/** The "Plan" note at the top of the widget's settings. */
	protected function plan_control(): void {
		$texts = array(
			'all'  => __( 'Available on all Glannexa plans, Free included. Works on your own website and domain, no DNS changes.', 'glannexa-connect' ),
			'paid' => __( 'Glannexa Professional and Premium. On Free, visitors see a button to your Glannexa website instead. Glannexa checks the plan each time the widget loads.', 'glannexa-connect' ),
			'link' => __( 'All plans. A simple link to your Glannexa booking page.', 'glannexa-connect' ),
		);
		$this->add_control(
			'plan_note',
			array(
				'type'            => Controls_Manager::RAW_HTML,
				'raw'             => esc_html( $texts[ $this->plans ] ),
				'content_classes' => 'elementor-descriptor',
			)
		);
	}

	/** HTML from the shared renderer, or the setup box in the editor when the plugin isn't set up. */
	protected function output( string $html ): void {
		// Not set up: the editor shows how to set it up; on the live page only administrators see a short
		// notice (from the shared renderer) and visitors see nothing.
		if ( '' === glannexa_connect_settings()['site'] && ( Plugin::$instance->editor->is_edit_mode() || Plugin::$instance->preview->is_preview_mode() ) ) {
			echo glannexa_connect_elementor_setup_box( $this->get_title() ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped when built.
			return;
		}
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped by the shared renderer.
	}
}

/**
 * Booking widget: the full Glannexa booking form.
 */
class Booking extends Base {

	public function get_name(): string {
		return 'glannexa-connect-booking';
	}

	public function get_title(): string {
		return __( 'Glannexa Booking', 'glannexa-connect' );
	}

	public function get_icon(): string {
		return 'eicon-calendar';
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'plan', array( 'label' => __( 'Plan', 'glannexa-connect' ) ) );
		$this->plan_control();
		$this->end_controls_section();
	}

	protected function render(): void {
		$this->output( glannexa_connect_render_widget( 'book', array() ) );
	}
}

/**
 * Book Now button: a plain link to the salon's Glannexa booking page.
 */
class Book_Now extends Base {

	protected string $plans = 'link';

	public function get_name(): string {
		return 'glannexa-connect-book-now';
	}

	public function get_title(): string {
		return __( 'Glannexa Book Now', 'glannexa-connect' );
	}

	public function get_icon(): string {
		return 'eicon-button';
	}

	public function get_script_depends(): array {
		return array();
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'plan', array( 'label' => __( 'Plan', 'glannexa-connect' ) ) );
		$this->plan_control();
		$this->end_controls_section();
		$this->start_controls_section( 'options', array( 'label' => __( 'Options', 'glannexa-connect' ) ) );
		$this->add_control(
			'label',
			array(
				'label'       => __( 'Button text', 'glannexa-connect' ),
				'type'        => Controls_Manager::TEXT,
				'default'     => __( 'Book Now', 'glannexa-connect' ),
				'placeholder' => __( 'Book Now', 'glannexa-connect' ),
				'description' => __( 'Up to 40 characters.', 'glannexa-connect' ),
				'ai'          => array( 'active' => false ),
			)
		);
		$this->end_controls_section();
	}

	protected function render(): void {
		$this->output( glannexa_connect_render_book_now( glannexa_connect_elementor_atts( $this->get_settings_for_display(), array( 'label' ) ) ) );
	}
}

/**
 * Services widget: services and prices (Professional and Premium).
 */
class Services extends Base {

	protected string $plans = 'paid';

	public function get_name(): string {
		return 'glannexa-connect-services';
	}

	public function get_title(): string {
		return __( 'Glannexa Services', 'glannexa-connect' );
	}

	public function get_icon(): string {
		return 'eicon-bullet-list';
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'plan', array( 'label' => __( 'Plan', 'glannexa-connect' ) ) );
		$this->plan_control();
		$this->end_controls_section();
		$this->start_controls_section( 'options', array( 'label' => __( 'Options', 'glannexa-connect' ) ) );
		$this->add_control(
			'layout',
			array(
				'label'   => __( 'Layout', 'glannexa-connect' ),
				'type'    => Controls_Manager::SELECT,
				'default' => 'list',
				'options' => array(
					'list'  => __( 'List', 'glannexa-connect' ),
					'cards' => __( 'Cards', 'glannexa-connect' ),
				),
			)
		);
		$this->add_control(
			'photos',
			array(
				'label'   => __( 'Show photos', 'glannexa-connect' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$this->add_control(
			'book',
			array(
				'label'   => __( 'Show Book buttons', 'glannexa-connect' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$this->end_controls_section();
	}

	protected function render(): void {
		$this->output( glannexa_connect_render_widget( 'services', glannexa_connect_elementor_atts( $this->get_settings_for_display(), array( 'layout', 'photos', 'book' ) ) ) );
	}
}

/**
 * Gallery widget: the salon's photos (Professional and Premium).
 */
class Gallery extends Base {

	protected string $plans = 'paid';

	public function get_name(): string {
		return 'glannexa-connect-gallery';
	}

	public function get_title(): string {
		return __( 'Glannexa Gallery', 'glannexa-connect' );
	}

	public function get_icon(): string {
		return 'eicon-gallery-grid';
	}

	protected function register_controls(): void {
		$this->start_controls_section( 'plan', array( 'label' => __( 'Plan', 'glannexa-connect' ) ) );
		$this->plan_control();
		$this->end_controls_section();
		$this->start_controls_section( 'options', array( 'label' => __( 'Options', 'glannexa-connect' ) ) );
		$this->add_control(
			'columns',
			array(
				'label'   => __( 'Columns', 'glannexa-connect' ),
				'type'    => Controls_Manager::SELECT,
				'default' => '3',
				'options' => array(
					'2' => '2',
					'3' => '3',
					'4' => '4',
				),
			)
		);
		$this->add_control(
			'limit',
			array(
				'label'   => __( 'Number of photos', 'glannexa-connect' ),
				'type'    => Controls_Manager::NUMBER,
				'default' => 24,
				'min'     => 1,
				'max'     => 60,
			)
		);
		$this->add_control(
			'book',
			array(
				'label'   => __( 'Show Book button', 'glannexa-connect' ),
				'type'    => Controls_Manager::SWITCHER,
				'default' => 'yes',
			)
		);
		$this->end_controls_section();
	}

	protected function render(): void {
		$this->output( glannexa_connect_render_widget( 'gallery', glannexa_connect_elementor_atts( $this->get_settings_for_display(), array( 'columns', 'limit', 'book' ) ) ) );
	}
}
