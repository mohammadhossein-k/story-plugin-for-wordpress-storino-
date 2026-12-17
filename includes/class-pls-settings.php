<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class PLS_Settings {

	private static $instance = null;
	const OPTION_KEY = 'pls_global_icons';

	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'admin_menu', array( $this, 'add_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
		add_action( 'admin_post_pls_save_icons', array( $this, 'handle_save' ) );
	}

	public function add_menu() {
		add_submenu_page(
			'edit.php?post_type=pls_story',
			'تنظیمات ظاهری استوری‌نو',
			'تنظیمات ظاهری',
			'manage_options',
			'pls-appearance-settings',
			array( $this, 'render_page' )
		);
	}

	public function enqueue_assets( $hook ) {
		if ( 'pls_story_page_pls-appearance-settings' !== $hook ) {
			return;
		}
		wp_enqueue_media();
		wp_enqueue_style( 'pls-admin', PLS_URL . 'assets/css/admin.css', array(), pls_asset_version( 'assets/css/admin.css' ) );
		wp_enqueue_script( 'pls-admin', PLS_URL . 'assets/js/admin.js', array( 'jquery' ), pls_asset_version( 'assets/js/admin.js' ), true );
	}

	/**
	 * فهرست آیکن‌های سراسری قابل تنظیم: کلید => لیبل فارسی
	 */
	public function icon_slots() {
		return array(
			'prev'   => 'آیکن دکمه «قبلی» (سوییچ بین استوری‌ها)',
			'next'   => 'آیکن دکمه «بعدی» (سوییچ بین استوری‌ها)',
			'close'  => 'آیکن دکمه «بستن» (✕)',
			'mute'   => 'آیکن «صدا قطع است»',
			'unmute' => 'آیکن «صدا فعال است»',
		);
	}

	public function get_icon_url( $key ) {
		$saved = get_option( self::OPTION_KEY, array() );
		$id    = isset( $saved[ $key ] ) ? (int) $saved[ $key ] : 0;
		if ( ! $id ) {
			return '';
		}
		$url = wp_get_attachment_image_url( $id, 'thumbnail' );
		return $url ? $url : '';
	}

	public function handle_save() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'دسترسی مجاز نیست.' );
		}
		check_admin_referer( 'pls_save_icons_action', 'pls_save_icons_nonce' );

		$slots = array_keys( $this->icon_slots() );
		$data  = array();

		foreach ( $slots as $key ) {
			$field = 'pls_icon_' . $key;
			$data[ $key ] = isset( $_POST[ $field ] ) ? absint( $_POST[ $field ] ) : 0;
		}

		update_option( self::OPTION_KEY, $data );

		wp_safe_redirect( add_query_arg( array(
			'post_type' => 'pls_story',
			'page'      => 'pls-appearance-settings',
			'saved'     => '1',
		), admin_url( 'edit.php' ) ) );
		exit;
	}

	public function render_page() {
		$saved = get_option( self::OPTION_KEY, array() );
		?>
		<div class="wrap">
			<h1>تنظیمات ظاهری استوری‌نو</h1>
			<p style="color:#666;max-width:640px;">
				آیکن‌های پیش‌فرض همه‌ی نوارهای استوری سایت را از اینجا تنظیم کنید (به‌صورت آپلود تصویر/SVG دلخواه).
				اگر برای یک ویجت خاص، آیکن جداگانه‌ای از تب استایل همان ویجت در المنتور انتخاب کرده باشید، همان اولویت
				دارد؛ در غیر این صورت آیکن‌هایی که اینجا تنظیم می‌کنید استفاده می‌شوند و اگر اینجا هم چیزی تنظیم نکنید،
				آیکن پیش‌فرض داخلی پلاگین نمایش داده می‌شود.
			</p>

			<?php if ( isset( $_GET['saved'] ) ) : ?>
				<div class="notice notice-success"><p>تنظیمات ذخیره شد.</p></div>
			<?php endif; ?>

			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="pls_save_icons">
				<?php wp_nonce_field( 'pls_save_icons_action', 'pls_save_icons_nonce' ); ?>

				<div id="pls-icon-settings-wrap" style="max-width:640px;margin-top:20px;">
					<?php foreach ( $this->icon_slots() as $key => $label ) :
						$id       = isset( $saved[ $key ] ) ? (int) $saved[ $key ] : 0;
						$preview  = $id ? wp_get_attachment_image_url( $id, 'thumbnail' ) : '';
						?>
						<div class="pls-row" style="margin-bottom:22px;padding-bottom:18px;border-bottom:1px solid #eee;">
							<label style="display:block;font-weight:600;margin-bottom:8px;"><?php echo esc_html( $label ); ?></label>
							<input type="hidden" class="pls-icon-id" name="pls_icon_<?php echo esc_attr( $key ); ?>" value="<?php echo esc_attr( $id ); ?>">
							<div class="pls-preview pls-icon-preview" style="margin-bottom:8px;">
								<?php if ( $preview ) : ?><img src="<?php echo esc_url( $preview ); ?>" style="max-width:48px;max-height:48px;border-radius:6px;border:1px solid #ddd;"><?php endif; ?>
							</div>
							<button type="button" class="button pls-upload-icon">انتخاب تصویر</button>
							<button type="button" class="button-link pls-remove-icon" style="margin-right:10px;color:#b32d2e;<?php echo $id ? '' : 'display:none;'; ?>">حذف</button>
						</div>
					<?php endforeach; ?>
				</div>

				<?php submit_button( 'ذخیره تنظیمات' ); ?>
			</form>
		</div>
		<?php
	}
}
