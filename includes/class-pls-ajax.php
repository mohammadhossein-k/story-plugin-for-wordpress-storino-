<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class PLS_Ajax {

	private static $instance = null;

	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'wp_ajax_pls_get_story', array( $this, 'get_story' ) );
		add_action( 'wp_ajax_nopriv_pls_get_story', array( $this, 'get_story' ) );
	}

	/**
	 * برگرداندن اسلایدهای یک استوری به‌صورت JSON — فقط زمانی که حالت بارگذاری «سمت کاربر» (Lazy) انتخاب شده باشد
	 */
	public function get_story() {
		check_ajax_referer( 'pls_nonce', 'nonce' );

		$story_id = isset( $_POST['story_id'] ) ? absint( $_POST['story_id'] ) : 0;

		if ( ! $story_id || 'pls_story' !== get_post_type( $story_id ) || 'publish' !== get_post_status( $story_id ) ) {
			wp_send_json_error( array( 'message' => 'استوری یافت نشد.' ) );
		}

		$slides = PLS_Helpers::resolve_slides( $story_id );

		wp_send_json_success( array(
			'story_id' => $story_id,
			'title'    => get_the_title( $story_id ),
			'slides'   => $slides,
		) );
	}
}
