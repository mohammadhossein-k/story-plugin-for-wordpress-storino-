<?php
if ( ! defined( 'ABSPATH' ) ) exit;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Icons_Manager;

class PLS_Story_Widget extends Widget_Base {

	public function get_name() { return 'pls-story-bar'; }
	public function get_title() { return 'نوار استوری استوری‌نو'; }
	public function get_icon() { return 'eicon-post-slider'; }
	public function get_categories() { return array( 'storino' ); }
	public function get_keywords() { return array( 'story', 'استوری', 'اینستاگرام', 'video', 'reels', 'storino' ); }

	public function get_style_depends() { return array( 'pls-frontend' ); }
	public function get_script_depends() { return array( 'pls-frontend' ); }

	protected function register_controls() {

		/* =========================================================
		 * تب محتوا
		 * ========================================================= */
		$this->start_controls_section( 'sec_content', array(
			'label' => 'انتخاب استوری‌ها',
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$this->add_control( 'stories', array(
			'label'       => 'استوری‌ها',
			'type'        => PLS_Story_Order_Control::TYPE,
			'options'     => PLS_Helpers::get_story_choices(),
			'description' => 'برای تغییر ترتیب نمایش، دستگیرهٔ کنار استوری را بکشید یا روی آن از کلیدهای بالا و پایین استفاده کنید. فهرست خالی، استوری‌های منتشرشده را به ترتیب پیش‌فرض نمایش می‌دهد.',
		) );

		$this->add_control( 'stories_limit', array(
			'label'   => 'حداکثر تعداد نمایش',
			'type'    => Controls_Manager::NUMBER,
			'min'     => 1,
			'max'     => 30,
			'default' => 10,
		) );

		$this->add_control( 'enable_mobile_style', array(
			'label'       => 'فعال‌سازی قالب جداگانه برای موبایل',
			'type'        => Controls_Manager::SWITCHER,
			'label_on'    => 'بله',
			'label_off'   => 'خیر',
			'default'     => 'no',
			'description' => 'اگر خاموش باشد، همان قالب دسکتاپ روی موبایل هم نمایش داده می‌شود (ساده‌ترین و سبک‌ترین حالت). فقط در صورت نیاز واقعی به دو ظاهر متفاوت آن را فعال کنید.',
		) );

		$this->add_control( 'style_mode_desktop', array(
			'label'   => 'قالب بصری — دسکتاپ',
			'type'    => Controls_Manager::SELECT,
			'default' => 'instagram',
			'options' => array(
				'instagram' => 'اینستاگرام (رینگ دور دایره)',
				'minimal'   => 'مینیمال (دایره ساده)',
				'glass'     => 'کارت شیشه‌ای (Glassmorphism)',
				'neon'      => 'نئون (درخشش رنگی دور کارت)',
				'square'    => 'مربعی مدرن (ردیف تامنیل)',
				'list'      => 'لیستی (مستطیل، بابل و عنوان)',
			),
		) );

		$this->add_control( 'style_mode_mobile', array(
			'label'       => 'قالب بصری — موبایل',
			'type'        => Controls_Manager::SELECT,
			'default'     => 'instagram',
			'condition'   => array( 'enable_mobile_style' => 'yes' ),
			'options'     => array(
				'instagram' => 'اینستاگرام (رینگ دور دایره)',
				'minimal'   => 'مینیمال (دایره ساده)',
				'glass'     => 'کارت شیشه‌ای (Glassmorphism)',
				'neon'      => 'نئون (درخشش رنگی دور کارت)',
				'square'    => 'مربعی مدرن (ردیف تامنیل)',
				'list'      => 'لیستی (مستطیل، بابل و عنوان)',
			),
			'description' => 'می‌توانید قالب متفاوتی از دسکتاپ برای موبایل انتخاب کنید؛ مثلاً اینستاگرام روی گوشی و صنعتی روی دسکتاپ.',
		) );

		$this->add_control( 'show_title', array(
			'label'     => 'نمایش عنوان زیر استوری',
			'type'      => Controls_Manager::SWITCHER,
			'label_on'  => 'بله',
			'label_off' => 'خیر',
			'default'   => 'yes',
		) );

		$this->end_controls_section();

		/* ---------- بارگذاری محتوا ---------- */
		$this->start_controls_section( 'sec_loading', array(
			'label' => 'بارگذاری محتوا (کارایی)',
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$this->add_control( 'load_mode', array(
			'label'       => 'محل بارگذاری اسلایدها',
			'type'        => Controls_Manager::SELECT,
			'default'     => 'lazy',
			'options'     => array(
				'eager' => 'همراه صفحه (سمت سرور/سایت)',
				'lazy'  => 'فقط با کلیک کاربر (سمت کاربر / AJAX)',
			),
			'description' => 'برای هاست‌های اشتراکی و ویدیوی زیاد، «سمت کاربر» پیشنهاد می‌شود.',
		) );

		$this->add_control( 'autoplay_duration', array(
			'label'       => 'مدت نمایش هر اسلاید تصویری (ثانیه)',
			'type'        => Controls_Manager::NUMBER,
			'min'         => 1,
			'max'         => 30,
			'default'     => 5,
			'description' => 'مدت اسلایدهای ویدیویی برابر طول خود ویدیو است.',
		) );

		$this->add_control( 'video_muted', array(
			'label'     => 'پخش خودکار ویدیو با صدای قطع (Muted)',
			'type'      => Controls_Manager::SWITCHER,
			'label_on'  => 'بله',
			'label_off' => 'خیر',
			'default'   => 'yes',
		) );

		$this->end_controls_section();

		/* ---------- تعاملات ویوئر ---------- */
		$this->start_controls_section( 'sec_interactions', array(
			'label' => 'تعاملات ویوئر',
			'tab'   => Controls_Manager::TAB_CONTENT,
		) );

		$this->add_control( 'show_nav_arrows', array(
			'label'     => 'نمایش فلش‌های چپ/راست (دستی)',
			'type'      => Controls_Manager::SWITCHER,
			'label_on'  => 'بله',
			'label_off' => 'خیر',
			'default'   => 'yes',
			'description' => 'سوییچ خودکار بین اسلاید/استوری همیشه فعال است؛ این گزینه فقط فلش‌های نمایشی را کنترل می‌کند.',
		) );

		$this->add_control( 'enable_hold_pause', array(
			'label'     => 'مکث با نگه‌داشتن انگشت/موس',
			'type'      => Controls_Manager::SWITCHER,
			'label_on'  => 'بله',
			'label_off' => 'خیر',
			'default'   => 'yes',
		) );

		$this->add_control( 'show_bottom_timebar', array(
			'label'     => 'نمایش نوار زمان در پایین محتوا',
			'type'      => Controls_Manager::SWITCHER,
			'label_on'  => 'بله',
			'label_off' => 'خیر',
			'default'   => 'yes',
		) );

		$this->end_controls_section();

		/* ---------- آیکن‌های سفارشی ---------- */
		$this->start_controls_section( 'sec_icons', array(
			'label'       => 'آیکن‌های ویوئر',
			'tab'         => Controls_Manager::TAB_CONTENT,
			'description' => 'برای هرکدام آیکن دلخواه خودتان را انتخاب کنید. اگر خالی بگذارید، ابتدا از آیکنی که در «استوری‌نو > تنظیمات ظاهری» تنظیم کرده‌اید استفاده می‌شود، و اگر آنجا هم چیزی تنظیم نشده باشد، آیکن پیش‌فرض پلاگین نمایش داده می‌شود.',
		) );

		$this->add_control( 'icon_arrow_prev', array(
			'label'            => 'آیکن دکمه «قبلی»',
			'type'             => Controls_Manager::ICONS,
			'skin'             => 'inline',
			'label_block'      => false,
		) );

		$this->add_control( 'icon_arrow_next', array(
			'label'            => 'آیکن دکمه «بعدی»',
			'type'             => Controls_Manager::ICONS,
			'skin'             => 'inline',
			'label_block'      => false,
		) );

		$this->add_control( 'icon_close', array(
			'label'            => 'آیکن دکمه «بستن» (✕)',
			'type'             => Controls_Manager::ICONS,
			'skin'             => 'inline',
			'label_block'      => false,
		) );

		$this->add_control( 'icon_mute', array(
			'label'            => 'آیکن «صدا قطع است»',
			'type'             => Controls_Manager::ICONS,
			'skin'             => 'inline',
			'label_block'      => false,
		) );

		$this->add_control( 'icon_unmute', array(
			'label'            => 'آیکن «صدا فعال است»',
			'type'             => Controls_Manager::ICONS,
			'skin'             => 'inline',
			'label_block'      => false,
		) );

		$this->end_controls_section();

		/* =========================================================
		 * تب استایل
		 * ========================================================= */
		$this->start_controls_section( 'sec_style_bubbles', array(
			'label' => 'بابل‌های استوری',
			'tab'   => Controls_Manager::TAB_STYLE,
		) );

		$this->add_responsive_control( 'bubble_size', array(
			'label'     => 'اندازه آواتار/کارت (px)',
			'type'      => Controls_Manager::SLIDER,
			'range'     => array( 'px' => array( 'min' => 40, 'max' => 200 ) ),
			'default'   => array( 'unit' => 'px', 'size' => 92 ),
			'tablet_default' => array( 'unit' => 'px', 'size' => 80 ),
			'mobile_default' => array( 'unit' => 'px', 'size' => 68 ),
			'selectors' => array(
				'{{WRAPPER}} .pls-stories' => '--pls-size: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'bubble_gap', array(
			'label'     => 'فاصله بین استوری‌ها (px)',
			'type'      => Controls_Manager::SLIDER,
			'range'     => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
			'default'   => array( 'unit' => 'px', 'size' => 16 ),
			'tablet_default' => array( 'unit' => 'px', 'size' => 12 ),
			'mobile_default' => array( 'unit' => 'px', 'size' => 10 ),
			'selectors' => array(
				'{{WRAPPER}} .pls-row' => 'gap: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_control( 'accent_color', array(
			'label'     => 'رنگ اصلی (نئون/مربعی/مینیمال + برچسب‌ها)',
			'type'      => Controls_Manager::COLOR,
			'default'   => '#FF7A3D',
			'selectors' => array(
				'{{WRAPPER}} .pls-stories' => '--pls-accent: {{VALUE}};',
			),
		) );

		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name'     => 'title_typography',
			'label'    => 'تایپوگرافی عنوان',
			'selector' => '{{WRAPPER}} .pls-bubble-title',
			'exclude'  => array( 'font_size' ), // اندازه فونت جدا و همیشه ریسپانسیو کنترل می‌شود
		) );

		$this->add_responsive_control( 'title_font_size', array(
			'label'     => 'اندازه فونت عنوان (px)',
			'type'      => Controls_Manager::SLIDER,
			'range'     => array( 'px' => array( 'min' => 8, 'max' => 28 ) ),
			'default'   => array( 'unit' => 'px', 'size' => 12.5 ),
			'tablet_default' => array( 'unit' => 'px', 'size' => 12 ),
			'mobile_default' => array( 'unit' => 'px', 'size' => 11 ),
			'selectors' => array(
				'{{WRAPPER}} .pls-stories' => '--pls-title-font-size: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_control( 'title_color', array(
			'label'     => 'رنگ عنوان',
			'type'      => Controls_Manager::COLOR,
			'selectors' => array(
				'{{WRAPPER}} .pls-bubble-title' => 'color: {{VALUE}};',
			),
		) );

		$this->add_responsive_control( 'title_spacing', array(
			'label'     => 'فاصله عنوان از کارت استوری (px)',
			'type'      => Controls_Manager::SLIDER,
			'range'     => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
			'default'   => array( 'unit' => 'px', 'size' => 8 ),
			'selectors' => array(
				'{{WRAPPER}} .pls-stories' => '--pls-title-spacing: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->end_controls_section();

		/* ---------- استایل رینگ بابل (قالب اینستاگرام و قالب لیستی از این تنظیمات استفاده می‌کنند) ---------- */
		$this->start_controls_section( 'sec_style_ring', array(
			'label'      => 'رینگ دور بابل (اینستاگرام + لیستی)',
			'tab'        => Controls_Manager::TAB_STYLE,
			'conditions' => array(
				'relation' => 'or',
				'terms'    => array(
					array( 'name' => 'style_mode_desktop', 'operator' => '==', 'value' => 'instagram' ),
					array( 'name' => 'style_mode_mobile', 'operator' => '==', 'value' => 'instagram' ),
					array( 'name' => 'style_mode_desktop', 'operator' => '==', 'value' => 'list' ),
					array( 'name' => 'style_mode_mobile', 'operator' => '==', 'value' => 'list' ),
				),
			),
		) );

		$this->add_control( 'ring_type', array(
			'label'   => 'نوع رینگ',
			'type'    => Controls_Manager::SELECT,
			'default' => 'gradient',
			'options' => array(
				'gradient' => 'گرادیانت (مثل اینستاگرام اصلی)',
				'solid'    => 'رنگ مطلق (تک‌رنگ)',
			),
		) );

		$this->add_control( 'ring_color_solid', array(
			'label'     => 'رنگ رینگ (تک‌رنگ)',
			'type'      => Controls_Manager::COLOR,
			'default'   => '#FF7A3D',
			'condition' => array( 'ring_type' => 'solid' ),
			'selectors' => array(
				'{{WRAPPER}} .pls-stories' => '--pls-ring-solid: {{VALUE}};',
			),
		) );

		$this->add_control( 'ring_color_1', array(
			'label'     => 'رنگ گرادیانت ۱',
			'type'      => Controls_Manager::COLOR,
			'default'   => '#FF7A3D',
			'condition' => array( 'ring_type' => 'gradient' ),
			'selectors' => array(
				'{{WRAPPER}} .pls-stories' => '--pls-ring-g1: {{VALUE}};',
			),
		) );

		$this->add_control( 'ring_color_2', array(
			'label'     => 'رنگ گرادیانت ۲',
			'type'      => Controls_Manager::COLOR,
			'default'   => '#FFD36E',
			'condition' => array( 'ring_type' => 'gradient' ),
			'selectors' => array(
				'{{WRAPPER}} .pls-stories' => '--pls-ring-g2: {{VALUE}};',
			),
		) );

		$this->add_control( 'ring_color_3', array(
			'label'     => 'رنگ گرادیانت ۳',
			'type'      => Controls_Manager::COLOR,
			'default'   => '#FF5E9C',
			'condition' => array( 'ring_type' => 'gradient' ),
			'selectors' => array(
				'{{WRAPPER}} .pls-stories' => '--pls-ring-g3: {{VALUE}};',
			),
		) );

		$this->add_control( 'ring_thickness', array(
			'label'     => 'ضخامت رینگ (px)',
			'type'      => Controls_Manager::SLIDER,
			'range'     => array( 'px' => array( 'min' => 0, 'max' => 12 ) ),
			'default'   => array( 'unit' => 'px', 'size' => 3 ),
			'selectors' => array(
				'{{WRAPPER}} .pls-stories' => '--pls-ring-thickness: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_control( 'ring_gap', array(
			'label'       => 'فاصله رینگ تا تصویر (px)',
			'type'        => Controls_Manager::SLIDER,
			'range'       => array( 'px' => array( 'min' => 0, 'max' => 14 ) ),
			'default'     => array( 'unit' => 'px', 'size' => 3 ),
			'description' => 'همان فاصله سفید بین رینگ رنگی و خود عکس، دقیقاً مثل اینستاگرام.',
			'selectors'   => array(
				'{{WRAPPER}} .pls-stories' => '--pls-ring-gap: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_control( 'ring_gap_color', array(
			'label'     => 'رنگ فاصله بین رینگ و تصویر',
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => array(
				'{{WRAPPER}} .pls-stories' => '--pls-ring-gap-color: {{VALUE}};',
			),
		) );

		$this->end_controls_section();

		/* ---------- استایل قالب لیستی (مستطیل) ---------- */
		$this->start_controls_section( 'sec_style_list', array(
			'label'      => 'قالب لیستی (مستطیل)',
			'tab'        => Controls_Manager::TAB_STYLE,
			'conditions' => array(
				'relation' => 'or',
				'terms'    => array(
					array( 'name' => 'style_mode_desktop', 'operator' => '==', 'value' => 'list' ),
					array( 'name' => 'style_mode_mobile', 'operator' => '==', 'value' => 'list' ),
				),
			),
		) );

		$this->add_control( 'list_note', array(
			'type' => Controls_Manager::RAW_HTML,
			'raw'  => 'استایل خودِ بابل (رینگ گرادیانت/تک‌رنگ) از بخش «رینگ دور بابل» در بالا کنترل می‌شود؛ اینجا فقط ابعاد و ظاهر مستطیل تنظیم می‌شود.',
			'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
		) );

		$this->add_responsive_control( 'list_width', array(
			'label'     => 'عرض مستطیل (px)',
			'type'      => Controls_Manager::SLIDER,
			'range'     => array( 'px' => array( 'min' => 120, 'max' => 400 ) ),
			'default'   => array( 'unit' => 'px', 'size' => 220 ),
			'tablet_default' => array( 'unit' => 'px', 'size' => 200 ),
			'mobile_default' => array( 'unit' => 'px', 'size' => 180 ),
			'selectors' => array(
				'{{WRAPPER}} .pls-stories' => '--pls-list-width: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'list_height', array(
			'label'     => 'ارتفاع مستطیل (px)',
			'type'      => Controls_Manager::SLIDER,
			'range'     => array( 'px' => array( 'min' => 48, 'max' => 160 ) ),
			'default'   => array( 'unit' => 'px', 'size' => 64 ),
			'tablet_default' => array( 'unit' => 'px', 'size' => 60 ),
			'mobile_default' => array( 'unit' => 'px', 'size' => 56 ),
			'selectors' => array(
				'{{WRAPPER}} .pls-stories' => '--pls-list-height: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'list_avatar_size', array(
			'label'       => 'اندازه بابل داخل مستطیل (px)',
			'type'        => Controls_Manager::SLIDER,
			'range'       => array( 'px' => array( 'min' => 24, 'max' => 120 ) ),
			'default'     => array( 'unit' => 'px', 'size' => 44 ),
			'tablet_default' => array( 'unit' => 'px', 'size' => 40 ),
			'mobile_default' => array( 'unit' => 'px', 'size' => 36 ),
			'description' => 'مستقل از اندازه‌ی کل مستطیل است.',
			'selectors'   => array(
				'{{WRAPPER}} .pls-stories' => '--pls-list-avatar-size: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_control( 'list_radius', array(
			'label'     => 'گردی گوشه‌های مستطیل (px)',
			'type'      => Controls_Manager::SLIDER,
			'range'     => array( 'px' => array( 'min' => 0, 'max' => 40 ) ),
			'default'   => array( 'unit' => 'px', 'size' => 12 ),
			'selectors' => array(
				'{{WRAPPER}} .pls-stories' => '--pls-list-radius: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_control( 'list_border_color', array(
			'label'     => 'رنگ بردر مستطیل',
			'type'      => Controls_Manager::COLOR,
			'default'   => 'rgba(0,0,0,.15)',
			'selectors' => array(
				'{{WRAPPER}} .pls-stories' => '--pls-list-border-color: {{VALUE}};',
			),
		) );

		$this->add_control( 'list_bg_color', array(
			'label'     => 'رنگ پس‌زمینه مستطیل',
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => array(
				'{{WRAPPER}} .pls-stories' => '--pls-list-bg: {{VALUE}};',
			),
		) );

		$this->add_responsive_control( 'list_padding_right', array(
			'label'     => 'فاصله عنوان از سمت راست مستطیل (px)',
			'type'      => Controls_Manager::SLIDER,
			'range'     => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
			'default'   => array( 'unit' => 'px', 'size' => 14 ),
			'selectors' => array(
				'{{WRAPPER}} .pls-stories' => '--pls-list-padding-right: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->add_responsive_control( 'list_padding_left', array(
			'label'     => 'فاصله بابل از سمت چپ مستطیل (px)',
			'type'      => Controls_Manager::SLIDER,
			'range'     => array( 'px' => array( 'min' => 0, 'max' => 60 ) ),
			'default'   => array( 'unit' => 'px', 'size' => 14 ),
			'selectors' => array(
				'{{WRAPPER}} .pls-stories' => '--pls-list-padding-left: {{SIZE}}{{UNIT}};',
			),
		) );

		$this->end_controls_section();
		$this->start_controls_section( 'sec_style_viewer_text', array(
			'label' => 'ویوئر — متن و دکمه',
			'tab'   => Controls_Manager::TAB_STYLE,
		) );

		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name'     => 'caption_typography',
			'label'    => 'تایپوگرافی کپشن',
			'selector' => '{{WRAPPER}} .pls-viewer-caption',
		) );

		$this->add_control( 'caption_color', array(
			'label'     => 'رنگ کپشن',
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => array(
				'{{WRAPPER}} .pls-viewer-caption' => 'color: {{VALUE}};',
			),
		) );

		$this->add_group_control( Group_Control_Typography::get_type(), array(
			'name'     => 'cta_typography',
			'label'    => 'تایپوگرافی دکمه CTA',
			'selector' => '{{WRAPPER}} .pls-viewer-cta a',
		) );

		$this->end_controls_section();

		/* ---------- ویوئر: نوار پیشرفت و پس‌زمینه ---------- */
		$this->start_controls_section( 'sec_style_viewer_bars', array(
			'label' => 'ویوئر — نوار پیشرفت و پس‌زمینه',
			'tab'   => Controls_Manager::TAB_STYLE,
		) );

		$this->add_control( 'progress_track_color', array(
			'label'     => 'رنگ مسیر نوار (پرنشده)',
			'type'      => Controls_Manager::COLOR,
			'default'   => 'rgba(255,255,255,.35)',
			'selectors' => array(
				'{{WRAPPER}} .pls-progress-seg, {{WRAPPER}} .pls-timebar-track' => 'background: {{VALUE}};',
			),
		) );

		$this->add_control( 'progress_fill_color', array(
			'label'     => 'رنگ نوار پرشده',
			'type'      => Controls_Manager::COLOR,
			'default'   => '#ffffff',
			'selectors' => array(
				'{{WRAPPER}} .pls-progress-fill, {{WRAPPER}} .pls-timebar-fill' => 'background: {{VALUE}};',
			),
		) );

		$this->add_control( 'stage_bg_color', array(
			'label'     => 'رنگ پس‌زمینه کارت ویوئر (پشت تصویر/ویدیو)',
			'type'      => Controls_Manager::COLOR,
			'default'   => '#000000',
			'selectors' => array(
				'{{WRAPPER}} .pls-viewer-stage' => 'background-color: {{VALUE}};',
			),
		) );

		$this->end_controls_section();
	}

	/**
	 * تبدیل مقدار یک کنترل آیکن المنتور به HTML؛ اولویت با آیکن انتخاب‌شده در خود ویجت است،
	 * در غیر این صورت از تصویر سراسری «تنظیمات ظاهری» استفاده می‌شود، و اگر آن هم تنظیم نشده
	 * باشد رشته خالی برمی‌گردد (جاوااسکریپت فرانت‌اند در آن صورت آیکن پیش‌فرض خودش را نشان می‌دهد).
	 */
	private function render_icon_html( $icon_value, $global_key = '' ) {
		if ( ! empty( $icon_value['value'] ) ) {
			ob_start();
			Icons_Manager::render_icon( $icon_value, array( 'aria-hidden' => 'true' ) );
			return ob_get_clean();
		}

		if ( $global_key && class_exists( 'PLS_Settings' ) ) {
			$url = PLS_Settings::instance()->get_icon_url( $global_key );
			if ( $url ) {
				return '<img src="' . esc_url( $url ) . '" alt="" style="width:16px;height:16px;object-fit:contain;display:block;">';
			}
		}

		return '';
	}

	protected function render() {
		$s = $this->get_settings_for_display();

		$selected_ids = ! empty( $s['stories'] ) ? array_map( 'absint', $s['stories'] ) : array();
		$limit        = ! empty( $s['stories_limit'] ) ? (int) $s['stories_limit'] : 10;

		$query_args = array(
			'post_type'      => 'pls_story',
			'post_status'    => 'publish',
			'orderby'        => 'menu_order',
			'order'          => 'ASC',
			'posts_per_page' => $limit,
		);

		if ( ! empty( $selected_ids ) ) {
			$query_args['post__in'] = $selected_ids;
			$query_args['orderby']  = 'post__in';
		}

		$stories = get_posts( $query_args );

		if ( empty( $stories ) ) {
			if ( \Elementor\Plugin::$instance->editor->is_edit_mode() ) {
				echo '<div style="padding:20px;background:#f5f5f5;text-align:center;border-radius:8px;">هیچ استوری منتشرشده‌ای یافت نشد. از منوی «استوری‌نو» یکی اضافه کنید.</div>';
			}
			return;
		}

		$valid_styles   = array( 'instagram', 'minimal', 'glass', 'neon', 'square', 'list' );
		$style_desktop  = in_array( $s['style_mode_desktop'], $valid_styles, true ) ? $s['style_mode_desktop'] : 'instagram';
		$use_mobile_style = 'yes' === $s['enable_mobile_style'];
		$style_mobile   = $use_mobile_style && in_array( $s['style_mode_mobile'], $valid_styles, true ) ? $s['style_mode_mobile'] : $style_desktop;
		$load_mode    = 'eager' === $s['load_mode'] ? 'eager' : 'lazy';
		$autoplay_sec = ! empty( $s['autoplay_duration'] ) ? (int) $s['autoplay_duration'] : 5;
		$video_muted  = 'yes' === $s['video_muted'] ? '1' : '0';
		$show_title   = 'yes' === $s['show_title'];

		$show_arrows  = 'yes' === $s['show_nav_arrows'] ? '1' : '0';
		$hold_pause   = 'yes' === $s['enable_hold_pause'] ? '1' : '0';
		$bottom_bar   = 'yes' === $s['show_bottom_timebar'] ? '1' : '0';

		$ring_type = ! empty( $s['ring_type'] ) ? $s['ring_type'] : 'gradient';

		$icon_prev   = $this->render_icon_html( $s['icon_arrow_prev'] ?? array(), 'prev' );
		$icon_next   = $this->render_icon_html( $s['icon_arrow_next'] ?? array(), 'next' );
		$icon_close  = $this->render_icon_html( $s['icon_close'] ?? array(), 'close' );
		$icon_mute   = $this->render_icon_html( $s['icon_mute'] ?? array(), 'mute' );
		$icon_unmute = $this->render_icon_html( $s['icon_unmute'] ?? array(), 'unmute' );

		$story_ids_list = wp_list_pluck( $stories, 'ID' );
		?>
		<div class="pls-stories"
			data-style-desktop="<?php echo esc_attr( $style_desktop ); ?>"
			data-style-mobile="<?php echo esc_attr( $style_mobile ); ?>"
			data-ring-type="<?php echo esc_attr( $ring_type ); ?>"
			data-load-mode="<?php echo esc_attr( $load_mode ); ?>"
			data-autoplay="<?php echo esc_attr( $autoplay_sec ); ?>"
			data-video-muted="<?php echo esc_attr( $video_muted ); ?>"
			data-show-arrows="<?php echo esc_attr( $show_arrows ); ?>"
			data-hold-pause="<?php echo esc_attr( $hold_pause ); ?>"
			data-bottom-bar="<?php echo esc_attr( $bottom_bar ); ?>"
			data-story-ids="<?php echo esc_attr( implode( ',', $story_ids_list ) ); ?>">

			<div class="pls-icon-defs" style="display:none" aria-hidden="true">
				<span data-icon="prev"><?php echo $icon_prev; // phpcs:ignore ?></span>
				<span data-icon="next"><?php echo $icon_next; // phpcs:ignore ?></span>
				<span data-icon="close"><?php echo $icon_close; // phpcs:ignore ?></span>
				<span data-icon="mute"><?php echo $icon_mute; // phpcs:ignore ?></span>
				<span data-icon="unmute"><?php echo $icon_unmute; // phpcs:ignore ?></span>
			</div>
			<noscript><style>.pls-stories{opacity:1 !important;}</style></noscript>

			<div class="pls-row">
				<?php foreach ( $stories as $index => $story ) :
					$cover = get_the_post_thumbnail_url( $story->ID, 'medium' );
					$title = get_the_title( $story->ID );
					?>
					<div class="pls-bubble" data-story-id="<?php echo esc_attr( $story->ID ); ?>" data-cover="<?php echo esc_url( $cover ); ?>" tabindex="0" role="button" aria-label="<?php echo esc_attr( $title ); ?>">
						<div class="pls-bubble-ring">
							<div class="pls-bubble-gap">
								<?php if ( $cover ) : ?>
									<?php if ( 0 === $index ) : ?>
									<img
										class="pls-bubble-img skip-lazy no-lazyload"
										src="<?php echo esc_url( $cover ); ?>"
										data-src-original="<?php echo esc_url( $cover ); ?>"
										alt="<?php echo esc_attr( $title ); ?>"
										loading="eager"
										decoding="async"
										data-no-lazy="1"
										data-skip-lazy="1"
										data-no-lazyload="1"
										data-lazy="0"
										fetchpriority="high"
									>
									<?php else : ?>
									<img
										class="pls-bubble-img"
										src="<?php echo esc_url( $cover ); ?>"
										data-src-original="<?php echo esc_url( $cover ); ?>"
										alt="<?php echo esc_attr( $title ); ?>"
										loading="lazy"
										decoding="async"
									>
									<?php endif; ?>
								<?php else : ?>
									<div class="pls-bubble-img"></div>
								<?php endif; ?>
							</div>
						</div>
						<?php if ( $show_title ) : ?>
							<span class="pls-bubble-title"><?php echo esc_html( $title ); ?></span>
						<?php endif; ?>

						<?php if ( 'eager' === $load_mode ) :
							$slides = PLS_Helpers::resolve_slides( $story->ID );
							?>
							<script type="application/json" class="pls-slides-data"><?php echo wp_json_encode( $slides ); ?></script>
						<?php endif; ?>
					</div>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}
}
