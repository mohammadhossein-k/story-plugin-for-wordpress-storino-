<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class PLS_Helpers {

	/**
	 * تبدیل متادیتای خام اسلایدها (که در ادمین ذخیره شده) به آرایه‌ای آماده برای خروجی/جاوااسکریپت
	 * شامل URL نهایی تصویر یا ویدیو (چه آپلود‌شده در وردپرس، چه لینک مستقیم خارجی)
	 */
	public static function resolve_slides( $post_id ) {
		$raw = get_post_meta( $post_id, '_pls_slides', true );
		if ( ! is_array( $raw ) ) {
			return array();
		}

		$slides = array();

		foreach ( $raw as $row ) {
			$type = isset( $row['type'] ) && 'video' === $row['type'] ? 'video' : 'image';

			$slide = array(
				'type'      => $type,
				'duration'  => isset( $row['duration'] ) && (int) $row['duration'] > 0 ? (int) $row['duration'] : 5,
				'caption'   => isset( $row['caption'] ) ? sanitize_text_field( $row['caption'] ) : '',
				'link'      => isset( $row['link'] ) ? esc_url_raw( $row['link'] ) : '',
				'link_text' => isset( $row['link_text'] ) ? sanitize_text_field( $row['link_text'] ) : '',
			);

			if ( 'image' === $type ) {
				$image_id    = isset( $row['image_id'] ) ? (int) $row['image_id'] : 0;
				$slide['src'] = $image_id ? wp_get_attachment_image_url( $image_id, 'large' ) : '';
			} else {
				// ویدیو: یا آپلود شده در وردپرس (video_id) یا لینک مستقیم خارجی (video_url)
				$source = isset( $row['video_source'] ) && 'url' === $row['video_source'] ? 'url' : 'upload';

				if ( 'upload' === $source ) {
					$video_id     = isset( $row['video_id'] ) ? (int) $row['video_id'] : 0;
					$slide['src'] = $video_id ? wp_get_attachment_url( $video_id ) : '';
				} else {
					$slide['src'] = isset( $row['video_url'] ) ? esc_url_raw( $row['video_url'] ) : '';
				}

				$poster_id       = isset( $row['video_poster_id'] ) ? (int) $row['video_poster_id'] : 0;
				$slide['poster'] = $poster_id ? wp_get_attachment_image_url( $poster_id, 'large' ) : '';
			}

			if ( ! empty( $slide['src'] ) ) {
				$slides[] = $slide;
			}
		}

		return $slides;
	}

	/**
	 * دریافت لیست استوری‌های منتشرشده برای انتخاب در ادمین/ویجت
	 */
	public static function get_story_choices() {
		$posts = get_posts( array(
			'post_type'      => 'pls_story',
			'post_status'    => 'publish',
			'orderby'        => 'menu_order',
			'order'          => 'ASC',
			'posts_per_page' => -1,
		) );

		$choices = array();
		foreach ( $posts as $p ) {
			$choices[ $p->ID ] = $p->post_title;
		}
		return $choices;
	}
}
