<?php
	namespace Elementor;
	class Dirpro_Price_Table_Widget extends Widget_Base {
		public function get_name() {
			return 'dirpro_price_table';
		}
		public function get_title() {
			return esc_html__( 'Price Table', 'ivdirectories' );
		}
		public function get_icon() {
			return 'eicon-post-excerpt';
		}
		public function get_categories() {
			return [ 'dirpro_elements' ];
		}
		protected function register_controls() {
		}
		//Render
		protected function render() {
			$shortcode ="[iv_directories_price_table]";		
		?>
		<div class="elementor-shortcode"><?php echo do_shortcode( shortcode_unautop( $shortcode ) );  ?></div>
		<?php
		}
	} 
Plugin::instance()->widgets_manager->register_widget_type( new Dirpro_Price_Table_Widget );