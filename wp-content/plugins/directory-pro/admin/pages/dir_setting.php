<?php		
	$new_badge_day=get_option('_iv_new_badge_day');
	$dir_claim_show=get_option('_dir_claim_show');	
	if($dir_claim_show==""){$dir_claim_show='yes';}
	$search_button_show=get_option('_search_button_show');	
	if($search_button_show==""){$search_button_show='yes';}
	$dir_searchbar_show=get_option('_dir_searchbar_show');	
	if($dir_searchbar_show==""){$dir_searchbar_show='yes';}
	$dir_map_show=get_option('_dir_map_show');	
	if($dir_map_show==""){$dir_map_show='no';}
	$dir_social_show=get_option('_dir_social_show');	
	if($dir_social_show==""){$dir_social_show='yes';}
	$dir_contact_show=get_option('_dir_contact_show');	
	if($dir_contact_show==""){$dir_contact_show='yes';}
	$dir_load_listing_all=get_option('_dir_load_listing_all');	
	if($dir_load_listing_all==""){$dir_load_listing_all='yes';}
?>

<form class="form-horizontal" role="form"  name='directory_settings' id='directory_settings'>
	<?php											
		$opt_style=	get_option('_archive_template');
		if($opt_style==''){$opt_style='style-5';}
	?>	
	<div class="form-group row">
		<label  class="col-md-3 control-label"> <?php esc_html_e('Default listing View','ivdirectories');  ?>
		</label>
		<div class="col-md-9">
			<div class="row">
		<div class="col-md-2">
			<label>												
				<input type="radio" name="option_archive"  value='style-5' <?php echo ($opt_style=='style-5' ? 'checked':'' ); ?> >
				<span class="dashicons dashicons-list-view"></span>
				<?php esc_html_e('Left Faceted Search','ivdirectories');  ?>			
				
				</label>	
		</div>
		<div class="col-md-2">	
			<label>											
				<input type="radio"  name="option_archive" value='style-faceted-grid' <?php echo ($opt_style=='style-faceted-grid' ? 'checked':'' );  ?> > 
				<span class="dashicons dashicons-grid-view"></span>
				<?php esc_html_e('Left Faceted Search','ivdirectories');  ?>
				
			</label>
		</div>	
		<div class="col-md-2">	
			<label>											
				<input type="radio"  name="option_archive" value='style-faceted-grid-popup' <?php echo ($opt_style=='style-faceted-grid-popup' ? 'checked':'' );  ?> > 
				<span class="dashicons dashicons-grid-view"></span>
				<?php esc_html_e('Popup Filter','ivdirectories');  ?>
				
			</label>
		</div>	
		
		<div class="col-md-2">	
			<label>											
				<input type="radio"  name="option_archive" value='style-4' <?php echo ($opt_style=='style-4' ? 'checked':'' );  ?> >
				<span class="dashicons dashicons-grid-view"></span>
				<?php esc_html_e('Top Filter','ivdirectories');  ?>				
			</label>
		</div>
		<div class="col-md-2">	
			<label>											
				<input type="radio"  name="option_archive" value='style-grid-left' <?php echo ($opt_style=='style-grid-left' ? 'checked':'' );  ?> > 
				<span class="dashicons dashicons-grid-view"></span>
				<?php esc_html_e('Left Filter','ivdirectories');  ?>
				
			</label>
		</div>
		<div class="col-md-2">	
			<label>											
				<input type="radio"  name="option_archive" value='style-grid-a_to_z' <?php echo ($opt_style=='style-grid-a_to_z' ? 'checked':'' );  ?> > 
				<span class="dashicons dashicons-grid-view"></span>
				<?php esc_html_e('With A to Z Filter','ivdirectories');  ?>
			</label>
		</div>	
		</div>
	</div>	
	<?php
		$dir_map_show=get_option('dir_map_show');
		if($dir_map_show==''){$dir_map_show='yes';}
		?>
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('Map Position','ivdirectories');  ?></label>
		<div class="col-md-2">
			<label>												
				<input type="radio" name="dir_map_show" id="dir_map_show" value='top' <?php echo ($dir_map_show=='top' ? 'checked':'' ); ?> ><?php esc_html_e('Show Map Top','ivdirectories');  ?>
			</label>	
		</div>
		<div class="col-md-2">	
			<label>											
				<input type="radio"  name="dir_map_show" id="dir_map_show" value='right' <?php echo ($dir_map_show=='right' ? 'checked':'' );  ?> > <?php esc_html_e('Show Map Right','ivdirectories');  ?>
			</label>
		</div>	
		<div class="col-md-3">	
			<label>											
				<input type="radio"  name="dir_map_show" id="dir_map_show" value='no' <?php echo ($dir_map_show=='no' ? 'checked':'' );  ?> > <?php esc_html_e('No Map Show','ivdirectories');  ?>
			</label>
		</div>	
	</div>	
	</div>	
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('Search Form','ivdirectories');  ?></label>
		<div class="col-md-2">
			<label>												
				<input type="radio" name="dir_searchbar_show" id="dir_searchbar_show" value='yes' <?php echo ($dir_searchbar_show=='yes' ? 'checked':'' ); ?> ><?php esc_html_e('Show Search Form','ivdirectories');  ?>
			</label>	
		</div>
		<div class="col-md-3">	
			<label>											
				<input type="radio"  name="dir_searchbar_show" id="dir_searchbar_show" value='no' <?php echo ($dir_searchbar_show=='no' ? 'checked':'' );  ?> > <?php esc_html_e('Hide Search Form','ivdirectories');  ?>
			</label>
		</div>	
	</div>
	
	<?php
		$directoryprosinglepage=get_option('directoryprosinglepage');
		if($directoryprosinglepage==''){$directoryprosinglepage='plugintemplate';}
		?>
	
		<div class="form-group row">
				<label  class="col-md-3 control-label"> <?php esc_html_e('Listing Detail Page','ivdirectories');  ?></label>
				<div class="col-md-2">					
					<label>												
						<input type="radio" name="directoryprosinglepage"  value='plugintemplate' <?php echo ($directoryprosinglepage=='plugintemplate' ? 'checked':'' ); ?> >							
						<?php esc_html_e('Plugin Own Template','ivdirectories');  ?>							
					</label>	
				</div>
				<div class="col-md-6">	
							<label >											
								<input type="radio" name="directoryprosinglepage"  value='custompage' <?php echo ($directoryprosinglepage=='custompage' ? 'checked':'' ); ?> >							
								<?php esc_html_e('Your Custom Page','ivdirectories');  ?>							
							</label>
							<?php
							$single_custompag=get_option('listing_single_custompage'); 
								$args = array(
								'child_of'     => 0,
								'sort_order'   => 'ASC',
								'sort_column'  => 'post_title',
								'hierarchical' => 1,															
								'post_type' => 'page'
								);
							?>
							<?php											
							 if ( $pages = get_pages( $args ) ){
								echo "<select id='listing_single_custompage'  name='listing_single_custompage'  class=''>";
								 echo "<option value='' >".esc_html__('Select Your Custom listing Detail Page','ivdirectories')."</option>";
								 
								foreach ( $pages as $page ) {
								  echo "<option value='{$page->ID}' ".($single_custompag==$page->ID ? 'selected':'').">{$page->post_title}</option>";
								}
								echo "</select>";
							  }
							?>
							
				</div>	
						
			</div>	
	
	<?php											
		

		if ( in_array( 'elementor/elementor.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ) ) ) {
			
		if ( in_array( 'elementor-pro/elementor-pro.php', apply_filters( 'active_plugins', get_option( 'active_plugins' ) ) ) ) {
			
		?>
			<div class="form-group">
				<label  class="col-md-3 control-label"> <?php esc_html_e('Listing Detail Page','ivdirectories');  ?></label>
				<div class="col-md-9">
						<div class="col-md-12">
								<label>												
									<input type="radio" name="directoryprosinglepage"  value='plugintemplate' <?php echo ($directoryprosinglepage=='plugintemplate' ? 'checked':'' ); ?> >							
									<?php esc_html_e('Plugin Own Template','ivdirectories');  ?>							
								</label>	
						</div>
						<div class="col-md-12">	
								<label>												
									<input type="radio" name="directoryprosinglepage"  value='elementorpro' <?php echo ($directoryprosinglepage=='elementorpro' ? 'checked':'' ); ?> >							
									<?php esc_html_e('Elementor Pro Template','ivdirectories');  ?>							
								</label>								
						
						</div>	
					</div>	
			</div>	
	
		<?php
		}
	}	
	?>
	
	
	
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('Listing default image','ivdirectories');  ?></label>
		<div class="col-md-2">
			<div id="current_defaultimage">	
				<?php
					if(get_option('default_image_attachment_id')!=''){
						$vip_img= wp_get_attachment_image_src(get_option('default_image_attachment_id'));
						if(isset($vip_img[0])){									
							$vip_image=$vip_img[0] ;
						}
						}else{
						$vip_image=wp_iv_directories_URLPATH."/assets/images/default-directory.jpg";
					}
				?>
				<img style="width:80px;"   src="<?php echo esc_url($vip_image);?>">
			</div>	
		</div>
		<div class="col-md-3">	
			<label>											
				<button type="button" onclick="change_default_image();"  class="btn btn-success btn-xs"><?php esc_html_e('Change Image','ivdirectories');  ?></button>
			</label>
		</div>	
	</div>		
	
	<?php
		 $dir_top_img=get_option('dir_top_img');	
		 if($dir_top_img==""){$dir_top_img='yes';}
	?>
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('Archive Listing Image (all listing page)','ivdirectories');  ?></label>
		<div class="col-md-2">
			<label>												
				<input type="radio" name="dir_top_img" id="dir_top_img" value='yes' <?php echo ($dir_top_img=='yes' ? 'checked':'' ); ?> ><?php esc_html_e('Show Image','ivdirectories');  ?>
			</label>	
		</div>
		<div class="col-md-3">	
			<label>											
				<input type="radio"  name="dir_top_img" id="dir_top_img" value='no' <?php echo ($dir_top_img=='no' ? 'checked':'' );  ?> > <?php esc_html_e('Hide Image','ivdirectories');  ?>
			</label>
		</div>	
	</div>

	<?php
		$dir_listing_sort=get_option('_dir_listing_sort');
		if($dir_listing_sort==""){$dir_listing_sort='date';}
	?>
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('listings Order','ivdirectories');  ?></label>
		<div class="col-md-9">
			<label>
				<input type="radio" name="dir_listing_sort" id="dir_listing_sort" value='date' <?php echo ($dir_listing_sort=='date' ? 'checked':'' ); ?> ><?php esc_html_e(' New Listing','ivdirectories');  ?>
			</label>
			<label>
				<input type="radio" name="dir_listing_sort" id="dir_listing_sort" value='old-date' <?php echo ($dir_listing_sort=='old-date' ? 'checked':'' ); ?> ><?php esc_html_e(' Old Listing','ivdirectories');  ?>
			</label>
			
	
		
			<label>
				<input type="radio"  name="dir_listing_sort" id="dir_listing_sort" value='ASC' <?php echo ($dir_listing_sort=='ASC' ? 'checked':'' );  ?> > <?php esc_html_e(' A-Z','ivdirectories');  ?>
			</label>
		
			<label>
				<input type="radio"  name="dir_listing_sort" id="dir_listing_sort" value='DESC' <?php echo ($dir_listing_sort=='DESC' ? 'checked':'' );  ?> > <?php esc_html_e(' Z-A','ivdirectories');  ?>
			</label>
		
			<label>
				<input type="radio"  name="dir_listing_sort" id="dir_listing_sort" value='rand' <?php echo ($dir_listing_sort=='rand' ? 'checked':'' );  ?> > <?php esc_html_e('Random','ivdirectories');  ?>
			</label>
			
		</div>
	</div>
	
	
	<?php											
		$dir5_review_show=get_option('dir5_review_show');	
		if($dir5_review_show==""){$dir5_review_show='yes';}
	?>	
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('Review','ivdirectories');  ?></label>
		<div class="col-md-2">
			<label>												
				<input type="radio" name="dir5_review_show" id="dir5_review_show" value='yes' <?php echo ($dir5_review_show=='yes' ? 'checked':'' ); ?> ><?php esc_html_e('Show Review','ivdirectories');  ?>
			</label>	
		</div>
		<div class="col-md-3">	
			<label>											
				<input type="radio"  name="dir5_review_show" id="dir5_review_show" value='no' <?php echo ($dir5_review_show=='no' ? 'checked':'' );  ?> > <?php esc_html_e('Hide Review','ivdirectories');  ?>
			</label>
		</div>	
	</div>	
	<?php
		$dir_style5_call=get_option('dir_style5_call');	
		if($dir_style5_call==""){$dir_style5_call='yes';}
	?>	
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('Call Button','ivdirectories');  ?></label>
		<div class="col-md-2">
			<label>												
				<input type="radio" name="dir_style5_call" id="dir_style5_call" value='yes' <?php echo ($dir_style5_call=='yes' ? 'checked':'' ); ?> ><?php esc_html_e('Show Call Button','ivdirectories');  ?>
			</label>	
		</div>
		<div class="col-md-3">	
			<label>											
				<input type="radio"  name="dir_style5_call" id="dir_style5_call" value='no' <?php echo ($dir_style5_call=='no' ? 'checked':'' );  ?> > <?php esc_html_e('Hide Call Button','ivdirectories');  ?>
			</label>
		</div>	
	</div>	
	<?php
		$dir_style5_email=get_option('dir_style5_email');	
		if($dir_style5_email==""){$dir_style5_email='yes';}
	?>	
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('Email Button','ivdirectories');  ?></label>
		<div class="col-md-2">
			<label>												
				<input type="radio" name="dir_style5_email" id="dir_style5_email" value='yes' <?php echo ($dir_style5_email=='yes' ? 'checked':'' ); ?> ><?php esc_html_e('Show Email Button','ivdirectories');  ?>
			</label>	
		</div>
		<div class="col-md-3">	
			<label>											
				<input type="radio"  name="dir_style5_email" id="dir_style5_email" value='no' <?php echo ($dir_style5_email=='no' ? 'checked':'' );  ?> > <?php esc_html_e('Hide Email Button','ivdirectories');  ?>
			</label>
		</div>	
	</div>		
	<?php
		$dir_style5_sms=get_option('dir_style5_sms');	
		if($dir_style5_sms==""){$dir_style5_sms='yes';}
	?>	
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('SMS Button','ivdirectories');  ?></label>
		<div class="col-md-2">
			<label>												
				<input type="radio" name="dir_style5_sms" id="dir_style5_sms" value='yes' <?php echo ($dir_style5_sms=='yes' ? 'checked':'' ); ?> ><?php esc_html_e('Show SMS Button','ivdirectories');  ?>
			</label>	
		</div>
		<div class="col-md-3">	
			<label>											
				<input type="radio"  name="dir_style5_sms" id="dir_style5_sms" value='no' <?php echo ($dir_style5_sms=='no' ? 'checked':'' );  ?> > <?php esc_html_e('Hide SMS Button','ivdirectories');  ?>
			</label>
		</div>	
	</div>		
	<div class="form-group row">
		<?php
			$dir_style5_perpage='20';						
			$dir_style5_perpage=get_option('dir_style5_perpage');	
			if($dir_style5_perpage==""){$dir_style5_perpage=20;}
		?>	
		<label  class="col-md-3 control-label">	<?php esc_html_e('Load Per Page','ivdirectories');  ?> </label>					
		<div class="col-md-2">																	
			<input  type="text" name="dir_style5_perpage" id="dir_style5_perpage" value='<?php echo esc_html($dir_style5_perpage); ?>'>
		</div>						
	</div>
	<div class="form-group row">
	<label  class="col-md-3 control-label"> <?php esc_html_e('Listing URL','ivdirectories');  ?></label>
		<div class="col-md-2">	
			<?php				
				$directory_url=get_option('_iv_directory_url');					
				if($directory_url==""){$directory_url='directories';}	
									
				?>
			<input type="text" name="dir_url" id="dir_url" value="<?php echo esc_html($directory_url);?>" placeholder="Enter string e.g directories">
			
		</div>
		<div class="col-md-2">	
			<?php esc_html_e( 'After update the Custom Post Type you have to "Save" the permalink again.  Otherwise, you will get 404 error.', 'ivdirectories' );?>
		</div>	
	</div>

	
	<hr>
	
	<div class="form-group">
		<?php
			$dir_facet_show='yes';						
			$dir_facet_show=get_option('dir_facet_cat_show');	
			if($dir_facet_show==""){$dir_facet_show='yes';}							
			$dir_facet_title='Categories';						
			$dir_facet_title=get_option('dir_facet_cat_title');	
			if($dir_facet_title==""){$dir_facet_title=esc_html__('Categories','ivdirectories');}	
		?>	
		<label  class="col-md-3 control-label"><span class="dashicons dashicons-grid-view"></span><?php esc_html_e('Left Faceted Search','ivdirectories');  ?></label>
		<div class="col-md-2">																
			<input type="checkbox" name="dir_facet_cat_show" id="dir_facet_cat_show" value="yes" <?php echo ($dir_facet_show=='yes'? 'checked':'' ); ?> > <?php esc_html_e('Show','ivdirectories');?>
		</div>
		<div class="col-md-5">	
			<input type="text"  name="dir_facet_cat_title" value="<?php echo esc_html( $dir_facet_title);?>">
		</div>	
	</div>
	
	<div class="form-group">
		<?php
			$dir_facet_show='yes';						
			$dir_facet_show=get_option('dir_facet_locations_show');	
			if($dir_facet_show==""){$dir_facet_show='yes';}							
			$dir_facet_title='Locations';						
			$dir_facet_title=get_option('dir_facet_locations_title');	
			if($dir_facet_title==""){$dir_facet_title=esc_html__('Locations','ivdirectories');}	
		?>	
		<label  class="col-md-3 control-label"></label>
		<div class="col-md-2">																
			<input type="checkbox" name="dir_facet_locations_show" id="dir_facet_locations_show" value="yes" <?php echo ($dir_facet_show=='yes'? 'checked':'' ); ?> > <?php esc_html_e('Show','ivdirectories');?>
		</div>
		<div class="col-md-5">	
			<input type="text"  name="dir_facet_locations_title" value="<?php echo esc_html( $dir_facet_title);?>">
		</div>	
	</div>
	
	<div class="form-group">
		<?php
			$dir_facet_show='yes';						
			$dir_facet_show=get_option('dir_facet_location_show');	
			if($dir_facet_show==""){$dir_facet_show='yes';}							
			$dir_facet_title='City';						
			$dir_facet_title=get_option('dir_facet_location_title');	
			if($dir_facet_title==""){$dir_facet_title=esc_html__('City','ivdirectories'); }	
		?>	
		<label  class="col-md-3 control-label"> </label>					
		<div class="col-md-2">																
			<input type="checkbox" name="dir_facet_location_show"  value="yes" <?php echo ($dir_facet_show=='yes'? 'checked':'' ); ?> > <?php esc_html_e('Show','ivdirectories');?>
		</div>
		<div class="col-md-5">	
			<input type="text"  name="dir_facet_location_title" value="<?php echo esc_html($dir_facet_title);?>">
		</div>	
	</div>
	<div class="form-group">
		<?php
			$dir_facet_show='yes';						
			$dir_facet_show=get_option('dir_facet_area_show');	
			if($dir_facet_show==""){$dir_facet_show='yes';}							
			$dir_facet_title='Area';						
			$dir_facet_title=get_option('dir_facet_area_title');	
			if($dir_facet_title==""){$dir_facet_title=esc_html__('Area','ivdirectories'); }	
		?>	
		<label  class="col-md-3 control-label"> </label>					
		<div class="col-md-2">																
			<input type="checkbox" name="dir_facet_area_show"  value="yes" <?php echo ($dir_facet_show=='yes'? 'checked':'' ); ?> > <?php esc_html_e('Show','ivdirectories');?>
		</div>
		<div class="col-md-5">	
			<input type="text"  name="dir_facet_area_title" value="<?php echo esc_html( $dir_facet_title);?>">
		</div>	
	</div>
	<div class="form-group">
		<?php
			$dir_facet_show='yes';						
			$dir_facet_show=get_option('dir_facet_features_show');	
			if($dir_facet_show==""){$dir_facet_show='yes';}							
			$dir_facet_title='Features';						
			$dir_facet_title=get_option('dir_facet_features_title');	
			if($dir_facet_title==""){$dir_facet_title= esc_html__('Features','ivdirectories');}	
		?>	
		<label  class="col-md-3 control-label"> </label>					
		<div class="col-md-2">																
			<input type="checkbox" name="dir_facet_features_show"  value="yes" <?php echo ($dir_facet_show=='yes'? 'checked':'' ); ?> > <?php esc_html_e('Show','ivdirectories');?>
		</div>
		<div class="col-md-5">	
			<input type="text"  name="dir_facet_features_title" value="<?php echo esc_html( $dir_facet_title);?>">
		</div>	
	</div>
	<div class="form-group">
		<?php
			$dir_facet_show='yes';						
			$dir_facet_show=get_option('dir_facet_zipcode_show');	
			if($dir_facet_show==""){$dir_facet_show='yes';}							
			$dir_facet_title='Zipcode';						
			$dir_facet_title=get_option('dir_facet_zipcode_title');	
			if($dir_facet_title==""){$dir_facet_title=esc_html__('Zipcode','ivdirectories');}	
		?>	
		<label  class="col-md-3 control-label"> </label>					
		<div class="col-md-2">																
			<input type="checkbox" name="dir_facet_zipcode_show" value="yes" <?php echo ($dir_facet_show=='yes'? 'checked':'' ); ?> > <?php esc_html_e('Show','ivdirectories');?>
		</div>
		<div class="col-md-5">	
			<input type="text"  name="dir_facet_zipcode_title" value="<?php echo esc_html( $dir_facet_title);?>">
		</div>	
	</div>
	<div class="form-group">
		<?php
			$dir_facet_show='yes';						
			$dir_facet_show=get_option('dir_facet_state_show');	
			if($dir_facet_show==""){$dir_facet_show='yes';}							
			$dir_facet_title='State';						
			$dir_facet_title=get_option('dir_facet_state_title');	
			if($dir_facet_title==""){$dir_facet_title=esc_html__('State','ivdirectories');}	
		?>	
		<label  class="col-md-3 control-label"> </label>					
		<div class="col-md-2">																
			<input type="checkbox" name="dir_facet_state_show" value="yes" <?php echo ($dir_facet_show=='yes'? 'checked':'' ); ?> > <?php esc_html_e('Show','ivdirectories');?>
		</div>
		<div class="col-md-5">	
			<input type="text"  name="dir_facet_state_title" value="<?php echo esc_html( $dir_facet_title);?>">
		</div>	
	</div>
	<div class="form-group">
		<?php
			$dir_facet_show='yes';						
			$dir_facet_show=get_option('dir_facet_country_show');	
			if($dir_facet_show==""){$dir_facet_show='yes';}							
			$dir_facet_title='Country';						
			$dir_facet_title=get_option('dir_facet_country_title');	
			if($dir_facet_title==""){$dir_facet_title=esc_html__('Country','ivdirectories');}	
		?>	
		<label  class="col-md-3 control-label"> </label>					
		<div class="col-md-2">																
			<input type="checkbox" name="dir_facet_country_show" value="yes" <?php echo ($dir_facet_show=='yes'? 'checked':'' ); ?> > <?php esc_html_e('Show','ivdirectories');?>
		</div>
		<div class="col-md-5">	
			<input type="text"  name="dir_facet_country_title" value="<?php echo esc_html( $dir_facet_title);?>">
		</div>	
	</div>
	<div class="form-group">
		<?php
			$dir_facet_show='yes';						
			$dir_facet_show=get_option('dir_facet_review_show');	
			if($dir_facet_show==""){$dir_facet_show='yes';}							
			$dir_facet_title='Reviews';						
			$dir_facet_title=get_option('dir_facet_review_title');	
			if($dir_facet_title==""){$dir_facet_title=esc_html__('Reviews','ivdirectories');}	
		?>	
		<label  class="col-md-3 control-label"> </label>					
		<div class="col-md-2">																
			<input type="checkbox" name="dir_facet_review_show" value="yes" <?php echo ($dir_facet_show=='yes'? 'checked':'' ); ?> > <?php esc_html_e('Show','ivdirectories');?>
		</div>
		<div class="col-md-5">	
			<input type="text"  name="dir_facet_review_title" value="<?php echo esc_html( $dir_facet_title);?>">
		</div>	
	</div>
	
	
	<hr>
	<?php
		$active_filter=get_option('active_filter');	
		if($active_filter==""){$active_filter='category';}
	?>
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('Style 4 top Filter Type','ivdirectories');  ?></label>
		<div class="col-md-2">
			<label>												
				<input type="radio" name="active_filter" id="active_filter" value='category' <?php echo ($active_filter=='category' ? 'checked':'' ); ?> ><?php esc_html_e('Categories Button','ivdirectories');  ?>
			</label>	
		</div>
		<div class="col-md-3">	
			<label>											
				<input type="radio"  name="active_filter" id="active_filter" value='tag' <?php echo ($active_filter=='tag' ? 'checked':'' );  ?> > <?php esc_html_e('Amenities/Tags Button','ivdirectories');  ?>
			</label>
		</div>	
	</div>

	<?php
		$dir_style_4top_filter=get_option('dir_style_4top_filter');	
		if($dir_style_4top_filter==""){$dir_style_4top_filter='yes';}
	?>					
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('Grid Style top Filter Bar ','ivdirectories');  ?></label>
		<div class="col-md-2">
			<label>												
				<input type="radio" name="dir_style_4top_filter" value='yes' <?php echo ($dir_style_4top_filter=='yes' ? 'checked':'' ); ?> ><?php esc_html_e('Show Top Filter Bar','ivdirectories');  ?>
			</label>	
		</div>
		<div class="col-md-3">	
			<label>											
				<input type="radio"  name="dir_style_4top_filter"  value='no' <?php echo ($dir_style_4top_filter=='no' ? 'checked':'' );  ?> > <?php esc_html_e('Hide Top Filter Bar','ivdirectories');  ?>
			</label>
		</div>	
	</div>
	
	<div class="form-group row">
		<label  class="col-md-2 control-label"> <?php esc_html_e('Grid columns(Only For Grid With Top Filter)','ivdirectories');?></label>	
		<label class="col-md-1 control-label"><?php esc_html_e('Width 1500','ivdirectories');?></label>
		<?php
			$col1500=get_option('grid_col1500');	
			if($col1500==""){$col1500='5';}
		?>
		<input class="col-md-1"type="input" name="grid_col1500"  value="<?php echo esc_html( $col1500); ?>" >
		<label class="col-md-1 control-label"><?php esc_html_e('Width 1100','ivdirectories');?></label>
		<?php
			$grid_col1100=get_option('grid_col1100');	
			if($grid_col1100==""){$grid_col1100='3';}
		?>
		<input class="col-md-1"type="input" name="grid_col1100"  value="<?php echo esc_html( $grid_col1100); ?>" >
		<label class="col-md-1 control-label"><?php esc_html_e('Width 768','ivdirectories');?></label>
		<?php
			$grid_col768=get_option('grid_col768');	
			if($grid_col768==""){$grid_col768='3';}
		?>
		<input class="col-md-1"type="input" name="grid_col768"  value="<?php echo esc_html( $grid_col768); ?>" >
		<label class="col-md-1 control-label"><?php esc_html_e('Width 1100','ivdirectories');?></label>
		<?php
			$grid_col480=get_option('grid_col480');	
			if($grid_col480==""){$grid_col480='2';}
		?>
		<input class="col-md-1"type="input" name="grid_col480" value="<?php echo esc_html( $grid_col480); ?>" >
		<label class="col-md-1 control-label"><?php esc_html_e('Width 375','ivdirectories');?></label>
		<?php
			$grid_col375=get_option('grid_col375');	
			if($grid_col375==""){$grid_col375='1';}
		?>
		<input class="col-md-1"type="input" name="grid_col375"  value="<?php echo esc_html( $grid_col375); ?>" >
	</div>

	
	<hr>
	<h4><?php esc_html_e('Other Options','ivdirectories');  ?> </h4>
	<hr>
	<?php
		$user_can_publish=get_option('user_can_publish');	
		if($user_can_publish==""){$user_can_publish='yes';}	
	?>
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('Non admin user can publish listing','ivdirectories');  ?></label>
		<div class="col-md-2">
			<label>												
				<input type="radio" name="user_can_publish" id="user_can_publish" value='yes' <?php echo ($user_can_publish=='yes' ? 'checked':'' ); ?> > <?php esc_html_e( 'Yes, Non Admin User can Publish', 'ivdirectories' );?>  
			</label>	
		</div>
		<div class="col-md-2">	
			<label>											
				<input type="radio"  name="user_can_publish" id="user_can_publish" value='no' <?php echo ($user_can_publish=='no' ? 'checked':'' );  ?> > <?php esc_html_e( 'No,Admin will approve & publish', 'ivdirectories' );?>
			</label>
		</div>	
	</div>
	
	
	
	
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('VIP image','ivdirectories');  ?></label>
		<div class="col-md-2">
			<div id="current_vip">	
				<?php
					if(get_option('vip_image_attachment_id')!=''){
						$vip_img= wp_get_attachment_image_src(get_option('vip_image_attachment_id'));
						if(isset($vip_img[0])){									
							$vip_image=$vip_img[0] ;
						}
						}else{
						$vip_image=wp_iv_directories_URLPATH."/assets/images/vipicon.png";
					}
				?>
				<img style="width:40px;"   src="<?php echo esc_url($vip_image);?>">
			</div>	
		</div>
		<div class="col-md-3">	
			<label>											
				<button type="button" onclick="change_vip_image();"  class="btn btn-success btn-xs"><?php esc_html_e('Change Image','ivdirectories');  ?></button>
			</label>
		</div>	
	</div>										
	<?php
		$dir_tags=get_option('_dir_tags');	
		if($dir_tags==""){$dir_tags='yes';}						
	?>
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('Tags','ivdirectories');  ?></label>
		<div class="col-md-2">
			<label>												
				<input type="radio" name="dir_tags" id="dir_tags" value='yes' <?php echo ($dir_tags=='yes' ? 'checked':'' ); ?> > <?php esc_html_e( 'Directories Tags', 'ivdirectories' );?>
			</label>	
		</div>
		<div class="col-md-3">	
			<label>											
				<input type="radio"  name="dir_tags" id="dir_tags" value='no' <?php echo ($dir_tags=='no' ? 'checked':'' );  ?> > <?php esc_html_e( 'Post Tags', 'a' );?>    
			</label>
		</div>	
	</div>
	<?php
		$eprecaptcha_api=get_option('eprecaptcha_api');	
		if($eprecaptcha_api==""){$eprecaptcha_api='';}	
	?>
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('Recaptcha  API Key','ivdirectories');  ?></label>
		<div class="col-md-5">																		
			<input class="col-md-12 form-control" type="text" name="eprecaptcha_api" id="eprecaptcha_api" placeholder="Site Key" value='<?php echo esc_attr($eprecaptcha_api); ?>' >						
		</div>
		<div class="col-md-4">
			<label>												
				<b> <a href="<?php echo esc_url('https://www.google.com/recaptcha/admin/create');?>"> <?php esc_html_e( 'Get your API key here', 'ivdirectories' );?>     </a></b>
			</label>	
		</div>
		<div class="alert alert-primary" role="alert">
			<?php esc_html_e( 'Recaptcha: Please keep it blank if you are checking/using the signup/registration on your local server/host. If you active/put the Recaptcha key on local host then registration will not work.', 'ivdirectories' );?> 
		</div>
	</div>
	
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('Cron Job URL','ivdirectories');  ?>						 
		</label>
		<div class="col-md-6">
			<label>												
				<b> <a href="<?php echo admin_url('admin-ajax.php'); ?>?action=iv_directories_cron_job"><?php echo admin_url('admin-ajax.php'); ?>?action=iv_directories_cron_job </a></b>
			</label>	
		</div>
		<div class="col-md-3">
			<?php esc_html_e( 'Cron JOB Detail : Auto Bidding Renew update, Hide Listing( Package setting),Subscription Remainder email.', 'ivdirectories' );?>
		</div>		
	</div>
	<hr/>
	<div class="form-group">
		<label  class="col-md-3 control-label"> </label>
		<div class="col-md-8">
			<div id="update_message11"> </div>	
			<button type="button" onclick="return  iv_update_dir_setting();" class="button button-primary"><?php esc_html_e( 'Update', 'ivdirectories' );?></button>
		</div>
	</div>
</form>
<script>
function change_default_image(){	
		var image_gallery_frame;
		image_gallery_frame = wp.media.frames.downloadable_file = wp.media({
			// Set the title of the modal.
			title: '<?php esc_html_e( 'Image', 'ivdirectories' ); ?>',
			button: {
				text: '<?php esc_html_e( 'Image', 'ivdirectories' ); ?>',
			},
			multiple: false,
			displayUserSettings: true,
		});                
		image_gallery_frame.on( 'select', function() {
			var selection = image_gallery_frame.state().get('selection');
			selection.map( function( attachment ) {
				attachment = attachment.toJSON();
				if ( attachment.id ) {							
					var ajaxurl = '<?php echo admin_url('admin-ajax.php'); ?>';
					var search_params = {
						"action": 	"iv_directories_update_default_image",
						"attachment_id": attachment.id,		
						"_wpnonce": '<?php echo wp_create_nonce("vipimage"); ?>',	
					};
					jQuery.ajax({
						url: ajaxurl,
						dataType: "json",
						type: "post",
						data: search_params,
						success: function(response) {   
							if(response=='success'){					
								jQuery('#current_defaultimage').html('<img width="80px" src="'+attachment.url+'">');                              
							}
						}
					});									
				}
			});
		});               
		image_gallery_frame.open(); 
	}
	function change_vip_image(){	
		var image_gallery_frame;
		image_gallery_frame = wp.media.frames.downloadable_file = wp.media({
			// Set the title of the modal.
			title: '<?php esc_html_e( 'VIP Image', 'ivdirectories' ); ?>',
			button: {
				text: '<?php esc_html_e( 'VIP Image', 'ivdirectories' ); ?>',
			},
			multiple: false,
			displayUserSettings: true,
		});                
		image_gallery_frame.on( 'select', function() {
			var selection = image_gallery_frame.state().get('selection');
			selection.map( function( attachment ) {
				attachment = attachment.toJSON();
				if ( attachment.id ) {							
					var ajaxurl = '<?php echo admin_url('admin-ajax.php'); ?>';
					var search_params = {
						"action": 	"iv_directories_update_vip_image",
						"attachment_id": attachment.id,		
						"_wpnonce": '<?php echo wp_create_nonce("vipimage"); ?>',	
					};
					jQuery.ajax({
						url: ajaxurl,
						dataType: "json",
						type: "post",
						data: search_params,
						success: function(response) {   
							if(response=='success'){					
								jQuery('#current_vip').html('<img width="40px" src="'+attachment.url+'">');                              
							}
						}
					});									
				}
			});
		});               
		image_gallery_frame.open(); 
	}
	function iv_update_dir_setting(){
		var search_params={
			"action"  : 	"iv_update_dir_setting",	
			"form_data":	jQuery("#directory_settings").serialize(), 
			"_wpnonce": '<?php echo wp_create_nonce("dir-settings"); ?>',
		};
		jQuery.ajax({					
			url : ajaxurl,					 
			dataType : "json",
			type : "post",
			data : search_params,
			success : function(response){
				jQuery('#update_message11').html('<div class="alert alert-info alert-dismissable"><a class="panel-close close" data-dismiss="alert">x</a>'+response.msg +'.</div>');
			}
		})
	}
</script>