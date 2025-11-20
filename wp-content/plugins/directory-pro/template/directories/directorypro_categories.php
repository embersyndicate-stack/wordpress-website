<?php
	wp_enqueue_style('iv-bootstrap-4', wp_iv_directories_URLPATH . 'admin/files/css/iv-bootstrap-4.css');
	wp_enqueue_style('iv_property-style-111', wp_iv_directories_URLPATH . 'admin/files/css/categori_cities_filter.css');
	wp_enqueue_script('iv-bootstrap-4-js', wp_iv_directories_URLPATH . 'admin/files/js/bootstrap.min-4.js');
	wp_enqueue_script('iv_property-ar-script-25', wp_iv_directories_URLPATH . 'admin/files/js/popper.min.js');
	global $post,$wpdb,$tag;
	$directory_url=get_option('_iv_directory_url');
	if($directory_url==""){$directory_url='directories';}
	$post_limit='9999';
	if(isset($atts['post_limit']) and $atts['post_limit']!="" ){
		$post_limit=$atts['post_limit'];
	}
	$postcats_arr=array();
	if(isset($atts['slugs'])){
		$postcats = $atts['slugs'];
		$postcats_arr=explode(',',$postcats);
	}
	wp_enqueue_style('ep-style-font-awesome', wp_iv_directories_URLPATH . 'admin/files/css/all.min.css');
?>
<section id="destination" style="background: transparent !important;">
	<section class="bootstrap-wrapper" style="background: transparent !important;">
		<div class="dynamic-bg">
			<div class="row mt-5 cities-sec-row">
				<?php
					$taxonomy = $directory_url.'-category';
					$args = array(
					'orderby'           => 'name',
					'order'             => 'ASC',
					'hide_empty'        => true,
					'exclude'           => array(),
					'exclude_tree'      => array(),
					'include'           => array(),
					'number'            => $post_limit,
					'fields'            => 'all',
					'slug'              => $postcats_arr,			
					'hierarchical'      => true,
					'child_of'          => 0,
					'childless'         => false,
					'show_count'        => '1',
					);
					$terms = get_terms($taxonomy,$args); // Get all terms of a taxonomy
					if ( $terms && !is_wp_error( $terms ) ) :
					$i=0;
					foreach ( $terms as $term_parent ) {
						if($term_parent->count>0){
							$cate_main_image = get_term_meta($term_parent->term_id, 'dirpro_term_image', true); 
							if($cate_main_image!=''){
								$feature_img=$cate_main_image;
								}else{									
								$feature_img= $this->get_dirpro_listing_default_image();
							}							
							$cat_link= get_term_link($term_parent , $directory_url.'-category');
						?>
						<div class="col-md-6 col-lg-4 mb-5">
							<div class="img_overlay_container">
								<div class="img_overlay rounded "></div>
								<a href="<?php echo esc_url($cat_link); ?>">
									<img   src="<?php echo esc_url($feature_img);?>" class="rounded w-100 img-fluid cities_img">
								</a>
								<h6 class="cities_title text-center text-white"><?php echo esc_html($term_parent->name); ?> <small class="text-white text-break">( <?php echo esc_html($term_parent->count); ?> )</small></h6>
							</div>
						</div>
						<?php
						}
					}
					endif;
					wp_reset_query();
				?>
			</div>
		</div>
	</section>
</section>