<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class PLS_Story_Order_Control extends \Elementor\Base_Data_Control {
	const TYPE = 'pls-story-order';

	public function get_type() {
		return self::TYPE;
	}

	public function get_default_value() {
		return array();
	}

	public function enqueue() {
		wp_enqueue_style( 'pls-story-order', PLS_URL . 'assets/css/story-order.css', array(), pls_asset_version( 'assets/css/story-order.css' ) );
		wp_enqueue_script( 'pls-story-order', PLS_URL . 'assets/js/story-order.js', array( 'elementor-editor', 'jquery-ui-sortable' ), pls_asset_version( 'assets/js/story-order.js' ), true );
	}

	public function content_template() {
		$input_uid = $this->get_control_uid();
		?>
		<div class="elementor-control-field">
			<label for="<?php echo esc_attr( $input_uid ); ?>" class="elementor-control-title">{{{ data.label }}}</label>
			<div class="elementor-control-input-wrapper pls-story-order">
				<select id="<?php echo esc_attr( $input_uid ); ?>" class="pls-story-order-picker">
					<option value="">افزودن استوری</option>
					<# _.each( data.options, function( title, id ) { #>
						<option value="{{ id }}">{{ title }}</option>
					<# } ); #>
				</select>
				<ol class="pls-story-order-list" aria-label="ترتیب نمایش استوری‌ها"></ol>
				<p class="pls-story-order-empty">برای مرتب‌سازی، استوری‌ها را از «افزودن استوری» انتخاب کنید.</p>
			</div>
		</div>
		<# if ( data.description ) { #>
			<div class="elementor-control-field-description">{{{ data.description }}}</div>
		<# } #>
		<?php
	}
}
