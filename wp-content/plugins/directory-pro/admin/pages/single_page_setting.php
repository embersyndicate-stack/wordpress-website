<form class="form-horizontal" role="form"  name='single_settings' id='single_settings'>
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
		$property_top_slider=get_option('directories_top_slider');	
		if($property_top_slider==""){$property_top_slider='yes';}
		?>
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('Top Slider','ivdirectories');  ?>						
		</label>					
		<div class="col-md-2">
			<label>	
				<img style="width:40px;"   src="<?php echo wp_iv_directories_URLPATH."/admin/files/images/slider-arrow.png";?>"> 	
				<input type="radio" name="directories_top_slider" id="directories_top_slider" value='yes' <?php echo ($property_top_slider=='yes' ? 'checked':'' ); ?> ><?php esc_html_e('Show Top slider','ivdirectories');  ?> 
			</label>	
		</div>
		<div class="col-md-3">	
			<label>									
				<input type="radio"  name="directories_top_slider" id="directories_top_slider" value='no' <?php echo ($property_top_slider=='no' ? 'checked':'' );  ?> > <?php esc_html_e('Hide Top Slider','ivdirectories');  ?>
			</label>
		</div>	
	</div>
	<?php
		$directories_slider_autorun=get_option('directories_slider_autorun');	
		if($directories_slider_autorun==""){$directories_slider_autorun='yes';}
	?>
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('Top Slider Auto Run','ivdirectories');  ?></label>					
		<div class="col-md-2">
			<label>												
				<input type="radio" name="directories_slider_autorun"  value='yes' <?php echo ($directories_slider_autorun=='yes' ? 'checked':'' ); ?> ><?php esc_html_e('Slider Auto Run','ivdirectories');  ?> 
			</label>	
		</div>
		<div class="col-md-3">	
			<label>											
				<input type="radio"  name="directories_slider_autorun" value='no' <?php echo ($directories_slider_autorun=='no' ? 'checked':'' );  ?> > <?php esc_html_e('Slider Stop Auto Run','ivdirectories');  ?>
			</label>
		</div>	
	</div>
	<?php
		 $directories_layout_single=get_option('directories_layout_single');	
		 var_dump($directories_layout_single);
		if($directories_layout_single==""){$directories_layout_single='two';}
	?>
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('Page layout','ivdirectories');  ?></label>					
		<div class="col-md-2">
			<label>									
				<img style="width:40px;"   src="<?php echo esc_url(wp_iv_directories_URLPATH."/admin/files/images/two-col.png");?>">
				<input type="radio" name="directories_layout_single"  value='two' <?php echo ($directories_layout_single=='two' ? 'checked':'' ); ?> ><?php esc_html_e('Two Columns','ivdirectories');  ?> 
			</label>	
		</div>
		<div class="col-md-2">	
			<label>	
				<img style="width:40px;"   src="<?php echo esc_url(wp_iv_directories_URLPATH."/admin/files/images/one-col.png");?>">							
				<input type="radio"  name="directories_layout_single" value='one' <?php echo ($directories_layout_single=='one' ? 'checked':'' );  ?> > <?php esc_html_e('One Column','ivdirectories');  ?>
			</label>
		</div>
		<div class="col-md-3">	
			<label>	
				<img style="width:50px;"   src="<?php echo esc_url(wp_iv_directories_URLPATH."/admin/files/images/no-slider.png");?>">							
				<input type="radio"  name="directories_layout_single" value='right_feature_image' <?php echo ($directories_layout_single=='right_feature_image' ? 'checked':'' );  ?> > <?php esc_html_e('Feature Image-Top Right','ivdirectories');  ?>
			</label>
		</div>
	</div>
	<?php
		$property_top_4_icons=get_option('directories_top_4_icons');	
		if($property_top_4_icons==""){$property_top_4_icons='yes';}					
	?>
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('Top 4 Icons Set','ivdirectories');  ?></label>					
		<div class="col-md-2">
			<label>												
				<input type="radio" name="property_top_4_icons" id="property_top_4_icons" value='yes' <?php echo ($property_top_4_icons=='yes' ? 'checked':'' ); ?> ><?php esc_html_e('Show Top Icons','ivdirectories');  ?> 
			</label>	
		</div>
		<div class="col-md-3">	
			<label>											
				<input type="radio"  name="property_top_4_icons" id="property_top_4_icons" value='no' <?php echo ($property_top_4_icons=='no' ? 'checked':'' );  ?> > <?php esc_html_e('Hide Top Icons','ivdirectories');  ?>
			</label>
		</div>	
	</div>
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('Top 4 Icons & Text','ivdirectories');  ?><br/> <a href="https://fontawesome.com/icons?d=gallery&m=free" target="_blank"> <?php esc_html_e('Show Icons[Font Awesome Icon]','ivdirectories');  ?>  </a></label>						
		<div class="col-md-2">
			<?php
				$directory_top_1_title=get_option('directory_top_1_title');	
				if($directory_top_1_title==""){$directory_top_1_title='Call Now';}	
				$directory_top_1_icon=get_option('directory_top_1_icon');	
				if($directory_top_1_icon==""){$directory_top_1_icon='fas fa-phone-volume';}								
			?>	
			<input type="text" name="directory_top_1_title"  value='<?php echo esc_html($directory_top_1_title); ?>'> 
			<input type="text" name="directory_top_1_icon"  value='<?php echo esc_html($directory_top_1_icon); ?>'> 
		</div>	
		<div class="col-md-2">
			<?php
				$directory_top_2_title=get_option('directory_top_2_title');	
				if($directory_top_2_title==""){$directory_top_2_title='Get Directions';}	
				$directory_top_2_icon=get_option('directory_top_2_icon');	
				if($directory_top_2_icon==""){$directory_top_2_icon='fas fa-map-marker';}								
			?>										
			<input type="text" name="directory_top_2_title"  value='<?php echo esc_html($directory_top_2_title); ?>'> 
			<input type="text" name="directory_top_2_icon"  value='<?php echo esc_html($directory_top_2_icon); ?>'> 
		</div>
		<div class="col-md-2">
			<?php
				$directory_top_3_title=get_option('directory_top_3_title');	
				if($directory_top_3_title==""){$directory_top_3_title='Leave a Review';}	
				$directory_top_3_icon=get_option('directory_top_3_icon');	
				if($directory_top_3_icon==""){$directory_top_3_icon='fas fa-comment-alt';}								
			?>										
			<input type="text" name="directory_top_3_title"  value='<?php echo esc_html($directory_top_3_title); ?>'> 
			<input type="text" name="directory_top_3_icon"  value='<?php echo esc_html($directory_top_3_icon); ?>'> 
		</div>
		<div class="col-md-2">
			<?php
				$directory_top_4_title=get_option('directory_top_4_title');	
				if($directory_top_4_title==""){$directory_top_4_title='Bookmark';}
				$directory_top_4_icon=get_option('directory_top_4_icon');	
				if($directory_top_4_icon==""){$directory_top_4_icon='fas fa-heart';}								
			?>										
			<input type="text" name="directory_top_4_title"  value='<?php echo esc_html($directory_top_4_title); ?>'> 
			<input type="text" name="directory_top_4_icon"  value='<?php echo esc_html($directory_top_4_icon); ?>'> 
		</div>
	</div>
	<?php
		$contact_info=get_option('_contact_info');	
		if($contact_info==""){$contact_info='yes';}
	?>
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('Contact info Block','ivdirectories');  ?></label>
		<div class="col-md-2">
			<label>												
				<input type="radio" name="contact_info"  value='yes' <?php echo ($contact_info=='yes' ? 'checked':'' ); ?> ><?php esc_html_e('Show Contact info Block','ivdirectories');  ?>
			</label>	
		</div>
		<div class="col-md-3">	
			<label>											
				<input type="radio"  name="contact_info"  value='no' <?php echo ($contact_info=='no' ? 'checked':'' );  ?> > <?php esc_html_e('Hide Contact info Block','ivdirectories');  ?>
			</label>
		</div>	
	</div>
	<?php
		$dir_share_show=get_option('_dir_share_show');	
		if($dir_share_show==""){$dir_share_show='yes';}
	?>
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('Social Share','ivdirectories');  ?></label>
		<div class="col-md-2">
			<label>												
				<input type="radio" name="dir_share_show" id="dir_share_show" value='yes' <?php echo ($dir_share_show=='yes' ? 'checked':'' ); ?> ><?php esc_html_e('Show Social Share','ivdirectories');  ?>
			</label>	
		</div>
		<div class="col-md-3">	
			<label>											
				<input type="radio"  name="dir_share_show" id="dir_share_show" value='no' <?php echo ($dir_share_show=='no' ? 'checked':'' );  ?> > <?php esc_html_e('Hide Social Share','ivdirectories');  ?>
			</label>
		</div>	
	</div>
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('Contact Us','ivdirectories');  ?></label>
		<div class="col-md-2">
			<label>												
				<input type="radio" name="dir_contact_show" id="dir_contact_show" value='yes' <?php echo ($dir_contact_show=='yes' ? 'checked':'' ); ?> ><?php esc_html_e('Show Contact Us','ivdirectories');  ?>
			</label>	
		</div>
		<div class="col-md-3">	
			<label>											
				<input type="radio"  name="dir_contact_show" id="dir_contact_show" value='no' <?php echo ($dir_contact_show=='no' ? 'checked':'' );  ?> > <?php esc_html_e('Hide Contact Us','ivdirectories');  ?>
			</label>
		</div>	
	</div>
	<?php
		$dir_contact_form=get_option('dir_contact_form');	
		if($dir_contact_form==""){$dir_contact_form='yes';}
	?>
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('Contact Form','ivdirectories');  ?></label>
		<div class="col-md-2">
			<label>												
				<input type="radio" name="dir_contact_form" id="dir_contact_form" value='yes' <?php echo ($dir_contact_form=='yes' ? 'checked':'' ); ?> ><?php esc_html_e('Default Form','ivdirectories');  ?>
			</label>	
		</div>
		<div class="col-md-7">
			<label>											
				<input type="radio"  name="dir_contact_form" id="dir_contact_form" value='no' <?php echo ($dir_contact_form=='no' ? 'checked':'' );  ?> > <?php esc_html_e('Other "Form Plugin" CF7,WP-Form [Show listing detail page]','ivdirectories');  ?>
			</label>
			<?php
				$dir_form_shortcode=get_option('dir_form_shortcode');	
			?>
			<input type="text" name="dir_form_shortcode" id="dir_form_shortcode" placeholder="shortcode" value='<?php echo esc_html($dir_form_shortcode);?>' >
		</div>	
	</div>
	<?php
		$contact_form=get_option('_contact_form_modal');	
		if($contact_form==""){$contact_form='popup';}
	?>
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('Contact Form Type','ivdirectories');  ?></label>					
		<div class="col-md-2">
			<label>												
				<input type="radio" name="contact_form_modal" id="contact_form_modal" value='form' <?php echo ($contact_form=='form' ? 'checked':'' ); ?> ><?php esc_html_e('Show Form','ivdirectories');  ?> 
			</label>	
		</div>
		<div class="col-md-3">	
			<label>											
				<input type="radio"  name="contact_form_modal" id="contact_form_modal" value='popup' <?php echo ($contact_form=='popup' ? 'checked':'' );  ?> > <?php esc_html_e('Popup','ivdirectories');  ?>
			</label>
		</div>	
	</div>
	<div class="form-group row">
		<?php											
			$dircontact_form_message=get_option('dircontact_form_message');	
			if($dircontact_form_message==""){$dircontact_form_message='I would like to inquire about your listing. Please contact me at your earliest convenience.';}
		?>	
		<label  class="col-md-3 control-label">	<?php esc_html_e('Contact Message','ivdirectories');  ?> </label>					
		<div class="col-md-9">																	
			<input  class="col-md-10" type="input" name="dircontact_form_message" value='<?php echo esc_html($dircontact_form_message); ?>'>
		</div>						
	</div>
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('Claim','ivdirectories');  ?></label>
		<div class="col-md-2">
			<label>												
				<input type="radio" name="dir_claim_show" id="dir_claim_show" value='yes' <?php echo ($dir_claim_show=='yes' ? 'checked':'' ); ?> ><?php esc_html_e('Show Claim','ivdirectories');  ?>
			</label>	
		</div>
		<div class="col-md-3">	
			<label>											
				<input type="radio"  name="dir_claim_show" id="dir_claim_show" value='no' <?php echo ($dir_claim_show=='no' ? 'checked':'' );  ?> > <?php esc_html_e('Hide Claim','ivdirectories');  ?>
			</label>
		</div>	
	</div>
	<?php
		$dir_single_map_show=get_option('directories_dir_map');	
		if($dir_single_map_show==""){$dir_single_map_show='yes';}
	?>
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('Map','ivdirectories');  ?></label>
		<div class="col-md-2">
			<label>												
				<input type="radio" name="dir_single_map_show" id="dir_single_map_show" value='yes' <?php echo ($dir_single_map_show=='yes' ? 'checked':'' ); ?> > <?php esc_html_e( 'Show', 'ivdirectories' );?>  
			</label>	
		</div>
		<div class="col-md-3">	
			<label>											
				<input type="radio"  name="dir_single_map_show" id="dir_single_map_show" value='no' <?php echo ($dir_single_map_show=='no' ? 'checked':'' );  ?> > <?php esc_html_e( 'Hide', 'ivdirectories' );?>
			</label>
		</div>	
	</div>
	<?php
		$similar_directories=get_option('_similar_directories');	
		if($similar_directories==""){$similar_directories='yes';}
	?>
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('Similar Listing','ivdirectories');  ?></label>
		<div class="col-md-2">
			<label>												
				<input type="radio" name="similar_directories" value='yes' <?php echo ($similar_directories=='yes' ? 'checked':'' ); ?> > <?php esc_html_e( 'Show', 'ivdirectories' );?>  
			</label>	
		</div>
		<div class="col-md-3">	
			<label>											
				<input type="radio"  name="similar_directories"  value='no' <?php echo ($similar_directories=='no' ? 'checked':'' );  ?> > <?php esc_html_e( 'Hide', 'ivdirectories' );?>
			</label>
		</div>	
	</div>
	<?php
		$dir_opening_time=get_option('dir_opening_time');	
		if($dir_opening_time==""){$dir_opening_time='yes';}
	?>
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('Opening Time','ivdirectories');  ?></label>
		<div class="col-md-2">
			<label>												
				<input type="radio" name="dir_opening_time" value='yes' <?php echo ($dir_opening_time=='yes' ? 'checked':'' ); ?> > <?php esc_html_e( 'Show', 'ivdirectories' );?>  
			</label>	
		</div>
		<div class="col-md-3">	
			<label>											
				<input type="radio"  name="dir_opening_time"  value='no' <?php echo ($dir_opening_time=='no' ? 'checked':'' );  ?> > <?php esc_html_e( 'Hide', 'ivdirectories' );?>
			</label>
		</div>	
	</div>
	<?php
		$directories_details=get_option('directories_details');	
		if($directories_details==""){$directories_details='yes';}
	?>
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('Details','ivdirectories');  ?></label>
		<div class="col-md-2">
			<label>												
				<input type="radio" name="directories_details" value='yes' <?php echo ($directories_details=='yes' ? 'checked':'' ); ?> > <?php esc_html_e( 'Show', 'ivdirectories' );?>  
			</label>	
		</div>
		<div class="col-md-3">	
			<label>											
				<input type="radio"  name="directories_details"  value='no' <?php echo ($directories_details=='no' ? 'checked':'' );  ?> > <?php esc_html_e( 'Hide', 'ivdirectories' );?>
			</label>
		</div>	
	</div>
	<?php
		$dir_features=get_option('_dir_features');	
		if($dir_features==""){$dir_features='yes';}
	?>
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('Features','ivdirectories');  ?></label>
		<div class="col-md-2">
			<label>												
				<input type="radio" name="dir_features" value='yes' <?php echo ($dir_features=='yes' ? 'checked':'' ); ?> > <?php esc_html_e( 'Show', 'ivdirectories' );?>  
			</label>	
		</div>
		<div class="col-md-3">	
			<label>											
				<input type="radio"  name="dir_features"  value='no' <?php echo ($dir_features=='no' ? 'checked':'' );  ?> > <?php esc_html_e( 'Hide', 'ivdirectories' );?>
			</label>
		</div>	
	</div>
	<?php
		$dirpro_videos=get_option('directories_dir_video');	
		if($dirpro_videos==""){$dirpro_videos='yes';}
	?>
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('Videos','ivdirectories');  ?></label>
		<div class="col-md-2">
			<label>												
				<input type="radio" name="dirpro_videos" value='yes' <?php echo ($dirpro_videos=='yes' ? 'checked':'' ); ?> > <?php esc_html_e( 'Show', 'ivdirectories' );?>  
			</label>	
		</div>
		<div class="col-md-3">	
			<label>											
				<input type="radio"  name="dirpro_videos"  value='no' <?php echo ($dirpro_videos=='no' ? 'checked':'' );  ?> > <?php esc_html_e( 'Hide', 'ivdirectories' );?>
			</label>
		</div>	
	</div>
	
	<div class="form-group">
		<label  class="col-md-3 control-label"> <?php esc_html_e('Social','ivdirectories');  ?></label>
		<div class="col-md-2">
			<label>												
				<input type="radio" name="dir_social_show" value='yes' <?php echo ($dir_social_show=='yes' ? 'checked':'' ); ?> > <?php esc_html_e( 'Show', 'ivdirectories' );?>  
			</label>	
		</div>
		<div class="col-md-3">	
			<label>											
				<input type="radio"  name="dir_social_show"  value='no' <?php echo ($dir_social_show=='no' ? 'checked':'' );  ?> > <?php esc_html_e( 'Hide', 'ivdirectories' );?>
			</label>
		</div>	
	</div>
	
	<div class="row">		
		<div class="col-md-12 col-12 mb-4">
			<hr/>
			<div id="success_message-single-fields"></div>	
			<button type="button" onclick="return  directory_pro_update_single_settings();" class="button button-primary"><?php esc_html_e( 'Update', 'ivdirectories' );?></button>
		</div>	
	</div>	
</form>