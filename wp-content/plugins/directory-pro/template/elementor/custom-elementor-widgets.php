<?php
	if ( ! defined( 'ABSPATH' ) ) {
		exit;
	}
	class Dirpro_Elementor_Custom_Widget {
		private static $instance = null;
		public static function get_instance() {
			if ( ! self::$instance ) {
				self::$instance = new self;
			}
			return self::$instance;
		}
		public function dirpro_add_elementor_custom_widgets() {
			require_once( 'listing-post-all.php' );			
			require_once( 'listing-filter.php' );	
			require_once( 'listing-search.php' );
			require_once( 'listing-category.php' );
			require_once( 'listing-location.php' );
			require_once( 'listing-login.php' );					
			require_once( 'listing-my-account.php' );			
			require_once( 'listing-pricing-table.php' );
			require_once( 'listing-registration.php' );
			
			require_once( 'elementor-single-meta.php' );
			
			
			
		}
		public function init() {
			add_action( 'elementor/widgets/widgets_registered', array( $this, 'dirpro_add_elementor_custom_widgets' ) );
		}
	}
	Dirpro_Elementor_Custom_Widget::get_instance()->init();
	// Add New Category In Elementor Widget
	function dirpro_elementor_widget_categories( $elements_manager ) {
		$elements_manager->add_category(
		'dirpro_elements',
		[
		'title' => esc_html__( 'Directory Pro', 'ivdirectories' ),
		]
		);
	}
add_action( 'elementor/elements/categories_registered', 'dirpro_elementor_widget_categories' );