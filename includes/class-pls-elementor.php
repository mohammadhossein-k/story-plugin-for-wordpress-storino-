<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class PLS_Elementor {

	private static $instance = null;

	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'elementor/elements/categories_registered', array( $this, 'register_category' ) );
		add_action( 'elementor/controls/register', array( $this, 'register_controls' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_widget' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
	}

	public function register_category( $elements_manager ) {
		$elements_manager->add_category( 'storino', array(
			'title' => 'استوری‌نو',
			'icon'  => 'fa fa-plug',
		) );
	}

	public function register_widget( $widgets_manager ) {
		if ( ! did_action( 'elementor/loaded' ) ) {
			return;
		}
		require_once PLS_PATH . 'includes/class-pls-story-widget.php';
		$widgets_manager->register( new \PLS_Story_Widget() );
	}

	public function register_controls( $controls_manager ) {
		require_once PLS_PATH . 'includes/class-pls-story-order-control.php';
		$controls_manager->register( new \PLS_Story_Order_Control() );
	}

	public function enqueue_frontend_assets() {
		wp_register_style( 'pls-frontend', PLS_URL . 'assets/css/frontend.css', array(), pls_asset_version( 'assets/css/frontend.css' ) );
		wp_register_script( 'pls-frontend', PLS_URL . 'assets/js/frontend.js', array(), pls_asset_version( 'assets/js/frontend.js' ), true );

		wp_localize_script( 'pls-frontend', 'PLS_DATA', array(
			'ajax_url' => admin_url( 'admin-ajax.php' ),
			'nonce'    => wp_create_nonce( 'pls_nonce' ),
		) );
	}
}
