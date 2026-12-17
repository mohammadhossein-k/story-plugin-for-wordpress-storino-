<?php
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * دریافت خودکار پست‌های اینستاگرام (از طریق BoxAPI) و ساخت استوری به ازای هر پست
 */
class PLS_Instagram {

	private static $instance = null;
	const OPTION_KEY = 'pls_instagram_settings';
	const CRON_HOOK  = 'pls_instagram_cron_sync';
	const API_BASE   = 'https://boxapi.ir/api/instagram/';

	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_post_pls_save_instagram_settings', array( $this, 'handle_save_settings' ) );
		add_action( 'wp_ajax_pls_instagram_sync_now', array( $this, 'ajax_sync_now' ) );
		add_action( self::CRON_HOOK, array( $this, 'cron_sync' ) );
		add_filter( 'cron_schedules', array( $this, 'add_cron_schedules' ) );
	}

	/* -------------------------------------------------------------------- */
	/* تنظیمات                                                               */
	/* -------------------------------------------------------------------- */

	public function get_settings() {
		$defaults = array(
			'box_token'    => '',
			'ig_username'  => '',
			'count'        => 12,
			'post_status'  => 'publish',
			'video_mode'   => 'link', // link = استفاده از لینک مستقیم CDN | download = دانلود در وردپرس
			'auto_sync'    => 0,
			'interval'     => 'hourly',
			'last_sync'    => 0,
			'last_result'  => '',
		);
		$saved = get_option( self::OPTION_KEY, array() );
		return wp_parse_args( $saved, $defaults );
	}

	public function add_cron_schedules( $schedules ) {
		if ( ! isset( $schedules['pls_six_hours'] ) ) {
			$schedules['pls_six_hours'] = array(
				'interval' => 6 * HOUR_IN_SECONDS,
				'display'  => 'هر ۶ ساعت',
			);
		}
		return $schedules;
	}

	public function add_menu() {
		add_submenu_page(
			'edit.php?post_type=pls_story',
			'همگام‌سازی اینستاگرام',
			'همگام‌سازی اینستاگرام',
			'manage_options',
			'pls-instagram-sync',
			array( $this, 'render_page' )
		);
	}

	public function handle_save_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی مجاز نیست.' );
		}
		check_admin_referer( 'pls_save_instagram_action', 'pls_instagram_nonce' );

		$settings = $this->get_settings();

		$settings['box_token']    = isset( $_POST['box_token'] ) ? sanitize_text_field( wp_unslash( $_POST['box_token'] ) ) : '';
		$settings['ig_username']  = isset( $_POST['ig_username'] ) ? sanitize_text_field( wp_unslash( $_POST['ig_username'] ) ) : '';

		$count = isset( $_POST['count'] ) ? absint( $_POST['count'] ) : 12;
		$settings['count'] = max( 1, min( 12, $count ) );

		$settings['post_status'] = ( isset( $_POST['post_status'] ) && 'draft' === $_POST['post_status'] ) ? 'draft' : 'publish';
		$settings['video_mode']  = ( isset( $_POST['video_mode'] ) && 'download' === $_POST['video_mode'] ) ? 'download' : 'link';

		$settings['auto_sync'] = isset( $_POST['auto_sync'] ) ? 1 : 0;

		$allowed_intervals = array( 'hourly', 'pls_six_hours', 'twicedaily', 'daily' );
		$settings['interval'] = ( isset( $_POST['interval'] ) && in_array( $_POST['interval'], $allowed_intervals, true ) ) ? $_POST['interval'] : 'hourly';

		update_option( self::OPTION_KEY, $settings );

		// تنظیم مجدد Cron بر اساس وضعیت جدید
		wp_clear_scheduled_hook( self::CRON_HOOK );
		if ( $settings['auto_sync'] ) {
			wp_schedule_event( time() + 60, $settings['interval'], self::CRON_HOOK );
		}

		wp_safe_redirect( add_query_arg( array(
			'post_type' => 'pls_story',
			'page'      => 'pls-instagram-sync',
			'saved'     => '1',
		), admin_url( 'edit.php' ) ) );
		exit;
	}

	/* -------------------------------------------------------------------- */
	/* اجرای دستی از طریق Ajax                                               */
	/* -------------------------------------------------------------------- */

	public function ajax_sync_now() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => 'دسترسی مجاز نیست.' ) );
		}
		check_ajax_referer( 'pls_instagram_sync_nonce', 'nonce' );

		$result = $this->sync_posts();

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success( $result );
	}

	/**
	 * اجرا از طریق WP-Cron
	 */
	public function cron_sync() {
		$this->sync_posts();
	}

	/* -------------------------------------------------------------------- */
	/* ارتباط با BoxAPI                                                      */
	/* -------------------------------------------------------------------- */

	private function request( $endpoint, array $body ) {
		$settings = $this->get_settings();

		if ( empty( $settings['box_token'] ) ) {
			return new WP_Error( 'pls_missing_credentials', 'توکن BoxAPI تنظیم نشده است.' );
		}

		$response = wp_remote_post( self::API_BASE . ltrim( $endpoint, '/' ), array(
			'timeout' => 30,
			'headers' => array(
				'Authorization' => 'Bearer ' . $settings['box_token'],
				'Content-Type'  => 'application/json',
			),
			'body'    => wp_json_encode( $body ),
		) );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$data = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $code < 200 || $code >= 300 || ! is_array( $data ) ) {
			return new WP_Error( 'pls_api_error', 'خطا در ارتباط با BoxAPI (کد ' . $code . ')' );
		}

		return $data;
	}

	/**
	 * استخراج آرایه items از پاسخ (ساختار پاسخ BoxAPI معمولا داخل response.body قرار دارد)
	 */
	private function extract_items( $data ) {
		$candidates = array();

		if ( isset( $data['response']['body']['items'] ) ) {
			$candidates = $data['response']['body']['items'];
		} elseif ( isset( $data['body']['items'] ) ) {
			$candidates = $data['body']['items'];
		} elseif ( isset( $data['items'] ) ) {
			$candidates = $data['items'];
		}

		return is_array( $candidates ) ? $candidates : array();
	}

	public function fetch_latest_posts( $count = 12 ) {
		$settings = $this->get_settings();

		if ( empty( $settings['ig_username'] ) ) {
			return new WP_Error( 'pls_missing_username', 'نام‌کاربری صفحه اینستاگرام تنظیم نشده است.' );
		}

		$data = $this->request( 'user/get_media_by_username', array(
			'username' => $settings['ig_username'],
			'count'    => max( 1, min( 12, (int) $count ) ),
		) );

		if ( is_wp_error( $data ) ) {
			return $data;
		}

		return $this->extract_items( $data );
	}

	/* -------------------------------------------------------------------- */
	/* همگام‌سازی: تبدیل پست‌های اینستاگرام به استوری                          */
	/* -------------------------------------------------------------------- */

	public function sync_posts( $count = null ) {
		$settings = $this->get_settings();
		$count    = $count ? $count : $settings['count'];

		$items = $this->fetch_latest_posts( $count );

		if ( is_wp_error( $items ) ) {
			$this->save_last_result( 'خطا: ' . $items->get_error_message() );
			return $items;
		}

		$imported = 0;
		$duplicate = 0;
		$failed    = 0;
		$fail_reasons = array();

		// شناسه‌های قبلا واردشده
		$existing_ids = get_posts( array(
			'post_type'      => 'pls_story',
			'post_status'    => array( 'publish', 'draft', 'pending' ),
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'meta_key'       => '_pls_ig_media_pk',
		) );

		$existing_pks = array();
		foreach ( $existing_ids as $pid ) {
			$pk = get_post_meta( $pid, '_pls_ig_media_pk', true );
			if ( $pk ) {
				$existing_pks[ (string) $pk ] = true;
			}
		}

		require_once ABSPATH . 'wp-admin/includes/media.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/image.php';

		foreach ( $items as $item ) {
			$pk = isset( $item['pk'] ) ? (string) $item['pk'] : ( isset( $item['id'] ) ? (string) $item['id'] : '' );

			if ( '' === $pk ) {
				$failed++;
				$fail_reasons[] = 'آیتمی بدون فیلد pk/id از BoxAPI دریافت شد (ساختار پاسخ نامعتبر).';
				continue;
			}

			if ( isset( $existing_pks[ $pk ] ) ) {
				$duplicate++;
				continue;
			}

			$reason  = '';
			$created = $this->import_single_item( $item, $settings, $reason );

			if ( $created ) {
				$existing_pks[ $pk ] = true;
				$imported++;
			} else {
				$failed++;
				if ( $reason ) {
					$fail_reasons[] = $pk . ': ' . $reason;
				}
			}
		}

		$result = array(
			'imported'  => $imported,
			'duplicate' => $duplicate,
			'failed'    => $failed,
			'total'     => count( $items ),
		);

		$message = sprintf(
			'%d استوری جدید اضافه شد (از %d پست بررسی‌شده — %d تکراری، %d ناموفق)',
			$imported,
			count( $items ),
			$duplicate,
			$failed
		);

		if ( ! empty( $fail_reasons ) ) {
			$message .= ' | دلایل شکست: ' . implode( ' ؛ ', array_slice( $fail_reasons, 0, 5 ) );
		}

		$this->save_last_result( $message );

		return $result;
	}

	private function save_last_result( $message ) {
		$settings               = $this->get_settings();
		$settings['last_sync']   = time();
		$settings['last_result'] = $message;
		update_option( self::OPTION_KEY, $settings );
	}

	/**
	 * ساخت یک پست استوری از روی یک آیتم مدیای اینستاگرام
	 */
	private function import_single_item( $item, $settings, &$reason = '' ) {
		$pk        = isset( $item['pk'] ) ? (string) $item['pk'] : ( isset( $item['id'] ) ? (string) $item['id'] : '' );
		$code      = isset( $item['code'] ) ? $item['code'] : '';
		$media_type = isset( $item['media_type'] ) ? (int) $item['media_type'] : 1;

		// اگر آلبوم (کروسل) بود، فقط اولین آیتم داخل آن به‌عنوان محتوای استوری استفاده می‌شود
		$source_item = $item;
		if ( 8 === $media_type && ! empty( $item['carousel_media'][0] ) ) {
			$source_item = $item['carousel_media'][0];
			$media_type  = isset( $source_item['media_type'] ) ? (int) $source_item['media_type'] : 1;
		}

		$image_url = $this->get_best_image_url( $source_item );
		$video_url = ( 2 === $media_type ) ? $this->get_best_video_url( $source_item ) : '';

		if ( 2 === $media_type && empty( $video_url ) ) {
			$reason = 'لینک ویدیو در پاسخ BoxAPI پیدا نشد (فیلد video_versions خالی بود).';
			return false;
		}
		if ( 1 !== $media_type && 2 !== $media_type ) {
			// نوع ناشناخته -> از تصویر به‌عنوان جایگزین استفاده می‌شود اگر موجود باشد
			if ( empty( $image_url ) ) {
				$reason = 'نوع پست ناشناخته بود (media_type=' . $media_type . ') و لینک تصویر جایگزین هم پیدا نشد.';
				return false;
			}
			$media_type = 1;
		}
		if ( 1 === $media_type && empty( $image_url ) ) {
			$reason = 'لینک تصویر در پاسخ BoxAPI پیدا نشد (فیلد image_versions2 خالی بود).';
			return false;
		}

		$caption_text = '';
		if ( ! empty( $item['caption']['text'] ) ) {
			$caption_text = wp_strip_all_tags( $item['caption']['text'] );
		}

		$title = $caption_text ? mb_substr( $caption_text, 0, 60 ) : ( 'پست اینستاگرام ' . $pk );
		$permalink = $code ? 'https://www.instagram.com/p/' . $code . '/' : '';

		$post_id = wp_insert_post( array(
			'post_type'   => 'pls_story',
			'post_title'  => $title,
			'post_status' => $settings['post_status'],
			'meta_input'  => array(
				'_pls_ig_media_pk' => $pk,
				'_pls_ig_synced_at' => current_time( 'mysql' ),
			),
		), true );

		if ( is_wp_error( $post_id ) || ! $post_id ) {
			$reason = is_wp_error( $post_id ) ? $post_id->get_error_message() : 'خطای نامشخص در ساخت پست وردپرس.';
			return false;
		}

		$slide = array(
			'duration'  => 5,
			'caption'   => $caption_text ? mb_substr( $caption_text, 0, 200 ) : '',
			'link'      => $permalink,
			'link_text' => $permalink ? 'مشاهده در اینستاگرام' : '',
		);

		if ( 2 === $media_type ) {
			$slide['type'] = 'video';

			if ( 'download' === $settings['video_mode'] ) {
				$dl_reason = '';
				$video_id  = $this->sideload_remote_file( $video_url, $post_id, $title, $dl_reason );
				if ( ! $video_id ) {
					wp_delete_post( $post_id, true );
					$reason = 'دانلود فایل ویدیو شکست خورد. ' . ( $dl_reason ? $dl_reason : '' ) . ' — پیشنهاد: در تنظیمات، «حالت ویدیو» را روی «لینک مستقیم CDN» بگذارید تا نیازی به دانلود ویدیو روی هاست نباشد.';
					return false;
				}
				$slide['video_source'] = 'upload';
				$slide['video_id']     = $video_id;
				$slide['video_url']    = '';
			} else {
				$slide['video_source'] = 'url';
				$slide['video_url']    = $video_url;
				$slide['video_id']     = 0;
			}

			// تصویر کاور ویدیو (در صورت وجود) همیشه در وردپرس آپلود می‌شود چون سبک است
			$poster_id = $image_url ? $this->sideload_remote_file( $image_url, $post_id, $title . ' - کاور' ) : 0;
			$slide['video_poster_id'] = $poster_id ? $poster_id : 0;

			if ( $poster_id ) {
				set_post_thumbnail( $post_id, $poster_id );
			}
		} else {
			$slide['type'] = 'image';

			$img_reason = '';
			$image_id   = $this->sideload_remote_file( $image_url, $post_id, $title, $img_reason );
			if ( ! $image_id ) {
				wp_delete_post( $post_id, true );
				$reason = 'دانلود فایل تصویر شکست خورد. ' . ( $img_reason ? $img_reason : '' );
				return false;
			}
			$slide['image_id'] = $image_id;
			set_post_thumbnail( $post_id, $image_id );
		}

		update_post_meta( $post_id, '_pls_slides', array( $slide ) );

		// جدیدترین پست‌ها بالاتر قرار بگیرند
		$taken_at = isset( $item['taken_at'] ) ? (int) $item['taken_at'] : time();
		wp_update_post( array(
			'ID'         => $post_id,
			'menu_order' => -1 * $taken_at,
		) );

		return true;
	}

	private function get_best_image_url( $item ) {
		if ( ! empty( $item['image_versions2']['candidates'][0]['url'] ) ) {
			return $item['image_versions2']['candidates'][0]['url'];
		}
		if ( ! empty( $item['display_url'] ) ) {
			return $item['display_url'];
		}
		return '';
	}

	private function get_best_video_url( $item ) {
		if ( ! empty( $item['video_versions'][0]['url'] ) ) {
			return $item['video_versions'][0]['url'];
		}
		return '';
	}

	/**
	 * دانلود یک فایل خارجی (تصویر/ویدیو) و افزودن آن به کتابخانه رسانه، متصل به یک پست
	 * خروجی: شناسه attachment یا 0 در صورت خطا
	 */
	private function sideload_remote_file( $url, $post_id, $desc = '', &$reason = '' ) {
		if ( empty( $url ) ) {
			$reason = 'لینک فایل خالی بود.';
			return 0;
		}

		$tmp = download_url( $url, 120 );
		if ( is_wp_error( $tmp ) ) {
			$reason = 'خطای دانلود: ' . $tmp->get_error_message();
			return 0;
		}

		$path_parts = wp_parse_url( $url, PHP_URL_PATH );
		$ext        = $path_parts ? pathinfo( $path_parts, PATHINFO_EXTENSION ) : '';
		$ext        = $ext ? strtolower( preg_replace( '/[^a-z0-9]/i', '', $ext ) ) : 'jpg';
		if ( strlen( $ext ) > 4 ) {
			$ext = 'jpg';
		}

		$file_array = array(
			'name'     => sanitize_file_name( 'ig-' . uniqid() . '.' . $ext ),
			'tmp_name' => $tmp,
		);

		$attachment_id = media_handle_sideload( $file_array, $post_id, $desc );

		if ( is_wp_error( $attachment_id ) ) {
			$reason = 'خطای افزودن به کتابخانه رسانه: ' . $attachment_id->get_error_message();
			@unlink( $tmp );
			return 0;
		}

		return (int) $attachment_id;
	}

	/* -------------------------------------------------------------------- */
	/* رابط کاربری تنظیمات                                                   */
	/* -------------------------------------------------------------------- */

	public function render_page() {
		$s = $this->get_settings();
		?>
		<div class="wrap">
			<h1>همگام‌سازی خودکار با اینستاگرام</h1>
			<p style="color:#666;max-width:680px;">
				با اتصال به BoxAPI، جدیدترین پست‌های صفحه اینستاگرام شما به‌صورت خودکار به عنوان استوری در سایت ساخته می‌شوند.
				برای دریافت توکن BoxAPI به
				<a href="https://boxapi.ir/#support" target="_blank" rel="noopener">این لینک</a> مراجعه کنید یا از طریق
				<a href="https://t.me/Boxapi_support" target="_blank" rel="noopener">تلگرام پشتیبانی BoxAPI</a> درخواست دهید.
			</p>

			<?php if ( isset( $_GET['saved'] ) ) : ?>
				<div class="notice notice-success"><p>تنظیمات ذخیره شد.</p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" style="max-width:680px;">
				<input type="hidden" name="action" value="pls_save_instagram_settings">
				<?php wp_nonce_field( 'pls_save_instagram_action', 'pls_instagram_nonce' ); ?>

				<table class="form-table">
					<tr>
						<th><label for="box_token">توکن BoxAPI</label></th>
						<td>
							<input type="password" id="box_token" name="box_token" class="regular-text" dir="ltr" value="<?php echo esc_attr( $s['box_token'] ); ?>" autocomplete="new-password">
							<p class="description">توکنی که از پنل BoxAPI دریافت کرده‌اید را اینجا وارد کنید (بدون کلمه Bearer).</p>
						</td>
					</tr>
					<tr>
						<th><label for="ig_username">یوزرنیم صفحه اینستاگرام</label></th>
						<td>
							<input type="text" id="ig_username" name="ig_username" class="regular-text" dir="ltr" placeholder="mypage" value="<?php echo esc_attr( $s['ig_username'] ); ?>">
							<p class="description">بدون @ وارد کنید — مثلاً: printerland3d</p>
						</td>
					</tr>
					<tr>
						<th><label for="count">تعداد پست در هر بار دریافت</label></th>
						<td><input type="number" id="count" name="count" min="1" max="12" value="<?php echo esc_attr( $s['count'] ); ?>"> <span class="description">حداکثر ۱۲ پست در هر ریکوئست</span></td>
					</tr>
					<tr>
						<th>وضعیت استوری‌های ساخته‌شده</th>
						<td>
							<label><input type="radio" name="post_status" value="publish" <?php checked( $s['post_status'], 'publish' ); ?>> منتشرشده</label>
							&nbsp;&nbsp;
							<label><input type="radio" name="post_status" value="draft" <?php checked( $s['post_status'], 'draft' ); ?>> پیش‌نویس (بررسی دستی قبل از انتشار)</label>
						</td>
					</tr>
					<tr>
						<th>نحوه ذخیره ویدیو</th>
						<td>
							<label><input type="radio" name="video_mode" value="link" <?php checked( $s['video_mode'], 'link' ); ?>> استفاده از لینک مستقیم اینستاگرام (سریع‌تر، بدون مصرف فضای سرور)</label><br>
							<label><input type="radio" name="video_mode" value="download" <?php checked( $s['video_mode'], 'download' ); ?>> دانلود و ذخیره ویدیو در کتابخانه رسانه وردپرس</label>
							<p class="description">لینک مستقیم اینستاگرام معمولاً پس از مدتی منقضی می‌شود؛ در آن صورت با اجرای دوباره همگام‌سازی به‌روزرسانی نمی‌شود مگر پست به‌صورت دستی حذف و مجدداً دریافت شود.</p>
						</td>
					</tr>
					<tr>
						<th>همگام‌سازی خودکار</th>
						<td>
							<label><input type="checkbox" name="auto_sync" value="1" <?php checked( $s['auto_sync'], 1 ); ?>> فعال باشد (از طریق WP-Cron)</label>
							<br><br>
							<select name="interval">
								<option value="hourly" <?php selected( $s['interval'], 'hourly' ); ?>>هر ساعت</option>
								<option value="pls_six_hours" <?php selected( $s['interval'], 'pls_six_hours' ); ?>>هر ۶ ساعت</option>
								<option value="twicedaily" <?php selected( $s['interval'], 'twicedaily' ); ?>>دو بار در روز</option>
								<option value="daily" <?php selected( $s['interval'], 'daily' ); ?>>روزانه</option>
							</select>
						</td>
					</tr>
				</table>

				<?php submit_button( 'ذخیره تنظیمات' ); ?>
			</form>

			<hr>

			<h2>دریافت دستی</h2>
			<p>
				<button type="button" class="button button-primary" id="pls-instagram-sync-now">دریافت پست‌های جدید همین حالا</button>
				<span id="pls-instagram-sync-spinner" class="spinner" style="float:none;"></span>
			</p>
			<div id="pls-instagram-sync-result"></div>

			<p style="color:#888;">
				آخرین اجرا:
				<?php echo $s['last_sync'] ? esc_html( date_i18n( 'Y/m/d H:i', $s['last_sync'] ) ) : 'هنوز اجرا نشده'; ?>
				<?php if ( $s['last_result'] ) : ?>
					— <?php echo esc_html( $s['last_result'] ); ?>
				<?php endif; ?>
			</p>
		</div>

		<script>
		(function($){
			$('#pls-instagram-sync-now').on('click', function(){
				var $btn = $(this), $spin = $('#pls-instagram-sync-spinner'), $res = $('#pls-instagram-sync-result');
				$btn.prop('disabled', true);
				$spin.addClass('is-active');
				$res.html('');
				$.post(ajaxurl, {
					action: 'pls_instagram_sync_now',
					nonce: '<?php echo esc_js( wp_create_nonce( 'pls_instagram_sync_nonce' ) ); ?>'
				}).done(function(resp){
					if (resp.success) {
						$res.html('<div class="notice notice-success" style="margin-top:10px;"><p>' + resp.data.imported + ' استوری جدید اضافه شد (از ' + resp.data.total + ' پست بررسی‌شده، ' + resp.data.skipped + ' مورد تکراری بود).</p></div>');
					} else {
						$res.html('<div class="notice notice-error" style="margin-top:10px;"><p>' + (resp.data && resp.data.message ? resp.data.message : 'خطای نامشخص') + '</p></div>');
					}
				}).fail(function(){
					$res.html('<div class="notice notice-error" style="margin-top:10px;"><p>ارتباط با سرور برقرار نشد.</p></div>');
				}).always(function(){
					$btn.prop('disabled', false);
					$spin.removeClass('is-active');
					location.reload();
				});
			});
		})(jQuery);
		</script>
		<?php
	}
}
