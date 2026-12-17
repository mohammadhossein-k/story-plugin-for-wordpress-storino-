<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class PLS_Post_Type {

	private static $instance = null;

	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'init', array( $this, 'register_cpt' ) );
		add_filter( 'manage_pls_story_posts_columns', array( $this, 'columns' ) );
		add_action( 'manage_pls_story_posts_custom_column', array( $this, 'column_content' ), 10, 2 );
	}

	public function register_cpt() {
		$labels = array(
			'name'               => 'استوری‌ها',
			'singular_name'      => 'استوری',
			'menu_name'          => 'استوری‌نو',
			'add_new'            => 'افزودن استوری',
			'add_new_item'       => 'افزودن استوری جدید',
			'edit_item'          => 'ویرایش استوری',
			'new_item'           => 'استوری جدید',
			'view_item'          => 'مشاهده استوری',
			'search_items'       => 'جستجوی استوری',
			'not_found'          => 'استوری‌ای یافت نشد',
			'featured_image'     => 'کاور استوری (بابل)',
			'set_featured_image' => 'تعیین کاور استوری',
		);

		register_post_type( 'pls_story', array(
			'labels'          => $labels,
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => true,
			'menu_icon'       => 'dashicons-camera',
			'supports'        => array( 'title', 'thumbnail', 'page-attributes' ), // page-attributes => menu_order برای ترتیب دستی
			'capability_type' => 'post',
			'hierarchical'    => false,
		) );
	}

	public function columns( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['pls_cover']  = 'کاور';
				$new['pls_slides'] = 'تعداد اسلاید';
			}
		}
		return $new;
	}

	public function column_content( $column, $post_id ) {
		if ( 'pls_cover' === $column ) {
			echo get_the_post_thumbnail( $post_id, array( 40, 40 ), array( 'style' => 'border-radius:8px;object-fit:cover;' ) );
		}
		if ( 'pls_slides' === $column ) {
			$slides = get_post_meta( $post_id, '_pls_slides', true );
			echo is_array( $slides ) ? count( $slides ) : 0;
		}
	}
}
