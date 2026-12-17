<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class PLS_Admin {

	private static $instance = null;

	public static function instance() {
		if ( is_null( self::$instance ) ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'add_meta_boxes', array( $this, 'add_metabox' ) );
		add_action( 'save_post_pls_story', array( $this, 'save_metabox' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	public function enqueue_admin_assets( $hook ) {
		global $post_type;
		if ( 'pls_story' !== $post_type ) {
			return;
		}
		if ( ! in_array( $hook, array( 'post.php', 'post-new.php' ), true ) ) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style( 'pls-admin', PLS_URL . 'assets/css/admin.css', array(), pls_asset_version( 'assets/css/admin.css' ) );
		wp_enqueue_script( 'pls-admin', PLS_URL . 'assets/js/admin.js', array( 'jquery' ), pls_asset_version( 'assets/js/admin.js' ), true );
	}

	public function add_metabox() {
		add_meta_box(
			'pls_slides_box',
			'محتوای استوری (تصویر یا ویدیو)',
			array( $this, 'render_metabox' ),
			'pls_story',
			'normal',
			'high'
		);
	}

	public function render_metabox( $post ) {
		wp_nonce_field( 'pls_save_slides', 'pls_slides_nonce' );

		$slides = get_post_meta( $post->ID, '_pls_slides', true );
		$slide  = ( is_array( $slides ) && ! empty( $slides ) ) ? $slides[0] : array();
		?>
		<p style="color:#666;">هر استوری فقط یک محتوا (تصویر یا ویدیو) دارد. جابه‌جایی بین استوری‌ها با فلش‌های چپ/راست در ویوئر انجام می‌شود.</p>

		<div id="pls-slides-wrap">
			<?php $this->render_row( 0, $slide ); ?>
		</div>
		<?php
	}

	private function render_row( $index, $slide ) {
		$type          = $slide['type'] ?? 'image';
		$image_id      = $slide['image_id'] ?? '';
		$video_source  = $slide['video_source'] ?? 'upload';
		$video_id      = $slide['video_id'] ?? '';
		$video_url     = $slide['video_url'] ?? '';
		$video_poster  = $slide['video_poster_id'] ?? '';
		$duration      = $slide['duration'] ?? 5;
		$caption       = $slide['caption'] ?? '';
		$link          = $slide['link'] ?? '';
		$link_text     = $slide['link_text'] ?? '';

		$image_preview = $image_id ? wp_get_attachment_image_url( (int) $image_id, 'thumbnail' ) : '';
		$poster_preview = $video_poster ? wp_get_attachment_image_url( (int) $video_poster, 'thumbnail' ) : '';
		?>
		<div class="pls-row" data-index="<?php echo esc_attr( $index ); ?>">
			<div class="pls-field">
				<label>نوع محتوا:</label>
				<select name="pls_slides[<?php echo esc_attr( $index ); ?>][type]" class="pls-type-select">
					<option value="image" <?php selected( $type, 'image' ); ?>>تصویر</option>
					<option value="video" <?php selected( $type, 'video' ); ?>>ویدیو</option>
				</select>
			</div>

			<div class="pls-field pls-only-image" style="<?php echo 'video' === $type ? 'display:none;' : ''; ?>">
				<label>تصویر اسلاید:</label>
				<input type="hidden" class="pls-image-id" name="pls_slides[<?php echo esc_attr( $index ); ?>][image_id]" value="<?php echo esc_attr( $image_id ); ?>">
				<div class="pls-preview pls-image-preview">
					<?php if ( $image_preview ) : ?><img src="<?php echo esc_url( $image_preview ); ?>"><?php endif; ?>
				</div>
				<button type="button" class="button pls-upload-image">انتخاب تصویر</button>
			</div>

			<div class="pls-field pls-only-video" style="<?php echo 'image' === $type ? 'display:none;' : ''; ?>">
				<label>منبع ویدیو:</label>
				<select name="pls_slides[<?php echo esc_attr( $index ); ?>][video_source]" class="pls-video-source-select">
					<option value="upload" <?php selected( $video_source, 'upload' ); ?>>آپلود در وردپرس</option>
					<option value="url" <?php selected( $video_source, 'url' ); ?>>لینک مستقیم ویدیو</option>
				</select>

				<div class="pls-video-upload-block" style="<?php echo 'url' === $video_source ? 'display:none;' : ''; ?>">
					<input type="hidden" class="pls-video-id" name="pls_slides[<?php echo esc_attr( $index ); ?>][video_id]" value="<?php echo esc_attr( $video_id ); ?>">
					<div class="pls-preview pls-video-preview">
						<?php if ( $video_id ) : ?><span class="pls-file-chip">فایل ویدیو انتخاب شد (ID: <?php echo esc_html( $video_id ); ?>)</span><?php endif; ?>
					</div>
					<button type="button" class="button pls-upload-video">انتخاب فایل ویدیو</button>
				</div>

				<div class="pls-video-url-block" style="<?php echo 'upload' === $video_source ? 'display:none;' : ''; ?>">
					<input type="url" class="pls-text-input" name="pls_slides[<?php echo esc_attr( $index ); ?>][video_url]" value="<?php echo esc_attr( $video_url ); ?>" placeholder="https://example.com/video.mp4" dir="ltr">
				</div>

				<label style="margin-top:8px;">تصویر کاور ویدیو (Poster) — اختیاری:</label>
				<input type="hidden" class="pls-poster-id" name="pls_slides[<?php echo esc_attr( $index ); ?>][video_poster_id]" value="<?php echo esc_attr( $video_poster ); ?>">
				<div class="pls-preview pls-poster-preview">
					<?php if ( $poster_preview ) : ?><img src="<?php echo esc_url( $poster_preview ); ?>"><?php endif; ?>
				</div>
				<button type="button" class="button pls-upload-poster">انتخاب کاور</button>
			</div>

			<div class="pls-field pls-only-image">
				<label>مدت نمایش (ثانیه):</label>
				<input type="number" min="1" max="60" class="pls-text-input pls-duration" name="pls_slides[<?php echo esc_attr( $index ); ?>][duration]" value="<?php echo esc_attr( $duration ); ?>">
				<small style="color:#888;">برای ویدیو نیازی نیست؛ مدت پخش خودِ ویدیو ملاک است.</small>
			</div>

			<div class="pls-field">
				<label>کپشن (اختیاری):</label>
				<input type="text" class="pls-text-input" name="pls_slides[<?php echo esc_attr( $index ); ?>][caption]" value="<?php echo esc_attr( $caption ); ?>">
			</div>

			<div class="pls-field pls-two-col">
				<div>
					<label>لینک CTA (اختیاری):</label>
					<input type="url" class="pls-text-input" name="pls_slides[<?php echo esc_attr( $index ); ?>][link]" value="<?php echo esc_attr( $link ); ?>" dir="ltr">
				</div>
				<div>
					<label>متن دکمه لینک:</label>
					<input type="text" class="pls-text-input" name="pls_slides[<?php echo esc_attr( $index ); ?>][link_text]" value="<?php echo esc_attr( $link_text ); ?>" placeholder="مشاهده محصول">
				</div>
			</div>
		</div>
		<?php
	}

	public function save_metabox( $post_id ) {
		if ( ! isset( $_POST['pls_slides_nonce'] ) || ! wp_verify_nonce( $_POST['pls_slides_nonce'], 'pls_save_slides' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		$raw    = isset( $_POST['pls_slides'] ) && is_array( $_POST['pls_slides'] ) ? $_POST['pls_slides'] : array();
		$clean  = array();

		foreach ( $raw as $row ) {
			$type = ( isset( $row['type'] ) && 'video' === $row['type'] ) ? 'video' : 'image';

			$slide = array(
				'type'     => $type,
				'duration' => isset( $row['duration'] ) ? absint( $row['duration'] ) : 5,
				'caption'  => isset( $row['caption'] ) ? sanitize_text_field( $row['caption'] ) : '',
				'link'       => isset( $row['link'] ) ? esc_url_raw( $row['link'] ) : '',
				'link_text'  => isset( $row['link_text'] ) ? sanitize_text_field( $row['link_text'] ) : '',
			);

			if ( 'image' === $type ) {
				$slide['image_id'] = isset( $row['image_id'] ) ? absint( $row['image_id'] ) : 0;
				if ( ! $slide['image_id'] ) {
					continue; // ردیف بدون تصویر ذخیره نشود
				}
			} else {
				$slide['video_source']     = ( isset( $row['video_source'] ) && 'url' === $row['video_source'] ) ? 'url' : 'upload';
				$slide['video_id']         = isset( $row['video_id'] ) ? absint( $row['video_id'] ) : 0;
				$slide['video_url']        = isset( $row['video_url'] ) ? esc_url_raw( $row['video_url'] ) : '';
				$slide['video_poster_id']  = isset( $row['video_poster_id'] ) ? absint( $row['video_poster_id'] ) : 0;

				$has_source = ( 'upload' === $slide['video_source'] && $slide['video_id'] )
					|| ( 'url' === $slide['video_source'] && $slide['video_url'] );
				if ( ! $has_source ) {
					continue; // ردیف بدون منبع ویدیو ذخیره نشود
				}
			}

			$clean[] = $slide;
		}

		update_post_meta( $post_id, '_pls_slides', $clean );
	}
}
