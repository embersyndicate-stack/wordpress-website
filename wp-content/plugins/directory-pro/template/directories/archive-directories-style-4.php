<?php
	wp_enqueue_script("jquery");
	wp_enqueue_script('jquery-ui-core');
	wp_enqueue_script('jquery-ui-autocomplete');
	wp_enqueue_style('iv-bootstrap-4', wp_iv_directories_URLPATH . 'admin/files/css/iv-bootstrap-4.css');
	wp_enqueue_style('epdirpro-style-111', wp_iv_directories_URLPATH . 'admin/files/css/styles.css');
	wp_enqueue_style('epdirpro-style-64', wp_iv_directories_URLPATH . 'assets/cube/css/cubeportfolio.css');
	wp_enqueue_style('colorbox', wp_iv_directories_URLPATH . 'admin/files/css/colorbox.css');
	wp_enqueue_script('colorbox', wp_iv_directories_URLPATH . 'admin/files/js/jquery.colorbox-min.js');	
	wp_enqueue_style('epdirpro-stylejqueryUI-666', wp_iv_directories_URLPATH . 'admin/files/css/jquery-ui.css');
	wp_enqueue_style('ep-style-font-awesome', wp_iv_directories_URLPATH . 'admin/files/css/all.min.css');
	wp_enqueue_style('dirpro-post-paging', wp_iv_directories_URLPATH . 'admin/files/css/post-paging.css');
	
	global $post,$wpdb,$tag;
	$main_class = new wp_iv_directories;	
	$search_button_show='no';
	
	$directory_url=get_option('_iv_directory_url');
	if($directory_url==""){$directory_url='directories';}
	$current_post_type=$directory_url;
	$search_button_show=get_option('_search_button_show');
	if($search_button_show==""){$search_button_show='yes';}
	$dir_style5_perpage=get_option('dir_style5_perpage');
	if($dir_style5_perpage==""){$dir_style5_perpage=20;}
	$dirs_data =array();
	$tag_arr= array();
	$paged = (get_query_var('paged')) ? get_query_var('paged') : 1;
	$args = array(
	'post_type' => $directory_url, // enter your custom post type
	'paged' => $paged,
	'post_status' => 'publish',
	'posts_per_page'=> $dir_style5_perpage,  // overrides posts per page in theme settings
	);
	$search_arg= $main_class->dirpro_get_search_args($directory_url);
	$args= array_merge( $args, $search_arg );
	$dir_listing_sort=get_option('_dir_listing_sort');
	if($dir_listing_sort==""){$dir_listing_sort='date';}
	if($dir_listing_sort=='ASC'){
		$args['orderby']='title';
		$args['order']='ASC';
	}
	if($dir_listing_sort=='DESC'){
		$args['orderby']='title';
		$args['order']='DESC';
	}
	// Date 
	if($dir_listing_sort=='date'){
		$args['orderby']='date';
		$args['order']='DESC';
	}
	if($dir_listing_sort=='old-date'){
		$args['orderby']='date';
		$args['order']='ASC';
	}
	if($dir_listing_sort=='rand'){
		$args['orderby']='rand';
		$args['order']='ASC';
	}
	$lat='';$long='';$keyword_post='';$address='';$postcats ='';$selected=''; $load_more='show';
	// Add new shortcode only category
	if(isset($atts['category']) and $atts['category']!="" ){
		$postcats = $atts['category'];
		$args[$directory_url.'-category']=$postcats;	
		$args['posts_per_page']='999999';
		$load_more='no';
	}
	if(isset($atts['locations']) and $atts['locations']!="" ){
		$postlocations = $atts['locations'];
		$args[$directory_url.'-locations']=$postlocations;
		$args['posts_per_page']='999999';
		
	}
	if(isset($atts['tag']) and $atts['tag']!="" ){
		$posttags = $atts['tag'];
		$args[$directory_url.'_tag']=$posttags;
		$args['posts_per_page']='999999';		
	}
	
	if(get_query_var($directory_url.'-category')!=''){
		$postcats = get_query_var($directory_url.'-category');
		$args[$directory_url.'-category']=$postcats;
		$selected=$postcats;	
		$args['posts_per_page']='999999';
		
	}	
	if(get_query_var($directory_url.'-locations')!=''){
		$locations = get_query_var($directory_url.'-locations');
		$args[$directory_url.'-locations']=$locations;
		$args['posts_per_page']='999999';
		$selected_locations=$locations;			
	}
	if( isset($_REQUEST['author'])){ 
		$author = $_REQUEST['author'];
		$args['author']= (int)sanitize_text_field($author);		
	}
	if(get_query_var($directory_url.'_tag')!=''){
		$posttags = get_query_var($directory_url.'_tag');
		$args[$directory_url.'_tag']=$posttags;	
		$args['posts_per_page']='999999';	
	}	
	
	$dir_background_color=get_option('dir5_background_color');
	if($dir_background_color==""){$dir_background_color='#EBEBEB';}
	if(isset($atts['main_background_color'])){
		$dir_background_color=$atts['main_background_color'];
		if($dir_background_color==""){$dir_background_color='#EBEBEB';}
	}
	$active_filter='';
	$dir_single_review_show=get_option('dir5_review_show');
	if($dir_single_review_show==""){$dir_single_review_show='no';}
	$dir_style5_sms=get_option('dir_style5_sms');
	if($dir_style5_sms==""){$dir_style5_sms='yes';}
	$itemcount=0;
	
	$map_position=get_option('dir_map_show');
	if($map_position==''){$map_position='top';}
	if(isset($atts['map']) and $atts['map']!="" ){
		$map_position=$atts['map'];
	}
	
	$dir_searchbar_show=get_option('_dir_searchbar_show');
	if($dir_searchbar_show==""){$dir_searchbar_show="yes";}
	if(isset($atts['search-form']) and $atts['search-form']!="" ){
		$dir_searchbar_show=$atts['search-form'];
	}
	$map_pagging_data_for_grid_4='paging';
	
?>
<!-- wrap everything for our isolated bootstrap -->
<div class="bootstrap-wrapper">	
	<div class="row">		
		<?php
			if($map_position=='top'){
			?>
			<div class="col-md-12 col-lg-12 col-xl-12 ">	
				<?php include(wp_iv_directories_template.'directories/map/archive-attached-map.php');?>
			</div>	
			<?php
			}
		?>
		<!-- archieve page own design font and others -->
		<div class="archieve-page   <?php echo($map_position=='right'? 'col-md-12 col-lg-6 col-xl-6':' col-md-12'); ?>">
			<!-- Search Form -->
			<?php
				if($dir_searchbar_show=='yes'){
					echo do_shortcode('[listing_search action="same_page"]');
				}
			?>
			<!-- end of search form -->
			<!-- sction for sort by catagory -->
			<?php
				$dir_style_4top_filter=get_option('dir_style_4top_filter');
				if($dir_style_4top_filter==""){$dir_style_4top_filter='yes';}
				if($dir_style_4top_filter=='yes'){
				?>
				<div class="filterSearch"><?php esc_html_e( 'Filter', 'ivdirectories' ); ?><i class="fas fa-align-center"></i></div>
				<div class="container archieve-page "  >
					<div class="clearfix" style="margin-top:20px">
						<div id="js-sort-juicy-projects" class="cbp-l-sort cbp-l-filters-right">
							<div class="cbp-l-dropdown">
								<div class="cbp-l-dropdown-wrap">
									<div class="cbp-l-dropdown-header"><?php esc_html_e( 'Date', 'ivdirectories' ); ?></div>
									<div class="cbp-l-dropdown-list">
										<div class="cbp-l-dropdown-item cbp-sort-item cbp-l-dropdown-item--active" data-sort=".cbp-l-grid-projects-date" data-sortBy="int:desc"   ><?php esc_html_e( 'Date', 'ivdirectories' ); ?></div>
										<div class="cbp-l-dropdown-item cbp-sort-item" data-sort=".cbp-l-grid-projects-title" data-sortBy="string:asc" ><?php esc_html_e( 'Title', 'ivdirectories' ); ?></div>
										<?php
											$dir_single_review_show=get_option('dir5_review_show');
											if($dir_single_review_show==""){$dir_single_review_show='yes';}
											if($dir_single_review_show=='yes'){
											?>
											<div class="cbp-l-dropdown-item cbp-sort-item" data-sort=".cbp-l-grid-projects-review" data-sortBy="string:desc"><?php esc_html_e( 'Review', 'ivdirectories' ); ?></div>
											<?php
											}
										?>
									</div>
								</div>
							</div>
							<div class="cbp-l-direction cbp-l-direction--second">
								<div class="cbp-l-direction-item cbp-sort-item" data-sortBy="string:asc"></div>
								<div class="cbp-l-direction-item cbp-sort-item" data-sortBy="string:desc"></div>
							</div>
						</div>
						<div id="js-filters-meet-the-team" class="cbp-l-filters-button cbp-l-filters-alignLeft" >
							<?php
								$active_filter=get_option('active_filter');
								if($active_filter==""){$active_filter='category';}
								if($active_filter=="category"){
									if($postcats==''){	?>
									<div data-filter="*" class="cbp-filter-item">
										<?php esc_html_e('Show All', 'ivdirectories' ); ?>
									</div>
									<?php
										$argscat = array(
										'type'                     => $directory_url,
										'orderby'                  => 'name',
										'order'                    => 'ASC',
										'hide_empty'               => true,
										'hierarchical'             => 1,
										'exclude'                  => '',
										'include'                  => '',
										'number'                   => '',
										'taxonomy'                 => $directory_url.'-category',
										'pad_counts'               => false
										);
										$categories = get_categories( $argscat );
										if ( $categories && !is_wp_error( $categories ) ) :
										foreach ( $categories as $term ) {
											echo '<div data-filter=".'.$term->slug.'" class="cbp-filter-item"> '.$term->name.' <div class="cbp-filter-counter"></div></div>';
										}
										endif;
									?>
									<?php
									}
									if($postcats!=''){ ?>
									<div data-filter="*" class="cbp-filter-item">
										<?php esc_html_e('Show All', 'ivdirectories' ); ?>
									</div>
									<?php
										$term = get_term_by('slug', $postcats, $directory_url.'-category');
										$name = (isset($term->name)? $term->name: $postcats);
										echo '<div data-filter=".'.$postcats.'"  class="cbp-filter-item-active cbp-filter-item"> '.$name.' <div class="cbp-filter-counter"></div></div>';
									}
								}
								if($active_filter=="tag"){
								?>
								<div data-filter="*" class="cbp-filter-item">
									<?php esc_html_e('Show All', 'ivdirectories' ); ?>
								</div>
								<?php
									$args2 = array(
									'type'                     => $directory_url,	
									'orderby'                  => 'name',
									'order'                    => 'ASC',
									'hide_empty'               => true,
									'hierarchical'             => 1,
									'exclude'                  => '',
									'include'                  => '',
									'number'                   => '',
									'taxonomy'                 => $directory_url.'_tag',
									'pad_counts'               => false
									);
									$main_tag = get_categories( $args2 );
									if ( $main_tag && !is_wp_error( $main_tag ) ) :
									foreach ( $main_tag as $term_m ) {
										$checked='';
										echo '<div data-filter=".'.$term_m->slug.'" class="cbp-filter-item"> '.$term_m->name.' <div class="cbp-filter-counter"></div></div>';
									}
									endif;
								}
							?>
						</div>
					</div>
				</div>
				<!-- Item Filter Section -->
				<?php
				}
			?>
			<div class="container archieve-page "  >
				<div class="direc-item ">
					<div id="js-grid-meet-the-team" class="cbp cbp-l-grid-team p-2" >
						<?php
							// For featrue listing***********
							$feature_listing_all =array();
							$feature_listing_all =$args;
							if(isset($search_arg['lng']) and $search_arg['lng']!=''){ 
								$the_query_dpro_grid4 = new WP_GeoQuery( $args );
								}else{  
								$the_query_dpro_grid4 = new WP_Query( $args );
							}
							
							include( wp_iv_directories_template. 'directories/archive_feature_listing4.php');
							$i=0;
							$dir_popup=get_option('_dir_popup');
							if($dir_popup==""){$dir_popup='yes';}
							if ( $the_query_dpro_grid4->have_posts() ) :
							while ( $the_query_dpro_grid4->have_posts() ) : $the_query_dpro_grid4->the_post();
							$id = get_the_ID();
							if(get_post_meta($id, 'dirpro_featured', true)!='featured'){
								$feature_img='';
								if(has_post_thumbnail()){
									$feature_image = wp_get_attachment_image_src( get_post_thumbnail_id( $id ), 'large' );
									if($feature_image[0]!=""){
										$feature_img =$feature_image[0];
									}
									}else{
									$feature_img= $this->get_dirpro_listing_default_image();								
								}
								if($active_filter=="tag"){
									$currentCategory = $main_class->eplisting_get_tag_caching($id,$directory_url);
									}else{
									$currentCategory = $main_class->eplisting_get_categories_caching($id,$directory_url);
								}
								$cat_link='';$cat_name='';$cat_slug='';
								$cat_name2='';
								if(isset($currentCategory[0]->slug)){
									$cat_name2 = $currentCategory[0]->name;
									$cc=0;
									foreach($currentCategory as $c){
										if($cc==0){
											$cat_name2 =$c->name;
											$cat_slug =$c->slug;
											}else{
											$cat_slug = $cat_slug .' '.$c->slug;
											$cat_name2 = $cat_name2 .', '.$c->name;
										}
										$cc++;
									}
								}
								// VIP
								$post_author_id= $the_query_dpro_grid4->post->post_author;
								$author_package_id=get_user_meta($post_author_id, 'iv_directories_package_id', true);
								$have_vip_badge= get_post_meta($author_package_id,'iv_directories_package_vip_badge',true);
								$exprie_date= strtotime (get_user_meta($post_author_id, 'iv_directories_exprie_date', true));
								$current_date=time();
								$vip_image='';
								if($have_vip_badge=='yes'){
									if($exprie_date >= $current_date){
										if(get_option('vip_image_attachment_id')!=""){
											$vip_img= wp_get_attachment_image_src(get_option('vip_image_attachment_id'));
											if(isset($vip_img[0])){
												$vip_image=$vip_img[0];
											}
											}else{
											$vip_image=wp_iv_directories_URLPATH."/assets/images/vipicon.png";
										}
									}
								}
							?>
							<div class="cbp-item  <?php echo esc_attr($cat_slug); ?> listingdata-col " id="<?php echo esc_html($id); ?>">
								<div class="card card-border-round bg-white">
									<?php
										$dir_top_img=get_option('dir_top_img');
										if($dir_top_img==""){$dir_top_img='yes';}
										if($dir_top_img =='yes'){
										?>
										<div class="card-img-container" >
											<a href="<?php echo get_the_permalink($id);?>"><img src="<?php echo esc_html($feature_img);?>" class="card-img-top"></a>
										</div>
										<?php
										}
										if($have_vip_badge=='yes'){ ?>
										<div class="card-img-overlay card-img-overlay__img text-white">
											<img style="width:35px"   src="<?php echo esc_html($vip_image);?>">
										</div>
										<?php
										}	
									?>
									<?php
										if(get_post_meta($id,'dirpro_featured',true)=="featured"){ ?>
										<div class="overlay_content1">
											<p><?php esc_html_e('Featured', 'ivdirectories' ); ?></p>
										</div>
										<?php
										}
									?>
									<div class="card-body px-4 mt-0 card-body-min-height">
										<p class="title mt-3 p-0">
											<a href="<?php echo get_permalink($id); ?>" class="m-0 p-0 cbp-l-grid-projects-title">
												<?php echo esc_html($post->post_title);?>
											</a>
										</p>
										<?php 
											$currentlocation = $main_class->eplisting_get_locations_caching($id,$directory_url);
											$locations='';
											if(isset($currentlocation[0]->slug)){										
												foreach($currentlocation as $c){
													$locations = $locations .' '.$c->name;
												}	
											}	
											if(trim($locations)!=''){		
											?>
											<p class="card-text p-0 mt-2 address">
												<i class="fas fa-map-marker-alt mr-1"></i>
												<?php 																				
												echo esc_html($locations);?>
											</p>
											<?php
											}
										?>
										<p class="mt-2 categories">
											<i class="fas fa-bookmark mr-1"></i><?php echo esc_html(ucfirst($cat_name2)).' '; ?>
										</p>
										<p class="d-flex mt-1">
											<span class="review">
												<?php
													if($dir_single_review_show=='yes'){
														$total_reviews_point = $wpdb->get_col( $wpdb->prepare( "SELECT SUM(pm.meta_value) FROM {$wpdb->postmeta} pm
														INNER JOIN {$wpdb->posts} p ON p.ID = pm.post_id
														WHERE pm.meta_key = 'review_value'
														AND p.post_status = 'publish'
														AND p.post_type = 'dirpro_review' AND p.post_author = %s", $id ));
														$argsreviw = array( 'post_type' => 'dirpro_review','author'=>$id,'post_status'=>'publish' );
														$ratings = new WP_Query( $argsreviw );
														$total_review_post = $ratings->post_count;
														$avg_review=0;
														if(isset($total_reviews_point[0])){
															$avg_review= (float)$total_reviews_point[0]/(float)$total_review_post;
														}
													?>
													<?php
													if($avg_review >=.75 ){ ?><i class="fas fa-star off-white"></i><?php }elseif($avg_review >=.1){ ?><i class="fas fa-star-half-alt  half-off-white"></i> <?php }else{?> <i class="far fa-star off-white"></i><?php } ?>
													<?php
													if($avg_review >=1.75 ){ ?><i class="fas fa-star off-white"></i><?php }elseif($avg_review >=1.1){ ?><i class="fas fa-star-half-alt  half-off-white"></i> <?php }else{?> <i class="far fa-star off-white"></i><?php } ?>
													<?php
													if($avg_review >=2.75 ){ ?><i class="fas fa-star off-white"></i><?php }elseif($avg_review >=2.1){ ?><i class="fas fa-star-half-alt  half-off-white"></i> <?php }else{?> <i class="far fa-star off-white"></i><?php } ?>
													<?php
														if($avg_review >=3.75 ){ ?><i class="fas fa-star off-white"></i><?php }elseif($avg_review >=3.1){ ?>
													<i class="fas fa-star-half-alt  half-off-white"></i> <?php }else{?> <i class="far fa-star off-white"></i><?php } ?>
													<?php
													if($avg_review >=4.75 ){ ?><i class="fas fa-star off-white"></i><?php }elseif($avg_review >=4.1){ ?><i class="fas fa-star-half-alt  half-off-white"></i> <?php }else{?> <i class="far fa-star off-white"></i><?php } ?>
													<div class="cbp-l-grid-projects-review" style="display:none"><?php  echo esc_html($avg_review); ?></div>
													<?php
													}
												?>
											</span>
										</p>
										<?php
											$phone='';
											$listing_contact_source=get_post_meta($id,'listing_contact_source',true);
											if($listing_contact_source==''){$listing_contact_source='new_value';}
											if($listing_contact_source=='new_value'){
												$phone=	get_post_meta($id,'phone',true);
												}else{
												$post_author_id= $the_query_dpro_grid4->post->post_author;
												$agent_info = get_userdata($post_author_id);
												if(get_user_meta($post_author_id,'phone',true)!=""){
													$phone=	get_user_meta($post_author_id,'phone',true);
												}
											}
											$dir_style5_call=get_option('dir_style5_call');
											if($dir_style5_call==""){$dir_style5_call='yes';}
											$dirpro_call_button=get_post_meta($id,'dirpro_call_button',true);
											if($dirpro_call_button==""){$dirpro_call_button='yes';}
											if($dir_style5_call=="yes" AND $dirpro_call_button=='yes'){
												$call_button='yes';
												if($phone==''){$call_button='no';}
												}else{
												$call_button='no';
											}
											$dir_style5_email=get_option('dir_style5_email');
											if($dir_style5_email==""){$dir_style5_email='yes';}
											$dirpro_email_button=get_post_meta($id,'dirpro_email_button',true);
											if($dirpro_email_button==""){$dirpro_email_button='yes';}
											if($dir_style5_email=="yes" AND $dirpro_email_button=='yes'){
												$email_button='yes';
												}else{
												$email_button='no';
											}
											$dirpro_sms_button=get_post_meta($id,'dirpro_sms_button',true);
											if($dirpro_sms_button==""){$dirpro_sms_button='yes';}
											if($dir_style5_sms=="yes" AND $dirpro_sms_button=='yes'){
												$sms_button='yes';
												if($phone==''){$sms_button='no';}
												}else{
												$sms_button='no';
											}
											$smsbody =esc_html__('I would like to inquire about the listing. The listing can be found on the site :','ivdirectories').site_url();
										?>
										<p class="client-contact">
											<?php
												if($call_button=='yes'){?>
												<button class="number mr-2" id="<?php echo esc_html($id);?>"><i class="fas fa-phone-volume"></i> <?php echo esc_html($phone);?></button>
												<span class="mcall mr-2"><a href="tel:<?php echo esc_html($phone);?>"><?php esc_html_e( 'Call', 'ivdirectories' ); ?></a></span>
												<?php
												}
											?>
											<?php
												if($email_button=='yes'){ ?>
												<button class="email mr-2"  onclick="call_popup('<?php echo esc_html($id);?>')"><?php esc_html_e( 'Email', 'ivdirectories' ); ?></button>
												<?php
												}
											?>
											<?php
												if($sms_button=='yes'){
												?>
												<span class="sms mr-2"><a href="sms:<?php echo esc_html($phone);?>?&body=<?php echo esc_html($smsbody);?>"><?php esc_html_e( 'SMS', 'ivdirectories' ); ?></a></span>
												<?php
												}
											?>
										</p>
										<p class="clientContactDetails d-flex justify-content-between justify-content-md-start">
										</p>
									</div>
								</div>
								<div class="cbp-l-grid-projects-date" style="display:none"><?php echo esc_html(strtotime($the_query_dpro_grid4->post->post_date));?></div>
							</div>
							<?php
								$i++;
								$itemcount++;
							}
							endwhile;
						?>
						<?php else :
						$dirs_json=''; ?>
						<?php esc_html_e( 'Sorry, no posts matched your criteria.','ivdirectories' ); ?>
						<?php endif; ?>
					</div>
					
					
					<div class="row mt-1 post-pagination">
						<div class="col-lg-12 text-center ep-list-style">
							<?php 						
								$GLOBALS['wp_query']->max_num_pages = $the_query_dpro_grid4->max_num_pages;
								the_posts_pagination(array(
								'next_text' => '<i class="fas fa-angle-double-right"></i>',
								'prev_text' => '<i class="fas fa-angle-double-left"></i>',
								'screen_reader_text' => ' ',
								'type'                => 'list'
								));
							?>
						</div>
					</div>
					
				</div>			
				
			</div>
			
			
		</div>
		<!-- end of arhiece page -->
		<?php
			if($map_position=='right'){
			?>
			<div class=" <?php echo($map_position=='right'? 'col-md-12 col-lg-6 col-xl-6':' col-md-12'); ?>">
				<?php include(wp_iv_directories_template.'directories/map/archive-attached-map.php');?>
			</div>
			<?php
			}
		?>
	</div>
</div>
<!-- end of bootstrap wrapper -->
<?php
	$dir_addedit_contactustitle=get_option('dir_addedit_contactustitle');
	if($dir_addedit_contactustitle==""){$dir_addedit_contactustitle='Contact US';}
?>
<?php
	$grid_col1500=get_option('grid_col1500');
	if($grid_col1500==""){$grid_col1500='5';}
	$grid_col1100=get_option('grid_col1100');
	if($grid_col1100==""){$grid_col1100='3';}
	$grid_col768=get_option('grid_col768');
	if($grid_col768==""){$grid_col768='3';}
	$grid_col480=get_option('grid_col480');
	if($grid_col480==""){$grid_col480='2';}
	$grid_col375=get_option('grid_col375');
	if($grid_col375==""){$grid_col375='1';}
	wp_enqueue_script('epdirpro-ar-script-23', wp_iv_directories_URLPATH . 'assets/cube/js/jquery.cubeportfolio.min.js');
	wp_enqueue_script('iv-bootstrap-4-js', wp_iv_directories_URLPATH . 'admin/files/js/bootstrap.min-4.js');
	wp_enqueue_script('epdirpro-ar-script-25', wp_iv_directories_URLPATH . 'admin/files/js/popper.min.js');
	wp_enqueue_script('epdirpro-ar-script-26', wp_iv_directories_URLPATH . 'assets/cube/js/meet-team.js');
	wp_localize_script('epdirpro-ar-script-26', 'dirpro_data26', array(
	'grid_col1500'=>$grid_col1500,
	'grid_col1100'=>$grid_col1100,
	'grid_col768'=>$grid_col768,
	'grid_col480'=>$grid_col480,
	'grid_col375'=>$grid_col375,
	) );
	wp_enqueue_script('epdirpro-ar-script-27', wp_iv_directories_URLPATH . 'admin/files/js/archive-listing.js');
	wp_localize_script('epdirpro-ar-script-27', 'dirpro_data', array(
	'ajaxurl' 			=> admin_url( 'admin-ajax.php' ),
	'loading_image'		=> '<img src="'.wp_iv_directories_URLPATH.'admin/files/images/loader.gif">',
	'current_user_id'	=>get_current_user_id(),
	'dirwpnonce'=> wp_create_nonce("listing"),
	'itemcount'  =>$itemcount,
	'message'=>esc_html__('Please put your email','ivdirectories'),
	'wp_iv_directories_URLPATH'=> wp_iv_directories_URLPATH,
	) );
	wp_reset_query();
?>