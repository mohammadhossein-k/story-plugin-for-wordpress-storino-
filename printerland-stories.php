<?php
/**
 * Plugin Name: استوری‌نو (Storino)
 * Plugin URI:  https://printerland3d.ir
 * Description: مدیریت استوری (Story) با پشتیبانی از تصویر و ویدیو (آپلود یا لینک مستقیم)، همراه با ویجت اختصاصی المنتور در شش استایل مختلف (اینستاگرام، مینیمال، شیشه‌ای، نئون، مربعی، لیستی) با امکان انتخاب قالب متفاوت برای دسکتاپ و موبایل، و قابلیت انتخاب نوع بارگذاری محتوا (سمت سرور یا سمت کاربر).
 * Version:     1.6.5
 * Author:      Printerland3D
 * Text Domain: printerland-stories
 * Domain Path: /languages
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // دسترسی مستقیم مجاز نیست
}

define( 'PLS_VERSION', '1.6.5' );
define( 'PLS_FILE', __FILE__ );
define( 'PLS_PATH', plugin_dir_path( __FILE__ ) );
define( 'PLS_URL', plugin_dir_url( __FILE__ ) );

/**
 * ورژن asset را بر اساس زمان آخرین تغییر فایل تولید می‌کند (نه یک عدد ثابت)
 * تا کش مرورگر/سرور (WP Rocket، LiteSpeed و ...) با هر تغییر در فایل، خودکار باطل شود
 * و دیگر لازم نباشد هر بار به‌صورت دستی شماره نسخه را بالا ببریم.
 */
function pls_asset_version( $relative_path ) {
	$full_path = PLS_PATH . ltrim( $relative_path, '/' );
	return file_exists( $full_path ) ? (string) filemtime( $full_path ) : PLS_VERSION;
}

final class Printerland_Stories {

	private static $instance = null;

	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->includes();
		add_action( 'plugins_loaded', array( $this, 'init' ) );
		register_activation_hook( PLS_FILE, array( $this, 'activate' ) );
		register_deactivation_hook( PLS_FILE, array( $this, 'deactivate' ) );
	}

	private function includes() {
		require_once PLS_PATH . 'includes/class-pls-post-type.php';
		require_once PLS_PATH . 'includes/class-pls-helpers.php';
		require_once PLS_PATH . 'includes/class-pls-admin.php';
		require_once PLS_PATH . 'includes/class-pls-settings.php';
		require_once PLS_PATH . 'includes/class-pls-ajax.php';
		require_once PLS_PATH . 'includes/class-pls-elementor.php';
		require_once PLS_PATH . 'includes/class-pls-instagram.php';
	}

	public function init() {
		PLS_Post_Type::instance();
		PLS_Admin::instance();
		PLS_Settings::instance();
		PLS_Ajax::instance();
		PLS_Elementor::instance();
		PLS_Instagram::instance();

		load_plugin_textdomain( 'printerland-stories', false, dirname( plugin_basename( PLS_FILE ) ) . '/languages' );
	}

	public function activate() {
		PLS_Post_Type::instance()->register_cpt();
		flush_rewrite_rules();
	}

	public function deactivate() {
		wp_clear_scheduled_hook( PLS_Instagram::CRON_HOOK );
	}
}

Printerland_Stories::instance();
